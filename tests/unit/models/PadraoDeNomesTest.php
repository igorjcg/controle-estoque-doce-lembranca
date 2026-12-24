<?php

namespace tests\unit\models;

use Yii;

/**
 * Regra do projeto: coluna que aponta para outra tabela se chama id_<tabela>.
 */
class PadraoDeNomesTest extends \Codeception\Test\Unit
{
    public function testNenhumaColunaTerminaEmId()
    {
        $erradas = [];
        foreach (Yii::$app->db->schema->getTableSchemas('', true) as $tabela) {
            foreach ($tabela->columnNames as $coluna) {
                if (str_ends_with($coluna, '_id')) {
                    $erradas[] = "{$tabela->name}.$coluna";
                }
            }
        }

        verify($erradas)->equals([]);
    }

    public function testColunasSemUsoForamApagadas()
    {
        $schema = Yii::$app->db->schema;
        foreach ([
            'producao' => ['observacao'],
            'movimentacao_estoque' => ['valor_unitario', 'observacao'],
            'user' => ['status'],
        ] as $tabela => $colunas) {
            $existentes = $schema->getTableSchema("{{%$tabela}}", true)->columnNames;
            verify(array_values(array_intersect($colunas, $existentes)))->equals([]);
        }
    }
}
