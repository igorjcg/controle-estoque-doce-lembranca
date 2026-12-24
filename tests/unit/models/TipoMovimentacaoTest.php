<?php

namespace tests\unit\models;

use app\models\BaixaForm;
use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\Ingrediente;
use app\models\MovimentacaoEstoque;
use app\models\TipoMovimentacao;
use tests\unit\CasoDeEstoque;

class TipoMovimentacaoTest extends CasoDeEstoque
{
    private function comprarFarinha(array $dados = []): MovimentacaoEstoque
    {
        $form = new CompraForm();
        $form->load($dados + ['nome' => 'Farinha de teste', 'quantidade' => '1000', 'unidade' => 'g', 'total' => '10'], '');
        verify($form->salvar())->notEmpty();

        return $form->movimento;
    }

    private function farinha(): Ingrediente
    {
        return Ingrediente::find()->andWhere(['nome' => 'Farinha de teste'])->one();
    }

    private function contar(string $quanto): void
    {
        $form = new ContagemForm(['ingrediente' => $this->farinha()]);
        $form->load(['quantidade' => $quanto], '');
        verify($form->salvar())->notEmpty();
    }

    private function ultimoTipo(): int
    {
        return (int) MovimentacaoEstoque::find()->andWhere(['id_ingrediente' => $this->farinha()->id])
            ->orderBy(['id' => SORT_DESC])->one()->id_tipo_movimentacao;
    }

    public function testCadaLancamentoGuardaOSeuTipo()
    {
        verify((int) $this->comprarFarinha()->id_tipo_movimentacao)->equals(TipoMovimentacao::COMPRA);
        verify((int) $this->comprarFarinha(['ja_tinha' => '1', 'total' => ''])->id_tipo_movimentacao)->equals(TipoMovimentacao::JA_TINHA);

        $this->contar('2500');
        verify($this->ultimoTipo())->equals(TipoMovimentacao::CONTAGEM_MAIS);
        $this->contar('1500');
        verify($this->ultimoTipo())->equals(TipoMovimentacao::CONTAGEM_MENOS);

        $baixa = new BaixaForm();
        $baixa->load(['nome' => 'Farinha de teste', 'quantidade' => '500', 'unidade' => 'g', 'motivo' => (string) TipoMovimentacao::ESTRAGOU], '');
        verify($baixa->salvar())->notEmpty();
        verify($this->ultimoTipo())->equals(TipoMovimentacao::ESTRAGOU);

        verify($this->farinha()->getEstoqueAtual())->equals(1000.0);
        verify($this->farinha()->getTotalCompras())->equals(10.0);
    }

    public function testATabelaDizOQueSomaEOQueEGasto()
    {
        $tipos = TipoMovimentacao::find()->orderBy(['id' => SORT_ASC])->all();

        verify(array_map(static fn($t) => (int) $t->sinal, $tipos))->equals([1, 1, 1, -1, -1, -1, -1]);
        verify(array_map(static fn($t) => (int) $t->gasto, $tipos))->equals([1, 0, 0, 0, 0, 0, 0]);
        foreach ($tipos as $tipo) {
            verify(in_array((int) $tipo->id, TipoMovimentacao::SAIDAS, true))->equals((int) $tipo->sinal === -1);
        }
    }
}
