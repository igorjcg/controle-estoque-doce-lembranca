<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

$cookie = ['httpOnly' => true, 'sameSite' => 'Lax', 'secure' => !YII_ENV_DEV];

$config = [
    'id' => 'basic',
    'name' => 'Doce Lembrança',
    'language' => 'pt-BR',
    'basePath' => dirname(__DIR__),
    'defaultRoute' => 'site/index',
    'timeZone' => 'America/Sao_Paulo',
    'bootstrap' => ['log'],
    'container' => [
        'definitions' => [
            \yii\widgets\LinkPager::class => \yii\bootstrap5\LinkPager::class,
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        // CSS e JS ganham a data no endereço: o celular não fica preso na versão antiga.
        'assetManager' => ['appendTimestamp' => true],
        'request' => [
            'cookieValidationKey' => $_ENV['COOKIE_KEY'] ?? '',
            // Só o proxy da própria máquina pode informar o endereço de quem acessa.
            'trustedHosts' => [
                '127.0.0.1' => ['X-Forwarded-For', 'X-Forwarded-Host', 'X-Forwarded-Proto'],
                '::1' => ['X-Forwarded-For', 'X-Forwarded-Host', 'X-Forwarded-Proto'],
            ],
            'csrfCookie' => $cookie,
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'session' => ['cookieParams' => ['httponly' => true, 'samesite' => 'Lax', 'secure' => !YII_ENV_DEV]],
        'response' => [
            'on beforeSend' => static function ($evento) {
                $evento->sender->headers->set('X-Frame-Options', 'SAMEORIGIN');
                $evento->sender->headers->set('Referrer-Policy', 'same-origin');
            },
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity'] + $cookie,
            'loginUrl' => ['site/login'],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    // Sem $_POST e $_SERVER no log: levariam senhas junto.
                    'logVars' => [],
                ],
            ],
        ],
        'db' => $db,
        'formatter' => [
            'class' => 'yii\i18n\Formatter',
            'locale' => 'pt-BR',
            'dateFormat' => 'php:d/m/Y',
            'datetimeFormat' => 'php:d/m/Y H:i:s',
            'timeZone' => 'America/Sao_Paulo',
            'defaultTimeZone' => 'America/Sao_Paulo',
            'decimalSeparator' => ',',
            'thousandSeparator' => '.',
            'nullDisplay' => '-',
        ],
        'urlManager' => [
            'class' => 'yii\web\UrlManager',
            'hostInfo' => 'https://docelembranca.mooo.com',
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => false,
            'rules' => [],
        ],
    ],
    'params' => $params,
];

// Os pacotes de desenvolvimento não existem com composer install --no-dev.
if (YII_ENV_DEV && class_exists(\yii\debug\Module::class)) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;