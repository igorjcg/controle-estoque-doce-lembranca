<?php

namespace app\assets;

use Yii;
use yii\web\AssetBundle;
use yii\web\View;

/**
 * Main application asset bundle.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/site.css',
    ];
    public $js = [
        'js/comum.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset'
    ];

    /**
     * Publica e registra o script de uma tela (views/<arquivo>.js.php).
     */
    public static function script(View $view, string $arquivo): void
    {
        $url = Yii::$app->assetManager->publish("@app/views/$arquivo.js.php")[1];
        $view->registerJsFile($url, ['depends' => [self::class]], $arquivo);
    }
}
