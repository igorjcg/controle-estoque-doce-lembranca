<?php

class AcessoCest
{
    public function conviteQueNaoEhTextoERecusado(\FunctionalTester $I)
    {
        $I->amOnRoute('usuario/create', ['token' => ['x']]);

        $I->seeResponseCodeIs(403);
    }
}
