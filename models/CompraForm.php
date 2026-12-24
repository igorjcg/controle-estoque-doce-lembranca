<?php

namespace app\models;

use app\common\util\Util;

/**
 * Comprei: o que, quanto e o total pago. Pacotes são um atalho opcional.
 */
class CompraForm extends MovimentoForm
{
    public $total;
    public $ja_tinha = 0;
    public $pacotes;
    public $cada;

    public static function deMovimento(MovimentacaoEstoque $m): self
    {
        $form = new self(['movimento' => $m]);
        $ingrediente = $m->ingredienteComExcluido;
        $sigla = $ingrediente->unidadeMedida->sigla;

        $form->nome = $ingrediente->nome;
        $form->data = $m->data;
        $form->ja_tinha = (int) $m->id_tipo_movimentacao === TipoMovimentacao::JA_TINHA ? 1 : 0;
        $form->total = $m->valor_total === null ? '' : Util::formatParaCampo((float) $m->valor_total);
        [$form->quantidade, $form->unidade] = self::paraTela((float) $m->quantidade, $sigla);
        if ((int) $m->embalagens > 1) {
            $form->pacotes = (int) $m->embalagens;
            [$form->cada, $form->unidade] = self::paraTela((float) $m->tamanho_embalagem, $sigla);
            $form->quantidade = '';
        }

        return $form;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['quantidade', 'total', 'cada', 'pacotes'], 'trim'],
            [['ja_tinha'], 'boolean'],
            [['pacotes'], 'integer', 'min' => 1, 'max' => 10000, 'message' => 'Diga quantos pacotes, em número inteiro.'],
            [['quantidade'], 'validarQuantidade', 'skipOnEmpty' => false],
            [['total'], 'filter', 'filter' => static fn($v) => Util::lerNumero($v, true), 'skipOnEmpty' => true],
            [['total'], 'required', 'when' => static fn(self $m) => !$m->ja_tinha, 'message' => 'Diga quanto pagou ao todo.'],
            [['total'], 'number', 'min' => 0.01, 'tooSmall' => 'O total precisa ser maior que zero.', 'message' => 'Escreva o total só com números, como 12,50.'],
        ]);
    }

    public function attributeLabels(): array
    {
        return parent::attributeLabels() + [
            'total' => 'Quanto pagou ao todo? (R$)',
            'ja_tinha' => 'Já tinha em casa (não é compra)',
            'pacotes' => 'Quantos pacotes?',
            'cada' => 'Cada um tem',
        ];
    }

    public function validarQuantidade(): void
    {
        if ($this->getQuantidadeDigitada() <= 0) {
            $this->addError('quantidade', 'Diga quanto entrou.');
        }
    }

    /** Na medida escolhida: pacotes x cada um, ou a quantidade direta. */
    private function getQuantidadeDigitada(): float
    {
        return $this->pacotes && $this->cada
            ? (int) $this->pacotes * $this->ler($this->cada)
            : $this->ler($this->quantidade);
    }

    /**
     * @return string|null mensagem de confirmação, ou null se algo impediu
     */
    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }

        $quantidade = $this->paraBase($this->getQuantidadeDigitada());
        if ($quantidade <= 0) {
            $this->addError('quantidade', 'Quantidade pequena demais.');
            return null;
        }
        if (!$this->quantidadeConfirmada($quantidade)) {
            return null;
        }
        $total = $this->total === '' || $this->total === null ? null : round((float) $this->total, 4);
        $emPacotes = $this->pacotes && $this->cada;
        $corrigindo = $this->movimento !== null;

        $m = $this->movimento ?? new MovimentacaoEstoque();
        $m->id_tipo_movimentacao = $this->ja_tinha ? TipoMovimentacao::JA_TINHA : TipoMovimentacao::COMPRA;
        $m->quantidade = $quantidade;
        $m->valor_total = $total;
        $m->embalagens = $emPacotes ? (int) $this->pacotes : null;
        $m->tamanho_embalagem = $emPacotes ? $this->paraBase($this->ler($this->cada)) : null;

        if (!$this->gravar($m)) {
            return null;
        }

        return ($corrigindo ? 'Corrigido: ' : 'Entrou ') . $this->formatar($quantidade) . " de {$this->getIngrediente()->nome}."
            . ($this->ja_tinha ? '' : ' Você pagou ' . Util::formatMoeda($total) . '.');
    }
}
