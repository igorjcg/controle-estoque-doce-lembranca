<?php

namespace tests\unit\models;

use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\Ingrediente;
use tests\unit\CasoDeEstoque;

class UsoExageroTest extends CasoDeEstoque
{
    private function comprarAcucar(array $dados): CompraForm
    {
        $form = new CompraForm();
        $form->load($dados + ['nome' => 'Açúcar de teste', 'unidade' => 'kg', 'total' => '5'], '');
        $form->salvar();

        return $form;
    }

    private function estoque(): float
    {
        return (float) Ingrediente::find()->andWhere(['nome' => 'Açúcar de teste'])->one()?->getEstoqueAtual();
    }

    private function contar(array $dados): ContagemForm
    {
        $form = new ContagemForm(['ingrediente' => Ingrediente::find()->andWhere(['nome' => 'Açúcar de teste'])->one()]);
        $form->load($dados, '');
        $form->salvar();

        return $form;
    }

    public function testCompraMuitoAcimaDoNormalPedeConfirmacao()
    {
        verify($this->comprarAcucar(['quantidade' => '1'])->getErrors())->empty();
        verify($this->comprarAcucar(['quantidade' => '10'])->getErrors())->empty();

        $form = $this->comprarAcucar(['quantidade' => '1000']);
        verify($form->getFirstError('quantidade'))->stringContainsString('1.000 kg');
        verify($form->exagero)->equals(1000000.0);
        verify($this->estoque())->equals(11000.0);

        // A confirmação vale só para aquela quantidade.
        verify($this->comprarAcucar(['quantidade' => '2000', 'confirmado' => (string) $form->exagero])->getErrors())->notEmpty();
        verify($this->comprarAcucar(['quantidade' => '1000', 'confirmado' => (string) $form->exagero])->getErrors())->empty();
        verify($this->estoque())->equals(1011000.0);
    }

    public function testPrimeiraCompraSoPerguntaSeForEnorme()
    {
        verify($this->comprarAcucar(['quantidade' => '50'])->getErrors())->empty();
        verify($this->comprarAcucar(['nome' => 'Ovo de teste', 'unidade' => 'un', 'quantidade' => '1001'])->exagero)->equals(1001.0);
    }

    public function testContagemMuitoAcimaDoNormalPedeConfirmacao()
    {
        $this->comprarAcucar(['quantidade' => '1']);

        $form = $this->contar(['quantidade' => '1000', 'unidade' => 'kg']);
        verify($form->getFirstError('quantidade'))->stringContainsString('1.000 kg');
        verify($this->estoque())->equals(1000.0);

        verify($this->contar(['quantidade' => '1000', 'unidade' => 'kg', 'confirmado' => (string) $form->exagero])->getErrors())->empty();
        verify($this->estoque())->equals(1000000.0);
    }
}
