"""Exercise policy and scheduled maintenance without credentials, network or package installs."""
from copy import deepcopy
from contextlib import redirect_stdout
from io import StringIO
from datetime import datetime, timedelta, timezone
from pathlib import Path
import sys
import unittest
from unittest.mock import Mock, call, patch
from urllib.error import URLError

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import dependabot_policy as policy
import dependabot_merge as merge
from dependency_audit import Report

BASE, HEAD = "a" * 40, "b" * 40
PR = {"head": {"ref": "dependabot/npm_and_yarn/tool-1.2.0", "sha": HEAD,
               "repo": {"full_name": policy.REPO}}, "base": {"sha": BASE, "ref": "main"},
      "commits": 1, "state": "open", "draft": False, "mergeable_state": "clean",
      "body": "Release notes", "number": 45, "user": {"login": policy.BOT}}
COMMIT = {"sha": HEAD, "author": PR["user"], "committer": {"login": "web-flow"},
          "parents": [{"sha": BASE}], "commit": {"verification": {"verified": True}}}
CHECKS = [{"name": name, "state": "SUCCESS",
           "workflow": "Work traceability" if name in ("Classify PR", "Work traceability") else merge.VERIFY}
          for name in [
    "Quality gate", "Work traceability", "Check release age and audit lockfiles", "Classify PR",
    "Browser / chromium", "Browser / firefox", "Browser / webkit", "Browser / touch"]]
WAIT = {"name": merge.WAITING, "workflow": merge.VERIFY, "state": "SUCCESS",
        "link": f"https://github.com/{policy.REPO}/actions/runs/123/job/456"}


