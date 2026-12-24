<?php

use yii\db\Migration;

/**
 * Coluna que aponta para outra tabela passa a se chamar id_<tabela>, e saem as que nada lia:
 * producao.observacao, user.status e, na movimentação, valor_unitario e observacao.
 */
class m261222_150000_padrao_id_e_limpeza extends Migration
{
    private const NOMES = [
        'ingrediente' => ['unidade_medida_id' => 'id_unidade_medida'],
        'receita_ingrediente' => [
            'receita_id' => 'id_receita',
            'ingrediente_id' => 'id_ingrediente',
            'unidade_medida_id' => 'id_unidade_medida',
        ],
        'movimentacao_estoque' => [
            'ingrediente_id' => 'id_ingrediente',
            'tipo_movimentacao_id' => 'id_tipo_movimentacao',
            'producao_id' => 'id_producao',
        ],
        'producao' => ['receita_id' => 'id_receita'],
        'venda' => ['receita_id' => 'id_receita', 'cliente_id' => 'id_cliente'],
        'encomenda' => ['receita_id' => 'id_receita', 'cliente_id' => 'id_cliente', 'venda_id' => 'id_venda'],
    ];

    public function safeUp()
    {
        foreach (self::NOMES as $tabela => $colunas) {
            foreach ($colunas as $antigo => $novo) {
                $this->renameColumn("{{%$tabela}}", $antigo, $novo);
            }
        }
        $this->dropColumn('{{%producao}}', 'observacao');
        $this->dropColumn('{{%movimentacao_estoque}}', 'valor_unitario');
        $this->dropColumn('{{%movimentacao_estoque}}', 'observacao');
        $this->dropColumn('{{%user}}', 'status');
    }

    public function safeDown()
    {
        $this->addColumn('{{%user}}', 'status', $this->smallInteger()->notNull()->defaultValue(10)->after('auth_key'));
        $this->addColumn('{{%producao}}', 'observacao', $this->text()->null()->after('quantidade'));
        $this->addColumn('{{%movimentacao_estoque}}', 'valor_unitario', $this->decimal(14, 6)->null()->after('quantidade'));
        $this->addColumn('{{%movimentacao_estoque}}', 'observacao', $this->text()->null()->after('valor_total'));
        $this->execute('UPDATE {{%movimentacao_estoque}} SET valor_unitario = ROUND(valor_total / quantidade, 6) WHERE quantidade > 0');
        // "Contagem" é o texto que a migration do tipo de movimentação procura.
        $this->execute("UPDATE {{%movimentacao_estoque}} m JOIN {{%tipo_movimentacao}} t ON t.id = m.id_tipo_movimentacao
            SET m.observacao = IF(t.id IN (3, 4), 'Contagem', t.nome)");

        foreach (self::NOMES as $tabela => $colunas) {
            foreach ($colunas as $antigo => $novo) {
                $this->renameColumn("{{%$tabela}}", $novo, $antigo);
            }
        }
    }
}
