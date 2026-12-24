<?php

namespace app\models;

use app\common\util\Util;
use app\models\traits\Auditavel;
use app\models\traits\ExclusaoLogica;
use yii\db\ActiveRecord;

/**
 * Model da tabela "unidade_medida".
 */
class UnidadeMedida extends ActiveRecord
{
    use Auditavel, ExclusaoLogica;

    /** Medidas aceitas em compra e baixa, e quanto cada uma vale em g, ml ou un. */
    public const UNIDADES = [
        'peso' => ['g' => 1, 'kg' => 1000],
        'volume' => ['ml' => 1, 'L' => 1000],
        'unidade' => ['un' => 1],
    ];

    public static function tableName(): string
    {
        return '{{%unidade_medida}}';
    }

    /**
     * Contado por unidade (ovo, caixa): não se usa pela metade.
     */
    public function isContada(): bool
    {
        return $this->categoria === 'unidade';
    }

    /**
     * Preço na unidade em que se compra: por kg ou litro quando a base é g ou ml.
     */
    public function formatarPreco(float $valorUnitario): string
    {
        [$fator, $rotulo] = match ($this->sigla) {
            'g' => [1000, 'kg'],
            'ml' => [1000, 'L'],
            default => [1, $this->sigla],
        };

        return Util::formatMoeda($valorUnitario * $fator) . '/' . $rotulo;
    }
}
