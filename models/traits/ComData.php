<?php

namespace app\models\traits;

/**
 * Lançamento sem data informada vale para hoje.
 */
trait ComData
{
    public function beforeSave($insert): bool
    {
        if (!$this->data) {
            $this->data = date('Y-m-d');
        }

        return parent::beforeSave($insert);
    }
}
