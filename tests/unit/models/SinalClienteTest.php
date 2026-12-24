<?php

namespace tests\unit\models;

use app\common\util\Util;
use app\models\Caixa;
use app\models\Cliente;
use app\models\Encomenda;
use app\models\EncomendaForm;
use app\models\Producao;
use app\models\Receita;
use app\models\Venda;
use app\models\VenderForm;
use tests\unit\CasoDeEstoque;

class SinalClienteTest extends CasoDeEstoque
{
    private Receita $receita;

    protected function _before()
    {
        parent::_before();
        $this->receita = $this->receitaComProntos(40, 40);
    }

    private function vender(array $dados, ?Venda $venda = null): VenderForm
    {
        $form = $venda === null ? new VenderForm() : VenderForm::deVenda($venda);
        $form->load($dados + ($venda === null ? ['id_receita' => $this->receita->id, 'quantidade' => '1', 'total' => '10'] : []), '');
        $form->salvar();

        return $form;
    }

    private function encomendar(array $dados = [], ?Encomenda $encomenda = null): EncomendaForm
    {
        $form = EncomendaForm::de($encomenda ?? new Encomenda());
        $form->load($dados + ($encomenda === null ? ['id_cliente' => $this->idDe('Rosa Teste'), 'id_receita' => $this->receita->id, 'quantidade' => '4', 'data_entrega' => date('Y-m-d'), 'valor' => '40,00'] : []), '');
        $form->salvar();

        return $form;
    }

    private function idDe(string $nome): int
    {
        $cliente = Cliente::achar($nome) ?? new Cliente(['nome' => $nome]);
        if ($cliente->isNewRecord) {
            verify($cliente->save())->true();
        }

        return (int) $cliente->id;
    }

    private function comSinal(string $data, string $sinal = '10'): Encomenda
    {
        $form = $this->encomendar(['tem_sinal' => '1', 'sinal' => $sinal, 'sinal_data' => $data]);
        verify($form->getErrors())->empty();

        return Encomenda::findOne($form->encomenda->id);
    }

    private function cliente(string $nome): ?Cliente
    {
        return Cliente::findOne(['nome' => $nome]);
    }

    public function testNomeNovoCriaEOMesmoNomeReaproveita()
    {
        $a = $this->vender(['cliente' => '  Rosa Teste ']);
        $b = $this->vender(['cliente' => 'rosa teste']);

        verify($a->getErrors())->empty();
        verify((int) $b->venda->id_cliente)->equals((int) $a->venda->id_cliente);
        verify($this->cliente('Rosa Teste'))->notNull();
        verify($this->vender([])->venda->id_cliente)->null();
    }

    public function testVendaRecusadaNaoCriaCliente()
    {
        $form = $this->vender(['cliente' => 'Fulana Teste', 'quantidade' => '999']);

        verify($form->getErrors())->notEmpty();
        verify($this->cliente('Fulana Teste'))->null();
    }

    public function testExcluidoSoVoltaComConfirmacao()
    {
        $cliente = new Cliente(['nome' => 'Ana Teste']);
        verify($cliente->save())->true();
        $cliente->arquivar();

        $form = $this->vender(['cliente' => 'Ana Teste']);
        verify($form->getFirstError('cliente'))->stringContainsString('É a mesma?');
        verify($form->excluido)->true();

        $form = $this->vender(['cliente' => 'Ana Teste', 'mesma_pessoa' => '1']);
        verify($form->getErrors())->empty();
        verify((int) $form->venda->id_cliente)->equals($cliente->id);
        verify($this->cliente('Ana Teste'))->notNull();
    }

    public function testCorrigirVendaDeClienteExcluidoNaoPerguntaDeNovo()
    {
        $venda = $this->vender(['cliente' => 'Saiu Teste'])->venda;
        $this->cliente('Saiu Teste')->arquivar();

        $form = $this->vender(['total' => '12'], Venda::findOne($venda->id));

        verify($form->getErrors())->empty();
        verify((int) $form->venda->id_cliente)->equals((int) $venda->id_cliente);
        verify($this->cliente('Saiu Teste'))->null();
    }

    public function testCadastroRecusaNomeRepetidoELimpaOTelefone()
    {
        $a = new Cliente(['nome' => 'Bia Teste', 'telefone' => '(11) 98888-7777']);
        verify($a->save())->true();
        verify((int) $a->telefone)->equals(11988887777);

        $b = new Cliente(['nome' => 'bia teste']);
        verify($b->save())->false();
        verify($b->getFirstError('nome'))->stringContainsString('Já existe');

        $c = new Cliente(['nome' => 'Cida Teste', 'telefone' => '11 98888 7777']);
        verify($c->save())->true();
        verify($c->getComMesmoTelefone()->nome)->equals('Bia Teste');
    }

