<?php

namespace app\models;

use app\models\traits\Travavel;
use yii\db\ActiveRecord;

class ConviteUsuario extends ActiveRecord
{
    use Travavel;

    public static function tableName(): string
    {
        return '{{%convite_usuario}}';
    }

    public function rules(): array
    {
        return [
            [['token', 'criado_por', 'criado_em', 'expira_em'], 'required'],
            [['criado_por', 'criado_em', 'expira_em', 'usado', 'usado_por'], 'integer'],
            [['token'], 'string', 'max' => 64],
            [['token'], 'unique'],
            [['criado_por'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['criado_por' => 'id']],
            [['usado_por'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['usado_por' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'token' => 'Token',
            'criado_por' => 'Criado por',
            'criado_em' => 'Criado em',
            'expira_em' => 'Expira em',
            'usado' => 'Usado',
            'usado_por' => 'Usado por',
        ];
    }

    public function isExpirado(): bool
    {
        return (int) $this->expira_em < time();
    }

    public function isUsado(): bool
    {
        return (int) $this->usado === 1;
    }

    /**
     * Cria o usuário e gasta o convite de uma vez: dois envios juntos não criam duas contas.
     *
     * @return bool false se o usuário não passou na validação
     * @throws \DomainException se o convite não vale mais
     */
    public function usar(User $usuario): bool
    {
        return static::getDb()->transaction(function () use ($usuario) {
            // Travar antes de qualquer leitura: senão o banco mostraria o convite como era.
            static::travar($this->id);
            $this->refresh();
            if ($this->isExpirado() || $this->isUsado()) {
                throw new \DomainException('Convite inválido ou expirado');
            }
            if (!$usuario->save()) {
                return false;
            }
            $this->usado = 1;
            $this->usado_por = (int) $usuario->id;
            if (!$this->save(false, ['usado', 'usado_por'])) {
                throw new \RuntimeException('Não foi possível invalidar o convite.');
            }

            return true;
        });
    }
}
