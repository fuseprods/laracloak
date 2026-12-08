"""Verify native adapters stay aligned and cannot silently broaden role permissions."""
import importlib.util
from pathlib import Path
import shutil
import tempfile
import unittest
from unittest.mock import patch

SPEC = importlib.util.spec_from_file_location("agents", Path(__file__).parents[1] / "validate_agent_config.py")
agents = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(agents)


class AgentConfigurationTests(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.addCleanup(self.directory.cleanup)
        self.root = Path(self.directory.name)
        for directory in (".agents", ".codex/agents", ".claude/agents", ".claude/skills"):
            shutil.copytree(agents.ROOT / directory, self.root / directory)
        (self.root / "CLAUDE.md").write_text("@AGENTS.md\n", encoding="utf-8")

    def validate(self):
        with patch.object(agents, "ROOT", self.root):
            agents.main()

    def test_all_roles_and_adapters_validate(self):
        self.validate()

    def test_missing_native_profile_fails(self):
        (self.root / ".codex/agents/laracloak-quality-review.toml").unlink()
        with self.assertRaises(ValueError):
            self.validate()

    def test_reviewer_write_tools_cannot_be_added(self):
        path = self.root / ".claude/agents/laracloak-quality-review.md"
        path.write_text(path.read_text(encoding="utf-8").replace("tools: Read, Grep, Glob", "tools: Read, Grep, Glob, Write"), encoding="utf-8")
        with self.assertRaises(ValueError):
            self.validate()

    def test_codex_permission_or_model_overrides_are_rejected(self):
        path = self.root / ".codex/agents/laracloak-quality-review.toml"
        for override in ('sandbox_mode = "danger-full-access"', 'model = "fixed-model"'):
            original = path.read_text(encoding="utf-8")
            path.write_text(original + "\n" + override + "\n", encoding="utf-8")
            with self.subTest(override=override), self.assertRaises(ValueError):
                self.validate()
            path.write_text(original, encoding="utf-8")

    def test_missing_canonical_role_or_stale_description_fails(self):
        role = self.root / ".agents/roles/laracloak-quality-review.md"
        role.write_text(role.read_text(encoding="utf-8").replace("description: ", "description: Outdated "), encoding="utf-8")
        with self.assertRaises(ValueError):
            self.validate()
