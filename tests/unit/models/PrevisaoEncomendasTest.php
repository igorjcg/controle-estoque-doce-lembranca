<?php

namespace tests\unit\models;

use app\models\EncomendaForm;
use app\models\Cliente;
use app\models\Encomenda;
use app\models\Ingrediente;
use app\models\MovimentacaoEstoque;
use app\models\PrevisaoEncomendas;
use app\models\Producao;
use app\models\Receita;
use app\models\ReceitaIngrediente;
use app\models\TipoMovimentacao;
use tests\unit\CasoDeEstoque;

class PrevisaoEncomendasTest extends CasoDeEstoque
{
    private function estoque(Ingrediente $i, float $quantidade): void
    {
        (new MovimentacaoEstoque(['id_ingrediente' => $i->id, 'id_tipo_movimentacao' => TipoMovimentacao::JA_TINHA, 'quantidade' => $quantidade, 'data' => date('Y-m-d')]))->save(false);
    }

    /** Receita que rende $rende e gasta 100 g de chocolate. */
    private function receita(Ingrediente $chocolate, ?float $rende = 12): Receita
    {
        $receita = new Receita(['nome' => 'Brownie de teste', 'rendimento' => $rende]);
        $receita->save(false);
        (new ReceitaIngrediente(['id_receita' => $receita->id, 'id_ingrediente' => $chocolate->id, 'id_unidade_medida' => $chocolate->id_unidade_medida, 'quantidade' => 100]))->save(false);

        return $receita;
    }

    private function encomendar(Receita $receita, int $quantas, string $quando = '+5 days', int $entregue = 0): Encomenda
    {
        $e = new Encomenda();
        $e->setAttributes(['id_receita' => $receita->id, 'quantidade' => $quantas, 'data_entrega' => date('Y-m-d', strtotime($quando)), 'valor' => 10, 'sinal' => 0, 'entregue' => $entregue], false);
        $e->save(false);

        return $e;
    }

    private function falta(array $previsao, Encomenda $e, Ingrediente $i): float
    {
        return (float) ($previsao['encomendas'][$e->id]['falta'][$i->id]['quantidade'] ?? 0);
    }

    public function testEstoqueSuficienteEFaltaParcialEmReceitasInteiras()
    {
        $chocolate = $this->ingrediente('Chocolate de teste');
        $this->estoque($chocolate, 100);
        $receita = $this->receita($chocolate);

        $pequena = $this->encomendar($receita, 12);
        $previsao = PrevisaoEncomendas::calcular();
        verify($previsao['encomendas'][$pequena->id]['estado'])->equals(PrevisaoEncomendas::TEM);
        verify($previsao['comprar'])->empty();

        $pequena->quantidade = 30;
        $pequena->save(false);
        $previsao = PrevisaoEncomendas::calcular();
        verify($previsao['encomendas'][$pequena->id]['estado'])->equals(PrevisaoEncomendas::FALTA);
        verify($this->falta($previsao, $pequena, $chocolate))->equals(200.0);
        verify(PrevisaoEncomendas::frase($previsao['comprar']))->equals('200 g de Chocolate de teste');
    }

    public function testAPrimeiraAEntregarUsaOEstoqueEASobraServeASeguinte()
    {
        $chocolate = $this->ingrediente('Chocolate de teste');
        $this->estoque($chocolate, 100);
        $receita = $this->receita($chocolate);
        $depois = $this->encomendar($receita, 8, '+9 days');
        $antes = $this->encomendar($receita, 12, '+2 days');
        $sobra = $this->encomendar($receita, 6, '+10 days');

        $previsao = PrevisaoEncomendas::calcular();

        verify($previsao['encomendas'][$antes->id]['estado'])->equals(PrevisaoEncomendas::TEM);
        verify($this->falta($previsao, $depois, $chocolate))->equals(100.0);
        // Da receita da "depois" sobram 4; a última precisa de mais 2, que são outra receita.
        verify($this->falta($previsao, $sobra, $chocolate))->equals(100.0);
        verify((float) $previsao['comprar'][$chocolate->id]['quantidade'])->equals(200.0);
    }

