import hashlib
import json
from pathlib import Path
import tempfile
import unittest
from zipfile import ZipFile

from scripts import package_installer as installer


class InstallerPackageTest(unittest.TestCase):
    def test_only_the_production_tree_and_new_site_bootstrap_are_published(self):
        with tempfile.TemporaryDirectory() as work:
            source = Path(work, 'source')
            for name in installer.PRIVATE:
                path = source / name
                if name in ('artisan', 'composer.json', 'composer.lock', 'LICENSE'):
                    path.touch()
                else:
                    path.mkdir(parents=True)
            for name in ('public/index.php', 'public/lc-install.php', 'public/.htaccess',
                         'public/build/manifest.json', 'vendor/autoload.php',
                         'storage/installed.lock', '.env', 'storage/app/private/install.key',
                         'storage/logs/app.log', 'database/previous.sqlite', 'node_modules/dev.js'):
                path = source / name
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(b'fixture')
            for name in ('installer/index.php', 'installer/private.htaccess',
                         'installer/setup.php', 'installer/view.php', 'installer/Transfer.php',
                         'app/Support/FreshInstallation.php'):
                path = source / name
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes((installer.ROOT / name).read_bytes())
            output = Path(work, 'package.zip')
            installer.build(source, output, 'test')
            with ZipFile(output) as archive:
                manifest = archive.read('installation/lc-package.json')
                data = json.loads(manifest)
                self.assertEqual('test', data['version'])
                self.assertIn(hashlib.sha256(manifest).hexdigest().encode(), archive.read('lc-install.php'))
                self.assertIn(b'class Transfer', archive.read('lc-install.php'))
                self.assertIn(b'class FreshInstallation', archive.read('lc-install.php'))
                self.assertIn(b'lc-site.php', archive.read('index.php'))
                self.assertEqual(archive.read('installation/.htaccess').strip(), b'Require all denied')
                for name, digest in data['files'].items():
                    self.assertEqual(hashlib.sha256(archive.read(name)).hexdigest(), digest)
                    self.assertEqual(archive.getinfo(name).external_attr >> 16 & 0o777, 0o644)
                for name in archive.namelist():
                    self.assertNotIn(Path(name).name, {'.env', 'installed.lock', 'install.key', 'app.log',
                                                      'previous.sqlite', 'dev.js', 'lc-site.php', '.lc-installed'})
