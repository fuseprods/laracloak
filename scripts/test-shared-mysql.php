<?php

/** Explicit, transactional verification against the configured development DB. */
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\TestDatabase;

require __DIR__.'/../vendor/autoload.php';
chdir(dirname(__DIR__));
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, 'Shared verification failed: '.$error->getMessage()."\n");
    exit(1);
});
$connection = $app['db']->connection();
if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
    throw new RuntimeException('The development connection must be MySQL/MariaDB.');
}
if ($app->configurationIsCached()) {
    throw new RuntimeException('Clear the configuration cache before running development tests.');
}
$before = TestDatabase::snapshot($connection);
$target = TestDatabase::fingerprint($connection);
putenv('LARACLOAK_TEST_MODE=shared');
putenv('LARACLOAK_TEST_TARGET='.$target);
foreach (simplexml_load_file('phpunit.xml')->php->env as $entry) {
    putenv((string) $entry['name'].'='.(string) $entry['value']);
}

// Invoke PHPUnit in a separate process so the application key and test services
// cannot affect the parent connection used for the before/after comparison.
$command = array_merge([PHP_BINARY, 'vendor/phpunit/phpunit/phpunit', '--do-not-record-test-run-history'], array_slice($argv, 1));
$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
if (! is_resource($process)) {
    throw new RuntimeException('Could not launch PHPUnit.');
}
$status = proc_close($process);
if ($target !== TestDatabase::fingerprint($connection) || $before !== TestDatabase::snapshot($connection)) {
    fwrite(STDERR, "Database checksums changed. Stop and investigate concurrent writes or test isolation.\n");
    exit(1);
}
echo 'Shared database checksums unchanged for '.count($before)." InnoDB tables. Auto-increment counters can advance on rolled-back inserts.\n";
exit($status);