    public function testDescontaOProntoIgnoraEntregueEAvisaSemRendimento()
    {
        $chocolate = $this->ingrediente('Chocolate de teste');
        $receita = $this->receita($chocolate);
        (new Producao(['id_receita' => $receita->id, 'quantidade' => 1, 'rendimento' => 12, 'data' => date('Y-m-d'), 'custo_total' => 0]))->save(false);
        $pronta = $this->encomendar($receita, 10);
        $entregue = $this->encomendar($receita, 100, '+1 day', 1);
        $semRendimento = $this->encomendar($this->receita($chocolate, null), 1);

        $previsao = PrevisaoEncomendas::calcular();

        verify($previsao['encomendas'][$pronta->id]['estado'])->equals(PrevisaoEncomendas::PRONTO);
        verify($previsao['encomendas'])->arrayHasNotKey($entregue->id);
        verify($previsao['encomendas'][$semRendimento->id]['estado'])->equals(PrevisaoEncomendas::SEM_RENDIMENTO);
    }

    public function testSobraDeReceitaNaoFeitaNaoContaComoPronta()
    {
        $chocolate = $this->ingrediente('Chocolate de teste');
        $receita = $this->receita($chocolate);
        $primeira = $this->encomendar($receita, 1, '+1 day');
        $segunda = $this->encomendar($receita, 1, '+2 days');

        $previsao = PrevisaoEncomendas::calcular();
        verify($previsao['encomendas'][$segunda->id]['estado'])->equals(PrevisaoEncomendas::FALTA);
        verify($this->falta($previsao, $segunda, $chocolate))->equals($this->falta($previsao, $primeira, $chocolate));
        verify((float) $previsao['comprar'][$chocolate->id]['quantidade'])->equals(100.0);

        $this->estoque($chocolate, 100);
        $previsao = PrevisaoEncomendas::calcular();
        verify($previsao['encomendas'][$segunda->id]['estado'])->equals(PrevisaoEncomendas::TEM);
    }

    public function testSalvarAEncomendaDizOQueFalta()
    {
        $chocolate = $this->ingrediente('Chocolate de teste');
        $receita = $this->receita($chocolate);
        $cliente = new Cliente(['nome' => 'Cliente da previsão']);
        $cliente->save(false);
        $form = EncomendaForm::de(new Encomenda());
        $form->setAttributes(['id_cliente' => $cliente->id, 'id_receita' => $receita->id, 'quantidade' => '12', 'data_entrega' => date('Y-m-d'), 'valor' => '30'], false);

        verify($form->salvar())->equals('Encomenda anotada. Para fazer, falta comprar: 100 g de Chocolate de teste.');
    }

    public function testChegandoTrazAsAtrasadasEAsDeAteCincoDiasEmOrdem()
    {
        $receita = $this->receita($this->ingrediente('Chocolate de teste'));
        $quinto = $this->encomendar($receita, 1, '+5 days');
        $sexto = $this->encomendar($receita, 1, '+6 days');
        $hoje = $this->encomendar($receita, 1, 'today');
        $atrasada = $this->encomendar($receita, 1, '-2 days');
        $entregue = $this->encomendar($receita, 1, 'today', 1);

        $linhas = PrevisaoEncomendas::chegando();

        verify(array_column($linhas, 'id'))->equals([$atrasada->id, $hoje->id, $quinto->id]);
        verify($linhas[0]['dia'])->equals('atrasada');
        verify($linhas[1]['dia'])->equals('hoje');
        verify($linhas[1]['situacao'])->equals('Falta ingrediente');
        verify($linhas[1]['titulo'])->equals('Sem nome · 1 Brownie de teste');
        verify(array_column($linhas, 'id'))->arrayNotContains($sexto->id);
        verify(array_column($linhas, 'id'))->arrayNotContains($entregue->id);
    }

    public function testTextoDoDia()
    {
        verify(PrevisaoEncomendas::textoDoDia('2026-12-21', '2026-12-22'))->equals('atrasada');
        verify(PrevisaoEncomendas::textoDoDia('2026-12-22', '2026-12-22'))->equals('hoje');
        verify(PrevisaoEncomendas::textoDoDia('2026-12-23', '2026-12-22'))->equals('amanhã');
        verify(PrevisaoEncomendas::textoDoDia('2026-12-26', '2026-12-22'))->equals('sáb 26/12');
    }
}
