<?php

// This entry point belongs only to the ZIP. A second extraction cannot replace the site pointer.
define('LARAVEL_START', microtime(true));
ini_set('display_errors', '0');
$pointer = __DIR__.'/lc-site.php';
if (!file_exists($pointer) && !is_link($pointer) && !file_exists(__DIR__.'/.lc-installed')
    && is_file(__DIR__.'/lc-install.php')) {
    header('Location: lc-install.php', true, 302);
    exit;
}

$site = @file_get_contents($pointer);
$root = $site ? json_decode(substr($site, strlen('<?php exit; // ')), true) : null;
if (!is_string($root) || !is_file($root.'/storage/installed.lock') || !is_file($root.'/.env')) {
    http_response_code(503);
    exit('Unavailable');
}

if (is_file($maintenance = $root.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Illuminate\Http\Request::capture());
