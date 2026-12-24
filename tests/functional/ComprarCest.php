<?php

class ComprarCest
{
    public function _before(\FunctionalTester $I)
    {
        $I->amLoggedInAs($I->haveRecord(\app\models\User::class, [
            'username' => 'comprar', 'email' => 'comprar@example.com', 'password_hash' => 'x', 'auth_key' => 'x',
        ]));
    }

    public function abreEmPacotesComUmPacote(\FunctionalTester $I)
    {
        $I->amOnRoute('movimentacao-estoque/entrada');

        $I->seeElement('.js-direto[hidden]');
        $I->dontSeeElement('.js-pacotes[hidden]');
        $I->seeElement('.js-n', ['value' => '1']);
        $I->see('Digitar o total de uma vez');
    }
}
