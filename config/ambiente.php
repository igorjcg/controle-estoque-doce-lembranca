<?php

// Lê o .env e decide o ambiente. Sem YII_ENV, vale produção: debug e gii só ligam em "dev".
require_once __DIR__ . '/../vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

defined('YII_ENV') or define('YII_ENV', $_ENV['YII_ENV'] ?? 'prod');
defined('YII_DEBUG') or define('YII_DEBUG', YII_ENV === 'dev');
