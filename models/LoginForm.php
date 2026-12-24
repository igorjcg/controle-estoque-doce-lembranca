<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\helpers\Inflector;
use yii\mutex\FileMutex;

/**
 * LoginForm is the model behind the login form.
 *
 * @property-read User|null $user
 *
 */
class LoginForm extends Model
{
    public $username;
    public $password;
    public $rememberMe = true;

    private $_user = false;

    private const ESPERA = 900;
    private const ERROS_POR_USUARIO = 5;
    private const ERROS_POR_ENDERECO = 20;


    /**
     * @return array the validation rules.
     */
    public function rules()
    {
        return [
            // username and password are both required
            [['username', 'password'], 'required'],
            [['username', 'password'], 'string'],
            // rememberMe must be a boolean value
            ['rememberMe', 'boolean'],
            // password is validated by validatePassword()
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Validates the password.
     * This method serves as the inline validation for password.
     *
     * @param string $attribute the attribute currently being validated
     * @param array $params the additional name-value pairs given in the rule
     */
    public function validatePassword($attribute, $params)
    {
        if ($this->hasErrors()) {
            return;
        }

        // O erro é contado antes de conferir a senha, com trava: tentativas ao mesmo tempo não escapam.
        $endereco = (string) Yii::$app->request->getUserIP();
        $porUsuario = ['login', mb_strtolower(Inflector::transliterate(rtrim($this->username))), $endereco];
        $porEndereco = ['login', $endereco];
        if ($this->contar($porUsuario) > self::ERROS_POR_USUARIO || $this->contar($porEndereco) > self::ERROS_POR_ENDERECO) {
            $this->addError($attribute, 'Muitas tentativas. Espere 15 minutos.');
            return;
        }

        $user = $this->getUser();
        if ($user === null) {
            // Gasta o mesmo tempo de quando o usuário existe.
            Yii::$app->security->generatePasswordHash($this->password);
        }

        if ($user === null || !$user->validatePassword($this->password)) {
            $this->addError($attribute, 'Usuário ou senha não conferem. Tente de novo.');
            return;
        }

        Yii::$app->cache->delete($porUsuario);
        $this->contar($porEndereco, -1);
    }

    /** Soma nas tentativas da chave e devolve o total; a contagem zera 15 minutos depois da primeira. */
    private function contar(array $chave, int $quanto = 1): int
    {
        $trava = new FileMutex();
        $nome = 'login-' . md5(serialize($chave));
        if (!$trava->acquire($nome, 5)) {
            return PHP_INT_MAX;
        }
        [$total, $fim] = Yii::$app->cache->get($chave) ?: [0, time() + self::ESPERA];
        $total = max(0, $total + $quanto);
        Yii::$app->cache->set($chave, [$total, $fim], max(1, $fim - time()));
        $trava->release($nome);

        return $total;
    }

    /**
     * Logs in a user using the provided username and password.
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if ($this->validate()) {
            return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
        }
        return false;
    }

    /**
     * Finds user by [[username]]
     *
     * @return User|null
     */
    public function getUser()
    {
        if ($this->_user === false) {
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}
