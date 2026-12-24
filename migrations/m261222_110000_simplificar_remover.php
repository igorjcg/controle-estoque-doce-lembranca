<?php

use yii\db\Migration;

/**
 * Simplificação, parte 2: remove o que as telas não usam mais (tamanhos, formas de venda, recheios).
 * O safeDown recria a estrutura, mas não os dados apagados: faça backup antes.
 */
class m261222_110000_simplificar_remover extends Migration
{
    /** Data do lançamento no horário de Brasília (UTC-3, sem horário de verão). */
    private const DATA = "DATE(DATE_ADD('1970-01-01', INTERVAL %s - 10800 SECOND))";

    public function safeUp()
    {
        // Confere antes de mexer em qualquer coisa: o MySQL não desfaz mudança de estrutura.
        $this->recusarSeHouver(
            'SELECT receita_id FROM {{%receita_tamanho}} GROUP BY receita_id HAVING COUNT(*) > 1',
            'receita com mais de um tamanho'
        );
        $this->recusarSeHouver(
            'SELECT t.receita_id FROM {{%receita_venda}} v JOIN {{%receita_tamanho}} t ON t.id = v.receita_tamanho_id
                GROUP BY t.receita_id HAVING COUNT(*) > 1',
            'receita com mais de uma forma de venda'
        );
        $this->recusarSeHouver(
            'SELECT receita_id FROM {{%receita_ingrediente}} WHERE base_receita_id IS NOT NULL',
            'receita usada como recheio de outra'
        );

        // O que as telas antigas gravaram depois da parte 1.
        $this->execute('UPDATE {{%producao}} p SET data = ' . sprintf(self::DATA, 'p.created_at') . ',
            rendimento = (SELECT MAX(o.rende) FROM {{%producao_opcao}} o WHERE o.producao_id = p.id AND (o.preco > 0
                OR EXISTS (SELECT 1 FROM {{%venda}} v WHERE v.producao_id = p.id)))
            WHERE p.data IS NULL');
        $this->execute('UPDATE {{%venda}} v JOIN {{%producao}} p ON p.id = v.producao_id SET
            v.receita_id = p.receita_id,
            v.data = ' . sprintf(self::DATA, 'v.created_at') . ',
            v.quantidade = ROUND(v.fracao * COALESCE(p.rendimento, 0), 3),
            v.custo = v.custo + v.custo_embalagem
            WHERE v.receita_id IS NULL');
        $this->execute('UPDATE {{%movimentacao_estoque}} SET data = ' . sprintf(self::DATA, 'created_at') . ' WHERE data IS NULL');
        $this->execute('UPDATE {{%movimentacao_estoque}} m JOIN {{%venda}} v ON v.id = m.venda_id
            SET m.producao_id = v.producao_id, m.venda_id = NULL');

        $this->dropForeignKey('fk_movimentacao_venda', '{{%movimentacao_estoque}}');
        $this->dropColumn('{{%movimentacao_estoque}}', 'venda_id');

        $this->dropForeignKey('fk_venda_producao', '{{%venda}}');
        foreach (['producao_id', 'nome', 'preco_unitario', 'fracao', 'custo_embalagem', 'lucro'] as $coluna) {
            $this->dropColumn('{{%venda}}', $coluna);
        }

        foreach (['custo_unitario', 'tamanho_nome', 'fator'] as $coluna) {
            $this->dropColumn('{{%producao}}', $coluna);
        }

        $this->dropForeignKey('fk_receita_ingrediente_base', '{{%receita_ingrediente}}');
        $this->dropColumn('{{%receita_ingrediente}}', 'base_receita_id');

        $this->dropColumn('{{%receita}}', 'sai_como');
        $this->dropColumn('{{%receita}}', 'rende_gramas');

        $this->dropTable('{{%producao_opcao}}');
        $this->dropTable('{{%receita_venda}}');
        $this->dropTable('{{%receita_tamanho}}');
    }

    public function safeDown()
    {
        $this->addColumn('{{%receita}}', 'sai_como', $this->string(20)->notNull()->defaultValue('porcao'));
        $this->addColumn('{{%receita}}', 'rende_gramas', $this->decimal(12, 3)->null());

        $this->addColumn('{{%receita_ingrediente}}', 'base_receita_id', $this->integer()->null());
        $this->addForeignKey('fk_receita_ingrediente_base', '{{%receita_ingrediente}}', 'base_receita_id', '{{%receita}}', 'id');

        $this->addColumn('{{%producao}}', 'custo_unitario', $this->decimal(12, 4)->null());
        $this->addColumn('{{%producao}}', 'tamanho_nome', $this->string(60)->notNull()->defaultValue(''));
        $this->addColumn('{{%producao}}', 'fator', $this->decimal(8, 4)->notNull()->defaultValue(1));

        $this->addColumn('{{%venda}}', 'producao_id', $this->integer()->null());
        $this->addColumn('{{%venda}}', 'nome', $this->string(30)->notNull()->defaultValue(''));
        $this->addColumn('{{%venda}}', 'preco_unitario', $this->decimal(10, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%venda}}', 'fracao', $this->decimal(12, 8)->null());
        $this->addColumn('{{%venda}}', 'custo_embalagem', $this->decimal(12, 2)->notNull()->defaultValue(0));
        $this->addColumn('{{%venda}}', 'lucro', $this->decimal(12, 2)->notNull()->defaultValue(0));
        $this->addForeignKey('fk_venda_producao', '{{%venda}}', 'producao_id', '{{%producao}}', 'id');

        $this->addColumn('{{%movimentacao_estoque}}', 'venda_id', $this->integer()->null());
        $this->addForeignKey('fk_movimentacao_venda', '{{%movimentacao_estoque}}', 'venda_id', '{{%venda}}', 'id');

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

        $forma = fn() => [
            'nome' => $this->string(30)->notNull(),
            'rende' => $this->decimal(10, 3)->notNull(),
            'preco' => $this->decimal(10, 2)->notNull(),
            'embalagem_id' => $this->integer()->null(),
        ];
        $this->createTable('{{%receita_venda}}', ['id' => $this->primaryKey(), 'receita_tamanho_id' => $this->integer()->notNull()] + $forma());
        $this->addForeignKey('fk_receita_venda_tamanho', '{{%receita_venda}}', 'receita_tamanho_id', '{{%receita_tamanho}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_receita_venda_embalagem', '{{%receita_venda}}', 'embalagem_id', '{{%ingrediente}}', 'id', 'SET NULL');

        $this->createTable('{{%producao_opcao}}', ['id' => $this->primaryKey(), 'producao_id' => $this->integer()->notNull()] + $forma());
        $this->addForeignKey('fk_producao_opcao_producao', '{{%producao_opcao}}', 'producao_id', '{{%producao}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_producao_opcao_embalagem', '{{%producao_opcao}}', 'embalagem_id', '{{%ingrediente}}', 'id', 'SET NULL');
    }

    private function recusarSeHouver(string $sql, string $problema): void
    {
        $ids = $this->db->createCommand($sql)->queryColumn();
        if ($ids !== []) {
            throw new \RuntimeException("Não dá para continuar: há $problema (receita " . implode(', ', array_unique($ids))
                . '). Ajuste essas receitas antes; nada foi alterado.');
        }
    }
}
