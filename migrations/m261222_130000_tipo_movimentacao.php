<?php

use yii\db\Migration;

/**
 * O que aconteceu em cada lançamento passa a vir de uma tabela, no lugar do enum
 * tipo_movimento, do flag_despesa e do texto da observação.
 */
class m261222_130000_tipo_movimentacao extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%tipo_movimentacao}}', [
            'id' => $this->primaryKey(),
            'nome' => $this->string(40)->notNull()->unique(),
            // 1 soma no estoque, -1 baixa.
            'sinal' => $this->tinyInteger()->notNull(),
            // 1 conta como dinheiro gasto em compra.
            'gasto' => $this->tinyInteger(1)->notNull()->defaultValue(0),
        ]);
        // Os ids são usados pelo código (models/TipoMovimentacao).
        $this->batchInsert('{{%tipo_movimentacao}}', ['id', 'nome', 'sinal', 'gasto'], [
            [1, 'Compra', 1, 1],
            [2, 'Já tinha', 1, 0],
            [3, 'Contagem a mais', 1, 0],
            [4, 'Contagem a menos', -1, 0],
            [5, 'Estragou', -1, 0],
            [6, 'Usado na receita', -1, 0],
        ]);

        $this->addColumn('{{%movimentacao_estoque}}', 'tipo_movimentacao_id', $this->integer()->null()->after('ingrediente_id'));
        $this->execute("UPDATE {{%movimentacao_estoque}} SET tipo_movimentacao_id = CASE
            WHEN observacao = 'Contagem' THEN IF(tipo_movimento = 'entrada', 3, 4)
            WHEN tipo_movimento = 'entrada' THEN IF(flag_despesa = 1, 1, 2)
            WHEN producao_id IS NOT NULL THEN 6
            ELSE 5 END");
        $this->alterColumn('{{%movimentacao_estoque}}', 'tipo_movimentacao_id', $this->integer()->notNull());
        $this->addForeignKey('fk_movimentacao_tipo', '{{%movimentacao_estoque}}', 'tipo_movimentacao_id', '{{%tipo_movimentacao}}', 'id', 'RESTRICT');

        $this->dropColumn('{{%movimentacao_estoque}}', 'tipo_movimento');
        $this->dropColumn('{{%movimentacao_estoque}}', 'flag_despesa');
    }

    public function safeDown()
    {
        $this->addColumn('{{%movimentacao_estoque}}', 'tipo_movimento', "ENUM('entrada','saida') NOT NULL DEFAULT 'entrada'");
        $this->addColumn('{{%movimentacao_estoque}}', 'flag_despesa', $this->tinyInteger(1)->notNull()->defaultValue(0));
        $this->execute("UPDATE {{%movimentacao_estoque}} m JOIN {{%tipo_movimentacao}} t ON t.id = m.tipo_movimentacao_id
            SET m.tipo_movimento = IF(t.sinal = 1, 'entrada', 'saida'), m.flag_despesa = t.gasto");
        $this->dropForeignKey('fk_movimentacao_tipo', '{{%movimentacao_estoque}}');
        $this->dropColumn('{{%movimentacao_estoque}}', 'tipo_movimentacao_id');
        $this->dropTable('{{%tipo_movimentacao}}');
    }
}
