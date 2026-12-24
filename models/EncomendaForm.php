<?php

namespace app\models;

use app\common\util\Util;
use yii\base\Model;

/**
 * Anotar ou corrigir uma encomenda: cliente pelo nome e sinal opcional.
 */
class EncomendaForm extends Model
{
    public $id_cliente = '';
    public $id_receita;
    public $quantidade = '';
    public $data_entrega = '';
    public $valor = '';
    public $tem_sinal = 0;
    public $sinal = '';
    public $sinal_data = '';

    public Encomenda $encomenda;

    public static function de(Encomenda $encomenda): self
    {
        $form = new self(['encomenda' => $encomenda]);
        if ($encomenda->isNewRecord) {
            return $form;
        }
        $temSinal = (float) $encomenda->sinal > 0;
        $form->setAttributes([
            'id_cliente' => $encomenda->id_cliente,
            'id_receita' => $encomenda->id_receita,
            'quantidade' => Util::formatDecimalTrimmed((float) $encomenda->quantidade, 3, ',', ''),
            'data_entrega' => $encomenda->data_entrega,
            'valor' => Util::formatParaCampo((float) $encomenda->valor),
            'tem_sinal' => (int) $temSinal,
            'sinal' => $temSinal ? Util::formatParaCampo((float) $encomenda->sinal) : '',
            'sinal_data' => $temSinal ? $encomenda->sinal_data : '',
        ], false);

        return $form;
    }

    public function rules(): array
    {
        $numero = static fn($v) => Util::lerNumero($v, true);
        $comSinal = ['when' => static fn(self $f) => (bool) $f->tem_sinal];

        return [
            [['id_cliente'], 'required', 'message' => 'Escolha para quem é.'],
            [['id_cliente'], 'exist', 'targetClass' => Cliente::class, 'targetAttribute' => 'id', 'message' => 'Escolha um cliente da lista.'],
            [['tem_sinal'], 'boolean'],
            [['id_receita'], 'required', 'message' => 'Escolha o que é.'],
            [['id_receita'], 'exist', 'targetClass' => Receita::class, 'targetAttribute' => 'id', 'message' => 'Escolha o que é.'],
            [['quantidade', 'valor', 'sinal'], 'filter', 'filter' => $numero, 'skipOnEmpty' => true],
            [['quantidade'], 'required', 'message' => 'Diga quantas.'],
            [['quantidade'], 'number', 'integerOnly' => true, 'min' => 1, 'tooSmall' => 'Diga quantas, em número inteiro maior que zero.', 'message' => 'Diga quantas, em número inteiro maior que zero.'],
            [['valor'], 'required', 'message' => 'Diga o valor combinado.'],
            [['valor'], 'number', 'min' => 0.01, 'tooSmall' => 'O valor precisa ser maior que zero.', 'message' => 'Escreva o valor só com números, como 12,50.'],
            [['data_entrega'], 'required', 'message' => 'Diga o dia da entrega.'],
            [['data_entrega'], 'date', 'format' => 'php:Y-m-d', 'message' => 'Escolha um dia válido.'],
            [['sinal'], 'required', 'message' => 'Diga o valor do sinal.'] + $comSinal,
            [['sinal'], 'number', 'min' => 0.01, 'tooSmall' => 'O sinal precisa ser maior que zero.', 'message' => 'Escreva o sinal só com números, como 10,00.'] + $comSinal,
            [['sinal'], 'compare', 'compareAttribute' => 'valor', 'operator' => '<=', 'type' => 'number', 'message' => 'O sinal não pode ser maior que o valor.'] + $comSinal,
            [['sinal_data'], 'required', 'message' => 'Diga o dia em que o sinal entra no caixa.'] + $comSinal,
            [['sinal_data'], 'date', 'format' => 'php:Y-m-d', 'message' => 'Escolha um dia válido para o sinal.'] + $comSinal,
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id_cliente' => 'Para quem?',
            'id_receita' => 'O quê?',
            'quantidade' => 'Quantas?',
            'data_entrega' => 'Entregar em',
            'valor' => 'Valor combinado (R$)',
            'tem_sinal' => 'Vai ter sinal?',
            'sinal' => 'Valor do sinal (R$)',
            'sinal_data' => 'O sinal entra no caixa em',
        ];
    }

    /**
     * @return string|null mensagem de confirmação, ou null se algo impediu
     */
    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }

        return Encomenda::getDb()->transaction(function () {
            $encomenda = $this->encomenda;
            $nova = $encomenda->isNewRecord;
            if (!$nova) {
                $encomenda->travarERecarregar();
                if ($encomenda->entregue) {
                    $this->addError('id_cliente', 'Essa encomenda já foi entregue. Corrija a venda em Últimos lançamentos.');
                    return null;
                }
            }
            $temSinal = (bool) $this->tem_sinal;
            $encomenda->setAttributes([
                'id_cliente' => (int) $this->id_cliente,
                'id_receita' => (int) $this->id_receita,
                'quantidade' => $this->quantidade,
                'data_entrega' => $this->data_entrega,
                'valor' => $this->valor,
                'sinal' => $temSinal ? $this->sinal : 0,
                'sinal_data' => $temSinal ? $this->sinal_data : null,
            ], false);
            $encomenda->salvarOuFalhar('Não deu para guardar a encomenda. Tente de novo.');

            $mensagem = $nova ? 'Encomenda anotada.' : 'Encomenda corrigida.';
            $falta = PrevisaoEncomendas::calcular()['encomendas'][$encomenda->id]['falta'] ?? [];

            return $falta === [] ? $mensagem : "$mensagem Para fazer, falta comprar: " . PrevisaoEncomendas::frase($falta) . '.';
        });
    }
}
