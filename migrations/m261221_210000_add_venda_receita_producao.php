<?php

use yii\db\Migration;

/**
 * Preço de venda na receita e, na produção, o retrato da venda no momento em que foi feita.
 */
class m261221_210000_add_venda_receita_producao extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%receita}}', 'preco_venda', $this->decimal(10, 2)->notNull()->defaultValue(0));

        $this->addColumn('{{%producao}}', 'rendimento', $this->integer()->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'preco_venda_unitario', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'valor_venda', $this->decimal(12, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'lucro', $this->decimal(12, 2)->notNull()->defaultValue(0));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%producao}}', 'lucro');
        $this->dropColumn('{{%producao}}', 'valor_venda');
        $this->dropColumn('{{%producao}}', 'preco_venda_unitario');
        $this->dropColumn('{{%producao}}', 'rendimento');

        $this->dropColumn('{{%receita}}', 'preco_venda');
    }
}
