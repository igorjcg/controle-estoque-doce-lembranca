<?php

namespace app\models\traits;

/** Segura os registros até o fim da transação, para ninguém mexer neles no meio. */
trait Travavel
{
    /** @param int|string|array $ids */
    public static function travar($ids): void
    {
        foreach (array_unique(array_map('intval', (array) $ids)) as $id) {
            static::getDb()->createCommand('SELECT id FROM ' . static::tableName() . ' WHERE id = :id FOR UPDATE', [':id' => $id])->queryScalar();
        }
    }
}
