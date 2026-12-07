<?php

namespace App\Support;

use DomainException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use PDO;
use RuntimeException;

class WebInstaller
{
    public function __construct(private string $root) {}

    public function databaseSettings(array $input): array
    {
        $host = $this->input($input, 'db_host', 253);
        $port = filter_var($this->input($input, 'db_port', 5), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        $database = $this->input($input, 'db_name', 64);
        $username = $this->input($input, 'db_user', 128);

        if (! preg_match('/\A[a-z0-9.-]+\z/i', $host) || ! $port || ! preg_match('/\A[a-z0-9_-]+\z/i', $database) || $username === '') {
            throw new DomainException('Revisa el servidor, el puerto, el nombre del esquema y el usuario.');
        }

        return [
            'host' => $host, 'port' => $port, 'database' => $database,
            'username' => $username, 'password' => $this->input($input, 'db_pass', 1024),
        ];
    }

    public function checkDatabase(array $connection): void
    {
        $pdo = new PDO(
            "mysql:host={$connection['host']};port={$connection['port']};dbname={$connection['database']};charset=utf8mb4",
            $connection['username'],
            $connection['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
        );

        if ($pdo->query('SHOW FULL TABLES')->fetchColumn() !== false) {
            throw new DomainException('El asistente requiere un esquema vacío. Comprueba el esquema seleccionado antes de continuar.');
        }
    }

    public function install(array $connection, array $input, string $keyFile, string $token): void
    {
        $email = $this->input($input, 'admin_email', 254);
        $password = $this->input($input, 'admin_password', 72);
        $url = $this->input($input, 'app_url', 2048);
        $parts = parse_url($url);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
            throw new DomainException('Indica un correo válido y una contraseña de entre 16 y 72 bytes.');
        }
        if (! filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? null) !== 'https'
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new DomainException('Indica la URL pública HTTPS de Laracloak.');
        }

        $lock = fopen($this->root.'/storage/app/private/install.lock', 'c');
        if (! $lock) {
            throw new RuntimeException('Installation lock unavailable.');
        }
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            throw new DomainException('Ya hay una instalación en curso.');
        }

        $stage = null;
        try {
            clearstatcache();
            $this->ensureAvailable($keyFile, $token);
            $this->checkDatabase($connection);

            $values = [
                'APP_NAME' => 'Laracloak',
                'APP_ENV' => 'production',
                'APP_DEBUG' => 'false',
                'APP_URL' => rtrim($url, '/'),
                'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => $connection['host'],
                'DB_PORT' => (string) $connection['port'],
                'DB_DATABASE' => $connection['database'],
                'DB_USERNAME' => $connection['username'],
                'DB_PASSWORD' => $connection['password'],
                'SESSION_SECURE_COOKIE' => 'true',
            ];
            $stage = $this->stageEnvironment($values);
            $app = require $this->root.'/bootstrap/app.php';
            $app->make(Kernel::class)->bootstrap();
            $app['config']->set([
                'app.key' => $values['APP_KEY'],
                'app.env' => 'production',
                'app.debug' => false,
                'database.default' => 'mysql',
                'database.connections.mysql' => array_replace($app['config']->get('database.connections.mysql'), $connection, ['url' => null, 'unix_socket' => '']),
                'auth.initial_admin.email' => $email,
                'auth.initial_admin.password' => $password,
            ]);

            if (Artisan::call('migrate', ['--force' => true, '--seed' => true]) !== 0) {
                throw new RuntimeException('Migrations did not complete.');
            }
            if (! link($stage, $this->root.'/.env')) {
                throw new RuntimeException('Could not publish the environment.');
            }

            @file_put_contents($this->root.'/storage/installed.lock', gmdate(DATE_ATOM));
            @unlink($keyFile);
        } finally {
            if ($stage !== null) {
                @unlink($stage);
            }
            fclose($lock);
        }
    }

    private function ensureAvailable(string $keyFile, string $token): void
    {
        if (file_exists($this->root.'/.env') || file_exists($this->root.'/storage/installed.lock')
            || file_exists($this->root.'/bootstrap/cache/config.php')
            || ! is_file($keyFile) || time() - filemtime($keyFile) >= 1800
            || ! hash_equals($token, trim((string) @file_get_contents($keyFile, false, null, 0, 128)))) {
            throw new DomainException('La instalación ya no está disponible.');
        }
    }

    private function stageEnvironment(array $values): string
    {
        $path = $this->root.'/.env.install-'.bin2hex(random_bytes(16));
        $previousMask = umask(0077);
        try {
            $stream = fopen($path, 'xb');
        } finally {
            umask($previousMask);
        }
        if (! $stream) {
            throw new RuntimeException('Could not open the staged environment.');
        }

        $content = '';
        foreach ($values as $key => $value) {
            $content .= $key.'="'.addcslashes($value, "\\\"\$")."\"\n";
        }
        try {
            if (fwrite($stream, $content) !== strlen($content) || ! fflush($stream)) {
                throw new RuntimeException('Could not write the staged environment.');
            }
        } catch (\Throwable $error) {
            fclose($stream);
            @unlink($path);
            throw $error;
        }
        fclose($stream);

        return $path;
    }

    private function input(array $input, string $key, int $maxLength): string
    {
        $value = $input[$key] ?? '';

        if (! is_string($value) || strlen($value) > $maxLength || ! preg_match('/\A[^\x00-\x1f\x7f]*\z/u', $value)) {
            throw new DomainException('Alguno de los campos contiene caracteres inválidos o supera la longitud permitida.');
        }

        return $value;
    }
}
