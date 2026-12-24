<?php
require __DIR__ . '/../config/ambiente.php';

foreach (['DB_USER', 'DB_PASS', 'COOKIE_KEY'] as $variavel) {
    if (empty($_ENV[$variavel])) {
        throw new RuntimeException("Falta $variavel no arquivo .env.");
    }
}

require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
