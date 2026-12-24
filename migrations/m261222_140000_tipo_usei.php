<?php

use yii\db\Migration;

/**
 * "Usei": saiu do estoque sem ser receita e sem ter estragado (saquinho, sacola, uso em casa).
 */
class m261222_140000_tipo_usei extends Migration
{
    public function safeUp()
    {
        $this->insert('{{%tipo_movimentacao}}', ['id' => 7, 'nome' => 'Usei', 'sinal' => -1, 'gasto' => 0]);
    }

    public function safeDown()
    {
        // Sem o tipo, o que foi usado vira "Estragou" para o estoque não mudar.
        $this->update('{{%movimentacao_estoque}}', ['tipo_movimentacao_id' => 5], ['tipo_movimentacao_id' => 7]);
        $this->delete('{{%tipo_movimentacao}}', ['id' => 7]);
    }
}
