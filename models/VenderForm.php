<?php

namespace app\models;

use app\common\util\Util;
use yii\base\Model;

/**
 * Vendi (ou "Não vendeu"): de qual receita, quantas e quanto recebeu.
 */
class VenderForm extends Model
{
    public $id_receita;
    public $quantidade = '1';
    public $total = '';
    public $recebido = 1;
    public $cliente = '';
    public $mesma_pessoa = 0;
    public $data;

    /** O nome digitado é de um cliente excluído. */
    public bool $excluido = false;

    /** Sobrou e não vai ser vendido. */
    public bool $perda = false;

    /** A que foi gravada ou a que está sendo corrigida. */
    public ?Venda $venda = null;

    public static function deVenda(Venda $venda): self
    {
        return new self([
            'venda' => $venda,
            'perda' => (bool) $venda->perda,
            'id_receita' => $venda->id_receita,
            'quantidade' => Util::formatDecimalTrimmed((float) $venda->quantidade, 3, ',', ''),
            'total' => $venda->perda ? '' : Util::formatParaCampo((float) $venda->valor),
            'recebido' => (int) $venda->recebido,
            'cliente' => (string) ($venda->cliente->nome ?? ''),
            'data' => $venda->data,
        ]);
    }

    public function rules(): array
    {
        return [
            [['quantidade', 'total', 'cliente'], 'trim'],
            [['id_receita'], 'required', 'message' => 'Escolha o que vendeu.'],
            [['id_receita'], 'integer'],
            [['quantidade'], 'validarQuantidade', 'skipOnEmpty' => false],
            [['total'], 'validarTotal'],
            [['recebido', 'mesma_pessoa'], 'boolean'],
            [['cliente'], 'string', 'max' => 120],
            ...Util::regrasData(),
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id_receita' => 'O quê?',
            'quantidade' => 'Quantas?',
            'total' => 'Quanto recebeu ao todo? (R$)',
            'recebido' => 'Já recebeu?',
            'cliente' => 'Para quem? (opcional)',
            'mesma_pessoa' => 'É a mesma pessoa',
            'data' => 'Quando?',
        ];
    }

    public function validarQuantidade(): void
    {
        $n = preg_match('/^[\d.,]+$/', (string) $this->quantidade) ? (float) Util::lerNumero($this->quantidade, true) : 0.0;
        if ($n <= 0 || floor($n) != $n) {
            $this->addError('quantidade', 'Diga quantas, em número inteiro maior que zero.');
        }
    }

    public function validarTotal(): void
    {
        if (!preg_match('/^(R\$\s*)?[\d.,]+$/', (string) $this->total) || (float) Util::lerNumero($this->total, true) <= 0) {
            $this->addError('total', 'Escreva quanto recebeu, como 12,50.');
        }
    }

    /**
     * Só o que está pronto, mais o que já está escolhido.
     *
     * @return array{0: array<int, string>, 1: array<int, array>} opções do campo e atributos de cada uma
     */
    public function getOpcoesDeReceita(): array
    {
        $receitas = Receita::findComProntos();
        if ($this->id_receita && !isset($receitas[$this->id_receita])) {
            $escolhida = Receita::findComExcluidos()->andWhere(['id' => (int) $this->id_receita])->one();
            if ($escolhida !== null) {
                $receitas[$escolhida->id] = $escolhida;
            }
        }
        $opcoes = [];
        $atributos = [];
        foreach ($receitas as $id => $receita) {
            $prontos = max(0, $receita->getProntos());
            $opcoes[$id] = $receita->nome . ' (' . Util::formatDecimalTrimmed($prontos) . ($prontos == 1 ? ' pronto)' : ' prontos)');
            $atributos[$id] = ['data-preco' => (float) $receita->preco];
        }

        return [$opcoes, $atributos];
    }

