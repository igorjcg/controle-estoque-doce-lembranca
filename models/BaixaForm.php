<?php

namespace app\models;

use app\common\util\Util;

/**
 * Usei / Estragou: saiu do estoque sem virar receita.
 */
class BaixaForm extends MovimentoForm
{
    public const MOTIVOS = [TipoMovimentacao::USEI => 'Usei', TipoMovimentacao::ESTRAGOU => 'Estragou'];

    /** Id do tipo de movimentação: usou ou estragou. */
    public $motivo;

    public static function deMovimento(MovimentacaoEstoque $m): self
    {
        $form = new self(['movimento' => $m]);
        $ingrediente = $m->ingredienteComExcluido;
        $form->nome = $ingrediente->nome;
        $form->motivo = (int) $m->id_tipo_movimentacao;
        $form->data = $m->data;
        [$form->quantidade, $form->unidade] = self::paraTela((float) $m->quantidade, $ingrediente->unidadeMedida->sigla);

        return $form;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['quantidade'], 'trim'],
            [['quantidade'], 'required', 'message' => 'Diga quanto saiu.'],
            [['motivo'], 'required', 'message' => 'Escolha o que aconteceu: usou ou estragou.'],
            [['motivo'], 'in', 'range' => array_keys(self::MOTIVOS), 'message' => 'Escolha o que aconteceu: usou ou estragou.'],
        ]);
    }

    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }
        $ingrediente = $this->getIngrediente();
        if ($ingrediente === null) {
            $this->addError('nome', 'Não achei esse ingrediente. Escolha um da lista.');
            return null;
        }
        $quantidade = $this->paraBase($this->ler($this->quantidade));
        if ($quantidade <= 0) {
            $this->addError('quantidade', 'Diga quanto saiu, maior que zero.');
            return null;
        }

        $m = $this->movimento ?? new MovimentacaoEstoque();
        $m->preencherSaida($ingrediente, $quantidade, round($ingrediente->custoDe($quantidade), 4), (int) $this->motivo);

        if (!$this->gravar($m)) {
            return null;
        }

        return 'Saiu ' . $this->formatar($quantidade) . " de {$ingrediente->nome}.";
    }

    public function attributeLabels(): array
    {
        return parent::attributeLabels() + ['motivo' => 'O que aconteceu?'];
    }

    protected function recusaPorFalta(Ingrediente $ingrediente, float $antes): array
    {
        $tem = Util::formatQuantidadeComUnidade(max($antes, 0), $ingrediente->unidadeMedida->sigla);

        return ['quantidade', "Só há $tem de {$ingrediente->nome}. Confira a quantidade ou conte o que tem."];
    }
}
