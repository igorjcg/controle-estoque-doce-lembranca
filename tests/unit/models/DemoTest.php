<?php

namespace tests\unit\models;

use app\commands\DemoController;

class DemoTest extends \Codeception\Test\Unit
{
    public function testSoRodaNoBancoLocal()
    {
        verify(DemoController::bancoEhLocal('mysql:host=127.0.0.1;dbname=controle_estoque'))->true();
        verify(DemoController::bancoEhLocal('mysql:host=localhost;dbname=x;charset=utf8'))->true();
        verify(DemoController::bancoEhLocal('mysql:host=10.1.0.51;dbname=x'))->false();
        verify(DemoController::bancoEhLocal('mysql:host=localhost.exemplo.com;dbname=x'))->false();
        verify(DemoController::bancoEhLocal('mysql:dbname=x'))->false();
    }

    public function testLocalhostSozinhoNaoAutoriza()
    {
        $dsn = 'mysql:host=localhost;dbname=controle_estoque';
        verify(DemoController::podeRodar($dsn, false, true))->false();
        verify(DemoController::podeRodar($dsn, true, false))->false();
        verify(DemoController::podeRodar($dsn, true, true))->true();
    }
}
