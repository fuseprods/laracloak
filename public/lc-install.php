<?php

declare(strict_types=1);

use App\Support\WebInstaller;
use App\Support\FreshInstallation;

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$root = dirname(__DIR__);
require_once $root.'/app/Support/FreshInstallation.php';
$keyFile = $root.'/storage/app/private/install.key';
$https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
$installed = ! FreshInstallation::available($root) || FreshInstallation::externalConfiguration()
    || file_exists(__DIR__.'/lc-site.php') || is_link(__DIR__.'/lc-site.php');
$age = is_file($keyFile) ? time() - filemtime($keyFile) : null;
$token = $age !== null && $age >= 0 && $age < 1800 ? trim((string) @file_get_contents($keyFile, false, null, 0, 128)) : '';

if ($installed || ! in_array($https, ['1', 'on'], true) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    http_response_code(404);
    exit('Not found');
}

session_name('laracloak_install');
session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_secure' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Strict',
    'cookie_path' => $_SERVER['SCRIPT_NAME'] ?? '/lc-install.php',
]);

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$fingerprint = hash('sha256', $token);
$authorized = hash_equals($fingerprint, $_SESSION['installer'] ?? '');
$message = '';
$complete = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    $action = $_POST['action'] ?? '';

    if (! is_string($csrf) || ! hash_equals($_SESSION['csrf'], $csrf)) {
        http_response_code(403);
        $message = 'La sesión ha caducado. Vuelve a abrir el asistente.';
    } elseif ($action === 'unlock') {
        if (is_string($_POST['token'] ?? null) && hash_equals($token, $_POST['token'])) {
            session_regenerate_id(true);
            $_SESSION = ['installer' => $fingerprint, 'csrf' => bin2hex(random_bytes(32))];
            $authorized = true;
        } else {
            http_response_code(403);
            $message = 'El token no es válido.';
        }
    } elseif (! $authorized) {
        http_response_code(403);
        $message = 'Desbloquea el asistente para continuar.';
    } elseif (in_array($action, ['check', 'install'], true)) {
        try {
            require_once $root.'/vendor/autoload.php';
            $installer = new WebInstaller($root);
            $credentials = $installer->databaseSettings($_POST);

            if ($action === 'check') {
                $installer->checkDatabase($credentials);
                $message = 'Conexión correcta. El esquema está vacío.';
            } else {
                $installer->install($credentials, $_POST, $keyFile, $token);
                $_SESSION = [];
                session_destroy();
                $complete = true;
            }
        } catch (DomainException $error) {
            http_response_code(422);
            $message = $error->getMessage();
        } catch (Throwable) {
            http_response_code(422);
            $message = 'La operación no se completó. Comprueba los requisitos y el estado del esquema antes de volver a intentarlo.';
        }
    } else {
        http_response_code(400);
        $message = 'Selecciona una acción válida.';
    }
}

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$previous = static fn (string $key, string $default = ''): string => $escape(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar Laracloak</title>
    <style>
        :root { font: 16px/1.5 system-ui, sans-serif; color: #211b32; background: #f7f6fb; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 2rem 1rem; }
        main { max-width: 44rem; margin: auto; padding: clamp(1.2rem,4vw,2.4rem); border: 1px solid #e7e2ee; border-radius: 20px; background: #fff; }
        h1 { line-height: 1.15; margin-block: 0 .65rem; }
        p { color: #625a73; }
        form, fieldset, label { display: grid; gap: .55rem; }
        form { gap: 1rem; }
        fieldset { border: 1px solid #e7e2ee; border-radius: 12px; margin: 0; padding: 1rem; min-width: 0; }
        legend, label { font-weight: 650; }
        input, button { font: inherit; border: 1px solid #d5cce4; border-radius: 8px; padding: .6rem .75rem; min-width: 0; }
        button { cursor: pointer; background: #6536bd; color: white; font-weight: 650; }
        button.secondary { background: #f1eafb; color: #51269e; }
        :focus-visible { outline: 2px solid #6536bd; outline-offset: 3px; }
        .message { padding: .7rem; background: #f1eafb; border-radius: 8px; color: #412477; }
        .fields { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,14rem),1fr)); gap: .8rem; }
    </style>
</head>
<body>
<main>
    <h1>Instalar Laracloak</h1>
    <?php if ($message !== ''): ?><p class="message" role="status"><?= $escape($message) ?></p><?php endif ?>
    <?php if ($complete): ?>
        <p>Instalación completada.</p>
        <a href="./login">Iniciar sesión</a>
    <?php elseif (! $authorized): ?>
        <p>Introduce el token temporal creado por el operador del servidor.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
            <label>Token de instalación<input name="token" type="password" maxlength="64" required autocomplete="off"></label>
            <button type="submit" name="action" value="unlock">Desbloquear</button>
        </form>
    <?php else: ?>
        <p>Prepara un esquema vacío en MySQL o MariaDB y un usuario con permisos sobre ese esquema.</p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $escape($_SESSION['csrf']) ?>">
            <fieldset>
                <legend>Conexión a la base de datos</legend>
                <div class="fields">
                    <label>Servidor<input name="db_host" value="<?= $previous('db_host', 'localhost') ?>" required></label>
                    <label>Puerto<input name="db_port" type="number" min="1" max="65535" value="<?= $previous('db_port', '3306') ?>" required></label>
                    <label>Base de datos<input name="db_name" value="<?= $previous('db_name') ?>" required></label>
                    <label>Usuario<input name="db_user" value="<?= $previous('db_user') ?>" required></label>
                    <label>Contraseña<input name="db_pass" type="password" autocomplete="off"></label>
                </div>
                <button class="secondary" type="submit" name="action" value="check" formnovalidate>Probar conexión</button>
            </fieldset>
            <fieldset>
                <legend>Aplicación y cuenta inicial</legend>
                <label>URL pública HTTPS<input name="app_url" type="url" value="<?= $previous('app_url') ?>" required></label>
                <label>Correo de administrador<input name="admin_email" type="email" value="<?= $previous('admin_email') ?>" required></label>
                <label>Contraseña inicial<input name="admin_password" type="password" minlength="16" maxlength="72" autocomplete="new-password" required></label>
            </fieldset>
            <button type="submit" name="action" value="install">Instalar Laracloak</button>
        </form>
    <?php endif ?>
</main>
</body>
</html>
