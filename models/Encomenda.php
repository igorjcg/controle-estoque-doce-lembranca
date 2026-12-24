<?php

namespace app\models;

use app\common\util\Util;
use app\models\traits\Auditavel;
use app\models\traits\Travavel;
use app\models\traits\DeReceita;
use app\models\traits\DeCliente;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Pedido para entregar depois. Ao entregar, vira venda.
 */
class Encomenda extends ActiveRecord
{
    use Auditavel, Travavel, DeReceita, DeCliente;

    public static function tableName(): string
    {
        return '{{%encomenda}}';
    }

    public function getVenda(): ActiveQuery
    {
        return $this->hasOne(Venda::class, ['id' => 'id_venda']);
    }

    public function travarERecarregar(): void
    {
        static::travar($this->id);
        $this->refresh();
    }

    /** Recebeu tudo antes do dia previsto para o sinal: ele entra hoje. */
    public function adiantarSinal(): void
    {
        if ((float) $this->sinal > 0 && $this->sinal_data > date('Y-m-d')) {
            $this->sinal_data = date('Y-m-d');
            $this->salvarOuFalhar('Não deu para guardar o sinal. Tente de novo.', ['sinal_data']);
        }
    }

    public function motivoParaNaoExcluir(): ?string
    {
        if ($this->venda !== null && !$this->venda->recebido) {
            return 'Essa encomenda ainda tem valor a receber. Marque como recebido em Vendas antes de excluir.';
        }

        return null;
    }

    /**
     * @return string|null por que não deu, ou null se entregou
     */
    public function entregar(bool $recebido): ?string
    {
        return static::getDb()->transaction(function () use ($recebido) {
            // A receita é travada antes de ler: senão o saldo de prontos poderia ser o de antes.
            static::travar($this->id);
            Receita::travar($this->id_receita);
            $this->refresh();
            if ($this->entregue) {
                return 'Essa encomenda já foi entregue.';
            }

            $venda = new VenderForm();
            $venda->load([
                'id_receita' => $this->id_receita,
                'quantidade' => Util::formatDecimalTrimmed((float) $this->quantidade, 3, ',', ''),
                'total' => Util::formatParaCampo((float) $this->valor),
                'recebido' => $recebido ? 1 : 0,
                'cliente' => $this->cliente->nome ?? '',
                'mesma_pessoa' => 1,
            ], '');
            if ($venda->salvar() === null) {
                $erros = $venda->getFirstErrors();

                return reset($erros);
            }

            $this->entregue = 1;
            $this->id_venda = $venda->venda->id;
            $this->salvarOuFalhar('Não deu para marcar como entregue. Tente de novo.', ['entregue', 'id_venda']);
            if ($recebido) {
                $this->adiantarSinal();
            }

            return null;
        });
    }
}