    public function testTelefoneSoAceitaNumeroDeDezOuOnzeDigitos()
    {
        foreach (['a12b34c567', '1198888', '119888877771', '01188887777'] as $telefone) {
            $cliente = new Cliente(['nome' => 'Fone Teste', 'telefone' => $telefone]);
            verify($cliente->validate())->false();
            verify($cliente->hasErrors('telefone'))->true();
        }
        verify(Util::formatTelefone(11988887777))->equals('(11) 98888-7777');
        verify(Util::formatTelefone(1133334444))->equals('(11) 3333-4444');
        verify(Util::formatTelefone(null))->equals('');
    }

    public function testEncomendaSoAceitaClienteCadastrado()
    {
        $cliente = new Cliente(['nome' => 'Fora Teste']);
        verify($cliente->save())->true();
        $cliente->arquivar();

        foreach ([$cliente->id, 999999] as $id) {
            verify($this->encomendar(['id_cliente' => $id])->hasErrors('id_cliente'))->true();
        }
    }

    public function testNaoExcluiQuemDeveOuTemEncomendaAberta()
    {
        $venda = $this->vender(['cliente' => 'Deve Teste', 'recebido' => '0'])->venda;
        $cliente = $this->cliente('Deve Teste');
        verify($cliente->getDivida())->equals(10.0);
        verify($cliente->motivoParaNaoExcluir())->stringContainsString('deve');
        $venda->marcarRecebida();
        verify($cliente->motivoParaNaoExcluir())->null();

        $this->encomendar(['id_cliente' => $cliente->id]);
        verify($cliente->motivoParaNaoExcluir())->stringContainsString('encomenda');
    }

    public function testEncomendaExigeClienteESinalCompleto()
    {
        $form = $this->encomendar(['id_cliente' => '', 'quantidade' => '1,5', 'valor' => '-1']);
        verify(array_keys($form->getErrors()))->equals(['id_cliente', 'quantidade', 'valor']);

        $form = $this->encomendar(['tem_sinal' => '1']);
        verify(array_keys($form->getErrors()))->equals(['sinal', 'sinal_data']);

        $form = $this->encomendar(['tem_sinal' => '1', 'sinal' => '50', 'sinal_data' => date('Y-m-d')]);
        verify($form->getFirstError('sinal'))->equals('O sinal não pode ser maior que o valor.');

        $semSinal = $this->encomendar(['sinal' => '10', 'sinal_data' => date('Y-m-d')]);
        verify((float) $semSinal->encomenda->sinal)->equals(0.0);
        verify($semSinal->encomenda->sinal_data)->null();
    }

    public function testSinalEntraNoCaixaNoDiaInformado()
    {
        $antes = $this->mes()['vendas'];
        $this->comSinal(date('Y-m-d', strtotime('+1 day')));
        verify($this->mes()['vendas'])->equals($antes);

        $this->comSinal(date('Y-m-d'));
        verify($this->mes()['vendas'])->equals($antes + 10);
    }

    public function testEntregaSemReceberCobraSoORestante()
    {
        $encomenda = $this->comSinal(date('Y-m-d'));
        verify($encomenda->entregar(false))->null();

        verify($this->mes()['vendas'])->equals(10.0);
        verify($this->mes()['aReceber'])->equals(30.0);
        verify($this->cliente('Rosa Teste')->getDivida())->equals(30.0);

        Venda::findOne(Encomenda::findOne($encomenda->id)->id_venda)->marcarRecebida();
        verify($this->mes()['vendas'])->equals(40.0);
        verify($this->mes()['aReceber'])->equals(0.0);
    }

    public function testReceberAntesDoDiaDoSinalTrazOSinalParaHoje()
    {
        $encomenda = $this->comSinal(date('Y-m-d', strtotime('+10 days')));
        verify($encomenda->entregar(true))->null();

        verify(Encomenda::findOne($encomenda->id)->sinal_data)->equals(date('Y-m-d'));
        verify($this->mes()['vendas'])->equals(40.0);
    }

    public function testDesfazerAVendaDevolveAEncomenda()
    {
        $encomenda = $this->comSinal(date('Y-m-d'));
        $encomenda->entregar(true);
        Venda::findOne(Encomenda::findOne($encomenda->id)->id_venda)->excluir();

        $encomenda = Encomenda::findOne($encomenda->id);
        verify((int) $encomenda->entregue)->equals(0);
        verify($encomenda->id_venda)->null();
        verify($this->mes()['vendas'])->equals(10.0);
    }

    public function testCorrigirVendaNaoFicaMenorQueOSinal()
    {
        $encomenda = $this->comSinal(date('Y-m-d'));
        $encomenda->entregar(true);
        $venda = Venda::findOne(Encomenda::findOne($encomenda->id)->id_venda);

        $form = $this->vender(['total' => '5'], $venda);
        verify($form->getFirstError('total'))->stringContainsString('sinal');
    }

    public function testNaoExcluiEncomendaEntregueComValorAReceber()
    {
        $encomenda = $this->comSinal(date('Y-m-d'));
        $encomenda->entregar(false);
        $encomenda = Encomenda::findOne($encomenda->id);

        verify($encomenda->motivoParaNaoExcluir())->stringContainsString('receber');
        $encomenda->venda->marcarRecebida();
        verify(Encomenda::findOne($encomenda->id)->motivoParaNaoExcluir())->null();
    }
}
