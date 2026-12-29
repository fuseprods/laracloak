"""Exercise audit decisions and the incident lifecycle without external services."""
from contextlib import redirect_stdout
from copy import deepcopy
from io import StringIO
import json
import os
from pathlib import Path
import sys
import tempfile
import unittest
from unittest.mock import Mock, patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import audit_issue
import dependabot_policy as policy
import dependency_audit as audit

PHP = {"advisories": [], "abandoned": [], "filter": [], "cooldown": []}
JS = {"auditReportVersion": 2, "vulnerabilities": {}, "metadata": {
    "dependencies": {"total": 1},
    "vulnerabilities": dict.fromkeys(("info", "low", "moderate", "high", "critical", "total"), 0)}}
LOCKS = {"composer.lock": {"packages": [], "packages-dev": [{"name": "a/b", "version": "1.0.0"}]},
         "package-lock.json": {"packages": {"": {}, "node_modules/a": {"version": "1.0.0"}}}}
PR = {"base": {"sha": "base"}, "head": {}, "user": {"login": "contributor"}}


def output(data, status=0):
    return Mock(returncode=status, stdout=json.dumps(data))


class AuditTests(unittest.TestCase):
    def setUp(self):
        self.enterContext(redirect_stdout(StringIO()))
        self.enterContext(patch.object(audit, "git", side_effect=lambda _, spec: json.dumps(
            LOCKS.get(spec.split(":")[1], {}))))
        self.enterContext(patch.object(audit.shutil, "which", side_effect=lambda name: name))
        self.enterContext(patch.object(audit.time, "sleep"))
        self.run = self.enterContext(patch.object(audit.subprocess, "run"))

    def test_both_audits_use_locks_without_token(self):
        self.run.side_effect = [output(PHP), output(JS)]
        with patch.dict(os.environ, GH_TOKEN="test"):
            self.assertTrue(audit.audit("HEAD").clean)
        composer, npm = self.run.call_args_list
        self.assertIn("--no-plugins", composer.args[0])
        self.assertIn("--locked", composer.args[0])
        self.assertIn("--package-lock-only", npm.args[0])
        self.assertIn("--ignore-scripts", npm.args[0])
        for command in (composer, npm):
            self.assertNotIn("GH_TOKEN", command.kwargs["env"])

    def test_dev_and_low_severity_findings_keep_versions(self):
        php = {**PHP, "advisories": {"a/b": [{"advisoryId": "PKSA-test"}]}}
        js = deepcopy(JS)
        js["metadata"]["vulnerabilities"].update(low=1, total=1)
        js["vulnerabilities"]["a"] = {"nodes": ["node_modules/a"], "via": [{"source": 123}]}
        self.run.side_effect = [output(php, 1), output(js, 1)]
        report = audit.audit("HEAD")
        self.assertFalse(report.clean)
        self.assertEqual(report.findings, {"composer a/b@1.0.0 PKSA-test", "npm a@1.0.0 via 123"})
        self.assertFalse(report.unavailable)

    def test_partial_or_inconsistent_reports_never_clear_a_gate(self):
        broken = deepcopy(JS)
        broken["metadata"]["vulnerabilities"]["low"] = 1
        empty = deepcopy(JS)
        empty["metadata"]["dependencies"]["total"] = 0
        for bad in (broken, empty, {"error": "unavailable"}):
            self.run.side_effect = [output({"advisories": []}), output({**PHP, "unreachable-repositories": ["x"]}),
                                    output(bad), output(bad)]
            report = audit.audit("HEAD")
            self.assertEqual(report.unavailable, {"composer", "npm"})
            self.assertFalse(report.clean)

    def test_timeout_and_exit_code_without_findings_retry_independently(self):
        self.run.side_effect = [audit.subprocess.TimeoutExpired("composer", 1), output(PHP),
                                output(JS, 1), output(JS)]
        self.assertTrue(audit.audit("HEAD").clean)
        self.assertEqual(self.run.call_count, 4)

    @patch.object(audit, "git", return_value="composer.lock")
    @patch.object(policy, "audit")
    def test_partial_fix_proceeds_new_fails_incomplete_base_blocks(self, scan, git):
        existing = audit.Report({"old"}, evidence={"old": {"unchanged"}})
        before = audit.Report({"old", "fixed"}, evidence={"old": {"unchanged"}, "fixed": {"other"}})
        scan.side_effect = [existing, before, audit.Report({"new"}, evidence={"new": {"other"}}), before,
                            audit.Report(), existing, audit.Report(unavailable={"composer"})]
        self.assertEqual(policy.preflight(PR), "inherited")
        with self.assertRaises(policy.WorkflowError):
            policy.preflight(PR)
        self.assertEqual(policy.preflight(PR), "clean")
        with self.assertRaises(policy.WorkflowError):
            policy.preflight(PR)

    def test_changed_distribution_or_severity_is_not_inherited(self):
        php = {**PHP, "advisories": {"a/b": [{"advisoryId": "PKSA-test", "severity": "low"}]}}
        self.run.side_effect = [output(php, 1), output(JS)] * 3
        before = audit.audit("base")
        with patch.dict(LOCKS["composer.lock"]["packages-dev"][0], {"published-time": "updated"}):
            self.assertTrue(audit.audit("HEAD").inherited_from(before))
        with patch.dict(LOCKS["composer.lock"]["packages-dev"][0], dist={"reference": "changed"}):
            self.assertFalse(audit.audit("HEAD").inherited_from(before))
        php["advisories"]["a/b"][0]["severity"] = "high"
        self.run.side_effect = [output(php, 1), output(JS)]
        self.assertFalse(audit.audit("HEAD").inherited_from(before))

    def test_npm_nested_copy_cannot_hide_behind_existing_version(self):
        js = deepcopy(JS)
        js["metadata"]["vulnerabilities"].update(low=1, total=1)
        paths = ["node_modules/a"]
        js["vulnerabilities"]["a"] = {"nodes": paths, "via": [{"source": 123}]}
        self.run.side_effect = [output(PHP), output(js, 1)]
        before = audit.audit("base")
        paths.append("node_modules/b/node_modules/a")
        with patch.dict(LOCKS["package-lock.json"]["packages"], {paths[-1]: {"version": "1.0.0"}}):
            self.run.side_effect = [output(PHP), output(js, 1)]
            self.assertFalse(audit.audit("HEAD").inherited_from(before))

    def test_fixing_one_copy_may_reduce_aggregate_npm_severity(self):
        js = deepcopy(JS)
        js["metadata"]["vulnerabilities"].update(high=1, total=1)
        item = {"nodes": ["node_modules/a", "node_modules/b/node_modules/a"], "severity": "high",
                "via": [{"source": 1, "severity": "high"}, {"source": 2, "severity": "low"}]}
        js["vulnerabilities"]["a"] = item
        with patch.dict(LOCKS["package-lock.json"]["packages"], {item["nodes"][1]: {"version": "2.0.0"}}):
            self.run.side_effect = [output(PHP), output(js, 1)]
            before = audit.audit("base")
        item.update(severity="low", nodes=item["nodes"][:1], via=item["via"][1:])
        js["metadata"]["vulnerabilities"].update(high=0, low=1)
        self.run.side_effect = [output(PHP), output(js, 1)]
        self.assertTrue(audit.audit("HEAD").inherited_from(before))

    @patch.object(audit, "git", return_value="")
    @patch.object(policy, "audit", return_value=audit.Report({"old"}, evidence={"old": {"same"}}))
    def test_unrelated_changes_daily_tracking_and_delivery(self, scan, git):
        self.assertEqual(policy.preflight(PR), "inherited")
        self.assertEqual(policy.preflight(None, previous="previous"), "inherited")
        git.assert_called_with("diff", "--name-only", "previous", "HEAD", "--", *audit.FILES)
        self.assertEqual(policy.preflight(None), "inherited")
        git.assert_called_with("diff", "--name-only", "HEAD^", "HEAD", "--", *audit.FILES)
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory, "report")
            with patch.dict(os.environ, GITHUB_OUTPUT=str(path)):
                self.assertEqual(policy.preflight(None, scheduled=True), "inherited")
            self.assertEqual(json.loads(path.read_text().removeprefix("report="))["findings"], ["old"])
        self.assertEqual(scan.call_count, 4)

    @patch.object(policy, "audit", return_value=audit.Report({"finding"}, {"npm"}))
    def test_daily_run_tracks_findings_but_delivery_is_blocked(self, scan):
        with tempfile.TemporaryDirectory() as directory:
            path = Path(directory, "report")
            with patch.dict(os.environ, GITHUB_OUTPUT=str(path)):
                with self.assertRaises(policy.WorkflowError):
                    policy.preflight(None, scheduled=True)
            self.assertEqual(json.loads(path.read_text().removeprefix("report=")),
                             {"findings": ["finding"], "unavailable": ["npm"]})
        with self.assertRaises(policy.WorkflowError):
            policy.preflight(None)


class IncidentTests(unittest.TestCase):
    def test_only_manage_own_issue_and_avoid_duplicate_updates(self):
        hub = Mock()
        issue = {"number": 2, "state": "open", "body": audit_issue.MARKER, "user": {"login": "human"}}
        hub.pages.return_value = [issue]
        audit_issue.reconcile(hub, ["finding"], [])
        self.assertEqual(hub.api.call_args.args[-1], "POST")
        issue["body"] = hub.api.call_args.args[1]["body"]
        issue["user"]["login"] = "github-actions[bot]"
        hub.api.reset_mock()
        audit_issue.reconcile(hub, ["finding"], [])
        hub.api.assert_not_called()
        audit_issue.reconcile(hub, [], ["npm"])
        self.assertIn("`finding`", hub.api.call_args.args[1]["body"])
        audit_issue.reconcile(hub, [], [])
        hub.api.assert_called_with(audit_issue.API + "/issues/2", {"state": "closed"}, "PATCH")
        issue["state"] = "closed"
        audit_issue.reconcile(hub, [], ["npm"])
        self.assertNotIn("`finding`", hub.api.call_args.args[1]["body"])
        self.assertEqual(hub.api.call_args.args[1]["state"], "open")
