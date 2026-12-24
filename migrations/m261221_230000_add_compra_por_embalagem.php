<?php

use yii\db\Migration;

/**
 * Compra por embalagem, marcação do que é despesa e mais precisão no preço por grama.
 */
class m261221_230000_add_compra_por_embalagem extends Migration
{
    public function safeUp()
    {
        // Entradas que já existem ficam com 0: não contam como dinheiro gasto.
        $this->addColumn('{{%movimentacao_estoque}}', 'flag_despesa', $this->tinyInteger(1)->notNull()->defaultValue(0));
        $this->addColumn('{{%movimentacao_estoque}}', 'embalagens', $this->integer()->null());
        $this->addColumn('{{%movimentacao_estoque}}', 'tamanho_embalagem', $this->decimal(12, 3)->null());

        $this->alterColumn('{{%movimentacao_estoque}}', 'valor_unitario', $this->decimal(14, 6)->null());
        $this->alterColumn('{{%ingrediente}}', 'custo_medio', $this->decimal(14, 6)->notNull()->defaultValue(0));
    }

    public function safeDown()
    {
        $this->alterColumn('{{%ingrediente}}', 'custo_medio', $this->decimal(12, 4)->notNull()->defaultValue(0));
        $this->alterColumn('{{%movimentacao_estoque}}', 'valor_unitario', $this->decimal(12, 4)->null());

        $this->dropColumn('{{%movimentacao_estoque}}', 'tamanho_embalagem');
        $this->dropColumn('{{%movimentacao_estoque}}', 'embalagens');
        $this->dropColumn('{{%movimentacao_estoque}}', 'flag_despesa');
    }
}
