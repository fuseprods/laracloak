"""Workflow behavior without network, user credentials or application database access."""
import argparse
from copy import deepcopy
from datetime import datetime, timedelta, timezone
import importlib.util
import json
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest
from unittest.mock import Mock, patch

SPEC = importlib.util.spec_from_file_location("delivery", Path(__file__).parents[1] / "workflow.py")
wf = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(wf)
CONFIG = json.loads(wf.CONFIG.read_text(encoding="utf-8"))
SHA = "a" * 40


def sample():
    data = {"issue": 15, "documentation": {"impact": "none", "note": "Internal helper change with no user-facing behavior impact."},
            "validation": {"sha": SHA, "at": (datetime.now(timezone.utc) - timedelta(minutes=1)).isoformat(),
                           "tools": {"python": "3.13"}, "commands": [{"argv": ["python", "-m", "unittest"], "exit_code": 0}]}}
    issue = {"number": 15, "state": "open", "html_url": "https://github.com/fuseprods/laracloak/issues/15",
             "repository_url": "https://api.github.com/repos/fuseprods/laracloak", "labels": []}
    pr = {"number": 16, "html_url": "https://github.com/fuseprods/laracloak/pull/16", "draft": False, "state": "open",
          "head": {"ref": "ci/15-delivery", "sha": SHA, "repo": {"full_name": CONFIG["repository"]}},
          "base": {"ref": "main"}, "user": {"login": "fuseprods"}}
    pr["body"] = body(data)
    return data, issue, pr


def body(data):
    return "Current behavior and validation.\n\nCloses #15\n\n<!-- laracloak-workflow\n" + json.dumps(data) + "\n-->"


class TraceabilityTests(unittest.TestCase):
    def setUp(self):
        self.data, self.issue, self.pr = sample()

    def check(self, files=()):
        self.pr["body"] = body(self.data)
        return wf.check_traceability(CONFIG, self.pr, self.issue, files)

    def test_valid_feature_without_doc_impact_is_explicit(self):
        self.assertEqual(self.check()["issue"], 15)

    def test_missing_and_duplicate_metadata_fail(self):
        for value in ("", body(self.data) + body(self.data)):
            with self.subTest(value=value), self.assertRaises(wf.WorkflowError):
                wf.metadata(value)

    def test_wrong_issue_or_repository_or_closed_issue_fail(self):
        for key, value in (("number", 16), ("repository_url", "https://api.github.com/repos/other/repo"), ("state", "closed"), ("pull_request", {})):
            with self.subTest(key=key), patch.dict(self.issue, {key: value}), self.assertRaises(wf.WorkflowError):
                self.check()

    def test_issue_number_cannot_be_a_path_or_boolean(self):
        for value in ("15/../../secrets", True, -1):
            self.data["issue"] = value
            with self.subTest(value=value), self.assertRaises(wf.WorkflowError):
                wf.primary_issue(body(self.data))

    def test_wrong_branch_issue_and_wrong_base_fail(self):
        for branch in ("main", "ci/14-delivery", "ci/15-Delivery", "develop"):
            self.pr["head"]["ref"] = branch
            with self.subTest(branch=branch), self.assertRaises(wf.WorkflowError):
                self.check()
        self.pr["head"]["ref"] = "ci/15-delivery"
        self.pr["base"]["ref"] = "develop"
        with self.assertRaises(wf.WorkflowError):
            self.check()

    def test_dependabot_exception_requires_actual_bot_author(self):
        self.pr["head"]["ref"] = "dependabot/npm_and_yarn/example-1.0.1"
        with self.assertRaises(wf.WorkflowError):
            self.check()
        self.pr["user"]["login"] = "dependabot[bot]"
        self.check()

    def test_stale_sha_and_failed_or_empty_commands_fail(self):
        for field, value in (("sha", "b" * 40), ("commands", []),
                             ("commands", [{"argv": ["python"], "exit_code": 1}]),
                             ("commands", [{"argv": ["python"], "exit_code": False}]), ("tools", {})):
            with self.subTest(field=field), patch.dict(self.data["validation"], {field: value}), self.assertRaises(wf.WorkflowError):
                self.check()

    def test_unzoned_future_and_invalid_time_fail(self):
        for value in ("2026-01-01T00:00:00", "not-a-date", (datetime.now(timezone.utc) + timedelta(days=1)).isoformat()):
            self.data["validation"]["at"] = value
            with self.subTest(value=value), self.assertRaises(wf.WorkflowError):
                self.check()

    def test_documentation_updated_requires_real_guides_and_pair(self):
        self.data["documentation"]["impact"] = "updated"
        with self.assertRaises(wf.WorkflowError):
            self.check(["scripts/workflow.py"])
        with tempfile.TemporaryDirectory() as directory, patch.object(wf, "ROOT", Path(directory)):
            counterpart = Path(directory) / "docs/es/example.md"
            counterpart.parent.mkdir(parents=True)
            counterpart.write_text("Example", encoding="utf-8")
            with self.assertRaises(wf.WorkflowError):
                self.check(["docs/example.md"])
            self.check(["docs/example.md", "docs/es/example.md"])

    def test_documentation_none_cannot_hide_guide_edits(self):
        with self.assertRaises(wf.WorkflowError):
            self.check(["docs/example.md"])
        self.data["documentation"]["note"] = "No"
        with self.assertRaises(wf.WorkflowError):
            self.check()

    def test_payload_commands_are_never_executed_by_validator(self):
        self.data["validation"]["commands"][0]["argv"] = ["malicious-data-only", "$(never-execute)"]
        with patch.object(wf.subprocess, "run") as execute:
            self.check()
            execute.assert_not_called()


