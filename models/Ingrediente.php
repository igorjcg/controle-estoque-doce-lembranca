<?php

namespace app\models;

use app\common\util\Util;
use app\models\traits\Auditavel;
use app\models\traits\Travavel;
use app\models\traits\ExclusaoLogica;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Exception;

/**
 * Model da tabela "ingrediente".
 * Estoque atual é calculado a partir das movimentações (não armazenado).
 */
class Ingrediente extends ActiveRecord
{
    use Auditavel, ExclusaoLogica, Travavel;

    public static function tableName(): string
    {
        return '{{%ingrediente}}';
    }

    public function rules(): array
    {
        return [
            [['nome'], 'trim'],
            [['nome'], 'required', 'message' => 'Dê um nome ao ingrediente.'],
            [['id_unidade_medida'], 'required', 'message' => 'Escolha como ele é medido.'],
            [['estoque_minimo_alerta'], 'filter', 'filter' => static fn($v) => Util::lerNumero($v, true), 'skipOnEmpty' => true],
            [['estoque_minimo_alerta'], 'default', 'value' => 0],
            [['id_unidade_medida'], 'validarTrocaDeMedida'],
            [['id_unidade_medida'], 'integer'],
            [['estoque_minimo_alerta'], 'number'],
            // O "!" impede que venham do formulário.
            [['!custo_medio', '!flag_del'], 'default', 'value' => 0],
            [['gramas_colher'], 'number', 'min' => 0.1],
            [['nome'], 'string', 'max' => 150],
            // A comparação do banco ignora maiúsculas e acentos. Excluído não segura o nome.
            [['nome'], 'unique', 'filter' => ['flag_del' => 0], 'message' => 'Já existe um ingrediente com esse nome.'],
            [['id_unidade_medida'], 'exist', 'skipOnError' => true, 'targetClass' => UnidadeMedida::class, 'targetAttribute' => ['id_unidade_medida' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'nome' => 'Nome',
            'id_unidade_medida' => 'Como é medido?',
            'estoque_minimo_alerta' => 'Avisar quando tiver menos de',
        ];
    }

    /** Trocar a medida mudaria o sentido do que já foi lançado. */
    public function validarTrocaDeMedida(): void
    {
        if (!$this->isNewRecord && $this->isAttributeChanged('id_unidade_medida', false)
            && ($this->getTotalLancamentos() > 0 || $this->getReceitaIngredientes()->exists())) {
            $this->addError('id_unidade_medida', 'Já tem lançamento ou receita com ele, então não dá para trocar a medida. Crie outro ingrediente.');
        }
    }

    /**
     * Estoque atual: entradas menos saídas, na unidade base.
     */
    public function getEstoqueAtual(): float
    {
        return (float) $this->getMovimentacoesEstoque()
            ->innerJoin(['t' => TipoMovimentacao::tableName()], 't.id = id_tipo_movimentacao')
            ->sum('quantidade * t.sinal');
    }

    public function getEstoqueAtualComUnidadeFormatado(): string
    {
        return Util::formatQuantidadeComUnidade($this->getEstoqueAtual(), $this->unidadeMedida->sigla ?? null);
    }

    public function getEstoqueMinimoAlertaComUnidadeFormatado(): string
    {
        return Util::formatQuantidadeComUnidade((float) $this->estoque_minimo_alerta, $this->unidadeMedida->sigla ?? null);
    }

    /**
     * Refaz a média ponderada percorrendo o histórico, para refletir correções e exclusões.
     */
    public function recalcularCustoMedio(): void
    {
        $estoque = 0.0;
        $custo = 0.0;
        $movimentacoes = $this->getMovimentacoesEstoque()
            ->orderBy(['data' => SORT_ASC, 'created_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        foreach ($movimentacoes as $m) {
            $quantidade = (float) $m->quantidade;
            if ($m->isSaida()) {
                $estoque -= $quantidade;
                continue;
            }
            if ($m->valor_total !== null) { // entrada sem preço não muda o custo
                $base = max($estoque, 0);
                $custo = ($base * $custo + (float) $m->valor_total) / ($base + $quantidade);
            }
            $estoque += $quantidade;
        }

        $this->custo_medio = round($custo, 6);
        if (!$this->save(false)) {
            throw new Exception('Falha ao atualizar o custo.');
        }
    }

    /** Refaz o custo médio de cada um, mesmo dos excluídos. */
    public static function recalcularCustos(array $ids): void
    {
        foreach (static::findComExcluidos()->andWhere(['id' => $ids])->all() as $ingrediente) {
            $ingrediente->recalcularCustoMedio();
        }
    }

    public function getTotalLancamentos(): int
    {
        return (int) $this->getMovimentacoesEstoque()->count();
    }

    public function getTotalCompras(): float
    {
        return (float) $this->getMovimentacoesEstoque()->andWhere(['id_tipo_movimentacao' => TipoMovimentacao::COMPRA])->sum('valor_total');
    }

    /**
     * Já saiu em alguma receita feita: apagar mudaria vendas registradas.
     */
    public function isUsadoEmProducao(): bool
    {
        return $this->getMovimentacoesEstoque()
            ->andWhere(['not', ['id_producao' => null]])
            ->exists();
    }

    /**
     * Cadastro por engano: some o ingrediente e tudo que foi lançado nele.
     */
    public function apagarDeVez(): void
    {
        if ($this->isUsadoEmReceita() || $this->isUsadoEmProducao()) {
            throw new Exception('Este ingrediente faz parte de receitas e não pode ser apagado.');
        }

        static::getDb()->transaction(function () {
            MovimentacaoEstoque::deleteAll(['id_ingrediente' => $this->id]);
            // Sobram só linhas de receitas já excluídas.
            ReceitaIngrediente::deleteAll(['id_ingrediente' => $this->id]);
            $this->delete();
        });
    }

    public function isEstoqueBaixo(): bool
    {
        $minimo = (float) $this->estoque_minimo_alerta;

        $saldo = round($this->getEstoqueAtual(), 3);

        return $saldo < 0 || ($minimo > 0 && $saldo <= $minimo);
    }

    public function getCustoFormatado(): string
    {
        return $this->unidadeMedida->formatarPreco((float) $this->custo_medio);
    }

    /**
     * Quanto custa essa quantidade, pelo custo médio atual.
     */
    public function custoDe(float $quantidade): float
    {
        return $quantidade * (float) $this->custo_medio;
    }

    public function getSeloEstoque(): string
    {
        return $this->isEstoqueBaixo()
            ? '<span class="badge bg-danger">Estoque baixo</span>'
            : '<span class="badge bg-success">OK</span>';
    }

    /**
     * Ingredientes ativos, em ordem alfabética, com a unidade carregada.
     */
    public static function findParaLista(): ActiveQuery
    {
        return static::find()->with('unidadeMedida')->orderBy(['nome' => SORT_ASC]);
    }

    /**
     * @return self[]
     */
    public static function comEstoqueBaixo(): array
    {
        return array_values(array_filter(static::findParaLista()->all(), static fn(self $i) => $i->isEstoqueBaixo()));
    }

    public function isUsadoEmReceita(): bool
    {
        return $this->getReceitaIngredientes()->innerJoinWith('receita', false)->exists();
    }

    /**
     * Ingrediente possui uma unidade base.
     */
    public function getUnidadeMedida(): ActiveQuery
    {
        return $this->hasOne(UnidadeMedida::class, ['id' => 'id_unidade_medida']);
    }

    public function getReceitaIngredientes(): ActiveQuery
    {
        return $this->hasMany(ReceitaIngrediente::class, ['id_ingrediente' => 'id']);
    }

    /**
     * Como este ingrediente pode ser excluído: "bloqueado", "apagar", "arquivar" ou "perguntar".
     */
    public function getFormaDeExcluir(): string
    {
        return match (true) {
            $this->isUsadoEmReceita() => 'bloqueado',
            $this->getTotalLancamentos() === 0 => 'apagar',
            $this->isUsadoEmProducao() => 'arquivar',
            default => 'perguntar',
        };
    }

    public function getMovimentacoesEstoque(): ActiveQuery
    {
        return $this->hasMany(MovimentacaoEstoque::class, ['id_ingrediente' => 'id']);
    }
}
