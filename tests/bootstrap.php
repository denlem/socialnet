<?php
declare(strict_types = 1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Filesystem\Filesystem;

require dirname(__DIR__).'/vendor/autoload.php';

if (file_exists(dirname(__DIR__).'/config/bootstrap.php')) {
    require dirname(__DIR__).'/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}


// Когда debug отключен, кэш сам не чистится — чистим вручную
$debug = ($_SERVER['APP_DEBUG'] ?? $_ENV['APP_DEBUG'] ?? null);
if ($debug === null) {
    // На всякий случай: если переменная не выставлена — считаем, что debug включен
    $debug = true;
} else {
    $debug = (bool) (int) $debug;
}

if ($debug === false) {
    $fs = new Filesystem();
    $cacheDir = dirname(__DIR__) . '/var/cache/test';
    $fs->remove($cacheDir);
}