class RemoteLifecycleTests(unittest.TestCase):
    def setUp(self):
        self.data, self.issue, self.pr = sample()
        self.hub = Mock()
        self.hub.write.side_effect = lambda description, callback: callback()
        self.hub.issue.return_value = self.issue
        self.hub.require_item.return_value = {"id": "ITEM"}

    def test_register_resume_does_not_duplicate_or_reset_status(self):
        self.issue["body"] = "Scope\n<!-- laracloak-work: stable-key -->"
        self.hub.pages.return_value = [self.issue]
        self.hub.item.return_value = {"id": "ITEM", "fieldValues": {"nodes": [
            {"field": {"name": field}, "name": name} for field, name in
            (("Status", "In progress"), ("Priority", "P1"), ("Area", "CI/CD"))]}}
        args = argparse.Namespace(key="stable-key", area="CI/CD", priority="P2")
        wf.register(args, self.hub, CONFIG)
        self.hub.api.assert_not_called()
        self.hub.set_field.assert_not_called()

    def test_register_preview_never_calls_mutation(self):
        hub = wf.GitHub(CONFIG, apply=False)
        with patch.object(hub, "pages", return_value=[]), patch.object(hub, "api") as api, tempfile.TemporaryDirectory() as directory:
            path = Path(directory) / "issue.md"
            path.write_text("Goal, acceptance, docs, validation", encoding="utf-8")
            args = argparse.Namespace(key="stable-key", title="Task", body_file=str(path), area="CI/CD", priority="P2", kind="task")
            wf.register(args, hub, CONFIG)
            api.assert_not_called()

    def test_github_unavailable_stops_before_starting_branch(self):
        self.hub.issue.side_effect = wf.WorkflowError("Network unavailable")
        with patch.object(wf, "clean"), patch.object(wf, "ensure_remote"), patch.object(wf, "git") as git:
            with self.assertRaises(wf.WorkflowError):
                wf.start(argparse.Namespace(issue=15, type="ci", slug="delivery"), self.hub, CONFIG)
            git.assert_not_called()
            self.hub.write.assert_not_called()

    def test_missing_project_item_stops_work(self):
        hub = wf.GitHub(CONFIG)
        with patch.object(hub, "item", return_value=None), self.assertRaises(wf.WorkflowError):
            hub.require_item(self.issue)

    def test_project_item_lookup_paginates(self):
        hub = wf.GitHub(CONFIG)
        pages = [{"node": {"items": {"nodes": [], "pageInfo": {"hasNextPage": True, "endCursor": "next"}}}},
                 {"node": {"items": {"nodes": [{"id": "ITEM", "content": {"url": self.issue["html_url"]}}],
                                     "pageInfo": {"hasNextPage": False, "endCursor": None}}}}]
        with patch.object(hub, "project", return_value={"id": "PROJECT"}), patch.object(hub, "graphql", side_effect=pages) as query:
            self.assertEqual(hub.item(self.issue)["id"], "ITEM")
            self.assertEqual(query.call_args_list[1].args[1]["cursor"], "next")

    def test_api_error_categories_do_not_leak_raw_output(self):
        for stderr, expected in (("dial tcp private.example:443 socket denied", "Network or sandbox"),
                                 ("GET /issues/403: dial tcp socket denied", "Network or sandbox"),
                                 ("HTTP 403 sensitive-token", "Authorization failed"),
                                 ("user rejected sensitive-payload", "User rejected")):
            result = subprocess.CompletedProcess(["gh"], 1, "", stderr)
            with self.subTest(stderr=stderr), patch.object(wf.subprocess, "run", return_value=result):
                with self.assertRaises(wf.WorkflowError) as raised:
                    wf.run(["gh", "api", "example"])
                self.assertIn(expected, str(raised.exception))
                self.assertNotIn("sensitive", str(raised.exception))
                self.assertNotIn("private.example", str(raised.exception))

    def test_merge_requires_current_approved_sha_and_no_bypass(self):
        with patch.object(wf, "checked_pr", return_value=(self.pr, self.issue, {"id": "ITEM"})):
            with self.assertRaises(wf.WorkflowError):
                wf.merge(argparse.Namespace(pr=16, approved_sha="b" * 40), self.hub, CONFIG)
            self.hub.gh.assert_not_called()
            wf.merge(argparse.Namespace(pr=16, approved_sha=SHA), self.hub, CONFIG)
            arguments = self.hub.gh.call_args.args
            self.assertIn("--match-head-commit", arguments)
            self.assertNotIn("--admin", arguments)

    def test_pending_or_failed_gates_block_review(self):
        self.hub.api.return_value = self.pr
        self.hub.pages.return_value = []
        for bucket in ("pending", "fail", "cancel", "skipping"):
            self.hub.gh.return_value = [{"name": "Quality gate", "bucket": "pass"}, {"name": "Work traceability", "bucket": bucket}]
            with self.subTest(bucket=bucket), self.assertRaises(wf.WorkflowError):
                wf.checked_pr(16, self.hub, CONFIG)

    def test_failed_main_delivery_reopens_once_and_keeps_branches(self):
        self.pr.update(merged=True, merge_commit_sha="b" * 40)
        self.issue["state"] = "closed"
        self.hub.api.side_effect = [self.pr, {"workflow_runs": [{"id": 123, "status": "completed", "conclusion": "failure", "html_url": "https://github.com/run/123"}]}, {}, {}, {}]
        self.hub.pages.return_value = []
        with patch.object(wf, "git") as git, self.assertRaises(wf.WorkflowError):
            wf.finish(argparse.Namespace(pr=16), self.hub, CONFIG)
        git.assert_not_called()
        calls = self.hub.api.call_args_list
        self.assertTrue(any(c.args[1] == {"state": "open"} for c in calls if len(c.args) > 1))
        self.assertEqual(self.hub.set_field.call_args.args, ("ITEM", "Status", "In progress"))

    def test_repeat_failed_delivery_does_not_duplicate_comment(self):
        self.pr.update(merged=True, merge_commit_sha="b" * 40)
        self.issue["labels"] = [{"name": "blocked"}]
        self.hub.api.side_effect = [self.pr, {"workflow_runs": [{"id": 123, "status": "completed", "conclusion": "failure", "html_url": "https://github.com/run/123"}]}, {}]
        self.hub.pages.return_value = [{"body": "<!-- laracloak-delivery-failure:123 -->"}]
        with self.assertRaises(wf.WorkflowError):
            wf.finish(argparse.Namespace(pr=16), self.hub, CONFIG)
        self.assertFalse(any("/comments" in c.args[0] for c in self.hub.api.call_args_list))

    def test_pending_main_delivery_does_not_close_or_cleanup(self):
        self.pr.update(merged=True, merge_commit_sha="b" * 40)
        self.hub.api.side_effect = [self.pr, {"workflow_runs": []}]
        with patch.object(wf, "git") as git, self.assertRaises(wf.WorkflowError):
            wf.finish(argparse.Namespace(pr=16), self.hub, CONFIG)
        git.assert_not_called()
        self.hub.write.assert_not_called()

    def test_successful_run_with_skipped_pages_cannot_finish(self):
        self.pr.update(merged=True, merge_commit_sha="b" * 40)
        self.hub.api.side_effect = [self.pr, {"workflow_runs": [{"id": 123, "status": "completed", "conclusion": "success", "html_url": "https://github.com/run/123"}]}, {}, {}, {}]
        self.hub.pages.side_effect = [[{"name": "Quality gate", "conclusion": "success"}, {"name": "Publish documentation", "conclusion": "skipped"}], []]
        with patch.object(wf, "git") as git, self.assertRaisesRegex(wf.WorkflowError, "delivery failed"):
            wf.finish(argparse.Namespace(pr=16), self.hub, CONFIG)
        git.assert_not_called()
        self.assertEqual(self.hub.set_field.call_args.args, ("ITEM", "Status", "In progress"))


