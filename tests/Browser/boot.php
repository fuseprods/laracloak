<?php

use Illuminate\Contracts\Console\Kernel;
use Tests\Support\TestDatabase;

require __DIR__.'/../../vendor/autoload.php';

if (getenv('APP_ENV') !== 'browser-testing' || getenv('LARACLOAK_BROWSER_TEST') !== '1') {
    throw new RuntimeException('Browser fixtures require the explicit browser-testing profile.');
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, 'Browser test setup failed: '.$error->getMessage()."\n");
    exit(1);
});
if ($app->configurationIsCached()) {
    throw new RuntimeException('Browser tests require uncached configuration.');
}
TestDatabase::guard($app);

return $app;
