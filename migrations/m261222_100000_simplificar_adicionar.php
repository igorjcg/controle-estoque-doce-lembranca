<?php

use yii\db\Migration;

/**
 * Simplificação, parte 1: acrescenta colunas e tabelas e copia os dados. Não apaga nada.
 */
class m261222_100000_simplificar_adicionar extends Migration
{
    /** Data do lançamento no horário de Brasília (UTC-3, sem horário de verão). */
    private const DATA = "DATE(DATE_ADD('1970-01-01', INTERVAL created_at - 10800 SECOND))";

    public function safeUp()
    {
        // Confere antes de mexer em qualquer coisa: a parte 2 não aceita estes casos.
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
        $this->converterParaUnidadeBase();

        $this->addColumn('{{%receita}}', 'rendimento', $this->decimal(10, 3)->null());
        $this->addColumn('{{%receita}}', 'preco', $this->decimal(10, 2)->null());
        $primeira = '(SELECT v.%s FROM {{%%receita_venda}} v JOIN {{%%receita_tamanho}} t ON t.id = v.receita_tamanho_id
            WHERE t.receita_id = r.id ORDER BY t.id, v.id LIMIT 1)';
        // "1 sem preço" foi posto pela migration anterior em quem não tinha rendimento: fica vazio.
        $this->execute('UPDATE {{%receita}} r SET preco = NULLIF(' . sprintf($primeira, 'preco') . ', 0),
            rendimento = ' . sprintf($primeira, 'rende'));
        $this->execute('UPDATE {{%receita}} SET rendimento = NULL WHERE preco IS NULL AND rendimento = 1');

        $this->addColumn('{{%receita_ingrediente}}', 'anotacao', $this->string(120)->null());
        $this->alterColumn('{{%receita_ingrediente}}', 'quantidade', $this->decimal(12, 3)->null());

        // A embalagem da forma de venda passa a ser um ingrediente da receita.
        $this->execute("INSERT INTO {{%receita_ingrediente}}
                (receita_id, ingrediente_id, unidade_medida_id, quantidade, anotacao, created_at, updated_at, created_by, updated_by)
            SELECT r.id, i.id, i.unidade_medida_id, v.rende, 'Embalagem: confira a quantidade',
                UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), r.created_by, r.updated_by
            FROM {{%receita_venda}} v
            JOIN {{%receita_tamanho}} t ON t.id = v.receita_tamanho_id
            JOIN {{%receita}} r ON r.id = t.receita_id
            JOIN {{%ingrediente}} i ON i.id = v.embalagem_id
            WHERE NOT EXISTS (SELECT 1 FROM {{%receita_ingrediente}} x WHERE x.receita_id = r.id AND x.ingrediente_id = i.id)");

        $this->addColumn('{{%ingrediente}}', 'gramas_colher', $this->decimal(8, 2)->null());

        $this->addColumn('{{%producao}}', 'rendimento', $this->decimal(10, 3)->null());
        $this->addColumn('{{%producao}}', 'data', $this->date()->null());
        $this->alterColumn('{{%producao}}', 'custo_unitario', $this->decimal(12, 4)->null());
        // Produção antiga sem preço nem venda não tem rendimento de verdade: fica vazia.
        $this->execute('UPDATE {{%producao}} p SET data = ' . self::DATA . ',
            rendimento = (SELECT MAX(o.rende) FROM {{%producao_opcao}} o WHERE o.producao_id = p.id AND (o.preco > 0
                OR EXISTS (SELECT 1 FROM {{%venda}} v WHERE v.producao_id = p.id)))');

        $this->addColumn('{{%venda}}', 'receita_id', $this->integer()->null());
        $this->addColumn('{{%venda}}', 'data', $this->date()->null());
        $this->addColumn('{{%venda}}', 'recebido', $this->tinyInteger(1)->notNull()->defaultValue(1));
        $this->addColumn('{{%venda}}', 'observacao', $this->string(120)->null());
        $this->alterColumn('{{%venda}}', 'producao_id', $this->integer()->null());
        $this->alterColumn('{{%venda}}', 'fracao', $this->decimal(12, 8)->null());
        $this->alterColumn('{{%venda}}', 'custo', $this->decimal(12, 2)->null());
        $this->execute('UPDATE {{%venda}} v JOIN {{%producao}} p ON p.id = v.producao_id SET
            v.receita_id = p.receita_id,
            v.data = DATE(DATE_ADD(\'1970-01-01\', INTERVAL v.created_at - 10800 SECOND)),
            v.quantidade = ROUND(v.fracao * COALESCE(p.rendimento, 0), 3),
            v.custo = v.custo + v.custo_embalagem');
        $this->addForeignKey('fk_venda_receita', '{{%venda}}', 'receita_id', '{{%receita}}', 'id', 'RESTRICT');

        $this->addColumn('{{%movimentacao_estoque}}', 'data', $this->date()->null());
        $this->execute('UPDATE {{%movimentacao_estoque}} SET data = ' . self::DATA);
        // A embalagem que saiu numa venda passa a pertencer à produção.
        $this->execute('UPDATE {{%movimentacao_estoque}} m JOIN {{%venda}} v ON v.id = m.venda_id
            SET m.producao_id = v.producao_id, m.venda_id = NULL');

        $this->execute("INSERT INTO {{%unidade_medida}} (nome, sigla, categoria, fator_base, created_at, updated_at, created_by, updated_by)
            SELECT 'Mililitro', 'ml', 'volume', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), u.id, u.id
            FROM (SELECT MIN(id) AS id FROM {{%user}}) u
            WHERE u.id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM {{%unidade_medida}} WHERE sigla = 'ml')");

        $auditoria = [
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'created_by' => $this->integer()->notNull(),
            'updated_by' => $this->integer()->notNull(),
        ];
        $this->createTable('{{%gasto}}', [
            'id' => $this->primaryKey(),
            'data' => $this->date()->notNull(),
            'descricao' => $this->string(150)->notNull(),
            'valor' => $this->decimal(12, 2)->notNull(),
        ] + $auditoria);
        $this->createTable('{{%encomenda}}', [
            'id' => $this->primaryKey(),
            'cliente' => $this->string(100)->notNull(),
            'receita_id' => $this->integer()->notNull(),
            'quantidade' => $this->decimal(10, 3)->notNull(),
            'data_entrega' => $this->date()->notNull(),
            'valor' => $this->decimal(12, 2)->notNull(),
            'sinal' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'entregue' => $this->tinyInteger(1)->notNull()->defaultValue(0),
            'venda_id' => $this->integer()->null(),
        ] + $auditoria);
        $this->addForeignKey('fk_encomenda_receita', '{{%encomenda}}', 'receita_id', '{{%receita}}', 'id', 'RESTRICT');
        $this->addForeignKey('fk_encomenda_venda', '{{%encomenda}}', 'venda_id', '{{%venda}}', 'id', 'SET NULL');
    }

    /**
     * As telas novas guardam tudo em g, ml ou un: converte o que estiver em kg, L, caixa etc.
     * Não há volta pelo safeDown: o backup é o caminho.
     */
    private function converterParaUnidadeBase(): void
    {
        $this->execute("UPDATE {{%unidade_medida}} SET sigla = LOWER(sigla) WHERE sigla IN ('g', 'ml', 'un')");

        $bases = ['peso' => ['Grama', 'g'], 'volume' => ['Mililitro', 'ml'], 'unidade' => ['Unidade', 'un']];
        foreach ($bases as $categoria => [$nome, $sigla]) {
            $this->execute("INSERT INTO {{%unidade_medida}} (nome, sigla, categoria, fator_base, created_at, updated_at, created_by, updated_by)
                SELECT '$nome', '$sigla', '$categoria', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), u.id, u.id
                FROM (SELECT MIN(id) AS id FROM {{%user}}) u
                WHERE u.id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM {{%unidade_medida}} WHERE sigla = '$sigla')");
            $this->execute("UPDATE {{%unidade_medida}} SET flag_del = 0 WHERE sigla = '$sigla'");

            // Linhas de receita primeiro, enquanto a medida de cada uma ainda está certa.
            $this->execute("UPDATE {{%receita_ingrediente}} l
                JOIN {{%ingrediente}} i ON i.id = l.ingrediente_id
                JOIN {{%unidade_medida}} ui ON ui.id = i.unidade_medida_id AND ui.categoria = '$categoria'
                JOIN {{%unidade_medida}} ul ON ul.id = l.unidade_medida_id
                JOIN {{%unidade_medida}} b ON b.sigla = '$sigla'
                SET l.quantidade = ROUND(l.quantidade * ul.fator_base / b.fator_base, 3), l.unidade_medida_id = b.id
                WHERE ul.id <> b.id");

            $fora = "{{%ingrediente}} i
                JOIN {{%unidade_medida}} u ON u.id = i.unidade_medida_id AND u.categoria = '$categoria'
                JOIN {{%unidade_medida}} b ON b.sigla = '$sigla' AND b.id <> u.id";
            $this->execute("UPDATE {{%movimentacao_estoque}} m JOIN $fora ON i.id = m.ingrediente_id SET
                m.quantidade = ROUND(m.quantidade * u.fator_base / b.fator_base, 3),
                m.valor_unitario = m.valor_unitario * b.fator_base / u.fator_base,
                m.tamanho_embalagem = ROUND(m.tamanho_embalagem * u.fator_base / b.fator_base, 3)");
            $this->execute("UPDATE $fora SET
                i.estoque_minimo_alerta = i.estoque_minimo_alerta * u.fator_base / b.fator_base,
                i.custo_medio = i.custo_medio * b.fator_base / u.fator_base,
                i.unidade_medida_id = b.id");
        }
    }

    private function recusarSeHouver(string $sql, string $problema): void
    {
        $ids = $this->db->createCommand($sql)->queryColumn();
        if ($ids !== []) {
            throw new \RuntimeException("Não dá para continuar: há $problema (receita " . implode(', ', array_unique($ids))
                . '). Ajuste essas receitas pela versão anterior do sistema; nada foi alterado.');
        }
    }

    /**
     * Remove o que foi acrescentado. As colunas que ficaram opcionais continuam opcionais.
     */
    public function safeDown()
    {
        $this->dropTable('{{%encomenda}}');
        $this->dropTable('{{%gasto}}');
        $this->dropForeignKey('fk_venda_receita', '{{%venda}}');
        foreach (['receita_id', 'data', 'recebido', 'observacao'] as $coluna) {
            $this->dropColumn('{{%venda}}', $coluna);
        }
        $this->dropColumn('{{%movimentacao_estoque}}', 'data');
        $this->dropColumn('{{%producao}}', 'data');
        $this->dropColumn('{{%producao}}', 'rendimento');
        $this->dropColumn('{{%ingrediente}}', 'gramas_colher');
        $this->dropColumn('{{%receita_ingrediente}}', 'anotacao');
        $this->dropColumn('{{%receita}}', 'preco');
        $this->dropColumn('{{%receita}}', 'rendimento');
    }
}
