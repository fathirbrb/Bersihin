<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
define('BERSIHIN_VERCEL', true);

$runtimePath = sys_get_temp_dir().'/bersihin-vercel';
$storagePath = $runtimePath.'/storage';
$cachePath = $runtimePath.'/bootstrap';

foreach ([
    $cachePath,
    $storagePath.'/framework/views',
    $storagePath.'/logs',
] as $directory) {
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not prepare the Laravel runtime directory.');
    }
}

$_SERVER['APP_PACKAGES_CACHE'] = $_ENV['APP_PACKAGES_CACHE'] = $cachePath.'/packages.php';
$_SERVER['APP_SERVICES_CACHE'] = $_ENV['APP_SERVICES_CACHE'] = $cachePath.'/services.php';

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($storagePath);
$app->handleRequest(Request::capture());
