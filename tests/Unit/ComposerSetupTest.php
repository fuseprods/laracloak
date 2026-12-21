<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ComposerSetupTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/laracloak-setup-'.bin2hex(random_bytes(12));
        mkdir($this->root, 0700);
        copy(__DIR__.'/../../.env.example', $this->root.'/.env.example');
        // Run the PHP steps through Composer in an offline package with no dependencies.
        $project = json_decode(file_get_contents(__DIR__.'/../../composer.json'), true, flags: JSON_THROW_ON_ERROR);
        file_put_contents($this->root.'/composer.json', json_encode(['scripts' => [
            'setup' => array_values(array_diff($project['scripts']['setup'], ['npm ci', 'npm run build'])),
            'pre-autoload-dump' => '@php install.php',
        ]], JSON_THROW_ON_ERROR));
        file_put_contents($this->root.'/install.php', "<?php file_put_contents('install-runs', 'started', FILE_APPEND);");
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
    }

    private function runSetup(array $overrides = []): Process
    {
        // Do not inherit the PHPUnit application key or database configuration.
        $process = new Process(['composer', '--no-interaction', '--no-plugins', 'setup'], $this->root, $overrides + [
            'COMPOSER_DISABLE_NETWORK' => '1', 'COMPOSER' => false,
            'APP_ENV' => false, 'APP_KEY' => false, 'APP_PREVIOUS_KEYS' => false,
            'APP_CONFIG_CACHE' => false,
        ] + array_fill_keys(preg_grep('/^DB_/i', array_keys(getenv())), false));
        $process->run();

        return $process;
    }

    public function test_failed_install_leaves_no_environment(): void
    {
        file_put_contents($this->root.'/install.php', 'exit(1);', FILE_APPEND);
        $this->assertFalse($this->runSetup()->isSuccessful());
        $this->assertFileDoesNotExist($this->root.'/.env');
        $this->assertSame('started', file_get_contents($this->root.'/install-runs'));
    }

    public function test_environment_created_during_install_is_preserved(): void
    {
        file_put_contents($this->root.'/install.php', "file_put_contents('.env', 'APP_KEY=fixture');", FILE_APPEND);
        file_put_contents($this->root.'/artisan', "<?php touch('artisan-ran');");
        $this->assertFalse($this->runSetup()->isSuccessful());
        $this->assertSame('APP_KEY=fixture', file_get_contents($this->root.'/.env'));
        $this->assertFileDoesNotExist($this->root.'/artisan-ran');
    }

    public function test_interrupted_key_generation_blocks_automatic_retry(): void
    {
        file_put_contents($this->root.'/artisan', "<?php touch('artisan-ran'); exit(1);");
        $this->assertFalse($this->runSetup()->isSuccessful());
        $this->assertFileExists($this->root.'/artisan-ran');
        $this->assertFalse($this->runSetup()->isSuccessful());
        $this->assertSame('started', file_get_contents($this->root.'/install-runs'));
        $this->assertFileEquals($this->root.'/.env.example', $this->root.'/.env');
    }

    public static function ciphers(): array
    {
        return [['AES-256-CBC', 32], ['AES-128-CBC', 16]];
    }

    #[DataProvider('ciphers')]
    public function test_artisan_uses_the_configured_cipher_and_retry_preserves_the_environment(string $cipher, int $bytes): void
    {
        // Boot the locked Laravel version with a disposable application root.
        copy(__DIR__.'/../../artisan', $this->root.'/artisan');
        mkdir($this->root.'/bootstrap/cache', 0700, true);
        mkdir($this->root.'/config');
        $autoload = var_export(__DIR__.'/../../vendor/autoload.php', true);
        file_put_contents($this->root.'/bootstrap/app.php', "<?php require $autoload;".<<<'PHP'
            return Illuminate\Foundation\Application::configure(basePath: dirname(__DIR__))->create();
            PHP);
        file_put_contents($this->root.'/config/app.php', "<?php return ['cipher' => '$cipher', 'key' => env('APP_KEY')];");
        $first = $this->runSetup();
        $this->assertTrue($first->isSuccessful(), $first->getErrorOutput());
        $contents = file_get_contents($this->root.'/.env');
        $this->assertSame(1, preg_match('/^APP_KEY=base64:(\S+)$/m', str_replace("\r", '', $contents), $match));
        $this->assertSame($bytes, strlen(base64_decode($match[1], true)));
        $this->assertStringNotContainsString($match[1], $first->getOutput().$first->getErrorOutput());
        $this->assertSame(file_get_contents($this->root.'/.env.example'), str_replace('base64:'.$match[1], '', $contents));

        // A retry after a frontend build failure must not rotate the key.
        $retry = $this->runSetup();
        $this->assertSame(1, $retry->getExitCode());
        $this->assertStringContainsString('composer install', $retry->getErrorOutput());
        $this->assertSame($contents, file_get_contents($this->root.'/.env'));
        $this->assertSame('started', file_get_contents($this->root.'/install-runs'));
    }

    public static function initializedCheckouts(): array
    {
        return [
            'empty environment' => ['.env', ''],
            'configured environment' => ['.env', "APP_KEY=fixture\nDB_DATABASE=existing_test\n"],
            'local environment' => ['.env.local', 'APP_KEY=fixture'],
            'installed marker' => ['storage/installed.lock', 'installed'],
            'active web installer' => ['storage/app/private/install.key', 'fixture'],
            'cached configuration' => ['bootstrap/cache/config.php', 'cached'],
            'external key' => [null, '', ['APP_KEY' => 'fixture']],
            'external database' => [null, '', ['DB_DATABASE' => 'fixture_test']],
            'external connection URL' => [null, '', ['DB_URL' => 'fixture']],
            'previous keys' => [null, '', ['APP_PREVIOUS_KEYS' => 'fixture']],
            'custom cache' => [null, '', ['APP_CONFIG_CACHE' => 'custom.php']],
            'production' => [null, '', ['APP_ENV' => 'production']],
            'preconfigured template' => ['.env.example', "APP_KEY=fixture\n"],
            'ambiguous template' => ['.env.example', "APP_KEY=\nAPP_KEY=\n"],
        ];
    }

    #[DataProvider('initializedCheckouts')]
    public function test_unsafe_setup_stops_without_changing_files(?string $path, string $contents, array $env = []): void
    {
        if ($path !== null) {
            $file = $this->root.'/'.$path;
            (new Filesystem)->ensureDirectoryExists(dirname($file));
            file_put_contents($file, $contents);
        }
        $result = $this->runSetup($env);
        $this->assertSame(1, $result->getExitCode());
        $this->assertFileDoesNotExist($this->root.'/install-runs');
        $this->assertStringNotContainsString('fixture', $result->getOutput().$result->getErrorOutput());
        if ($path !== null) {
            $this->assertSame($contents, file_get_contents($file));
        }
        if ($path !== '.env') {
            $this->assertFileDoesNotExist($this->root.'/.env');
        }
    }
}
