<?php

namespace tests\unit\models;

use app\common\util\EnvioUnico;

class EnvioUnicoTest extends \Codeception\Test\Unit
{
    public function testOMesmoEnvioSoValeUmaVez()
    {
        $codigo = EnvioUnico::novo();

        verify(EnvioUnico::jaFoi($codigo))->false();
        EnvioUnico::marcar($codigo);
        verify(EnvioUnico::jaFoi($codigo))->true();
        verify(EnvioUnico::jaFoi(EnvioUnico::novo()))->false();
        verify(EnvioUnico::jaFoi(null))->false();
    }
}
