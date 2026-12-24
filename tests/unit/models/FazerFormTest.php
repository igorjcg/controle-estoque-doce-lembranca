<?php

namespace tests\unit\models;

use app\models\CompraForm;
use app\models\FazerForm;
use app\models\Ingrediente;
use app\models\MovimentacaoEstoque;
use app\models\Producao;
use app\models\Receita;
use app\models\ReceitaForm;
use tests\unit\CasoDeEstoque;

class FazerFormTest extends CasoDeEstoque
{
    private function receita(?string $rendimento = '16'): Receita
    {
        $form = $this->salvarReceita([
            'Receita' => ['nome' => 'Brownie de teste', 'rendimento' => (string) $rendimento],
            'Item' => [
                ['nome' => 'Manteiga', 'quantidade' => '200', 'unidade_nova' => 'g'],
                ['nome' => 'Ovo', 'quantidade' => '5', 'unidade_nova' => 'un'],
            ],
        ]);
        verify($form->getErrors())->empty();

        return Receita::findOne($form->receita->id);
    }

    private function estocar(): void
    {
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '1', 'unidade' => 'kg', 'total' => '50']);
        $this->comprar(['nome' => 'Ovo', 'quantidade' => '30', 'unidade' => 'un', 'total' => '30']);
    }

    private function saldo(string $nome): float
    {
        return Ingrediente::find()->andWhere(['nome' => $nome])->one()->getEstoqueAtual();
    }

    private function fazer(Receita $receita, array $dados): FazerForm
    {
        $form = new FazerForm(['receita' => Receita::findOne($receita->id)]);
        $form->load($dados, '');
        $form->salvar();

        return $form;
    }

    private function producoes(Receita $receita): int
    {
        return (int) Producao::find()->andWhere(['id_receita' => $receita->id])->count();
    }

    public function testMeiaReceitaBaixaMetadeComOvoInteiro()
    {
        $receita = $this->receita();
        $this->estocar();

        $form = $this->fazer($receita, ['vezes' => '0,5']);

        verify($form->getErrors())->empty();
        verify($this->saldo('Manteiga'))->equals(900.0);
        verify($this->saldo('Ovo'))->equals(27.0);
        $producao = Producao::findOne($form->producao->id);
        verify((float) $producao->quantidade)->equals(0.5);
        verify((float) $producao->rendimento)->equals(8.0);
        verify($producao->data)->equals(date('Y-m-d'));
        verify((float) $producao->custo_total)->equals(8.0);
    }

    public function testQuantasSairamPodeSerDiferenteDoPrevisto()
    {
        $receita = $this->receita();
        $this->estocar();

        $form = $this->fazer($receita, ['vezes' => '2', 'sairam' => '30']);

        verify((float) $form->producao->rendimento)->equals(30.0);
        verify((float) Receita::findOne($receita->id)->rendimento)->equals(16.0);
    }

    public function testSemIngredienteRecusaEDizQuantoFalta()
    {
        $receita = $this->receita();
        $this->comprar(['nome' => 'Manteiga', 'quantidade' => '100', 'unidade' => 'g', 'total' => '5']);
        $this->comprar(['nome' => 'Ovo', 'quantidade' => '4', 'unidade' => 'un', 'total' => '4']);

        $form = $this->fazer($receita, ['vezes' => '1']);

        verify($form->getFirstError('vezes'))->equals('Falta ingrediente: 100 g de Manteiga e 1 un de Ovo. Lance a compra ou conte o que tem.');
        verify($this->producoes($receita))->equals(0);
        verify($this->saldo('Manteiga'))->equals(100.0);
        verify($this->saldo('Ovo'))->equals(4.0);
    }

    public function testReceitaSemRendimentoPerguntaEGuarda()
    {
        $receita = $this->receita(null);
        $this->estocar();

        $semDizer = $this->fazer($receita, ['vezes' => '1']);
        verify($semDizer->getFirstError('sairam'))->equals('Diga quantas saíram.');
        verify($this->producoes($receita))->equals(0);

        $this->fazer($receita, ['vezes' => '2', 'sairam' => '24']);
        verify((float) Receita::findOne($receita->id)->rendimento)->equals(12.0);
    }

    public function testEntradasInvalidasNaoGravam()
    {
        $receita = $this->receita();
        $this->estocar();

        foreach (['', '0', '-1', 'abc', '200'] as $vezes) {
            verify($this->fazer($receita, ['vezes' => $vezes])->getErrors())->notEmpty();
        }
        foreach (['0', '-3', 'abc'] as $sairam) {
            verify($this->fazer($receita, ['vezes' => '1', 'sairam' => $sairam])->getErrors())->notEmpty();
        }
        verify($this->fazer($receita, ['vezes' => '1', 'data' => date('Y-m-d', strtotime('+1 day'))])->getErrors())->notEmpty();
        verify($this->producoes($receita))->equals(0);
    }

    public function testDesfazerDevolveOsIngredientes()
    {
        $receita = $this->receita();
        $this->estocar();
        $form = $this->fazer($receita, ['vezes' => '1']);

        verify(Producao::findOne($form->producao->id)->excluirComMovimentacoes())->true();

        verify($this->saldo('Manteiga'))->equals(1000.0);
        verify($this->saldo('Ovo'))->equals(30.0);
        verify((int) MovimentacaoEstoque::find()->andWhere(['id_producao' => $form->producao->id])->count())->equals(0);
    }
}
