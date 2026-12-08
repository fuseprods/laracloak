"""Validate the EN/ES catalogs and the JavaScript editor's translation bridge."""

import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CALL = re.compile(r'''(?:\b__|\btrans_choice)\(\s*(['"])((?:\\.|(?!\1).)*?)\1''')
PLACEHOLDER = re.compile(r"(?<![A-Za-z0-9_]):[A-Za-z_][A-Za-z0-9_]*")


def keys_in(text):
    return {match.group(2).replace("\\'", "'") for match in CALL.finditer(text)}


def validate(root=ROOT):
    errors = []
    catalogs = {}
    for locale in ("en", "es"):
        def pairs(items):
            result = {}
            for key, value in items:
                if key in result:
                    errors.append(f"{locale}: duplicate key {key!r}")
                if not isinstance(value, str):
                    errors.append(f"{locale}: non-string value for {key!r}")
                elif set(PLACEHOLDER.findall(key)) != set(PLACEHOLDER.findall(value)):
                    errors.append(f"{locale}: placeholder mismatch for {key!r}")
                result[key] = value
            return result

        catalogs[locale] = json.loads(
            (root / "lang" / f"{locale}.json").read_text(encoding="utf-8-sig"),
            object_pairs_hook=pairs,
        )

    for locale, other in (("en", "es"), ("es", "en")):
        for key in catalogs[other].keys() - catalogs[locale].keys():
            errors.append(f"{locale}: missing catalog key {key!r}")

    paths = list((root / "resources/views").rglob("*.blade.php"))
    paths += list((root / "resources/js").rglob("*.js"))
    for directory in ("app/Http/Controllers", "app/Services", "app/Policies"):
        paths += list((root / directory).rglob("*.php"))
    for path in paths:
        relative = path.relative_to(root).as_posix()
        # Historical unrouted templates are inventoried in docs/testing.md.
        if "/panel/pages/" in relative and "/partials/" not in relative:
            continue
        for key in keys_in(path.read_text(encoding="utf-8-sig")):
            # Structured PHP error catalogs are checked by Laravel's feature tests.
            if key.startswith("errors."):
                continue
            for locale, catalog in catalogs.items():
                if key not in catalog:
                    errors.append(f"{relative}: {key!r} absent from {locale}")

    bridge = root / "resources/views/panel/pages/partials/page-builder-translations.blade.php"
    builder = root / "resources/js/panel/page-builder.js"
    for key in keys_in(builder.read_text(encoding="utf-8")) - keys_in(bridge.read_text(encoding="utf-8")):
        errors.append(f"Editor bridge: missing {key!r}")
    return errors


if __name__ == "__main__":
    failures = validate()
    if failures:
        raise SystemExit("\n".join(failures))
    print("EN/ES catalogs, placeholders and editor bridge are consistent.")
