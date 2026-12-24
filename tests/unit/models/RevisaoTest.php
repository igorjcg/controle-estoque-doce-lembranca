<?php

namespace tests\unit\models;

use app\models\Caixa;
use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\FazerForm;
use app\models\Ingrediente;
use app\models\Receita;
use app\models\ReceitaForm;
use app\models\VenderForm;
use app\widgets\Alert;
use tests\unit\CasoDeEstoque;
use Yii;

class RevisaoTest extends CasoDeEstoque
{
    private function receita(string $gramas = '200', ?Receita $receita = null, string $preco = ''): Receita
    {
        $form = $this->salvarReceita([
            'Receita' => ['nome' => 'Receita revisada', 'rendimento' => '10', 'preco' => $preco],
            'Item' => [['nome' => 'Manteiga', 'quantidade' => $gramas, 'unidade_nova' => 'g']],
        ], $receita);
        verify($form->getErrors())->empty();

        return Receita::findOne($form->receita->id);
    }

    private function fazer(Receita $receita): FazerForm
    {
        $form = new FazerForm(['receita' => Receita::findOne($receita->id)]);
        verify($form->salvar())->notEmpty();

        return $form;
    }

    private function saldo(): float
    {
        return Ingrediente::find()->andWhere(['nome' => 'Manteiga'])->one()->getEstoqueAtual();
    }

    public function testCorrigirSemMudarAsVezesNaoBaixaDeNovoPelaReceitaDeHoje()
    {
        $receita = $this->receita();
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '50']);
        $feita = $this->fazer($receita)->producao;
        $this->receita('300', $receita);

        $form = FazerForm::deProducao($feita);
        $form->data = date('Y-m-d', strtotime('-1 day'));
        verify($form->salvar())->notEmpty();

        verify($this->saldo())->equals(800.0);
        verify((float) $form->producao->custo_total)->equals(10.0);
        verify($form->producao->data)->equals(date('Y-m-d', strtotime('-1 day')));
    }

    public function testCorrigirAsVezesAjustaOQueSaiuNaProporcao()
    {
        $receita = $this->receita();
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '50']);
        $feita = $this->fazer($receita)->producao;
        $this->receita('300', $receita);

        $form = FazerForm::deProducao($feita);
        $form->vezes = '2';
        verify($form->salvar())->notEmpty();

        verify($this->saldo())->equals(600.0);
        verify((float) $form->producao->rendimento)->equals(20.0);
    }

    public function testReceitaExcluidaComProntosAindaPodeSerVendida()
    {
        $receita = $this->receita();
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '50']);
        $this->fazer($receita);
        verify($receita->arquivar())->true();

        $form = new VenderForm();
        $form->load(['id_receita' => $receita->id, 'quantidade' => '2', 'total' => '20'], '');

        verify($form->salvar())->notEmpty();
    }

    public function testCustoDesconhecidoNaoViraLucro()
    {
        $receita = $this->receita();
        $contagem = new ContagemForm(['ingrediente' => Ingrediente::find()->andWhere(['nome' => 'Manteiga'])->one()]);
        $contagem->load(['quantidade' => '500'], '');
        verify($contagem->salvar())->notEmpty();
        $this->fazer($receita);
        $antes = Caixa::resumo(date('Y-m-01'));

        $form = new VenderForm();
        $form->load(['id_receita' => $receita->id, 'quantidade' => '2', 'total' => '20'], '');
        verify($form->salvar())->notEmpty();
        $depois = Caixa::resumo(date('Y-m-01'));

        verify($form->venda->custo)->null();
        verify($depois['lucro'])->equals($antes['lucro']);
        verify($depois['semCusto'])->equals($antes['semCusto'] + 1);
    }

    public function testPrecoPodeSerTrocadoNaReceita()
    {
        $receita = $this->receita('200', null, '6,50');
        verify((float) $receita->preco)->equals(6.5);
        verify((float) $this->receita('200', $receita, '7')->preco)->equals(7.0);
        verify($this->receita('200', $receita, '')->preco)->null();
    }

    public function testAvisoNaoExecutaHtmlDigitado()
    {
        Yii::$app->session->setFlash('success', '<img src=x onerror=alert(1)>');

        $html = Alert::widget();

        verify($html)->stringNotContainsString('<img');
        verify($html)->stringContainsString('&lt;img');
    }
}
