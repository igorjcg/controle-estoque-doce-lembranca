<?php

use yii\db\Migration;

/**
 * Cadastro de clientes e data do sinal da encomenda.
 * Os nomes digitados viram clientes; só depois de conferidos os textos saem.
 */
class m261222_120000_clientes extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%cliente}}', [
            'id' => $this->primaryKey(),
            'nome' => $this->string(120)->notNull()->unique(),
            // Só os dígitos, com DDD; a máscara é da tela.
            'telefone' => $this->bigInteger()->unsigned()->null(),
            'endereco' => $this->string(255)->null(),
            'observacao' => $this->string(255)->null(),
            'flag_del' => $this->tinyInteger(1)->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'created_by' => $this->integer()->notNull(),
            'updated_by' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk_cliente_created_by', '{{%cliente}}', 'created_by', '{{%user}}', 'id', 'RESTRICT');
        $this->addForeignKey('fk_cliente_updated_by', '{{%cliente}}', 'updated_by', '{{%user}}', 'id', 'RESTRICT');

        $this->addColumn('{{%venda}}', 'cliente_id', $this->integer()->null());
        $this->addColumn('{{%encomenda}}', 'cliente_id', $this->integer()->null());
        $this->addColumn('{{%encomenda}}', 'sinal_data', $this->date()->null());

        $this->execute("INSERT INTO {{%cliente}} (nome, created_at, updated_at, created_by, updated_by)
            SELECT MIN(t.nome), UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), MIN(t.created_by), MIN(t.created_by)
            FROM (SELECT TRIM(cliente) AS nome, created_by FROM {{%encomenda}}
                  UNION ALL SELECT TRIM(observacao), created_by FROM {{%venda}} WHERE perda = 0) t
            WHERE t.nome <> ''
            GROUP BY t.nome");
        $this->execute('UPDATE {{%venda}} v JOIN {{%cliente}} c ON c.nome = TRIM(v.observacao)
            SET v.cliente_id = c.id WHERE v.perda = 0');
        $this->execute('UPDATE {{%encomenda}} e JOIN {{%cliente}} c ON c.nome = TRIM(e.cliente) SET e.cliente_id = c.id');

        $semVinculo = (int) $this->db->createCommand("SELECT
            (SELECT COUNT(*) FROM {{%venda}} WHERE perda = 0 AND TRIM(observacao) <> '' AND cliente_id IS NULL)
            + (SELECT COUNT(*) FROM {{%encomenda}} WHERE TRIM(cliente) <> '' AND cliente_id IS NULL)")->queryScalar();
        if ($semVinculo > 0) {
            throw new \RuntimeException("$semVinculo lançamento(s) ficaram sem cliente. Nada foi apagado.");
        }

        // O sinal que já existia conta no dia em que a encomenda foi anotada (horário de Brasília).
        $this->execute("UPDATE {{%encomenda}} SET sinal_data = DATE(DATE_ADD('1970-01-01', INTERVAL created_at - 10800 SECOND))
            WHERE sinal > 0");

        $this->addForeignKey('fk_venda_cliente', '{{%venda}}', 'cliente_id', '{{%cliente}}', 'id', 'RESTRICT');
        $this->addForeignKey('fk_encomenda_cliente', '{{%encomenda}}', 'cliente_id', '{{%cliente}}', 'id', 'RESTRICT');
        $this->dropColumn('{{%venda}}', 'observacao');
        $this->dropColumn('{{%encomenda}}', 'cliente');
    }

    /** Os nomes voltam para os textos; telefone, endereço e anotações se perdem. */
    public function safeDown()
    {
        $this->addColumn('{{%venda}}', 'observacao', $this->string(120)->null());
        $this->addColumn('{{%encomenda}}', 'cliente', $this->string(100)->notNull()->defaultValue(''));
        $this->execute('UPDATE {{%venda}} v JOIN {{%cliente}} c ON c.id = v.cliente_id SET v.observacao = c.nome');
        $this->execute('UPDATE {{%encomenda}} e JOIN {{%cliente}} c ON c.id = e.cliente_id SET e.cliente = LEFT(c.nome, 100)');
        $this->dropForeignKey('fk_venda_cliente', '{{%venda}}');
        $this->dropForeignKey('fk_encomenda_cliente', '{{%encomenda}}');
        $this->dropColumn('{{%venda}}', 'cliente_id');
        $this->dropColumn('{{%encomenda}}', 'cliente_id');
        $this->dropColumn('{{%encomenda}}', 'sinal_data');
        $this->dropTable('{{%cliente}}');
    }
}
