<?php

namespace tests\unit\models;

use app\models\Caixa;
use app\models\CompraForm;
use app\models\FazerForm;
use app\models\Producao;
use app\models\Receita;
use app\models\ReceitaForm;
use app\models\Venda;
use app\models\VenderForm;
use tests\unit\CasoDeEstoque;

class VenderFormTest extends CasoDeEstoque
{
    private Receita $receita;
    private Producao $producao;

    /** 16 prontos; manteiga a R$ 50/kg dá R$ 0,625 por unidade. */
    private function preparar(): void
    {
        $form = $this->salvarReceita([
            'Receita' => ['nome' => 'Brownie de teste', 'rendimento' => '16'],
            'Item' => [['nome' => 'Manteiga', 'quantidade' => '200', 'unidade_nova' => 'g']],
        ]);
        verify($form->getErrors())->empty();
        $this->receita = $form->receita;

        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '50']);

        $fiz = new FazerForm(['receita' => Receita::findOne($this->receita->id)]);
        verify($fiz->salvar())->notEmpty();
        $this->producao = $fiz->producao;
    }

    private function vender(array $dados, array $config = []): VenderForm
    {
        $form = new VenderForm($config);
        $form->load($dados + ['id_receita' => $this->receita->id], '');
        $form->salvar();

        return $form;
    }

    private function prontos(): float
    {
        return Receita::findOne($this->receita->id)->getProntos();
    }

    public function testVendaBaixaOsProntosELembraOPreco()
    {
        $this->preparar();

        $primeira = $this->vender(['quantidade' => '3', 'total' => '18,00']);
        verify($primeira->getErrors())->empty();
        $venda = Venda::findOne($primeira->venda->id);
        verify((float) $venda->valor)->equals(18.0);
        verify((float) $venda->custo)->equals(1.88);
        verify((float) $venda->lucro)->equals(16.12);
        verify($venda->data)->equals(date('Y-m-d'));
        verify((float) Receita::findOne($this->receita->id)->preco)->equals(6.0);

        $segunda = $this->vender(['quantidade' => '2']);
        verify((float) $segunda->venda->valor)->equals(12.0);
        verify($this->prontos())->equals(11.0);
    }

    public function testPrimeiraVendaPerguntaOValor()
    {
        $this->preparar();

        $form = $this->vender(['quantidade' => '3']);

        verify($form->getFirstError('total'))->equals('Diga quanto recebeu.');
        verify($this->prontos())->equals(16.0);
    }

    public function testNaoVendeMaisDoQueEstaPronto()
    {
        $this->preparar();

        $form = $this->vender(['quantidade' => '17', 'total' => '100']);

        verify($form->getFirstError('quantidade'))->equals('Só há 16 prontos de Brownie de teste. Registre antes o que fez.');
        verify($this->prontos())->equals(16.0);
    }

    public function testEntradasInvalidasNaoGravam()
    {
        $this->preparar();

        foreach (['', '0', '-1', 'abc', '1,5'] as $quantidade) {
            verify($this->vender(['quantidade' => $quantidade, 'total' => '10'])->getErrors())->notEmpty();
        }
        foreach (['0', '-5', 'abc'] as $total) {
            verify($this->vender(['quantidade' => '1', 'total' => $total])->getErrors())->notEmpty();
        }
        verify($this->vender(['quantidade' => '1', 'total' => '5', 'data' => date('Y-m-d', strtotime('+1 day'))])->getErrors())->notEmpty();
        verify($this->prontos())->equals(16.0);
    }

    public function testNaoVendeuViraPrejuizo()
    {
        $this->preparar();

        $form = $this->vender(['quantidade' => '4'], ['perda' => true]);

        verify($form->getErrors())->empty();
        verify((float) $form->venda->valor)->equals(0.0);
        verify((float) $form->venda->lucro)->equals(-2.5);
        verify($this->prontos())->equals(12.0);
    }

    public function testAReceberSoEntraNoCaixaDepoisDeRecebido()
    {
        $this->preparar();

        $form = $this->vender(['quantidade' => '2', 'total' => '12', 'recebido' => '0', 'cliente' => 'Dona Rosa']);
        verify($this->mes()['vendas'])->equals(0.0);
        verify($this->mes()['aReceber'])->equals(12.0);

        Venda::findOne($form->venda->id)->marcarRecebida();
        verify($this->mes()['vendas'])->equals(12.0);
        verify($this->mes()['aReceber'])->equals(0.0);
    }

    public function testCaixaContaACompraPelaDataEscolhida()
    {
        $this->preparar();
        $antes = $this->mes()['compras'];

        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '30', 'data' => date('Y-m-d', strtotime('first day of last month'))]);

        verify($this->mes()['compras'])->equals($antes);
    }

    public function testDesfazerProducaoJaVendidaERecusadoAteDesfazerAVenda()
    {
        $this->preparar();
        $form = $this->vender(['quantidade' => '1', 'total' => '6']);

        $producao = Producao::findOne($this->producao->id);
        verify($producao->excluirComMovimentacoes())->false();
        verify($producao->erro)->stringContainsString('já foi vendida');
        verify($this->prontos())->equals(15.0);

        Venda::findOne($form->venda->id)->excluir();
        verify($this->prontos())->equals(16.0);
        verify(Producao::findOne($this->producao->id)->excluirComMovimentacoes())->true();
        verify($this->prontos())->equals(0.0);
    }

    public function testCorrigirVendaContaOQueElaMesmaTinha()
    {
        $this->preparar();
        $primeira = $this->vender(['quantidade' => '3', 'total' => '18']);

        $demais = VenderForm::deVenda(Venda::findOne($primeira->venda->id));
        $demais->load(['quantidade' => '17', 'total' => '100'], '');
        verify($demais->salvar())->null();

        $correcao = VenderForm::deVenda(Venda::findOne($primeira->venda->id));
        verify($correcao->total)->equals('18,00');
        $correcao->load(['quantidade' => '16', 'total' => '96'], '');
        verify($correcao->salvar())->notEmpty();

        verify($this->prontos())->equals(0.0);
        verify((float) Venda::findOne($primeira->venda->id)->custo)->equals(10.0);
        verify((int) Venda::find()->andWhere(['id_receita' => $this->receita->id])->count())->equals(1);
    }

    public function testCorrigirProducaoRefazABaixa()
    {
        $this->preparar();

        $correcao = FazerForm::deProducao(Producao::findOne($this->producao->id));
        verify($correcao->vezes)->equals('1');
        verify($correcao->sairam)->equals('16');
        $correcao->load(['vezes' => '0,5', 'sairam' => '8'], '');
        verify($correcao->salvar())->notEmpty();

        verify(\app\models\Ingrediente::find()->andWhere(['nome' => 'Manteiga'])->one()->getEstoqueAtual())->equals(900.0);
        verify($this->prontos())->equals(8.0);
        verify((int) Producao::find()->andWhere(['id_receita' => $this->receita->id])->count())->equals(1);
    }

    public function testCorrigirProducaoNaoDeixaFaltarOQueJaFoiVendido()
    {
        $this->preparar();
        $this->vender(['quantidade' => '10', 'total' => '60']);

        $correcao = FazerForm::deProducao(Producao::findOne($this->producao->id));
        $correcao->load(['vezes' => '0,5', 'sairam' => '8'], '');

        verify($correcao->salvar())->null();
        verify($correcao->getFirstError('sairam'))->stringContainsString('já foi vendida');
        verify($this->prontos())->equals(6.0);
        verify(\app\models\Ingrediente::find()->andWhere(['nome' => 'Manteiga'])->one()->getEstoqueAtual())->equals(800.0);
    }

    public function testUltimosLancamentosJuntamTudo()
    {
        $this->preparar();
        $this->vender(['quantidade' => '2', 'total' => '12']);
        $this->vender(['quantidade' => '1'], ['perda' => true]);

        $textos = array_column(\app\models\Lancamento::ultimos(), 'texto');

        verify($textos)->arrayContains('Comprou 1 kg de Manteiga por R$ 50,00');
        verify($textos)->arrayContains('Fez Brownie de teste: saíram 16');
        verify($textos)->arrayContains('Vendeu 2 de Brownie de teste por R$ 12,00');
        verify($textos)->arrayContains('Não vendeu 1 de Brownie de teste');
        // A baixa da receita já está dentro do "Fez".
        verify(count($textos))->equals(4);
    }
}
