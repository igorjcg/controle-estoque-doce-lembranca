<?php

use yii\db\Migration;

/**
 * As chaves do "Lembrar de mim" foram parar no histórico do repositório: todas são trocadas.
 */
class m261223_100000_renovar_auth_key extends Migration
{
    public function safeUp()
    {
        foreach ((new \yii\db\Query())->select('id')->from('{{%user}}')->column($this->db) as $id) {
            $this->update('{{%user}}', ['auth_key' => Yii::$app->security->generateRandomString()], ['id' => $id]);
        }
    }

    public function safeDown()
    {
        // As chaves antigas vazaram: não voltam.
        return true;
    }
}
