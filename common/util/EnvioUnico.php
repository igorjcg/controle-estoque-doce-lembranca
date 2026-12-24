<?php

namespace app\common\util;

use Yii;
use yii\helpers\Html;

/**
 * Cada formulário leva um código que só vale uma vez: tocar duas vezes não grava duas vezes.
 */
class EnvioUnico
{
    private const CHAVE = 'envios';
    private const GUARDAR = 50;

    public static function novo(): string
    {
        return bin2hex(random_bytes(8));
    }

    /** O campo escondido que vai em cada formulário. */
    public static function campo(): string
    {
        return Html::hiddenInput('envio', self::novo());
    }

    public static function jaFoi(?string $codigo): bool
    {
        return $codigo && in_array($codigo, Yii::$app->session->get(self::CHAVE, []), true);
    }

    /** Só depois de gravar: quem errou um campo pode enviar de novo. */
    public static function marcar(?string $codigo): void
    {
        if (!$codigo) {
            return;
        }
        $usados = Yii::$app->session->get(self::CHAVE, []);
        $usados[] = $codigo;
        Yii::$app->session->set(self::CHAVE, array_slice($usados, -self::GUARDAR));
    }
}
