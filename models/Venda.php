<?php

namespace app\models;

use app\models\traits\Auditavel;
use app\models\traits\DeReceita;
use app\models\traits\DeCliente;
use app\models\traits\ComData;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Venda (ou perda) de unidades prontas de uma receita. O dinheiro e o lucro contam aqui.
 */
class Venda extends ActiveRecord
{
    use Auditavel, ComData, DeReceita, DeCliente;

    public static function tableName(): string
    {
        return '{{%venda}}';
    }

    public function getLucro(): float
    {
        return round((float) $this->valor - (float) $this->custo, 2);
    }

    /** A encomenda que virou esta venda, se houve. */
    public function getEncomenda(): ActiveQuery
    {
        return $this->hasOne(Encomenda::class, ['id_venda' => 'id']);
    }

    /** O que se paga na entrega: o sinal é contado no dia dele. */
    public function getValorSemSinal(): float
    {
        return round((float) $this->valor - (float) ($this->encomenda->sinal ?? 0), 2);
    }

    public function marcarRecebida(): void
    {
        static::getDb()->transaction(function () {
            $this->recebido = 1;
            $this->salvarOuFalhar('Não deu para marcar como recebido. Tente de novo.', ['recebido']);
            $this->encomenda?->adiantarSinal();
        });
    }

    /**
     * Os produtos voltam a ficar prontos; a encomenda volta a ficar por entregar.
     */
    public function excluir(): void
    {
        static::getDb()->transaction(function () {
            $encomenda = $this->encomenda;
            if ($encomenda !== null) {
                $encomenda->entregue = 0;
                $encomenda->id_venda = null;
                $encomenda->salvarOuFalhar('Não deu para desfazer. Tente de novo.', ['entregue', 'id_venda']);
            }
            if ($this->delete() === false) {
                throw new \RuntimeException('Não deu para desfazer. Tente de novo.');
            }
        });
    }
}