class PolicyTests(unittest.TestCase):
    def setUp(self):
        self.enterContext(redirect_stdout(StringIO()))
        self.pr = deepcopy(PR)
        self.event = {"action": "opened", "pull_request": deepcopy(PR)}
        self.hub = Mock()
        self.hub.api.side_effect = lambda path: self.pr if "/pulls/" in path else COMMIT

    def test_signed_compatible_update_is_automatic(self):
        change = ("composer.lock", "a/b", {"version": "v1.0.0"}, {"version": "v1.2.0"})
        with patch.object(policy, "git", side_effect=[BASE, "composer.lock"]), \
                patch.object(policy, "changes", return_value=[change]):
            self.assertEqual(policy.route(self.event, self.hub), "automatic")

    @patch.object(policy, "GitHub")
    @patch.object(policy, "current_checks", return_value=CHECKS)
    def test_only_a_previous_success_requires_revocation(self, current, hub):
        self.assertEqual(policy.protect_previous_gate("review", PR), "revalidate")
        self.assertEqual(policy.protect_previous_gate("waiting", PR), "invalidate")
        self.assertEqual(policy.protect_previous_gate("ready", PR), "ready")
        current.return_value = []
        self.assertEqual(policy.protect_previous_gate("review", PR), "review")

    @patch.object(policy, "GitHub")
    @patch.object(policy, "ready", return_value=True)
    @patch.object(policy, "audit", return_value=Report({"old"}, evidence={"old": {"same"}}))
    @patch("dependency_audit.git", return_value="package-lock.json")
    def test_eligible_bot_needs_current_manual_evidence_for_inherited_risk(self, git, scan, ready, hub):
        hub.return_value.api.return_value = self.pr
        self.assertEqual(policy.preflight(PR), "review")
        for sha, decision in ((BASE, "review"), (HEAD, "ready")):
            self.pr["body"] = ('<!-- laracloak-workflow\n{"validation":{"sha":"' + sha + '"}}\n-->')
            self.assertEqual(policy.preflight(PR), decision)
        self.pr["head"]["sha"] = "c" * 40
        with self.assertRaises(policy.WorkflowError):
            policy.preflight(PR)

    def test_human_fork_stale_head_and_coordinator_metadata(self):
        self.event["pull_request"]["user"]["login"] = "human"
        self.assertEqual(policy.route(self.event, self.hub), "manual")
        self.hub.api.assert_not_called()
        self.event["pull_request"] = PR
        self.pr["head"]["repo"]["full_name"] = "elsewhere/fork"
        self.assertEqual(policy.route(self.event, self.hub), "manual")
        self.pr = deepcopy(PR)
        self.pr["body"] = "<!-- laracloak-workflow"
        self.assertEqual(policy.route(self.event, self.hub), "manual")
        self.pr["head"]["sha"] = "c" * 40
        with self.assertRaises(policy.WorkflowError):
            policy.route(self.event, self.hub)

    def test_no_false_success_for_unsigned_unrelated_or_blocked(self):
        with patch.dict(COMMIT["commit"]["verification"], verified=False):
            self.assertEqual(policy.route(self.event, self.hub), "review")
        with patch.object(policy, "git", side_effect=[BASE, "composer.lock\nscripts/workflow.py"]):
            self.assertEqual(policy.route(self.event, self.hub), "review")
        self.pr["labels"] = [{"name": "blocked"}]
        self.assertEqual(policy.route(self.event, self.hub), "review")
        self.event.update(action="edited", changes={"body": {"from": "<!-- laracloak-workflow"}})
        self.assertEqual(policy.route(self.event, self.hub), "manual")

    def test_only_compatible_versions_and_manifest_changes(self):
        for old, new in [("1.0.0", "2.0.0"), ("1.1.1", "1.1.0"), ("0.1.2", "0.2.0"),
                         ("1.0.1", "1.1.0-rc"), ("dev-main", "1.0.0")]:
            self.assertFalse(policy.compatible(old, new))
        self.assertTrue(policy.compatible("1.2.2", "1.2.3"))
        self.assertTrue(policy.npm_manifest_ok({"devDependencies": {"a": "1.0.0"}},
                                               {"devDependencies": {"a": "1.1.0"}}))
        self.assertFalse(policy.npm_manifest_ok({}, {"scripts": {"install": "changed"}}))

    def test_added_package_or_changed_integrity_requires_manual_review(self):
        for old, new in [(None, {"version": "1.1.0"}), ({"version": "1.1.0"}, None),
                         ({"version": "1.1.0"}, {"version": "1.1.0", "integrity": "changed"}),
                         ({"version": "1.1.0"}, {"version": "2.0.0"})]:
            with patch.object(policy, "git", side_effect=[BASE, "package-lock.json"]), \
                    patch.object(policy, "changes", return_value=[("package-lock.json", "a", old, new)]):
                self.assertEqual(policy.route(self.event, self.hub), "review")

    def test_npm_integrity_and_composer_source_checked(self):
        stamp = "2026-01-01T00:00:00Z"
        dist = {"tarball": "https://registry.npmjs.org/a/-/a.tgz", "integrity": "expected"}
        data = {"versions": {"1.0.0": {"dist": dist}}, "time": {"1.0.0": stamp}}
        with patch.object(policy, "registry", return_value=data):
            with self.assertRaises(policy.WorkflowError):
                policy.publication("package-lock.json", "node_modules/a",
                                   {"version": "1.0.0", "resolved": dist["tarball"], "integrity": "wrong"})
        package = {"name": "a/b", "version": "1.0.0", "source": {"reference": "main"}, "dist": {"type": "zip"}}
        release = {**package, "published-time": stamp}
        with patch.object(policy, "registry", return_value={"packages": {"a/b": [release]}}):
            self.assertEqual(policy.publication("composer.lock", "a/b", package), datetime.fromisoformat(stamp))
            with self.assertRaises(policy.WorkflowError):
                policy.publication("composer.lock", "a/b", {**package, "source": {}})

    def test_seven_full_days_include_transitives(self):
        now = datetime.now(timezone.utc)
        change = ("package-lock.json", "node_modules/a/node_modules/b", None, {"version": "1.0.0"})
        with patch.object(policy, "changes", return_value=[change]), \
                patch.object(policy, "publication", return_value=now - timedelta(days=7)):
            self.assertFalse(policy.ready(BASE, HEAD, now - timedelta(seconds=1)))
            self.assertTrue(policy.ready(BASE, HEAD, now))

    @patch.object(policy, "audit", return_value=Report(unavailable={"composer"}))
    @patch.object(policy, "ready", return_value=False)
    def test_block_before_installation_and_retry_network_failure(self, ready, audit):
        self.assertEqual(policy.preflight(PR), "waiting")
        audit.assert_not_called()
        ready.side_effect = URLError("unavailable")
        self.assertEqual(policy.preflight(PR), "waiting")
        ready.side_effect = None
        ready.return_value = True
        self.assertEqual(policy.preflight(PR), "waiting")
        with self.assertRaises(policy.WorkflowError):
            policy.preflight(None)


