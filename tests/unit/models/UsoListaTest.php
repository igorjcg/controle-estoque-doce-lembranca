<?php

namespace tests\unit\models;

use app\models\BaixaForm;
use app\models\Ingrediente;
use app\models\Lancamento;
use app\models\MovimentacaoEstoque;
use app\models\Receita;
use app\models\ReceitaForm;
use app\models\TipoMovimentacao;
use tests\unit\CasoDeEstoque;

class UsoListaTest extends CasoDeEstoque
{
    private function sair(array $dados): BaixaForm
    {
        $form = new BaixaForm();
        $form->load($dados + ['nome' => 'Saquinho de teste', 'quantidade' => '10', 'unidade' => 'un'], '');
        $form->salvar();

        return $form;
    }

    private function saquinho(): Ingrediente
    {
        $compra = new \app\models\CompraForm();
        $compra->load(['nome' => 'Saquinho de teste', 'quantidade' => '50', 'unidade' => 'un', 'total' => '9'], '');
        $compra->salvar();

        return Ingrediente::find()->andWhere(['nome' => 'Saquinho de teste'])->one();
    }

    public function testUseiBaixaOEstoqueSemMexerNasCompras()
    {
        $saquinho = $this->saquinho();
        $form = $this->sair(['motivo' => (string) TipoMovimentacao::USEI]);

        verify($form->getErrors())->empty();
        verify($saquinho->getEstoqueAtual())->equals(40.0);
        verify($saquinho->getTotalCompras())->equals(9.0);
        verify(array_column(Lancamento::ultimos(), 'texto'))->arrayContains('Usou 10 un de Saquinho de teste');

        $correcao = BaixaForm::deMovimento(MovimentacaoEstoque::findOne($form->movimento->id));
        verify((int) $correcao->motivo)->equals(TipoMovimentacao::USEI);
        $correcao->motivo = (string) TipoMovimentacao::ESTRAGOU;
        verify($correcao->salvar())->notNull();
        verify((int) MovimentacaoEstoque::findOne($form->movimento->id)->id_tipo_movimentacao)->equals(TipoMovimentacao::ESTRAGOU);
    }

    public function testSaidaExigeMotivoValido()
    {
        $saquinho = $this->saquinho();

        verify($this->sair([])->getFirstError('motivo'))->equals('Escolha o que aconteceu: usou ou estragou.');
        verify($this->sair(['motivo' => (string) TipoMovimentacao::COMPRA])->getErrors())->arrayHasKey('motivo');
        verify($saquinho->getEstoqueAtual())->equals(50.0);
    }

    public function testNomeRepetidoERecusadoMasExcluidoLiberaONome()
    {
        $primeiro = $this->saquinho();
        $repetido = new Ingrediente(['nome' => '  saquinho de TESTE ', 'id_unidade_medida' => $primeiro->id_unidade_medida]);

        verify($repetido->validate())->false();
        verify($repetido->getFirstError('nome'))->equals('Já existe um ingrediente com esse nome.');
        verify($primeiro->validate())->true();

        $primeiro->arquivar();
        verify($repetido->validate())->true();
    }

    public function testReceitaUsaONomeDigitadoQuandoEscolheCadastrarNovo()
    {
        $form = ReceitaForm::de(new Receita());
        $form->carregar(['Receita' => ['nome' => 'Bolo'], 'Item' => [
            ['nome' => ReceitaForm::NOVO, 'nome_novo' => 'Fita de teste', 'quantidade' => '2', 'unidade_nova' => 'un'],
            ['nome' => '', 'nome_novo' => '', 'quantidade' => ''],
        ]]);

        verify($form->itens)->arrayCount(1);
        verify($form->itens[0]['nome'])->equals('Fita de teste');
    }
}
