<?php

namespace tests\unit\models;

use app\models\BaixaForm;
use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\Ingrediente;
use app\models\MovimentacaoEstoque;
use tests\unit\CasoDeEstoque;

class EstoqueTest extends CasoDeEstoque
{
    public function testCompraPedeQuantidadeETotalPago()
    {
        $this->ingrediente('Farinha');
        $form = $this->comprar(['nome' => 'farinha', 'quantidade' => '1.000', 'unidade' => 'g', 'total' => '5,00']);

        verify($form->getErrors())->empty();
        $farinha = $this->ache('Farinha');
        verify($farinha->getEstoqueAtual())->equals(1000.0);
        verify((float) $farinha->custo_medio)->equals(0.005);
        verify($form->movimento->data)->equals(date('Y-m-d'));
        verify((int) $form->movimento->id_tipo_movimentacao)->equals(\app\models\TipoMovimentacao::COMPRA);
    }

    public function testEmQuilosOPontoEhDecimal()
    {
        $this->ingrediente('Açúcar');
        $this->comprar(['nome' => 'Açúcar', 'quantidade' => '1.250', 'unidade' => 'kg', 'total' => '5']);

        verify($this->ache('Açúcar')->getEstoqueAtual())->equals(1250.0);
    }

    public function testPacotesSaoGuardadosESomados()
    {
        $this->ingrediente('Cacau');
        $form = $this->comprar(['nome' => 'Cacau', 'quantidade' => '', 'pacotes' => '3', 'cada' => '200', 'unidade' => 'g', 'total' => '30']);

        verify($this->ache('Cacau')->getEstoqueAtual())->equals(600.0);
        verify((int) $form->movimento->embalagens)->equals(3);
        verify((float) $form->movimento->tamanho_embalagem)->equals(200.0);
    }

    public function testIngredienteNovoNasceComAMedidaDaCompra()
    {
        $this->comprar(['nome' => 'Leite', 'quantidade' => '2', 'unidade' => 'L', 'total' => '10']);

        $leite = $this->ache('Leite');
        verify($leite->unidadeMedida->sigla)->equals('ml');
        verify($leite->getEstoqueAtual())->equals(2000.0);
    }

    public function testSemTotalPedeQuantoPagouMenosQuandoJaTinha()
    {
        $this->ingrediente('Sal');
        $comprado = $this->comprar(['nome' => 'Sal', 'quantidade' => '500', 'unidade' => 'g', 'total' => '']);
        verify($comprado->getFirstError('total'))->equals('Diga quanto pagou ao todo.');

        $tinha = $this->comprar(['nome' => 'Sal', 'quantidade' => '500', 'unidade' => 'g', 'total' => '', 'ja_tinha' => '1']);
        verify($tinha->getErrors())->empty();
        verify($tinha->movimento->valor_total)->null();
    }

    private function estragar(string $nome, string $quantidade, string $unidade): BaixaForm
    {
        $form = new BaixaForm();
        $form->load(['nome' => $nome, 'quantidade' => $quantidade, 'unidade' => $unidade, 'motivo' => '5'], '');
        $form->salvar();

        return $form;
    }

