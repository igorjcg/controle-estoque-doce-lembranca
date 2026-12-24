<?php

namespace tests\unit\models;

use app\models\Ingrediente;
use app\models\Receita;
use app\models\ReceitaForm;
use tests\unit\CasoDeEstoque;

class ReceitaFormTest extends CasoDeEstoque
{
    private function linhas(ReceitaForm $form): array
    {
        $saida = [];
        foreach (Receita::findOne($form->receita->id)->receitaIngredientes as $l) {
            $saida[$l->ingrediente->nome] = [$l->quantidade === null ? null : (float) $l->quantidade, $l->anotacao];
        }

        return $saida;
    }

    public function testSalvaSoComNomeEIngredientesSemRendimento()
    {
        $this->ingrediente('Manteiga');
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Brownie', 'rendimento' => ''], 'Item' => [
            ['nome' => 'manteiga', 'quantidade' => '224'],
        ]]);

        verify($form->getErrors() + $form->receita->getErrors())->empty();
        verify($form->receita->rendimento)->null();
        verify($this->linhas($form))->equals(['Manteiga' => [224.0, null]]);
    }

    public function testCriaIngredienteNovoNaPropriaLinha()
    {
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Brownie'], 'Item' => [
            ['nome' => 'Cacau em pó', 'quantidade' => '100', 'unidade_nova' => 'g'],
        ]]);

        $cacau = Ingrediente::find()->andWhere(['nome' => 'Cacau em pó'])->one();
        verify($cacau)->notNull();
        verify($cacau->unidadeMedida->sigla)->equals('g');
        verify($this->linhas($form))->equals(['Cacau em pó' => [100.0, null]]);
    }

    public function testMilPontoZeroZeroZeroEhMil()
    {
        $this->ingrediente('Farinha');
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Pão'], 'Item' => [['nome' => 'Farinha', 'quantidade' => '1.000']]]);

        verify($this->linhas($form)['Farinha'][0])->equals(1000.0);
    }

    public function testColherEXicaraViramGramasEGuardamAMedidaDoIngrediente()
    {
        $this->ingrediente('Açúcar');
        $this->ingrediente('Farinha');
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Petit'], 'Item' => [
            ['nome' => 'Açúcar', 'quantidade' => '1', 'medida' => 'colher', 'gramas_colher' => '12'],
            ['nome' => 'Farinha', 'quantidade' => '3/4', 'medida' => 'xicara', 'gramas_colher' => '10'],
        ]]);

        verify($this->linhas($form))->equals(['Açúcar' => [12.0, '1 colher'], 'Farinha' => [120.0, '3/4 xícara']]);
        verify((float) Ingrediente::find()->andWhere(['nome' => 'Açúcar'])->one()->gramas_colher)->equals(12.0);
    }

    public function testAGostoNaoTemQuantidadeNemCusto()
    {
        $this->ingrediente('Sal', 'g', ['custo_medio' => 5]);
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Petit'], 'Item' => [
            ['nome' => 'Sal', 'quantidade' => '', 'medida' => 'gosto', 'anotacao' => '1 pitada'],
        ]]);

        verify($this->linhas($form))->equals(['Sal' => [null, '1 pitada']]);
        $receita = Receita::findOne($form->receita->id);
        verify($receita->getConsumoPorIngrediente())->empty();
        verify($receita->getCustoDetalhado())->equals(['total' => 0.0, 'faltam' => []]);
    }

    public function testIngredienteSemPrecoDeixaOCustoIncompleto()
    {
        $this->ingrediente('Manteiga', 'g', ['custo_medio' => 0.05]);
        $this->ingrediente('Cacau');
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Brownie', 'rendimento' => '16'], 'Item' => [
            ['nome' => 'Manteiga', 'quantidade' => '200'],
            ['nome' => 'Cacau', 'quantidade' => '100'],
        ]]);

        $receita = Receita::findOne($form->receita->id);
        verify($receita->getCustoDetalhado())->equals(['total' => 10.0, 'faltam' => ['Cacau']]);
        verify((float) $receita->rendimento)->equals(16.0);
    }

    public function testExigeAoMenosUmIngredienteEQuantidade()
    {
        $this->ingrediente('Ovo', 'un');
        $vazia = $this->salvarReceita(['Receita' => ['nome' => 'X'], 'Item' => [['nome' => '', 'quantidade' => '']]]);
        verify($vazia->getFirstError('itens'))->equals('Adicione pelo menos um ingrediente.');

        $sem = $this->salvarReceita(['Receita' => ['nome' => 'X'], 'Item' => [['nome' => 'Ovo', 'quantidade' => '']]]);
        verify($sem->getFirstError('itens'))->equals('Informe a quantidade de Ovo, ou escolha "a gosto" na medida.');
        verify(Receita::find()->andWhere(['nome' => 'X'])->count())->equals(0);
    }

    public function testEditarMantemLinhasEAnotacao()
    {
        $this->ingrediente('Ovo', 'un');
        $form = $this->salvarReceita(['Receita' => ['nome' => 'Petit'], 'Item' => [
            ['nome' => 'Ovo', 'quantidade' => '5', 'anotacao' => '3 inteiros + 2 gemas'],
        ]]);

        $edicao = ReceitaForm::de(Receita::findOne($form->receita->id));
        verify($edicao->itens[0]['nome'])->equals('Ovo');
        verify($edicao->itens[0]['quantidade'])->equals('5');
        verify($edicao->itens[0]['anotacao'])->equals('3 inteiros + 2 gemas');
    }
}
