<?php

namespace app\models\traits;

use app\models\Receita;
use yii\db\ActiveQuery;

/** Registro ligado a uma receita pelo id_receita. */
trait DeReceita
{
    public function getReceita(): ActiveQuery
    {
        // Receita excluída continua no histórico.
        return $this->hasOne(Receita::class, ['id' => 'id_receita'])->where([]);
    }

    public function getNomeReceita(): string
    {
        return $this->receita->nome ?? 'Receita excluída';
    }
}
