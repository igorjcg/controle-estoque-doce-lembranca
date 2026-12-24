<?php

namespace app\models;

/**
 * Contei, tem X: ajusta o saldo para mais ou para menos, sem mexer no custo.
 */
class ContagemForm extends MovimentoForm
{
    public function __construct($config = [])
    {
        $ingrediente = $config['ingrediente'];
        unset($config['ingrediente']);
        parent::__construct($config);
        $this->nome = $ingrediente->nome;
        $this->unidade = $ingrediente->unidadeMedida->sigla;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            [['quantidade'], 'trim'],
            [['quantidade'], 'required', 'message' => 'Diga quanto você contou. Se acabou, escreva 0.'],
        ]);
    }

    public function attributeLabels(): array
    {
        return ['quantidade' => 'Contei, tem'] + parent::attributeLabels();
    }

    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }
        $texto = (string) $this->quantidade;
        if (!preg_match('/^[\d.,]+$/', $texto)) {
            $this->addError('quantidade', 'Escreva só o número, como 500 ou 1,5.');
            return null;
        }
        // O saldo é lido e ajustado na mesma transação.
        return MovimentacaoEstoque::getDb()->transaction(fn() => $this->ajustar($texto));
    }

    private function ajustar(string $texto): ?string
    {
        $ingrediente = $this->getIngrediente();
        Ingrediente::travar([$ingrediente->id]);
        $contado = $this->paraBase($this->ler($texto));
        $diferenca = round($contado - $ingrediente->getEstoqueAtual(), 3);
        if ($diferenca == 0) {
            return "O saldo de {$ingrediente->nome} já estava certo: " . $this->formatar($contado) . '.';
        }

        if ($diferenca > 0 && !$this->quantidadeConfirmada($contado, $ingrediente->getEstoqueAtual())) {
            return null;
        }

        $m = new MovimentacaoEstoque();
        if ($diferenca > 0) {
            $m->id_tipo_movimentacao = TipoMovimentacao::CONTAGEM_MAIS;
            $m->quantidade = $diferenca;
        } else {
            $m->preencherSaida($ingrediente, -$diferenca, round($ingrediente->custoDe(-$diferenca), 4), TipoMovimentacao::CONTAGEM_MENOS);
        }

        return $this->gravar($m) ? "Anotado: {$ingrediente->nome} agora tem " . $this->formatar($contado) . '.' : null;
    }
}
