<?php

namespace app\models\traits;

use yii\db\ActiveQuery;

/**
 * Excluir só marca flag_del; find() ignora os marcados.
 */
trait ExclusaoLogica
{
    public static function find(): ActiveQuery
    {
        return parent::find()->andWhere(['flag_del' => 0]);
    }

    public static function findComExcluidos(): ActiveQuery
    {
        return parent::find();
    }

    public function arquivar(): bool
    {
        $this->flag_del = 1;

        return $this->save(false);
    }
}
