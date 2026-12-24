<?php

namespace app\common\util;

use app\models\UnidadeMedida;
use yii\db\Exception;

/**
 * Utilitário para conversão entre unidades de medida.
 * Quantidades devem ser armazenadas sempre na unidade base do ingrediente.
 */
class UnidadeUtil
{
    /**
     * Converte quantidade de uma unidade para a unidade base do ingrediente.
     *
     * @param float $quantidade Quantidade na unidade de origem
     * @param UnidadeMedida $unidadeOrigem Unidade em que a quantidade está expressa
     * @param UnidadeMedida $unidadeBase Unidade base (ex.: unidade do ingrediente)
     * @return float Quantidade convertida para a unidade base
     */
    public static function converterParaBase(
        float $quantidade,
        UnidadeMedida $unidadeOrigem,
        UnidadeMedida $unidadeBase
    ): float {
        if ($unidadeOrigem->categoria !== $unidadeBase->categoria) {
            throw new Exception('Conversão inválida entre categorias de unidade diferentes.');
        }
        if ((float) $unidadeOrigem->fator_base <= 0 || (float) $unidadeBase->fator_base <= 0) {
            throw new Exception('Fator de conversão inválido.');
        }

        return $quantidade * ((float) $unidadeOrigem->fator_base / (float) $unidadeBase->fator_base);
    }
}