    public function testNaoEstragaMaisDoQueTem()
    {
        $this->ingrediente('Manteiga');
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '10']);

        $form = $this->estragar('Manteiga', '3', 'kg');

        verify($form->getFirstError('quantidade'))->equals('Só há 1 kg de Manteiga. Confira a quantidade ou conte o que tem.');
        verify($this->ache('Manteiga')->getEstoqueAtual())->equals(1000.0);
    }

    public function testAoCorrigirABaixaOSaldoDisponivelIncluiElaMesma()
    {
        $this->ingrediente('Manteiga');
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '2', 'unidade' => 'kg', 'total' => '20']);
        $baixa = $this->estragar('Manteiga', '500', 'g');

        $correcao = BaixaForm::deMovimento(MovimentacaoEstoque::findOne($baixa->movimento->id));
        $correcao->load(['quantidade' => '5', 'unidade' => 'kg'], '');
        $correcao->salvar();

        verify($correcao->getFirstError('quantidade'))->stringContainsString('Só há 2 kg');
    }

    public function testEntradaInvalidaNaoGravaNada()
    {
        $this->ingrediente('Sal');
        foreach (['', '0', '-5', 'abc'] as $quantidade) {
            verify($this->comprar(['nome' => 'Sal', 'quantidade' => $quantidade, 'unidade' => 'g', 'total' => '5'])->getErrors())->notEmpty();
            verify($this->estragar('Sal', $quantidade, 'g')->getErrors())->notEmpty();
        }
        verify($this->ache('Sal')->getTotalLancamentos())->equals(0);
    }

    public function testNaoCorrigeNemDesfazCompraJaUsada()
    {
        $this->ingrediente('Ovo', 'un');
        $compra = $this->comprar(['nome' => 'Ovo', 'quantidade' => '30', 'unidade' => 'un', 'total' => '30']);
        $this->estragar('Ovo', '25', 'un');

        $correcao = CompraForm::deMovimento(MovimentacaoEstoque::findOne($compra->movimento->id));
        verify($correcao->quantidade)->equals('30');
        verify($correcao->total)->equals('30,00');
        $this->comprar(['quantidade' => '12'], $correcao);
        verify($correcao->getFirstError('quantidade'))->stringContainsString('já foi usada');

        try {
            MovimentacaoEstoque::findOne($compra->movimento->id)->desfazer();
            $this->fail('Desfez uma compra já usada.');
        } catch (\RuntimeException $e) {
            verify($e->getMessage())->stringContainsString('já foi usada');
        }
        verify($this->ache('Ovo')->getEstoqueAtual())->equals(5.0);
        verify((int) MovimentacaoEstoque::find()->andWhere(['id' => $compra->movimento->id])->count())->equals(1);
    }

    public function testCorrigirCompraPorUmaQuantidadeQueAindaCobreOUso()
    {
        $this->ingrediente('Ovo', 'un');
        $compra = $this->comprar(['nome' => 'Ovo', 'quantidade' => '30', 'unidade' => 'un', 'total' => '30']);
        $this->estragar('Ovo', '25', 'un');

        $correcao = CompraForm::deMovimento(MovimentacaoEstoque::findOne($compra->movimento->id));
        $this->comprar(['quantidade' => '26'], $correcao);

        verify($correcao->getErrors())->empty();
        verify($this->ache('Ovo')->getEstoqueAtual())->equals(1.0);
    }

    public function testCompraComEstoqueZeradoReiniciaOCusto()
    {
        $this->ingrediente('Manteiga');
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '10']);
        $this->estragar('Manteiga', '1', 'kg');
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '5', 'unidade' => 'kg', 'total' => '60']);

        verify((float) $this->ache('Manteiga')->custo_medio)->equals(0.012);
    }

    public function testContagemAjustaParaMaisEParaMenosSemMexerNoCusto()
    {
        $this->ingrediente('Farinha');
        $this->comprar(['nome' => 'Farinha', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '5']);
        $contar = function (string $quantidade): ?string {
            $form = new ContagemForm(['ingrediente' => $this->ache('Farinha')]);
            $form->load(['quantidade' => $quantidade, 'unidade' => 'g'], '');

            return $form->salvar();
        };

        $contar('1.500');
        verify($this->ache('Farinha')->getEstoqueAtual())->equals(1500.0);
        $contar('0');
        verify($this->ache('Farinha')->getEstoqueAtual())->equals(0.0);
        verify((float) $this->ache('Farinha')->custo_medio)->equals(0.005);
        verify($contar('0'))->stringContainsString('já estava certo');
    }

    public function testNaoTrocaAMedidaDeIngredienteJaLancado()
    {
        $farinha = $this->ingrediente('Farinha');
        $this->comprar(['nome' => 'Farinha', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '5']);

        $farinha = $this->ache('Farinha');
        $farinha->id_unidade_medida = $this->unidades['un'];
        verify($farinha->validate())->false();
        verify($farinha->getFirstError('id_unidade_medida'))->stringContainsString('não dá para trocar');
    }

    public function testListaDoEstoqueMostraASituacao()
    {
        $baixo = $this->ingrediente('Item baixo', 'g', ['estoque_minimo_alerta' => 10]);
        $semMinimo = $this->ingrediente('Item sem minimo');

        verify($baixo->seloEstoque)->stringContainsString('Estoque baixo');
        verify($semMinimo->seloEstoque)->stringContainsString('OK');
    }
}
