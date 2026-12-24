<?php

namespace tests\unit\models;

use app\common\util\Util;

class UtilTest extends \Codeception\Test\Unit
{
    public function testLeNumeroComoSeEscreveNoBrasil()
    {
        verify(Util::lerNumero('1.000', true))->equals('1000');
        verify(Util::lerNumero('1.250,50', true))->equals('1250.50');
        verify(Util::lerNumero('1,5'))->equals('1.5');
        verify(Util::lerNumero('1.5', true))->equals('1.5');
        verify(Util::lerNumero('1.250'))->equals('1.250'); // em kg e L é um e um quarto
        verify(Util::lerNumero('0.125', true))->equals('0.125');
    }
}