class MergeTests(unittest.TestCase):
    def setUp(self):
        self.enterContext(redirect_stdout(StringIO()))
        self.hub = Mock()
        for attr, value in (("current_checks", CHECKS), ("git", BASE), ("eligible", True),
                            ("ready", True), ("audit", Report())):
            setattr(self, attr, self.enterContext(patch.object(merge, attr, return_value=value)))

    def test_skipped_missing_failed_or_pending_cannot_merge(self):
        for state in ("SKIPPED", "FAILURE", "PENDING", "CANCELLED"):
            self.assertFalse(merge.successful(CHECKS[1:] + [{**CHECKS[0], "state": state}]))
        self.assertFalse(merge.successful(CHECKS[1:] + [{**CHECKS[0], "workflow": "Other workflow"}]))
        self.assertFalse(merge.successful(CHECKS[1:]))
        self.assertFalse(merge.successful(CHECKS + CHECKS))

    @patch.object(merge, "retry")
    def test_new_advisory_or_head_change_cannot_merge(self, retry):
        self.hub.api.return_value = PR
        self.audit.return_value = Report(findings={"new"})
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_called_once_with(self.hub, CHECKS[0], HEAD, invalidate=True)
        self.hub.api.assert_called_once()
        self.audit.return_value = Report()
        self.hub.api.side_effect = [PR, {**PR, "head": {"sha": "c" * 40}}]
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.assertEqual(self.hub.api.call_count, 3)

    @patch("dependency_audit.git", return_value="composer.lock")
    @patch.object(merge, "retry")
    def test_inherited_advisories_allow_validation_but_never_automatic_merge(self, retry, git):
        report = Report({"old"}, evidence={"old": {"same"}})
        self.audit.return_value = report
        self.hub.api.return_value = PR
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_called_once_with(self.hub, CHECKS[0], HEAD, invalidate=True)
        retry.reset_mock()
        self.current_checks.return_value = [{**CHECKS[0], "state": "FAILURE"}]
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_not_called()
        self.current_checks.return_value = [WAIT]
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_called_once_with(self.hub, WAIT, HEAD)
        self.assertEqual(self.hub.api.call_count, 3)

    def test_waiting_run_retried_only_on_matching_sha(self):
        self.current_checks.return_value = [WAIT]
        run = {"head_sha": HEAD, "event": "pull_request", "conclusion": "success",
               "created_at": datetime.now(timezone.utc).isoformat(),
               "path": ".github/workflows/deploy.yml"}
        self.hub.api.side_effect = [PR, run, {}, PR, {**run, "head_sha": BASE}]
        self.hub.pages.return_value = [{"name": merge.WAITING, "conclusion": "success"}]
        for _ in range(2):
            self.assertFalse(merge.process(self.hub, 45, BASE))
        self.assertEqual(self.hub.api.call_args_list.count(
            call(merge.API + "/actions/runs/123/rerun", method="POST")), 1)

    def test_waiting_does_not_override_real_failure(self):
        self.current_checks.return_value = [WAIT, {**CHECKS[0], "state": "FAILURE"},
                                            {**CHECKS[-1], "state": "FAILURE"}]
        self.hub.api.return_value = PR
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.hub.api.assert_called_once()

    def test_manual_update_never_audited_in_privileged_context(self):
        self.eligible.return_value = False
        self.hub.api.return_value = PR
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.audit.assert_not_called()
        self.hub.api.assert_called_once()

    def test_recover_revoked_gate_but_not_test_failure_or_expired_run(self):
        now = datetime.now(timezone.utc)
        run = {"head_sha": HEAD, "event": "pull_request", "conclusion": "failure",
               "created_at": now.isoformat(), "path": ".github/workflows/deploy.yml"}
        self.current_checks.return_value = [{**WAIT, "name": "Quality gate", "state": "FAILURE"}]
        self.hub.api.side_effect = [PR, run, {}, PR, run, PR,
                                   {**run, "created_at": (now - timedelta(days=31)).isoformat()}]
        revoked = {"name": "Quality gate", "conclusion": "failure", "steps": [
            {"name": "Invalidate previous dependency approval", "conclusion": "failure"}]}
        self.hub.pages.side_effect = [[revoked], [{**revoked, "steps": []}]]
        for _ in range(3):
            self.assertFalse(merge.process(self.hub, 45, BASE))
        self.assertEqual(self.hub.api.call_args_list.count(
            call(merge.API + "/actions/runs/123/rerun", method="POST")), 1)

    def test_verified_squash_and_explicit_deployment_even_after_a_wait(self):
        self.current_checks.return_value = [WAIT] + CHECKS
        self.hub.api.side_effect = [PR, PR, {"merged": True, "sha": "c" * 40}, {}]
        self.assertTrue(merge.process(self.hub, 45, BASE))
        self.audit.assert_called_once_with(HEAD)
        self.assertEqual(self.hub.api.call_args_list[-2:], [
            call(merge.API + "/pulls/45/merge", {"sha": HEAD, "merge_method": "squash"}, "PUT"),
            call(merge.API + "/actions/workflows/deploy.yml/dispatches", {"ref": "main"}, "POST")])

    def test_missing_delivery_retried_and_failed_delivery_blocks(self):
        prs = [{**PR, "merge_commit_sha": BASE}]
        self.hub.api.side_effect = [prs, {"workflow_runs": []}, {}, prs, {"workflow_runs": [
            {"id": 8, "status": "completed", "event": "workflow_dispatch", "conclusion": "failure"}]}]
        self.assertFalse(merge.delivered(self.hub, BASE))
        self.hub.pages.return_value = []
        with self.assertRaises(policy.WorkflowError):
            merge.delivered(self.hub, BASE)
