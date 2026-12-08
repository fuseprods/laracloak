import json
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from validate_translations import validate


class TranslationValidationTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        for directory in ['lang', 'resources/js/panel', 'resources/views/panel/pages/partials']:
            (self.root / directory).mkdir(parents=True, exist_ok=True)
        self.catalog({'Hello :name': 'Hello :name'}, {'Hello :name': 'Hola :name'})
        (self.root / 'resources/js/panel/page-builder.js').write_text("this.__('Hello :name')", encoding='utf-8')
        self.bridge = self.root / 'resources/views/panel/pages/partials/page-builder-translations.blade.php'
        self.bridge.write_text("__('Hello :name')", encoding='utf-8')

    def catalog(self, en, es):
        for locale, entries in [('en', en), ('es', es)]:
            (self.root / 'lang' / f'{locale}.json').write_text(json.dumps(entries), encoding='utf-8')

    def test_valid_catalogs_and_bridge(self):
        self.assertEqual([], validate(self.root))

    def test_duplicate_keys_are_not_silently_discarded(self):
        (self.root / 'lang/en.json').write_text('{"Hello :name":"Hello :name","Hello :name":"Duplicate :name"}', encoding='utf-8')
        self.assertTrue(any('duplicate' in error for error in validate(self.root)))

    def test_missing_keys_and_replacements(self):
        self.catalog({'Hello :name': 'Hello :name'}, {'Hello :name': 'Hola', 'New': 'Nuevo'})
        errors = validate(self.root)
        self.assertTrue(any('placeholder' in error for error in errors))
        self.assertTrue(any('missing catalog' in error for error in errors))

    def test_missing_javascript_bridge(self):
        self.bridge.write_text('', encoding='utf-8')
        self.assertTrue(any('Editor bridge' in error for error in validate(self.root)))
