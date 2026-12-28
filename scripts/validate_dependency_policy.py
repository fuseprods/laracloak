"""Offline pin checks; Dependabot enforces release age for routine updates."""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]


def validate(root=ROOT):
    errors = []
    package = json.loads((root / 'package.json').read_text(encoding='utf-8'))
    lock = json.loads((root / 'package-lock.json').read_text(encoding='utf-8'))
    for section in ('dependencies', 'devDependencies'):
        for name, version in package.get(section, {}).items():
            if not re.fullmatch(r'\d+\.\d+\.\d+', version):
                errors.append(f'{name}: an exact stable version is required, got {version}')
            installed = lock['packages'].get('node_modules/' + name, {}).get('version')
            if version != installed or lock['packages'][''].get(section, {}).get(name) != version:
                errors.append(f'{name}: manifest and lockfile disagree')
    for path in (root / '.github/workflows').glob('*.yml'):
        for number, line in enumerate(path.read_text(encoding='utf-8').splitlines(), 1):
            action = re.search(r'\buses:\s*(\S+)', line)
            if action and not action[1].startswith('./') and not re.fullmatch(r'[^@]+@[a-f0-9]{40}', action[1]):
                errors.append(f'{path.name}:{number}: pin the action to its full commit SHA')
            image = re.search(r'\bimage:\s*(\S+)', line)
            if image and not image[1].startswith('${{') and not re.fullmatch(r'[^@]+:\d+\.\d+\.\d+(?:\.\d+)?@sha256:[a-f0-9]{64}', image[1]):
                errors.append(f'{path.name}:{number}: pin the database image version and digest')
    dependabot = (root / '.github/dependabot.yml').read_text(encoding='utf-8')
    for entry in dependabot.split('  - package-ecosystem:')[1:]:
        ecosystem = entry.splitlines()[0].strip()
        if ecosystem in ('composer', 'npm') and 'applies-to: security-updates' not in entry:
            errors.append(f'Dependabot {ecosystem}: group security updates to avoid partial fixes')
        if not re.search(r'cooldown:\s*\n\s+default-days: 7\b', entry):
            errors.append(f'Dependabot {entry.splitlines()[0]}: seven-day cooldown required')
    return errors


if __name__ == '__main__':
    failures = validate()
    if failures:
        raise SystemExit('\n'.join(failures))
    print('Direct npm versions, lockfile, action SHAs, image digests and Dependabot cooldown are valid.')
