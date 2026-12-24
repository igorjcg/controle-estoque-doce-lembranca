<?php

namespace app\models;

use app\common\util\Util;
use app\models\traits\Auditavel;
use app\models\traits\ComData;
use yii\db\ActiveRecord;

/**
 * Gasto que não é compra de ingrediente (gás, luz, entrega).
 */
class Gasto extends ActiveRecord
{
    use Auditavel, ComData;

    public static function tableName(): string
    {
        return '{{%gasto}}';
    }

    public function rules(): array
    {
        return [
            [['descricao'], 'trim'],
            [['descricao'], 'required', 'message' => 'Diga com o que gastou.'],
            [['descricao'], 'string', 'max' => 150],
            [['valor'], 'filter', 'filter' => static fn($v) => Util::lerNumero($v, true), 'skipOnEmpty' => true],
            [['valor'], 'required', 'message' => 'Diga quanto gastou.'],
            [['valor'], 'number', 'min' => 0.01, 'tooSmall' => 'O valor precisa ser maior que zero.', 'message' => 'Escreva o valor só com números, como 12,50.'],
            ...Util::regrasData(),
        ];
    }

    public function attributeLabels(): array
    {
        return ['descricao' => 'Com o quê?', 'valor' => 'Quanto? (R$)', 'data' => 'Quando?'];
    }

    public static function total(string $de, ?string $ate = null): float
    {
        return (float) static::find()->andWhere(['>=', 'data', $de])->andFilterWhere(['<=', 'data', $ate])->sum('valor');
    }
}
