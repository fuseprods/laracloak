<?php

use Illuminate\Contracts\Console\Kernel;

/** Prepare a dedicated MySQL schema using the current connection's privileges. */
require __DIR__.'/../vendor/autoload.php';
chdir(dirname(__DIR__));
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, "Browser setup failed. Provision the isolated schema as described in docs/testing.md.\n");
    exit(1);
});
$connection = $app['db']->connection();
if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true) || $app->configurationIsCached()) {
    throw new RuntimeException('Use an uncached MySQL/MariaDB development connection.');
}
$database = 'laracloak_browser_test';
if ($connection->getDatabaseName() === $database) {
    throw new RuntimeException('Run this helper from the development connection, not the browser fixture database.');
}
$connection->statement('CREATE DATABASE IF NOT EXISTS `laracloak_browser_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
foreach (['DB_CONNECTION' => $connection->getDriverName(), 'DB_HOST' => $connection->getConfig('host'),
    'DB_PORT' => $connection->getConfig('port'), 'DB_USERNAME' => $connection->getConfig('username'),
    'DB_PASSWORD' => $connection->getConfig('password'), 'DB_DATABASE' => $database,
    'DB_URL' => '', 'DB_SOCKET' => $connection->getConfig('unix_socket') ?? '',
    'APP_ENV' => 'browser-testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8765',
    'APP_KEY' => 'base64:AQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQE=',
    'LARACLOAK_TEST_MODE' => 'isolated', 'LARACLOAK_TEST_RESET' => $database,
    'LARACLOAK_BROWSER_TEST' => '1', 'BCRYPT_ROUNDS' => '4', 'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'PHP_BINARY' => PHP_BINARY] as $name => $value) {
    putenv($name.'='.$value);
}
// npm's JS entry avoids Windows .cmd quoting and forwards test arguments intact.
$node = getenv('LARACLOAK_NODE_BINARY') ?: 'node';
$process = proc_open(array_merge([$node, 'node_modules/@playwright/test/cli.js', 'test'], array_slice($argv, 1)), [STDIN, STDOUT, STDERR], $pipes);
exit(is_resource($process) ? proc_close($process) : 1);
