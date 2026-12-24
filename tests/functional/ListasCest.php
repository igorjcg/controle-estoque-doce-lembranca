<?php

class ListasCest
{
    /** A busca rápida só enxerga o que está na página: as listas vêm inteiras. */
    public function estoqueTrazTodosOsIngredientes(\FunctionalTester $I)
    {
        $I->amLoggedInAs($I->haveRecord(\app\models\User::class, [
            'username' => 'listas', 'email' => 'listas@example.com', 'password_hash' => 'x', 'auth_key' => 'x',
        ]));
        $unidade = \app\models\UnidadeMedida::findOne(['sigla' => 'g'])->id ?? $I->haveRecord(\app\models\UnidadeMedida::class, [
            'nome' => 'Grama', 'sigla' => 'g', 'categoria' => 'peso', 'fator_base' => 1,
        ]);
        foreach (range(10, 34) as $n) {
            $I->haveRecord(\app\models\Ingrediente::class, ['nome' => "Item $n", 'id_unidade_medida' => $unidade, 'estoque_minimo_alerta' => 0]);
        }

        $I->amOnRoute('ingrediente/index');

        $I->see('Item 34');
    }

    /** No computador a linha não é clicável: precisa de link para corrigir ou excluir. */
    public function gastoTemLinkParaCorrigir(\FunctionalTester $I)
    {
        $I->amLoggedInAs($I->haveRecord(\app\models\User::class, [
            'username' => 'gastos', 'email' => 'gastos@example.com', 'password_hash' => 'x', 'auth_key' => 'x',
        ]));
        $I->haveRecord(\app\models\Gasto::class, ['descricao' => 'Gás de teste', 'valor' => 10, 'data' => date('Y-m-d')]);

        $I->amOnRoute('gasto/index');

        $I->see('Gás de teste', 'td a');
    }
}
