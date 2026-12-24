<?php

use yii\db\Migration;

/**
 * Receitas com tamanhos, vários jeitos de vender e massa/recheio reaproveitados.
 * O que é feito passa a ser vendido depois, na tabela "venda".
 */
class m261221_235000_receitas_flexiveis extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%receita}}', 'sai_como', $this->string(20)->notNull()->defaultValue('porcao'));
        // Preenchido só nas receitas que servem de massa, recheio ou cobertura.
        $this->addColumn('{{%receita}}', 'rende_gramas', $this->decimal(12, 3)->null());

        $this->createTable('{{%receita_tamanho}}', [
            'id' => $this->primaryKey(),
            'receita_id' => $this->integer()->notNull(),
            'nome' => $this->string(60)->notNull()->defaultValue(''),
            'formato' => $this->string(12)->null(),
            'medida1' => $this->decimal(8, 2)->null(),
            'medida2' => $this->decimal(8, 2)->null(),
            'fator' => $this->decimal(8, 4)->notNull()->defaultValue(1),
        ]);
        $this->addForeignKey('fk_receita_tamanho_receita', '{{%receita_tamanho}}', 'receita_id', '{{%receita}}', 'id', 'CASCADE');

        $this->createTable('{{%receita_venda}}', [
            'id' => $this->primaryKey(),
            'receita_tamanho_id' => $this->integer()->notNull(),
            'nome' => $this->string(30)->notNull(),
            'rende' => $this->decimal(10, 3)->notNull(),
            'preco' => $this->decimal(10, 2)->notNull(),
            'embalagem_id' => $this->integer()->null(),
        ]);
        $this->addForeignKey('fk_receita_venda_tamanho', '{{%receita_venda}}', 'receita_tamanho_id', '{{%receita_tamanho}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_receita_venda_embalagem', '{{%receita_venda}}', 'embalagem_id', '{{%ingrediente}}', 'id', 'SET NULL');

        $this->alterColumn('{{%receita_ingrediente}}', 'ingrediente_id', $this->integer()->null());
        $this->addColumn('{{%receita_ingrediente}}', 'base_receita_id', $this->integer()->null());
        $this->addForeignKey('fk_receita_ingrediente_base', '{{%receita_ingrediente}}', 'base_receita_id', '{{%receita}}', 'id', 'RESTRICT');

        $this->addColumn('{{%producao}}', 'tamanho_nome', $this->string(60)->notNull()->defaultValue(''));
        $this->addColumn('{{%producao}}', 'fator', $this->decimal(8, 4)->notNull()->defaultValue(1));

        $this->createTable('{{%producao_opcao}}', [
            'id' => $this->primaryKey(),
            'producao_id' => $this->integer()->notNull(),
            'nome' => $this->string(30)->notNull(),
            'rende' => $this->decimal(10, 3)->notNull(),
            'preco' => $this->decimal(10, 2)->notNull(),
            'embalagem_id' => $this->integer()->null(),
        ]);
        $this->addForeignKey('fk_producao_opcao_producao', '{{%producao_opcao}}', 'producao_id', '{{%producao}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_producao_opcao_embalagem', '{{%producao_opcao}}', 'embalagem_id', '{{%ingrediente}}', 'id', 'SET NULL');

        $this->createTable('{{%venda}}', [
            'id' => $this->primaryKey(),
            'producao_id' => $this->integer()->notNull(),
            'nome' => $this->string(30)->notNull()->defaultValue(''),
            'quantidade' => $this->decimal(10, 3)->notNull()->defaultValue(0),
            'preco_unitario' => $this->decimal(10, 2)->notNull()->defaultValue(0),
            'fracao' => $this->decimal(12, 8)->notNull(),
            'valor' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'custo' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'custo_embalagem' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'lucro' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'perda' => $this->tinyInteger()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'created_by' => $this->integer()->notNull(),
            'updated_by' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_venda_created_at', '{{%venda}}', 'created_at');
        $this->addForeignKey('fk_venda_producao', '{{%venda}}', 'producao_id', '{{%producao}}', 'id', 'RESTRICT');

        $this->addColumn('{{%movimentacao_estoque}}', 'venda_id', $this->integer()->null());
        $this->addForeignKey('fk_movimentacao_venda', '{{%movimentacao_estoque}}', 'venda_id', '{{%venda}}', 'id', 'RESTRICT');

        $this->converter();

        $this->dropColumn('{{%receita}}', 'preco_venda');
        foreach (['rendimento', 'preco_venda_unitario', 'valor_venda', 'lucro'] as $coluna) {
            $this->dropColumn('{{%producao}}', $coluna);
        }
    }

    /**
     * Cada receita ganha um tamanho e um jeito de vender; cada produção antiga vira uma venda completa.
     */
    private function converter(): void
    {
        $this->execute('INSERT INTO {{%receita_tamanho}} (receita_id) SELECT id FROM {{%receita}}');
        $this->execute(
            'INSERT INTO {{%receita_venda}} (receita_tamanho_id, nome, rende, preco)
             SELECT t.id, \'Unidade\', COALESCE((SELECT p.rendimento FROM {{%producao}} p
                    WHERE p.receita_id = r.id AND p.rendimento > 0 ORDER BY p.created_at DESC, p.id DESC LIMIT 1), 1), r.preco_venda
             FROM {{%receita}} r JOIN {{%receita_tamanho}} t ON t.receita_id = r.id'
        );
        $this->execute(
            'INSERT INTO {{%producao_opcao}} (producao_id, nome, rende, preco)
             SELECT id, \'Unidade\', GREATEST(rendimento, 1), preco_venda_unitario FROM {{%producao}}'
        );
        $this->execute(
            'INSERT INTO {{%venda}} (producao_id, nome, quantidade, preco_unitario, fracao, valor, custo, lucro,
                                     created_at, updated_at, created_by, updated_by)
             SELECT id, \'Unidade\', rendimento, preco_venda_unitario, 1, valor_venda, ROUND(custo_total, 2), lucro,
                    created_at, updated_at, created_by, updated_by
             FROM {{%producao}} WHERE rendimento > 0'
        );
    }

    /**
     * Volta à estrutura anterior. Tamanhos extras, recheios e sobras se perdem.
     */
    public function safeDown()
    {
        $this->addColumn('{{%receita}}', 'preco_venda', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->execute(
            'UPDATE {{%receita}} r SET preco_venda = COALESCE((SELECT v.preco FROM {{%receita_venda}} v
             JOIN {{%receita_tamanho}} t ON t.id = v.receita_tamanho_id WHERE t.receita_id = r.id ORDER BY t.id, v.id LIMIT 1), 0)'
        );

        $this->addColumn('{{%producao}}', 'rendimento', $this->integer()->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'preco_venda_unitario', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'valor_venda', $this->decimal(12, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%producao}}', 'lucro', $this->decimal(12, 2)->notNull()->defaultValue(0));
        $this->execute(
            'UPDATE {{%producao}} p SET
             rendimento = COALESCE((SELECT MAX(o.rende) FROM {{%producao_opcao}} o WHERE o.producao_id = p.id), 0),
             preco_venda_unitario = COALESCE((SELECT o.preco FROM {{%producao_opcao}} o WHERE o.producao_id = p.id ORDER BY o.rende DESC LIMIT 1), 0),
             valor_venda = COALESCE((SELECT SUM(v.valor) FROM {{%venda}} v WHERE v.producao_id = p.id), 0),
             lucro = COALESCE((SELECT SUM(v.lucro) FROM {{%venda}} v WHERE v.producao_id = p.id), 0)'
        );

        $this->dropForeignKey('fk_movimentacao_venda', '{{%movimentacao_estoque}}');
        $this->delete('{{%movimentacao_estoque}}', ['not', ['venda_id' => null]]);
        $this->dropColumn('{{%movimentacao_estoque}}', 'venda_id');
        $this->dropTable('{{%venda}}');
        $this->dropTable('{{%producao_opcao}}');
        $this->dropColumn('{{%producao}}', 'fator');
        $this->dropColumn('{{%producao}}', 'tamanho_nome');

        $this->delete('{{%receita_ingrediente}}', ['not', ['base_receita_id' => null]]);
        $this->dropForeignKey('fk_receita_ingrediente_base', '{{%receita_ingrediente}}');
        $this->dropColumn('{{%receita_ingrediente}}', 'base_receita_id');
        $this->alterColumn('{{%receita_ingrediente}}', 'ingrediente_id', $this->integer()->notNull());

        $this->dropTable('{{%receita_venda}}');
        $this->dropTable('{{%receita_tamanho}}');
        $this->dropColumn('{{%receita}}', 'rende_gramas');
        $this->dropColumn('{{%receita}}', 'sai_como');
    }
}