    /**
     * @return string|null mensagem de confirmação, ou null se algo impediu
     */
    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }

        return Venda::getDb()->transaction(fn() => $this->gravar());
    }

    private function gravar(): ?string
    {
        // Trava a receita: duas vendas ao mesmo tempo não passam do que está pronto.
        Receita::travar($this->id_receita);
        $anterior = $this->venda;
        $mesma = $anterior !== null && (int) $anterior->id_receita === (int) $this->id_receita;
        // Receita excluída com produto pronto ainda pode ser vendida; o saldo é conferido abaixo.
        $receita = Receita::findComExcluidos()->andWhere(['id' => (int) $this->id_receita])->one();
        if ($receita === null) {
            $this->addError('id_receita', 'Escolha o que vendeu.');
            return null;
        }

        $quantidade = (float) Util::lerNumero($this->quantidade, true);
        $prontos = $receita->getProntos() + ($mesma ? (float) $anterior->quantidade : 0);
        if ($quantidade > $prontos + 0.0005) {
            $tem = $prontos >= 1
                ? 'Só há ' . Util::formatDecimalTrimmed($prontos) . ($prontos == 1 ? ' pronto' : ' prontos') . " de {$receita->nome}."
                : "Não há {$receita->nome} pronto.";
            $this->addError('quantidade', "$tem Registre antes o que fez.");
            return null;
        }

        $valor = 0.0;
        if (!$this->perda) {
            if ($this->total !== '') {
                $valor = round((float) Util::lerNumero($this->total, true), 2);
            } elseif ((float) $receita->preco > 0) {
                $valor = round($quantidade * (float) $receita->preco, 2);
            } else {
                $this->addError('total', 'Diga quanto recebeu.');
                return null;
            }
        }

        $encomenda = $anterior?->encomenda;
        if ($encomenda !== null && $valor < (float) $encomenda->sinal) {
            $this->addError('total', 'O valor não pode ser menor que o sinal de ' . Util::formatMoeda((float) $encomenda->sinal) . '.');
            return null;
        }

        // O custo é o do dia da venda: corrigir não o troca pelo de hoje.
        if ($mesma && (float) $anterior->quantidade === $quantidade) {
            $custo = $anterior->custo;
        } else {
            $unitario = $receita->getCustoUnitario($this->data) ?? $receita->getCustoUnitario();
            $custo = $unitario === null ? null : round($quantidade * $unitario, 2);
        }
        // Depois de todas as conferências: recusar a venda não pode deixar cliente criado.
        $cliente = null;
        if (!$this->perda && $this->cliente !== '') {
            $cliente = Cliente::doFormulario($this, $anterior?->id_cliente === null ? null : (int) $anterior->id_cliente);
            if ($cliente === null) {
                return null;
            }
        }

        $venda = $anterior ?? new Venda();
        $venda->setAttributes([
            'id_receita' => $receita->id,
            'quantidade' => $quantidade,
            'valor' => $valor,
            'custo' => $custo,
            'perda' => $this->perda ? 1 : 0,
            'recebido' => $this->perda ? 1 : (int) (bool) $this->recebido,
            'id_cliente' => $cliente?->id,
            'data' => $this->data,
        ], false);
        $venda->salvarOuFalhar('Não deu para guardar a venda. Tente de novo.');

        if ($encomenda !== null) {
            if ($cliente !== null && (int) $encomenda->id_cliente !== (int) $cliente->id) {
                $encomenda->id_cliente = $cliente->id;
                $encomenda->salvarOuFalhar('Não deu para guardar a venda. Tente de novo.', ['id_cliente']);
            }
            if ($venda->recebido) {
                $encomenda->adiantarSinal();
            }
        }

        // A primeira venda ensina o preço.
        $cada = round($valor / $quantidade, 2);
        if (!$this->perda && (float) $receita->preco <= 0 && $cada > 0) {
            $receita->preco = $cada;
            $receita->salvarOuFalhar('Não deu para guardar o preço. Tente de novo.', ['preco']);
        }
        $this->venda = $venda;

        $quantas = Util::formatDecimalTrimmed($quantidade);
        if ($this->perda) {
            return "Anotado: $quantas de {$receita->nome} não foram vendidos.";
        }

        return "Vendeu $quantas de {$receita->nome} por " . Util::formatMoeda($valor) . '.' . ($venda->recebido ? '' : ' Falta receber.');
    }
}
