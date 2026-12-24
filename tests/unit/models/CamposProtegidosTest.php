<?php

namespace tests\unit\models;

use app\models\Ingrediente;
use app\models\User;

/** O que o formulário não mostra não pode ser enviado à mão. */
class CamposProtegidosTest extends \Codeception\Test\Unit
{
    public function testCadastroPorConviteIgnoraCamposInternos()
    {
        $user = new User(['scenario' => 'create']);
        $user->load(['username' => 'x', 'auth_key' => 'chave', 'password_hash' => 'hash', 'created_by' => 1], '');

        verify($user->username)->equals('x');
        verify($user->auth_key)->null();
        verify($user->password_hash)->null();
        verify($user->created_by)->null();
    }

    public function testIngredienteIgnoraCamposInternos()
    {
        $i = new Ingrediente();
        $i->load(['nome' => 'x', 'custo_medio' => '9', 'flag_del' => 1, 'created_by' => 1], '');

        verify($i->nome)->equals('x');
        verify($i->custo_medio)->null();
        verify($i->flag_del)->null();
        verify($i->created_by)->null();
    }
}
