<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * O que aconteceu em um lançamento do estoque. A tabela é fixa (vem da migration):
 * um tipo novo precisa de código, por isso não há tela de cadastro.
 */
class TipoMovimentacao extends ActiveRecord
{
    public const COMPRA = 1;
    public const JA_TINHA = 2;
    public const CONTAGEM_MAIS = 3;
    public const CONTAGEM_MENOS = 4;
    public const ESTRAGOU = 5;
    public const RECEITA = 6;
    public const USEI = 7;

    /** Os que baixam o estoque (sinal -1 na tabela). */
    public const SAIDAS = [self::CONTAGEM_MENOS, self::ESTRAGOU, self::RECEITA, self::USEI];

    public static function tableName(): string
    {
        return '{{%tipo_movimentacao}}';
    }
}