class TemporaryGitTests(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.root = Path(self.directory.name)
        self.patch = patch.object(wf, "ROOT", self.root)
        self.patch.start()
        # run()'s default cwd is fixed at import: route to this disposable repository.
        self.original_run = wf.run
        self.run_patch = patch.object(wf, "run", lambda argv, cwd=None, stdin=None: self.original_run(argv, cwd=self.root, stdin=stdin))
        self.run_patch.start()
        wf.git("init", "-b", "main")
        wf.git("config", "user.name", "Workflow fixture")
        wf.git("config", "user.email", "fixture@example.invalid")
        wf.git("remote", "add", "origin", "https://github.com/fuseprods/laracloak.git")
        wf.git("commit", "--allow-empty", "-m", "Fixture")
        wf.git("switch", "-c", "ci/15-delivery")
        self.commands = self.root / ".git/commands.json"

    def tearDown(self):
        self.run_patch.stop()
        self.patch.stop()
        self.directory.cleanup()

    def validate(self, command):
        self.commands.write_text(json.dumps([command]), encoding="utf-8")
        wf.validate(argparse.Namespace(commands_file=str(self.commands), tool_version=[]), Mock(), CONFIG)

    def test_real_validation_records_sha_and_failed_rerun_invalidates_it(self):
        self.validate([sys.executable, "-c", "raise SystemExit(0)"])
        sha = wf.git("rev-parse", "HEAD")
        path = wf.evidence_path(sha)
        self.assertEqual(json.loads(path.read_text())["sha"], sha)
        with self.assertRaises(wf.WorkflowError):
            self.validate([sys.executable, "-c", "raise SystemExit(2)"])
        self.assertFalse(path.exists())

    def test_dirty_checkout_is_preserved_and_refused(self):
        pending = self.root / "pending.txt"
        pending.write_text("Do not discard", encoding="utf-8")
        with self.assertRaises(wf.WorkflowError):
            self.validate([sys.executable, "-c", "raise SystemExit(0)"])
        self.assertEqual(pending.read_text(), "Do not discard")

    def test_new_commit_requires_new_evidence(self):
        self.validate([sys.executable, "-c", "raise SystemExit(0)"])
        wf.git("commit", "--allow-empty", "-m", "Changed after tests")
        self.assertFalse(wf.evidence_path(wf.git("rev-parse", "HEAD")).exists())

    def test_dependabot_existing_pr_keeps_bot_author(self):
        wf.git("branch", "-m", "dependabot/npm_and_yarn/example-1.0.1")
        wf.git("update-ref", "refs/remotes/origin/main", wf.git("rev-parse", "HEAD"))
        self.validate([sys.executable, "-c", "raise SystemExit(0)"])
        _, issue, pr = sample()
        pr["head"].update(sha=wf.git("rev-parse", "HEAD"), ref="dependabot/npm_and_yarn/example-1.0.1")
        pr["user"]["login"] = "dependabot[bot]"
        hub = Mock()
        hub.issue.return_value = issue
        hub.pages.return_value = [pr]
        hub.write.return_value = None
        prose = self.root / ".git/pr.md"
        prose.write_text("Dependency review", encoding="utf-8")
        args = argparse.Namespace(issue=15, title="Update dependency", body_file=str(prose), documentation="none",
                                  documentation_note="Development dependency with no guide changes required.")
        wf.prepare_pr(args, hub, CONFIG)
        self.assertTrue(hub.write.called)

    def test_other_active_worktree_is_not_deleted(self):
        target = self.root / ".git/other-worktree"
        wf.git("switch", "main")
        wf.git("worktree", "add", str(target), "ci/15-delivery")
        (target / "pending.txt").write_text("Other work", encoding="utf-8")
        _, issue, pr = sample()
        pr.update(merged=True, merge_commit_sha=wf.git("rev-parse", "HEAD"))
        pr["head"]["sha"] = wf.git("rev-parse", "ci/15-delivery")
        hub = Mock()
        hub.api.side_effect = [pr, {"workflow_runs": [{"id": 123, "status": "completed", "conclusion": "success"}]}]
        hub.pages.return_value = [{"name": name, "conclusion": "success"} for name in ("Quality gate", "Publish documentation")]
        hub.issue.return_value = issue
        hub.require_item.return_value = {"id": "ITEM"}
        with self.assertRaisesRegex(wf.WorkflowError, "another worktree"):
            wf.finish(argparse.Namespace(pr=16), hub, CONFIG)
        self.assertEqual(wf.git("branch", "--list", "ci/15-delivery").strip(), "+ ci/15-delivery")
        self.assertEqual((target / "pending.txt").read_text(), "Other work")

    def test_local_main_ahead_is_preserved_before_cleanup(self):
        integrated = wf.git("rev-parse", "HEAD")
        wf.git("update-ref", "refs/remotes/origin/main", integrated)
        wf.git("switch", "main")
        wf.git("commit", "--allow-empty", "-m", "Unpublished local work")
        unpublished = wf.git("rev-parse", "HEAD")
        wf.git("switch", "ci/15-delivery")
        _, issue, pr = sample()
        pr.update(merged=True, merge_commit_sha=integrated)
        pr["head"]["sha"] = integrated
        hub = Mock()
        hub.api.side_effect = [pr, {"workflow_runs": [{"id": 123, "status": "completed", "conclusion": "success"}]}]
        hub.pages.return_value = [{"name": name, "conclusion": "success"} for name in ("Quality gate", "Publish documentation")]
        hub.issue.return_value = issue
        hub.require_item.return_value = {"id": "ITEM"}
        hub.write.side_effect = lambda description, callback: callback()
        actual_git = wf.git
        with patch.object(wf, "git", side_effect=lambda *args: "" if args == ("fetch", "origin") else actual_git(*args)):
            with self.assertRaisesRegex(wf.WorkflowError, "unpublished"):
                wf.finish(argparse.Namespace(pr=16), hub, CONFIG)
        self.assertEqual(wf.git("rev-parse", "main"), unpublished)
        self.assertEqual(wf.git("branch", "--show-current"), "ci/15-delivery")


if __name__ == "__main__":
    unittest.main()
