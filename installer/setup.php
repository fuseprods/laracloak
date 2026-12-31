<?php

declare(strict_types=1);

use App\Support\WebInstaller;

/* guard */
/* transfer */

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$nonce = bin2hex(random_bytes(16));
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'unsafe-inline'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function unavailable(): never
{
    http_response_code(404);
    exit('Not found');
}

function field(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectToWizard(): never
{
    header('Location: lc-install.php', true, 303);
    exit;
}

$document = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$script = $_SERVER['SCRIPT_NAME'] ?? '';
if (!in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['1', 'on'], true)
    || !$document || !str_starts_with(__DIR__.DIRECTORY_SEPARATOR, $document.DIRECTORY_SEPARATOR)
    || !preg_match('~\A/(?:[A-Za-z0-9._-]+/)*lc-install\.php\z~', $script)) {
    unavailable();
}

$transfer = new Transfer(__DIR__, $document, '@MANIFEST@');
try {
    if (!$transfer->available()) {
        unavailable();
    }
    $plan = $transfer->plan();
} catch (Throwable) {
    unavailable();
}

$siteId = hash('sha256', __DIR__.'|'.($_SERVER['HTTP_HOST'] ?? '').'|'.$script.'|@MANIFEST@');
session_name('lc_install_'.substr($siteId, 0, 12));
session_start([
    'use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_secure' => 1,
    'cookie_httponly' => 1, 'cookie_samesite' => 'Strict', 'cookie_path' => $script,
]);
if (($_SESSION['until'] ?? 0) <= time() || ($_SESSION['site'] ?? '') !== $siteId) {
    $_SESSION = [
        'site' => $siteId,
        'until' => time() + 1800, 'csrf' => bin2hex(random_bytes(32)),
        'proof' => 'lc-'.bin2hex(random_bytes(16)).'.txt',
        'lang' => str_starts_with($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', 'es') ? 'es' : 'en',
    ];
}
if (in_array($_GET['lang'] ?? null, ['en', 'es'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$es = $_SESSION['lang'] === 'es';
$t = static fn (string $en, string $spanish): string => $es ? $spanish : $en;
$authorized = isset($_SESSION['authorized']);
$step = !$authorized ? 'proof' : (!$plan ? 'location' : (is_dir($transfer->source) ? 'move' : 'database'));
if ($step === 'location' && isset($_SESSION['choice'])) {
    $step = 'verify';
}
if ($step === 'database' && ($_SESSION['verified'] ?? '') !== $plan['name']) {
    $step = 'verify';
}
if ($step === 'database' && $plan['protected'] && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $_SESSION['probe'] = bin2hex(random_bytes(32));
}
$errors = [];
$message = '';
$host = $_SERVER['HTTP_HOST'] ?? '';
$url = 'https://'.$host.rtrim(str_replace('\\', '/', dirname($script)), '/');
if (!filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[^a-z0-9.:-]/i', $host)) {
    unavailable();
}

if ($authorized) {
    if (PHP_VERSION_ID < 80401 || PHP_VERSION_ID >= 80600) {
        $errors[] = 'PHP 8.4.1+ / 8.5';
    }
    foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl',
        'pcre', 'pdo_mysql', 'session', 'tokenizer', 'xml'] as $extension) {
        if (!extension_loaded($extension)) {
            $errors[] = $extension;
        }
    }
    if (!is_writable(__DIR__)) {
        $errors[] = $t('Write access to the site folder', 'Permiso de escritura en la carpeta del sitio');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], field('csrf'))) {
        http_response_code(403);
        exit($t('Reopen the wizard.', 'Vuelve a abrir el asistente.'));
    }
    $action = field('action');
    $lock = null;
    try {
        if ($step === 'proof' && $action === 'unlock') {
            $proof = __DIR__.'/'.$_SESSION['proof'];
            if (is_link($proof) || !is_file($proof) || filesize($proof) !== 0 || !unlink($proof)) {
                throw new RuntimeException('proof');
            }
            if (!session_regenerate_id(true)) {
                unavailable();
            }
            $_SESSION['authorized'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirectToWizard();
        }
        if (!$authorized || $errors) {
            unavailable();
        }

        // Serialize all changes to this site's location, including requests from other sessions.
        $lock = fopen(__FILE__, 'rb');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('busy');
        }
        clearstatcache();
        if (!$transfer->available() || $transfer->plan() !== $plan) {
            unavailable();
        }
        if ($step === 'location' && $action === 'prepare') {
            $protected = field('protected') === 'yes';
            if (!$protected && field('private_confirm') !== 'yes') {
                throw new RuntimeException('confirm');
            }
            $_SESSION['choice'] = [$protected ? '' : trim(field('container')), $protected];
            $_SESSION['cursor'] = 0;
            $step = 'verify';
            $action = 'verify';
        }
        if ($step === 'verify' && $action === 'verify') {
            $_SESSION['cursor'] ??= 0;
            if (!$plan) {
                [$container, $protected] = $_SESSION['choice'];
                if ($transfer->prepare($container, $protected, $_SESSION['cursor'])) {
                    unset($_SESSION['choice'], $_SESSION['cursor']);
                    $transfer->move();
                }
            } elseif ($version = $transfer->verify($plan['root'], $_SESSION['cursor'], 4)) {
                $_SESSION['verified'] = $plan['name'];
                $_SESSION['version'] = $version;
                unset($_SESSION['cursor']);
            }
            redirectToWizard();
        }
        if ($step === 'move' && $action === 'move') {
            $transfer->move();
            redirectToWizard();
        }
        if ($step !== 'database' || !in_array($action, ['check', 'install'], true)) {
            unavailable();
        }
        if ($plan['protected'] && (!isset($_SESSION['probe']) || !hash_equals($_SESSION['probe'], field('probe')))) {
            throw new RuntimeException('probe');
        }
        $_SESSION['probe'] = bin2hex(random_bytes(32));
        $root = $plan['root'];
        $version = $_SESSION['version'];
        foreach (['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data',
            'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $folder) {
            $transfer->directories($root, $folder);
            if (!is_writable($root.'/'.$folder)) {
                throw new RuntimeException('write');
            }
        }
        require $root.'/vendor/autoload.php';
        $installer = new WebInstaller($root);
        $credentials = $installer->databaseSettings($_POST);
        if ($action === 'check') {
            $installer->checkDatabase($credentials);
            $message = $t('Connected. The database is empty.', 'Conexión correcta. La base de datos está vacía.');
        } else {
            if (field('app_url') !== $url) {
                throw new RuntimeException('url');
            }
            $installer->initialize($credentials, ['locale' => $_SESSION['lang']] + $_POST,
                function () use ($transfer, $plan, $version) {
                    if ($_SESSION['until'] <= time()) {
                        throw new RuntimeException('proof');
                    }
                    $transfer->reserve($plan, $version);
                }, __DIR__);
            $step = 'done';
            $_SESSION = [];
            session_destroy();
            fclose($lock);
            $lock = null;
            @unlink(__DIR__.'/lc-setup.php');
            @unlink($root.'/lc-package.json');
            @unlink($root.'/lc-probe.txt');
            @unlink($root.'/storage/logs/lc-probe.log');
            @unlink(__FILE__);
        }
    } catch (Throwable $exception) {
        http_response_code(422);
        if ($step === 'verify') {
            unset($_SESSION['choice'], $_SESSION['cursor']);
            if (!$plan) {
                $step = 'location';
            }
        }
        if (file_exists(__DIR__.'/lc-site.php')) {
            $step = 'stopped';
        }
        $message = match ($exception->getMessage()) {
            'proof' => $t('Create the empty file shown below, then try again.', 'Crea el archivo vacío indicado e inténtalo de nuevo.'),
            'confirm' => $t('Confirm that the folder is private.', 'Confirma que la carpeta es privada.'),
            'location' => $t('Check the folder and permissions. Ask the host for access outside the web root.', 'Revisa la carpeta y los permisos. Pide al proveedor acceso fuera de la raíz pública.'),
            'package' => $t('Unexpected or missing files. Check the original ZIP and hidden files.', 'Faltan archivos o hay archivos inesperados. Revisa el ZIP original y los archivos ocultos.'),
            'write' => $t('Check write access and disk space.', 'Comprueba los permisos de escritura y el espacio disponible.'),
            'busy' => $t('Another request is running.', 'Hay otra operación en curso.'),
            'probe' => $t('Access protection could not be verified.', 'No se pudo verificar la protección.'),
            default => $step === 'database'
                ? $t('Check the connection, empty database and administrator details.', 'Comprueba la conexión, que el esquema esté vacío y los datos del administrador.')
                : $t('Setup stopped. Check the site and preserve existing files.', 'Instalación detenida. Revisa el sitio y conserva los archivos existentes.'),
        };
    } finally {
        if (is_resource($lock)) {
            fclose($lock);
        }
    }
}

/* view */
