<?php

namespace app\models;

use app\common\util\Util;
use Yii;
use app\models\traits\Auditavel;
use app\models\traits\DeReceita;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Exception;

/**
 * Model da tabela "producao": o que foi feito. As vendas ficam em "venda", ligadas à receita.
 */
class Producao extends ActiveRecord
{
    use Auditavel, DeReceita;

    /** Por que não deu para desfazer. */
    public ?string $erro = null;

    public static function tableName(): string
    {
        return '{{%producao}}';
    }

    public function getMovimentacoesEstoque(): ActiveQuery
    {
        return $this->hasMany(MovimentacaoEstoque::class, ['id_producao' => 'id']);
    }

    /**
     * Guarda o que foi feito e baixa os ingredientes. Quem chama confere o saldo antes, na mesma transação.
     *
     * @param array<int, array{ingrediente: Ingrediente, quantidade: float}> $consumo
     */
    public static function fazer(Receita $receita, array $consumo, float $vezes, float $rendimento, string $data, ?self $producao = null): self
    {
        // Corrigindo, o registro é o mesmo; a baixa antiga já foi apagada por quem chamou.
        $producao ??= new static();
        $custo = Receita::custoDoConsumo($consumo);
        $producao->setAttributes([
            'id_receita' => $receita->id,
            'quantidade' => $vezes,
            'rendimento' => $rendimento,
            'data' => $data,
            'custo_total' => round($custo, 4),
        ], false);
        if (!$producao->save(false)) {
            throw new Exception('Não deu para guardar o que foi feito. Tente de novo.');
        }

        foreach ($consumo as $item) {
            $movimentacao = (new MovimentacaoEstoque(['id_producao' => $producao->id, 'data' => $data]))->preencherSaida(
                $item['ingrediente'],
                round($item['quantidade'], 3),
                round($item['ingrediente']->custoDe($item['quantidade']), 4),
                TipoMovimentacao::RECEITA
            );
            if (!$movimentacao->save()) {
                throw new Exception("Não deu para baixar {$item['ingrediente']->nome}. Tente de novo.");
            }
            $item['ingrediente']->recalcularCustoMedio();
        }

        return $producao;
    }

    /**
     * Desfaz: os ingredientes voltam. Recusa se o que saiu daqui já foi vendido.
     */
    public function excluirComMovimentacoes(): bool
    {
        $this->erro = null;
        try {
            static::getDb()->transaction(function () {
                Receita::travar($this->id_receita);
                $prontos = $this->receita->getProntos();
                if ((float) $this->rendimento > 0 && $prontos - (float) $this->rendimento < -0.0005) {
                    $this->erro = 'Parte do que saiu já foi vendida ou marcada como não vendida. Desfaça a venda antes.';
                    throw new Exception($this->erro);
                }
                $ids = $this->getMovimentacoesEstoque()->select('id_ingrediente')->column();
                Ingrediente::travar($ids);
                MovimentacaoEstoque::deleteAll(['id_producao' => $this->id]);
                if ($this->delete() === false) {
                    throw new Exception('Não deu para desfazer.');
                }
                Ingrediente::recalcularCustos($ids);
            });

            return true;
        } catch (\Throwable $e) {
            Yii::error($e);

            return false;
        }
    }
}
