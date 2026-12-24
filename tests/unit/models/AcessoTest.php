<?php

namespace tests\unit\models;

use app\models\ConviteUsuario;
use app\models\LoginForm;
use app\models\User;
use Yii;

/** Login, chave de acesso e convite. */
class AcessoTest extends \Codeception\Test\Unit
{
    private const SENHA = 'senha-bem-comprida';

    protected function _before()
    {
        Yii::$app->cache->flush();
    }

    private function usuario(string $nome = ''): User
    {
        $nome = $nome ?: 'u' . uniqid();
        $user = new User(['scenario' => 'create']);
        $user->setAttributes(['username' => $nome, 'email' => $nome . '@example.com']);
        $user->password = $user->confirmar_password = self::SENHA;
        verify($user->save())->true();

        return $user;
    }

    private function entrar(string $nome, string $senha): LoginForm
    {
        $form = new LoginForm(['username' => $nome, 'password' => $senha]);
        $form->validate();

        return $form;
    }

    private function convite(User $dono): ConviteUsuario
    {
        $convite = new ConviteUsuario([
            'token' => bin2hex(random_bytes(32)),
            'criado_por' => $dono->id,
            'criado_em' => time(),
            'expira_em' => time() + 3600,
        ]);
        verify($convite->save())->true();

        return $convite;
    }

    private function convidado(): User
    {
        $nome = 'c' . uniqid();
        $user = new User(['scenario' => 'create', 'username' => $nome, 'email' => $nome . '@example.com']);
        $user->password = $user->confirmar_password = self::SENHA;

        return $user;
    }

    public function testChaveVaziaNaoEntra()
    {
        $user = new User();
        verify($user->validateAuthKey(''))->false();
        $user->auth_key = 'abc';
        verify($user->validateAuthKey('abc'))->true();
        verify($user->validateAuthKey('abd'))->false();
    }

    public function testTrocarSenhaTrocaAChave()
    {
        $user = $this->usuario();
        $antes = $user->auth_key;
        $user->password = 'outra-senha-comprida';
        verify($user->save(false))->true();
        verify($user->auth_key)->notEquals($antes);
    }

    public function testSenhaCurtaERecusada()
    {
        $user = new User(['scenario' => 'create']);
        $user->password = $user->confirmar_password = '123456789';
        verify($user->validate(['password']))->false();
    }

    public function testMesmaMensagemParaUsuarioESenha()
    {
        $user = $this->usuario();
        verify($this->entrar($user->username, 'errada')->getFirstError('password'))
            ->equals($this->entrar('ninguem', 'errada')->getFirstError('password'));
        verify($this->entrar($user->username, self::SENHA)->hasErrors())->false();
    }

    public function testBloqueiaDepoisDeCincoErros()
    {
        $user = $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->entrar($user->username, 'errada');
        }
        verify($this->entrar($user->username, self::SENHA)->getFirstError('password'))
            ->equals('Muitas tentativas. Espere 15 minutos.');
    }

    public function testAcentoNoNomeNaoRenovaAsTentativas()
    {
        $user = $this->usuario('maria' . uniqid());
        foreach (['m', 'M'] as $inicial) {
            $this->entrar($inicial . substr($user->username, 1), 'errada');
        }
        foreach (['á', 'à', 'â'] as $a) {
            $this->entrar(str_replace('maria', "m{$a}ria", $user->username), 'errada');
        }
        verify($this->entrar($user->username, self::SENHA)->getFirstError('password'))
            ->equals('Muitas tentativas. Espere 15 minutos.');
    }

    public function testBloqueiaOEnderecoQueTentaMuitosNomes()
    {
        $user = $this->usuario();
        for ($i = 0; $i < 20; $i++) {
            $this->entrar("nome$i", 'errada');
        }
        verify($this->entrar($user->username, self::SENHA)->hasErrors())->true();
    }

    public function testAcertarNaoContaComoErro()
    {
        $user = $this->usuario();
        for ($i = 0; $i < 30; $i++) {
            verify($this->entrar($user->username, self::SENHA)->hasErrors())->false();
        }
    }

    public function testConviteSoValeUmaVez()
    {
        $convite = $this->convite($this->usuario());
        $copia = ConviteUsuario::findOne($convite->id);

        verify($convite->usar($this->convidado()))->true();

        $segundo = $this->convidado();
        try {
            $copia->usar($segundo);
            $this->fail('O convite foi usado duas vezes.');
        } catch (\DomainException) {
            verify(User::findByUsername($segundo->username))->null();
        }
    }
}
