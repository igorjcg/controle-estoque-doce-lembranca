<?php

namespace app\models;

use Yii;
use app\models\traits\Auditavel;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class User extends ActiveRecord implements IdentityInterface
{
    use Auditavel;

    public ?string $password = null;
    public ?string $confirmar_password = null;

    public static function tableName(): string
    {
        return '{{%user}}';
    }

    public function rules(): array
    {
        return [
            [['username','email'], 'trim'],
            [['username','email'], 'required'],
            [['password', 'confirmar_password'], 'required', 'on' => 'create'],
            [['username', 'email'], 'string', 'max' => 150],
            [['password'], 'string', 'min' => 10],
            [['confirmar_password'], 'compare', 'compareAttribute' => 'password'],
            [['email'], 'email'],
            [['email', 'username'], 'unique'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Usuário',
            'email' => 'E-mail',
            'password' => 'Senha',
            'confirmar_password' => 'Confirmar Senha',
        ];
    }

    public function beforeSave($insert): bool
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if (!empty($this->password)) {
            $this->password_hash = Yii::$app->security->generatePasswordHash($this->password);
            // Senha nova derruba o "Lembrar de mim" dos outros aparelhos.
            if (!$insert) {
                $this->auth_key = Yii::$app->security->generateRandomString();
            }
        }

        if ($insert && empty($this->auth_key)) {
            $this->auth_key = Yii::$app->security->generateRandomString();
        }

        return true;
    }

    public static function findIdentity($id): ?IdentityInterface
    {
        return static::findOne($id);
    }

    public static function findIdentityByAccessToken($token, $type = null): ?IdentityInterface
    {
        return null;
    }

    public static function findByUsername(string $username): ?self
    {
        return static::findOne(['username' => $username]);
    }

    public function getId(): int|string
    {
        return $this->getPrimaryKey();
    }

    public function getAuthKey(): ?string
    {
        return (string)$this->auth_key;
    }

    public function validateAuthKey($authKey): bool
    {
        return (string) $this->auth_key !== '' && hash_equals((string) $this->auth_key, (string) $authKey);
    }

    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }
}
