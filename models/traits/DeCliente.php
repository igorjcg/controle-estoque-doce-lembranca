<?php

namespace app\models\traits;

use app\models\Cliente;
use yii\db\ActiveQuery;

/** Registro ligado a um cliente pelo id_cliente. */
trait DeCliente
{
    public function getCliente(): ActiveQuery
    {
        // Cliente excluído continua no histórico.
        return $this->hasOne(Cliente::class, ['id' => 'id_cliente'])->where([]);
    }
}
