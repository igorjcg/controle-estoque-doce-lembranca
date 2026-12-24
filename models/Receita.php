<?php

namespace app\models;

use app\common\util\UnidadeUtil;
use app\common\util\Util;
use app\models\traits\Auditavel;
use app\models\traits\Travavel;
use app\models\traits\ExclusaoLogica;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Exception;

/**
 * Model da tabela "receita".
 */
class Receita extends ActiveRecord
{
    use Auditavel, ExclusaoLogica, Travavel;

    /** Relações necessárias para calcular consumo e custo sem consultas repetidas. */
    public const COMPLETA = [
        'receitaIngredientes.ingrediente.unidadeMedida',
        'receitaIngredientes.unidadeMedida',
    ];

    public static function tableName(): string
    {
        return '{{%receita}}';
    }

    public function rules(): array
    {
        return [
            [['nome'], 'required', 'message' => 'Dê um nome à receita.'],
            [['rendimento'], 'number', 'min' => 0.001, 'tooSmall' => 'Em "Quantas saem?", escreva um número maior que zero ou deixe vazio.', 'message' => 'Em "Quantas saem?", escreva só o número.'],
            [['preco'], 'number', 'min' => 0.01, 'tooSmall' => 'O preço precisa ser maior que zero.', 'message' => 'Escreva o preço só com números, como 6,50.'],
            [['descricao'], 'string'],
            [['nome'], 'string', 'max' => 150],
            [['!flag_del'], 'default', 'value' => 0],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'nome' => 'Nome',
            'descricao' => 'Modo de preparo',
            'rendimento' => 'Quantas saem? (opcional)',
            'preco' => 'Preço de venda de cada (R$, opcional)',
        ];
    }

    /** @return array<int, self> as que têm algo pronto, por id (inclusive receitas excluídas) */
    public static function findComProntos(): array
    {
        $saida = [];
        foreach (static::findComExcluidos()->orderBy(['nome' => SORT_ASC])->all() as $receita) {
            if ($receita->getProntos() > 0) {
                $saida[$receita->id] = $receita;
            }
        }

        return $saida;
    }

    /** O que saiu do forno menos o que foi vendido ou perdido. */
    public function getProntos(): float
    {
        $feitos = (float) Producao::find()->andWhere(['id_receita' => $this->id])->sum('rendimento');
        $saiu = (float) Venda::find()->andWhere(['id_receita' => $this->id])->sum('quantidade');

        return round($feitos - $saiu, 3);
    }

    /** Custo de cada um: o da última vez que foi feito; senão, o estimado pela receita. */
    public function getCustoUnitario(?string $ate = null): ?float
    {
        $ultima = Producao::find()
            ->andWhere(['id_receita' => $this->id])
            ->andFilterWhere(['<=', 'data', $ate])
            ->andWhere(['>', 'rendimento', 0])
            ->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
        if ($ultima !== null) {
            // Ingrediente sem preço na época: o custo é desconhecido, não zero.
            $semPreco = MovimentacaoEstoque::find()
                ->andWhere(['id_producao' => $ultima->id])
                ->andWhere(['or', ['valor_total' => null], ['valor_total' => 0]])
                ->exists();
            if ($semPreco) {
                return null;
            }

            return (float) $ultima->custo_total / (float) $ultima->rendimento;
        }
        $custo = $this->getCustoDetalhado();

        return $custo['faltam'] === [] && $custo['total'] > 0 && (float) $this->rendimento > 0
            ? $custo['total'] / (float) $this->rendimento
            : null;
    }

    public function getReceitaIngredientes(): ActiveQuery
    {
        return $this->hasMany(ReceitaIngrediente::class, ['id_receita' => 'id']);
    }

    /**
     * Consumo na unidade base de cada ingrediente.
     *
     * @param float $fator quantas vezes a receita escrita
     * @param bool $arredondar o que é contado por unidade (ovo) sai inteiro
     * @return array<int, array{ingrediente: Ingrediente, quantidade: float}>
     */
    public function getConsumoPorIngrediente(float $fator = 1.0, bool $arredondar = true): array
    {
        $consumo = [];
        foreach ($this->receitaIngredientes as $item) {
            if ($item->quantidade === null) { // "a gosto" não baixa nem custa
                continue;
            }

            $ingrediente = $item->ingrediente;
            $origem = $item->unidadeMedida;
            if ($ingrediente === null || $origem === null || $ingrediente->unidadeMedida === null) {
                throw new Exception('Ingrediente ou unidade de medida inválidos na receita.');
            }

            $consumo[$ingrediente->id] ??= ['ingrediente' => $ingrediente, 'quantidade' => 0.0];
            $consumo[$ingrediente->id]['quantidade'] += $fator * UnidadeUtil::converterParaBase(
                (float) $item->quantidade,
                $origem,
                $ingrediente->unidadeMedida
            );
        }

        return $arredondar ? self::arredondarContados($consumo) : $consumo;
    }

    /** O que é contado por unidade (ovo) sai inteiro. */
    public static function arredondarContados(array $consumo): array
    {
        foreach ($consumo as &$item) {
            if ($item['ingrediente']->unidadeMedida->isContada() && $item['quantidade'] > 0) {
                $item['quantidade'] = (float) max(1, round($item['quantidade']));
            }
        }

        return $consumo;
    }

    /**
     * Custo do que tem preço, e o nome do que ainda não tem.
     *
     * @return array{total: float, faltam: string[]}
     */
    public function getCustoDetalhado(): array
    {
        $total = 0.0;
        $faltam = [];
        foreach ($this->getConsumoPorIngrediente() as $item) {
            if ((float) $item['ingrediente']->custo_medio <= 0) {
                $faltam[] = $item['ingrediente']->nome;
                continue;
            }
            $total += $item['ingrediente']->custoDe($item['quantidade']);
        }

        return ['total' => round($total, 2), 'faltam' => $faltam];
    }

    /**
     * @param array<int, array{ingrediente: Ingrediente, quantidade: float}> $consumo
     */
    public static function custoDoConsumo(array $consumo): float
    {
        $custo = 0.0;
        foreach ($consumo as $item) {
            $custo += $item['ingrediente']->custoDe($item['quantidade']);
        }

        return $custo;
    }
}
