<?php

namespace app\models;

use app\models\traits\Auditavel;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Model da tabela "receita_ingrediente".
 */
class ReceitaIngrediente extends ActiveRecord
{
    use Auditavel;

    public static function tableName(): string
    {
        return '{{%receita_ingrediente}}';
    }

    public function rules(): array
    {
        return [
            [['id_receita', 'id_ingrediente', 'id_unidade_medida'], 'required'],
            [['anotacao'], 'string', 'max' => 120],
            [['id_receita', 'id_ingrediente', 'id_unidade_medida'], 'integer'],
            [['quantidade'], 'number'],
            [['id_receita'], 'exist', 'skipOnError' => true, 'targetClass' => Receita::class, 'targetAttribute' => ['id_receita' => 'id']],
            [['id_ingrediente'], 'exist', 'skipOnError' => true, 'targetClass' => Ingrediente::class, 'targetAttribute' => ['id_ingrediente' => 'id']],
            [['id_unidade_medida'], 'exist', 'skipOnError' => true, 'targetClass' => UnidadeMedida::class, 'targetAttribute' => ['id_unidade_medida' => 'id']],
        ];
    }

    public function getReceita(): ActiveQuery
    {
        return $this->hasOne(Receita::class, ['id' => 'id_receita']);
    }

    public function getIngrediente(): ActiveQuery
    {
        // Escondido continua valendo nas receitas excluídas que ainda se corrigem.
        return $this->hasOne(Ingrediente::class, ['id' => 'id_ingrediente'])->where([]);
    }

    public function getUnidadeMedida(): ActiveQuery
    {
        return $this->hasOne(UnidadeMedida::class, ['id' => 'id_unidade_medida']);
    }
}
