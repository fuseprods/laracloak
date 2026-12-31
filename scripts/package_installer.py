"""Build the shared-hosting ZIP from a clean commit, never from a live site."""
import hashlib
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
import zipfile

ROOT = Path(__file__).resolve().parents[1]
PRIVATE = ("app", "bootstrap", "config", "database/migrations", "database/seeders",
           "lang", "resources", "routes", "vendor", "artisan", "composer.json",
           "composer.lock", "LICENSE")
EMPTY = ("bootstrap/cache", "storage/app/private", "storage/app/public",
         "storage/framework/cache/data", "storage/framework/sessions",
         "storage/framework/views", "storage/logs")


def git(*args):
    return subprocess.check_output(["git", *args], cwd=ROOT, text=True).strip()


def write(archive, name, content):
    entry = zipfile.ZipInfo(name)
    entry.create_system = 3
    entry.external_attr = 0o100644 << 16
    archive.writestr(entry, content, compress_type=zipfile.ZIP_DEFLATED)


def build(source, output, revision):
    files = {}
    for folder in (*PRIVATE, "public"):
        path = source / folder
        if not path.exists():
            raise ValueError(f"Missing package component {folder}")
        for item in ([path] if path.is_file() else path.rglob("*")):
            if item.is_symlink():
                raise ValueError("Symlinks cannot be packaged")
            if not item.is_file() or item.name == ".gitignore":
                continue
            if item.name.startswith(".env") or item.name in ("installed.lock", "install.key", "hot"):
                raise ValueError("Unexpected local state in package")
            name = item.relative_to(source).as_posix()
            if folder == "public":
                name = name.removeprefix("public/")
                if name in ("index.php", "lc-install.php"):
                    continue
            else:
                name = "installation/" + name
            files[name] = item

    for name in ("build/manifest.json", "installation/vendor/autoload.php", ".htaccess"):
        if name not in files:
            raise ValueError(f"Missing {name}")

    files["index.php"] = source / "installer/index.php"
    files["installation/.htaccess"] = source / "installer/private.htaccess"
    hashes = {}
    with zipfile.ZipFile(output, "w", zipfile.ZIP_DEFLATED) as archive:
        for folder in EMPTY:
            archive.mkdir("installation/" + folder, 0o755)
        for name, path in sorted(files.items()):
            content = path.read_bytes()
            hashes[name] = hashlib.sha256(content).hexdigest()
            write(archive, name, content)
        for name in ("installation/lc-probe.txt", "installation/storage/logs/lc-probe.log"):
            write(archive, name, b"Laracloak")
            hashes[name] = hashlib.sha256(b"Laracloak").hexdigest()
        manifest = json.dumps({"version": revision, "files": hashes}, separators=(",", ":")).encode()
        write(archive, "installation/lc-package.json", manifest)
        wizard = (source / "installer/setup.php").read_text(encoding="utf-8")
        for marker, path in (("/* transfer */", "installer/Transfer.php"),
                             ("/* guard */", "app/Support/FreshInstallation.php"),
                             ("/* view */", "installer/view.php")):
            snippet = (source / path).read_text(encoding="utf-8").removeprefix("<?php")
            wizard = wizard.replace(marker, snippet.replace("namespace App\\Support;", ""))
        write(archive, "lc-install.php", wizard.replace("@MANIFEST@", hashlib.sha256(manifest).hexdigest()))


def main():
    if git("status", "--porcelain"):
        raise SystemExit("Package a clean commit.")
    revision = git("rev-parse", "HEAD")
    target = ROOT / "dist/laracloak.zip"
    target.parent.mkdir(exist_ok=True)
    with tempfile.TemporaryDirectory() as temp:
        source = Path(temp, "source")
        snapshot = Path(temp, "source.zip")
        git("archive", "--format=zip", "--output", str(snapshot), revision)
        with zipfile.ZipFile(snapshot) as archive:
            archive.extractall(source)
        for tool, *args in (("composer", "install", "--no-dev", "--prefer-dist", "--no-interaction",
                             "--no-scripts", "--no-plugins", "--optimize-autoloader"),
                            ("npm", "ci"), ("npm", "run", "build")):
            subprocess.run([shutil.which(tool) or tool, *args], cwd=source, check=True)
        package = Path(temp, "laracloak.zip")
        build(source, package, revision)
        shutil.copyfile(package, target)
    print(f"{target} ({revision})")


if __name__ == "__main__":
    main()
