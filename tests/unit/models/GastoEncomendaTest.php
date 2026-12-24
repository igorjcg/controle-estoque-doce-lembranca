<?php

namespace tests\unit\models;

use app\models\Caixa;
use app\models\Cliente;
use app\models\Encomenda;
use app\models\EncomendaForm;
use app\models\Gasto;
use app\models\Producao;
use app\models\Receita;
use app\models\Venda;
use tests\unit\CasoDeEstoque;
use Yii;

class GastoEncomendaTest extends CasoDeEstoque
{
    private function receita(float $prontos = 0): Receita
    {
        return $this->receitaComProntos($prontos, 8);
    }

    private function encomenda(Receita $receita): Encomenda
    {
        $form = EncomendaForm::de(new Encomenda());
        $cliente = new Cliente(['nome' => 'Dona Rosa']);
        verify($cliente->save())->true();
        $form->load(['id_cliente' => $cliente->id, 'id_receita' => $receita->id, 'quantidade' => '4', 'data_entrega' => date('Y-m-d'), 'valor' => '40,00'], '');
        verify($form->salvar())->notEmpty();

        return $form->encomenda;
    }

    public function testGastoEntraNoCaixa()
    {
        $gasto = new Gasto();
        $gasto->load(['descricao' => 'Gás', 'valor' => '1.200,50'], '');
        verify($gasto->save())->true();
        verify((float) $gasto->valor)->equals(1200.5);
        verify($gasto->data)->equals(date('Y-m-d'));

        $resumo = Caixa::resumo(date('Y-m-01'));
        verify($resumo['gastos'])->equals(1200.5);
        verify($resumo['sobrou'])->equals($resumo['vendas'] - $resumo['compras'] - 1200.5);
    }

    public function testEntradasInvalidas()
    {
        $gasto = new Gasto(['descricao' => '', 'valor' => '0']);
        verify($gasto->validate())->false();
        verify(array_keys($gasto->getErrors()))->equals(['descricao', 'valor']);
    }

    public function testGastoNaoAceitaDataFutura()
    {
        $gasto = new Gasto(['descricao' => 'Gás', 'valor' => '10', 'data' => date('Y-m-d', strtotime('+1 day'))]);

        verify($gasto->validate())->false();
        verify($gasto->getFirstError('data'))->equals('A data não pode ser depois de hoje.');
    }

    public function testEncomendaEntregueViraVenda()
    {
        $receita = $this->receita(8);
        $e = $this->encomenda($receita);

        verify($e->entregar(false))->null();

        $e = Encomenda::findOne($e->id);
        verify((int) $e->entregue)->equals(1);
        $venda = Venda::findOne($e->id_venda);
        verify((float) $venda->valor)->equals(40.0);
        verify((int) $venda->recebido)->equals(0);
        verify($venda->cliente->nome)->equals('Dona Rosa');
        verify(Receita::findOne($receita->id)->getProntos())->equals(4.0);
        verify($e->entregar(true))->equals('Essa encomenda já foi entregue.');
    }

    public function testNaoEntregaSemEstarPronto()
    {
        $e = $this->encomenda($this->receita(2));

        verify($e->entregar(true))->stringContainsString('Só há 2 prontos');
        verify((int) Encomenda::findOne($e->id)->entregue)->equals(0);
    }
}
