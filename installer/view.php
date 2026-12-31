<?php
$progress = ['proof' => 1, 'location' => 2, 'verify' => 2, 'move' => 2, 'database' => 3, 'stopped' => 3, 'done' => 4];
?>
<!doctype html>
<html lang="<?= $es ? 'es' : 'en' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $t('Install Laracloak', 'Instalar Laracloak') ?></title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f5f4fa;color:#231c38;font:1rem/1.5 system-ui,sans-serif}
main{width:min(42rem,94%);margin:4vh auto;background:white;border-radius:1.4rem;padding:clamp(1rem,5vw,2.4rem);box-shadow:0 12px 45px #37276910}
header,.brand{display:flex;align-items:center;justify-content:space-between;gap:.6rem}
.brand{font-size:1.15rem;font-weight:750}
a{color:#5935ad}
nav a{padding:.35rem}
progress{display:block;width:100%;margin:1.5rem 0;height:.55rem;accent-color:#6639cd}
h1{font-size:clamp(1.45rem,5vw,2rem);line-height:1.2;letter-spacing:-.03em;margin:.5rem 0}
p,small{color:#514768}
form,label,.fields{display:grid;gap:.5rem;min-width:0}
form{gap:1.1rem}
.fields{grid-template-columns:repeat(auto-fit,minmax(min(14rem,100%),1fr));gap:1rem}
input,button,code,.button{font:inherit;padding:.75rem;border-radius:.65rem;min-width:0}
input{border:1px solid #c8c0da;width:100%}
button,.button{font-weight:650;background:#5935ad;color:white;border:0;cursor:pointer;text-align:center;text-decoration:none}
button:disabled{opacity:.55;cursor:wait}
code,.note,.secondary{background:#f2effc;color:#422985}
code{display:block;font-family:monospace;overflow-wrap:anywhere;user-select:all}
.note,details{border-radius:.7rem;padding:1rem}
details{border:1px solid #dfd7f0}
summary{cursor:pointer;font-weight:650}
.check{display:flex;align-items:flex-start}
.check input{width:1.2rem;height:1.2rem;flex:none}
:focus-visible{outline:3px solid #9265e9;outline-offset:3px}
</style>
</head>
<body>
<main>
<header>
<div class="brand"><img src="images/favicon-escudo.png" width="30" height="30" alt="">Laracloak</div>
<?php if (!in_array($step, ['done', 'stopped'], true)): ?>
<nav><a href="?lang=es" lang="es">ES</a><a href="?lang=en" lang="en">EN</a></nav>
<?php endif ?>
</header>
<progress max="4" value="<?= $progress[$step] ?>" aria-label="<?= $t('Setup', 'Instalación') ?>"></progress>
<?php if ($message): ?><p class="note" role="status"><?= escape($message) ?></p><?php endif ?>
<?php if ($step === 'done'): ?>
<h1><?= $t('Your site is ready', 'Tu sitio está listo') ?></h1>
<code><?= escape($plan['root']) ?></code>
<p><?= $t('Delete any remaining ZIP and installer files. Keep a private backup of the application and its .env file.', 'Elimina el ZIP y los archivos del instalador que queden. Guarda una copia privada de la aplicación y su archivo .env.') ?></p>
<?php foreach (['lc-install.php','lc-setup.php'] as $file): if (is_file(__DIR__.'/'.$file)): ?><code><?= $file ?></code><?php endif; endforeach ?>
<p><?= $t('Keep lc-site.php and .lc-installed in place.', 'Conserva lc-site.php y .lc-installed en su ubicación.') ?></p>
<a class="button" href="./login"><?= $t('Sign in', 'Iniciar sesión') ?></a>
<?php elseif ($step === 'stopped'): ?>
<h1><?= $t('Setup locked', 'Instalación bloqueada') ?></h1>
<code><?= escape($plan['root']) ?></code>
<p><?= $t('Preserve the application, environment and database. Review the migration state before recovery.', 'Conserva la aplicación, el entorno y la base de datos. Revisa las migraciones antes de recuperar el sitio.') ?></p>
<?php else: ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
<?php if ($step === 'proof'): ?>
<h1><?= $t('Verify site ownership', 'Verifica el control del sitio') ?></h1>
<p><?= $t('New installations only. In the file manager, create an empty file beside lc-install.php with this exact name within 30 minutes.', 'Solo para instalaciones nuevas. En el gestor de archivos, crea un archivo vacío junto a lc-install.php con este nombre exacto antes de 30 minutos.') ?></p>
<code><?= escape($_SESSION['proof']) ?></code>
<button name="action" value="unlock"><?= $t('Verify file', 'Verificar archivo') ?></button>
<?php elseif ($errors): ?>
<h1><?= $t('Requirements', 'Requisitos pendientes') ?></h1>
<p><?= escape(implode(', ', $errors)) ?></p>
<a href="lc-install.php"><?= $t('Check again', 'Comprobar de nuevo') ?></a>
<?php elseif ($step === 'location'): ?>
<h1><?= $t('Private folder', 'Carpeta privada') ?></h1>
<small><?= escape(PHP_VERSION) ?> · HTTPS · PDO MySQL</small>
<p><?= $t('Public files will stay here. The application will move alongside the web root, into a folder with a random name. Check that no other domain serves that location.', 'Los archivos públicos se quedan aquí. La aplicación se moverá junto a la raíz web, a una carpeta de nombre aleatorio. Comprueba que ningún otro dominio publique esa ubicación.') ?></p>
<code><?= escape(__DIR__) ?></code>
<code><?= escape($transfer->privateParent()) ?>/laracloak-…</code>
<label><?= $t('Optional parent folder', 'Carpeta contenedora opcional') ?>
<input name="container" maxlength="80" pattern="[a-zA-Z0-9_\-]+" placeholder="<?= $t('Leave empty for automatic setup', 'Deja en blanco para la ubicación automática') ?>">
<small><?= $t('If necessary, create a folder next to the web root and enter just its name.', 'Si hace falta, crea una carpeta junto a la raíz web e indica solo su nombre.') ?></small></label>
<label class="check"><input name="private_confirm" type="checkbox" value="yes"><?= $t('I confirm that no site publishes the private location.', 'Confirmo que ningún sitio publica la ubicación privada.') ?></label>
<details>
<summary><?= $t('My host blocks private folders', 'Mi hosting bloquea las carpetas privadas') ?></summary>
<p><?= $t('Ask your provider for access outside the web root. Only as a last resort, keep the application inside the site with HTTP access denied. Changes to server rules or other domains may expose your data.', 'Pide al proveedor acceso fuera de la raíz pública. Solo como último recurso, conserva la aplicación en el sitio con el acceso HTTP denegado. Otros dominios o cambios en el servidor podrían exponer tus datos.') ?></p>
<label class="check"><input type="checkbox" name="protected" value="yes"><?= $t('I accept this risk and choose protected mode.', 'Acepto el riesgo y elijo el modo protegido.') ?></label>
</details>
<button name="action" value="prepare"><?= $t('Verify and move application', 'Comprobar y mover la aplicación') ?></button>
<?php elseif (in_array($step, ['move', 'verify'], true)): ?>
<h1><?= $step === 'move' ? $t('Moving files', 'Trasladando archivos') : $t('Verifying files', 'Verificando archivos') ?></h1>
<?php if (isset($_SESSION['cursor'])): ?><p><?= (int) $_SESSION['cursor'] ?> <?= $t('files verified', 'archivos verificados') ?></p><?php endif ?>
<button name="action" value="<?= $step ?>"><?= $t('Continue', 'Continuar') ?></button>
<?php if (!$message): ?><script nonce="<?= $nonce ?>">setTimeout(() => document.querySelector('button').click(), 250)</script><?php endif ?>
<?php else: ?>
<h1><?= $t('Configure your site', 'Configura tu sitio') ?></h1>
<code><?= escape($plan['root']) ?></code>
<?php if ($plan['protected']): ?>
<p id="status" role="status" class="note"><?= $t('Verifying HTTP protection. JavaScript is required.', 'Verificando la protección HTTP. Es necesario activar JavaScript.') ?></p>
<input type="hidden" name="probe">
<?php endif ?>
<fieldset class="fields" style="border:0;padding:0;min-width:0;margin:0" <?= $plan['protected'] ? 'disabled' : '' ?>>
<legend><?= $t('Empty MySQL or MariaDB database', 'Base de datos MySQL o MariaDB vacía') ?></legend>
<?php foreach ([
    'db_host' => [$t('Host', 'Servidor'), 'localhost'], 'db_port' => [$t('Port', 'Puerto'), '3306'],
    'db_name' => [$t('Database', 'Base de datos'), ''], 'db_user' => [$t('User', 'Usuario'), ''],
] as $key => [$label, $default]): ?>
<label><?= $label ?><input name="<?= $key ?>" value="<?= escape(field($key) ?: $default) ?>" required></label>
<?php endforeach ?>
<label><?= $t('Database password', 'Contraseña de la base de datos') ?><input type="password" name="db_pass" autocomplete="off"></label>
<button name="action" class="secondary" value="check" formnovalidate><?= $t('Test connection', 'Probar conexión') ?></button>
</fieldset>
<label>URL<input name="app_url" value="<?= escape($url) ?>" readonly></label>
<label><?= $t('Administrator email', 'Correo del administrador') ?><input type="email" name="admin_email" value="<?= escape(field('admin_email')) ?>" required></label>
<label><?= $t('Administrator password (16–72 bytes)', 'Contraseña del administrador (16–72 bytes)') ?><input name="admin_password" type="password" autocomplete="new-password" minlength="16" maxlength="72" required></label>
<button name="action" value="install" <?= $plan['protected'] ? 'disabled' : '' ?>><?= $t('Install Laracloak', 'Instalar Laracloak') ?></button>
<?php endif ?>
</form>
<?php if ($step === 'database' && $plan['protected'] && !$errors): ?>
<script nonce="<?= $nonce ?>">
const form = document.querySelector('form');
const statusBox = document.querySelector('#status');
const request = path => fetch('./' + path + '?verify=' + crypto.randomUUID(), {cache:'no-store',redirect:'error',credentials:'omit'});
async function verify() {
    try {
        const control = await request('robots.txt');
        if (control.status !== 200 || (await control.text()) !== <?= json_encode(file_get_contents(__DIR__.'/robots.txt'), JSON_HEX_TAG) ?>) throw Error();
        for (const file of ['composer.json','lc-package.json','vendor/autoload.php','bootstrap/app.php', 'lc-probe.txt','storage/logs/lc-probe.log']) {
            if ((await request(<?= json_encode($plan['name'].'/') ?> + file)).status !== 403) throw Error();
        }
        form.elements.probe.value = <?= json_encode($_SESSION['probe']) ?>;
        form.querySelector('fieldset').disabled = form.querySelector('[value=install]').disabled = false;
        statusBox.textContent = <?= json_encode($t('Protected mode verified for this address.', 'Modo protegido verificado para esta dirección.')) ?>;
        return true;
    } catch {
        form.elements.probe.value = '';
        form.querySelector('fieldset').disabled = form.querySelector('[value=install]').disabled = true;
        statusBox.textContent = <?= json_encode($t('Protection failed. Stop and contact your host.', 'Falló la protección. Detente y consulta al proveedor.')) ?>;
        return false;
    }
}
verify();
form.addEventListener('submit', async event => {
    event.preventDefault();
    if (await verify()) {
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = event.submitter.value;
        form.append(action);
        form.submit();
    }
});
</script>
<?php endif; endif ?>
</main>
</body>
</html>
