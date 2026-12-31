<?php

namespace Tests\Unit;

use App\Support\FreshInstallation;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Transfer;

final class InstallerTest extends TestCase
{
    private string $home;
    private Transfer $transfer;
    private array $environment = [];

    protected function setUp(): void
    {
        require_once __DIR__.'/../../installer/Transfer.php';
        if (! class_exists('FreshInstallation', false)) {
            class_alias(FreshInstallation::class, 'FreshInstallation');
        }

        // Exercise the standalone, pre-Laravel environment without PHPUnit's database settings.
        foreach (array_keys(getenv() + $_SERVER + $_ENV) as $key) {
            if (preg_match('/^(APP_KEY|APP_PREVIOUS_KEYS|APP_CONFIG_CACHE|APP_BASE_PATH|LARAVEL_STORAGE_PATH|DB_.*)$/i', $key)) {
                $this->environment[$key] = [getenv($key), $_SERVER[$key] ?? null, $_ENV[$key] ?? null];
                putenv($key);
                unset($_SERVER[$key], $_ENV[$key]);
            }
        }
        $this->home = sys_get_temp_dir().DIRECTORY_SEPARATOR.'lc-test-'.bin2hex(random_bytes(12));
        $document = $this->home.'/public_html';
        $site = $document.'/tools';
        mkdir($site.'/installation/app', 0700, true);
        $files = [
            'installation/.htaccess' => 'Require all denied',
            'installation/app/file.php' => '<?php',
            'index.php' => '<?php',
        ];
        foreach ($files as $name => $data) {
            file_put_contents($site.'/'.$name, $data);
            $files[$name] = hash('sha256', $data);
        }
        $manifest = json_encode(['version' => 'fixture', 'files' => $files], JSON_THROW_ON_ERROR);
        file_put_contents($site.'/installation/lc-package.json', $manifest);
        $this->transfer = new Transfer(realpath($site), realpath($document), hash('sha256', $manifest));
    }

    protected function tearDown(): void
    {
        foreach ($this->environment as $key => [$value, $server, $env]) {
            if ($value !== false) {
                putenv($key.'='.$value);
            }
            if ($server !== null) {
                $_SERVER[$key] = $server;
            }
            if ($env !== null) {
                $_ENV[$key] = $env;
            }
        }
        (new Filesystem)->deleteDirectory($this->home);
    }

    public static function markers(): array
    {
        return array_map(static fn ($name) => [$name], [
            '.env', '.env.local', '.env.production', 'storage/installed.lock', 'bootstrap/cache/config.php',
            'lc-site.php', '.lc-installed', 'installation/.env', 'installation/storage/installed.lock',
            'installation/storage/app/private/installation.json', 'installation/bootstrap/cache/config.php',
            'installation/storage/app/private/install.key',
        ]);
    }

    #[DataProvider('markers')]
    public function test_existing_site_is_never_moved_even_with_a_new_package(string $marker): void
    {
        $path = $this->transfer->public.'/'.$marker;
        (new Filesystem)->ensureDirectoryExists(dirname($path));
        touch($path);
        $this->assertFalse($this->transfer->available());
        $this->assertFileDoesNotExist($this->transfer->public.'/lc-setup.php');
        $this->assertDirectoryExists($this->transfer->source);
        $this->expectException(RuntimeException::class);
        $this->transfer->prepare('', false);
    }

    public function test_move_resume_and_permanent_closure(): void
    {
        $t = $this->transfer;
        $this->assertTrue($t->prepare('', false));
        $plan = $t->plan();
        $this->assertMatchesRegularExpression('/^laracloak-[a-f0-9]{32}$/', $plan['name']);
        $this->assertSame(realpath($this->home), dirname($plan['root']));
        $this->assertTrue($t->move());
        $this->assertDirectoryDoesNotExist($t->source);
        $this->assertSame('fixture', $t->verify($plan['root']));
        $this->assertFileExists($t->public.'/index.php');
        $t->directories($plan['root'], 'storage/app/private');
        touch($plan['root'].'/storage/app/private/install.lock');
        $this->assertSame('fixture', $t->verify($plan['root']));
        $t->reserve($plan, 'fixture');
        $this->assertFalse($t->available());
        unlink($t->public.'/lc-site.php');
        $this->assertFalse($t->available());
    }

    public function test_protected_copy_resumes_with_a_partial_file(): void
    {
        $t = $this->transfer;
        $t->prepare('', true);
        $plan = $t->plan();
        $this->assertSame($t->public, dirname($plan['root']));
        mkdir($plan['root']);
        file_put_contents($plan['root'].'/.lc-transfer', $plan['name']);
        file_put_contents($plan['root'].'/.lc-part', 'partial');
        $this->assertFalse($t->move(1));
        $this->assertFileExists($plan['root'].'/.htaccess');
        $this->assertDirectoryExists($t->source);
        $this->assertTrue($t->move());
        $this->assertSame('fixture', $t->verify($plan['root']));
    }

    public function test_never_adopt_an_existing_destination(): void
    {
        $this->transfer->prepare('', false);
        mkdir($this->transfer->plan()['root']);
        $this->expectException(RuntimeException::class);
        $this->transfer->move();
    }

    public function test_configuration_appearing_mid_move_closes_setup(): void
    {
        $this->transfer->prepare('', false);
        touch($this->transfer->source.'/.env');
        $this->expectException(RuntimeException::class);
        $this->transfer->move();
    }

    public function test_reject_modified_package(): void
    {
        file_put_contents($this->transfer->source.'/app/file.php', 'changed');
        $this->expectException(RuntimeException::class);
        $this->transfer->prepare('', false);
    }

    public function test_reject_parent_traversal(): void
    {
        $this->expectException(RuntimeException::class);
        $this->transfer->prepare('../elsewhere', false);
    }

    public function test_reject_public_container(): void
    {
        $this->expectException(RuntimeException::class);
        $this->transfer->prepare('public_html', false);
    }
}
