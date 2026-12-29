"""Exercise policy and scheduled maintenance without credentials, network or package installs."""
from copy import deepcopy
from contextlib import redirect_stdout
from functools import partial
from io import StringIO
from datetime import datetime, timedelta, timezone
from pathlib import Path
import sys
import unittest
from unittest.mock import Mock, call, patch
import json
import os
import textwrap
import tempfile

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
           "link": f"https://github.com/{policy.REPO}/actions/runs/123/job/456",
           "workflow": "Work traceability" if name == "Work traceability" else merge.VERIFY}
          for name in [
    "Merge authorization", "Quality gate", "Work traceability", "Check release dates", "Audit locked dependencies",
    "Browser / chromium", "Browser / firefox", "Browser / webkit", "Browser / touch"]]


class PolicyTests(unittest.TestCase):
    def setUp(self):
        self.enterContext(redirect_stdout(StringIO()))
        self.pr = deepcopy(PR)
        self.hub = Mock()
        self.hub.api.side_effect = lambda path: self.pr if "/pulls/" in path else COMMIT

    def test_signed_compatible_update_is_automatic(self):
        change = ("composer.lock", "a/b", {"version": "v1.0.0"}, {"version": "v1.2.0"})
        with patch.object(policy, "git", side_effect=[BASE, BASE, "composer.lock"]), \
                patch.object(policy, "changes", return_value=[change]):
            self.assertEqual(policy.authorization(PR, "clean", self.hub), "automatic")
            self.assertEqual(policy.authorization(PR, "inherited", self.hub), "manual")

    def test_trace_signed_manual_updates_and_reject_unsigned(self):
        with patch.object(policy, "git", return_value=BASE):
            self.assertIn("signed", policy.trace(PR, self.hub))
        with patch.dict(COMMIT["commit"]["verification"], verified=False):
            with self.assertRaises(policy.WorkflowError):
                policy.trace(PR, self.hub)
            self.assertFalse(policy.eligible(PR, self.hub))
        with self.assertRaises(policy.WorkflowError):
            policy.trace({**PR, "commits": 2}, self.hub)

    @patch.object(policy, "validate_evidence")
    def test_human_fork_stale_head_and_coordinator_metadata(self, evidence):
        self.pr["head"]["repo"]["full_name"] = "elsewhere/fork"
        self.assertEqual(policy.authorization(self.pr, "clean", self.hub), "coordinator")
        policy.trace(self.pr, self.hub)
        evidence.assert_called_once_with(self.pr, self.hub, policy.RULES)
        self.pr = deepcopy(PR)
        self.pr["body"] = "<!-- laracloak-workflow"
        self.assertEqual(policy.authorization(self.pr, "clean", self.hub), "manual")
        policy.trace(self.pr, self.hub)
        self.assertEqual(evidence.call_count, 2)
        self.pr["head"]["sha"] = "c" * 40
        with self.assertRaises(policy.WorkflowError):
            policy.current_pr(PR, self.hub)

    @patch.dict(os.environ, GITHUB_RUN_ID="123")
    @patch.object(policy, "validate_evidence")
    def test_manual_requires_owner_review_and_current_evidence(self, evidence):
        review = {"state": "approved", "user": {"login": "fuseprods"},
                  "environments": [{"name": "laracloak-dependency-review"}]}
        self.hub.api.side_effect = None
        for reviews in ([], [{**review, "state": "rejected"}], [{**review, "user": {"login": "someone"}}],
                        [{**review, "environments": [{"name": "other"}]}]):
            self.hub.api.return_value = reviews
            with self.assertRaises(policy.WorkflowError):
                policy.authorize(PR, "manual", self.hub)
        evidence.assert_not_called()
        self.hub.api.return_value = [review]
        policy.authorize(PR, "manual", self.hub)
        self.hub.api.assert_called_with(f"{merge.API}/actions/runs/123/approvals")
        evidence.assert_called_once_with(PR, self.hub, policy.RULES)
        evidence.side_effect = policy.WorkflowError("Stale SHA")
        with self.assertRaises(policy.WorkflowError):
            policy.authorize(PR, "manual", self.hub)

    def test_no_false_success_for_unrelated_or_blocked(self):
        with patch.object(policy, "git", side_effect=[BASE, BASE, "composer.lock\nscripts/workflow.py"]):
            self.assertEqual(policy.authorization(PR, "clean", self.hub), "manual")
        self.pr["labels"] = [{"name": "blocked"}]
        with self.assertRaises(policy.WorkflowError):
            policy.authorize(self.pr, "automatic", self.hub)
        with self.assertRaises(policy.WorkflowError):
            policy.authorization(PR, "incomplete", self.hub)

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
            with patch.object(policy, "git", side_effect=[BASE, BASE, "package-lock.json"]), \
                    patch.object(policy, "changes", return_value=[("package-lock.json", "a", old, new)]):
                self.assertEqual(policy.authorization(PR, "clean", self.hub), "manual")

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
            self.assertEqual(policy.release_deadline(BASE, HEAD, now), now)
            actions = [("a/b", now - timedelta(days=2))]
            self.assertEqual(policy.release_deadline(BASE, HEAD, now, actions), now + timedelta(days=5))

    def test_action_tag_must_match_published_commit(self):
        path = ".github/workflows/test.yml"
        entry = f"  - uses: a/b@{HEAD} # v1.2.3"
        release = {"tag_name": "v1.2.3", "published_at": "2026-01-01T00:00:00Z"}
        for sha in [HEAD, BASE]:
            self.hub.api.side_effect = [release, {"sha": sha}]
            with patch.object(policy, "git", side_effect=[path, entry, ""]):
                actions = policy.action_publications(BASE, HEAD, self.hub)
                if sha == HEAD:
                    self.assertEqual(list(actions)[0][1], datetime.fromisoformat(release["published_at"]))
                else:
                    with self.assertRaises(policy.WorkflowError):
                        list(actions)

    @patch.object(policy, "summary")
    @patch.object(policy, "output")
    @patch.object(policy, "release_deadline")
    def test_wait_rounds_up_without_waiving_cooldown(self, deadline, output, summary):
        for hours, days in ((-1, 0), (1, 1), (25, 2), (167, 7)):
            deadline.return_value = datetime.now(timezone.utc) + timedelta(hours=hours)
            policy.plan(PR, self.hub)
            output.assert_any_call("days", days)
            output.reset_mock()

    @patch.object(policy, "summary")
    @patch.object(policy, "output")
    @patch.object(policy, "release_deadline", return_value=None)
    @patch.object(policy, "git", return_value=BASE)
    def test_branch_dispatch_cannot_skip_release_dates(self, git, deadline, output, summary):
        policy.plan(None, self.hub, dispatch_ref="refs/heads/dependabot/npm_and_yarn/example")
        git.assert_called_once_with("merge-base", "origin/main", "HEAD")
        self.assertEqual(deadline.call_args.args[:2], (BASE, "HEAD"))

    def test_quality_gate_rejects_missing_skipped_or_failed_job(self):
        workflows = policy.CONFIG.parent / "workflows"
        verify = (workflows / "deploy.yml").read_text(encoding="utf-8")
        trace = (workflows / "traceability.yml").read_text(encoding="utf-8")
        self.assertEqual(set(policy.RULES["required_checks"]),
                         {"Work traceability", "Quality gate", "Merge authorization"})
        self.assertIn("    name: Work traceability\n", trace)
        self.assertIn("github.event_name == 'pull_request' && 'Merge authorization'", verify)
        self.assertIn("'Quality gate'", verify)
        script = textwrap.dedent(verify.split("python3 - <<'PY'\n")[-1].split("          PY")[0])
        results = {job: {"result": "success"} for job in ("preflight", "configuration", "frontend", "php", "browser")}
        with patch.dict(os.environ, RESULTS=json.dumps(results)):
            exec(script, {})
        for job in results:
            for status in ("skipped", "failure", "cancelled", None):
                changed = dict(results)
                del changed[job]
                if status:
                    changed[job] = {"result": status}
                with patch.dict(os.environ, RESULTS=json.dumps(changed)), self.assertRaises(SystemExit):
                    exec(script, {})


class SynchronizationTests(unittest.TestCase):
    """Use real Git trees for Update branch, mocking only GitHub identity and signatures."""

    def setUp(self):
        self.root = Path(self.enterContext(tempfile.TemporaryDirectory()))
        self.git = partial(policy.git, "-C", str(self.root))
        self.git("init", "-b", "main")
        self.git("config", "user.name", "Fixture")
        self.git("config", "user.email", "fixture@example.invalid")
        self.git("config", "commit.gpgsign", "false")
        self.commits = {}
        self.hub = Mock()
        self.hub.api.side_effect = lambda path: self.commits[path.rsplit("/", 1)[1]]
        self.pr = deepcopy(PR)
        self.base = self.commit("package.json", "original")
        self.git("switch", "-c", "update")
        self.bot = self.commit("package.json", "updated")
        self.record(self.bot, [self.base], policy.BOT)
        self.git("switch", "main")
        self.main = self.commit("guide.md", "first")
        self.sync(self.bot, self.main)

    def commit(self, path, text):
        (self.root / path).write_text(text, encoding="utf-8")
        self.git("add", path)
        self.git("commit", "-m", "Fixture")
        return self.git("rev-parse", "HEAD")

    def record(self, sha, parents, author="fuseprods"):
        self.commits[sha] = {**deepcopy(COMMIT), "sha": sha, "author": {"login": author},
                             "parents": [{"sha": parent} for parent in parents]}
        self.pr["head"]["sha"] = sha

    def sync(self, previous, main):
        self.git("switch", "update")
        self.git("merge", "--no-edit", main)
        sha = self.git("rev-parse", "HEAD")
        self.record(sha, [previous, main])
        self.pr["base"]["sha"] = main
        self.pr["commits"] += 1
        return sha

    def trace(self):
        with patch.object(policy, "git", new=self.git):
            return policy.trace(self.pr, self.hub)

    def test_clean_syncs_stay_manual_even_on_a_clean_audit(self):
        first = self.pr["head"]["sha"]
        self.assertIn("Manual approval", self.trace())
        self.git("switch", "main")
        newer = self.commit("guide.md", "second")
        self.pr["base"]["sha"] = newer
        self.assertIn("Manual approval", self.trace())
        self.sync(first, newer)
        self.assertIn("Manual approval", self.trace())
        self.assertEqual(policy.authorization(self.pr, "clean", self.hub), "manual")
        self.assertEqual(policy.authorization(self.pr, "inherited", self.hub), "manual")

    def test_signed_merge_must_reproduce_the_clean_tree(self):
        (self.root / "extra.txt").write_text("unrelated edit", encoding="utf-8")
        self.git("add", "extra.txt")
        self.git("commit", "--amend", "--no-edit")
        self.record(self.git("rev-parse", "HEAD"), [self.bot, self.main])
        with self.assertRaises(policy.WorkflowError):
            self.trace()

    def test_manual_conflict_resolution_requires_evidence(self):
        previous = self.pr["head"]["sha"]
        self.git("switch", "main")
        upstream = self.commit("package.json", "conflicting change")
        # Simulate a signed conflict resolution that keeps the PR version.
        resolved = self.git("commit-tree", previous + "^{tree}", "-p", previous, "-p", upstream, "-m", "Resolve")
        self.record(resolved, [previous, upstream])
        self.pr["base"]["sha"] = upstream
        self.pr["commits"] += 1
        with self.assertRaisesRegex(policy.WorkflowError, "clean merge"):
            self.trace()

    def test_reject_foreign_parent_or_unsigned_history(self):
        merge_sha = self.pr["head"]["sha"]
        for sha in (merge_sha, self.bot):
            with patch.dict(self.commits[sha]["commit"]["verification"], verified=False):
                with self.assertRaises(policy.WorkflowError):
                    self.trace()
        with patch.dict(self.commits[merge_sha], committer={"login": "someone"}):
            with self.assertRaises(policy.WorkflowError):
                self.trace()
        with patch.dict(self.commits[self.bot], author={"login": "someone"}):
            with self.assertRaises(policy.WorkflowError):
                self.trace()
        # The same clean merge from a branch outside the configured base must fail.
        self.pr["base"]["sha"] = self.base
        with self.assertRaises(policy.WorkflowError):
            self.trace()


class MergeTests(unittest.TestCase):
    def setUp(self):
        self.enterContext(redirect_stdout(StringIO()))
        self.hub = Mock()
        for attr, value in (("current_checks", CHECKS), ("git", BASE), ("eligible", True),
                            ("release_deadline", None), ("audit", Report())):
            setattr(self, attr, self.enterContext(patch.object(merge, attr, return_value=value)))

    def test_skipped_missing_failed_or_pending_cannot_merge(self):
        for state in ("SKIPPED", "FAILURE", "PENDING", "CANCELLED"):
            self.assertFalse(merge.successful(CHECKS[1:] + [{**CHECKS[0], "state": state}]))
        self.assertFalse(merge.successful(CHECKS[1:] + [{**CHECKS[0], "workflow": "Other workflow"}]))
        self.assertFalse(merge.successful(CHECKS[1:]))
        self.assertFalse(merge.successful(CHECKS + CHECKS))

    @patch.object(merge, "refresh_authorization")
    def test_new_advisory_or_head_change_cannot_merge(self, retry):
        self.hub.api.return_value = PR
        self.audit.return_value = Report(findings={"new"})
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_called_once_with(self.hub, CHECKS[0], HEAD)
        self.hub.api.assert_called_once()
        self.audit.return_value = Report()
        self.hub.api.side_effect = [PR, {**PR, "head": {"sha": "c" * 40}}]
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.assertEqual(self.hub.api.call_count, 3)

    @patch("dependency_audit.git", return_value="composer.lock")
    @patch.object(merge, "refresh_authorization")
    def test_inherited_advisories_allow_validation_but_never_automatic_merge(self, retry, git):
        report = Report({"old"}, evidence={"old": {"same"}})
        self.audit.return_value = report
        self.hub.api.return_value = PR
        self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_called_once_with(self.hub, CHECKS[0], HEAD)
        retry.reset_mock()
        for state in ("WAITING", "FAILURE", "SKIPPED"):
            self.current_checks.return_value = [{**CHECKS[0], "state": state}] + CHECKS[1:]
            self.assertFalse(merge.process(self.hub, 45, BASE))
        retry.assert_not_called()

    def test_refresh_only_matching_completed_successful_run(self):
        now = datetime.now(timezone.utc)
        run = {"head_sha": HEAD, "event": "pull_request", "conclusion": "success",
               "created_at": now.isoformat(), "path": ".github/workflows/deploy.yml"}
        self.hub.pages.return_value = [{"name": "Merge authorization", "id": 456, "conclusion": "success"}]
        for changes in ({"head_sha": BASE}, {"event": "push"}, {"conclusion": "failure"},
                        {"created_at": (now - timedelta(days=31)).isoformat()}, {}):
            self.hub.api.return_value = {**run, **changes}
            merge.refresh_authorization(self.hub, CHECKS[0], HEAD)
        self.assertEqual(self.hub.api.call_args_list.count(
            call(merge.API + "/actions/runs/123/rerun", method="POST")), 1)

    def test_manual_update_never_audited_in_privileged_context(self):
        self.eligible.return_value = False
        self.hub.api.return_value = PR
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.audit.assert_not_called()
        self.hub.api.assert_called_once()

    def test_cooldown_incomplete_audit_and_late_check_regression(self):
        self.hub.api.return_value = PR
        self.release_deadline.return_value = datetime.now(timezone.utc) + timedelta(hours=1)
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.audit.assert_not_called()
        self.release_deadline.return_value = None
        self.audit.return_value = Report(unavailable={"npm"})
        self.assertFalse(merge.process(self.hub, 45, BASE))
        self.audit.return_value = Report()
        self.current_checks.side_effect = [CHECKS, CHECKS[1:]]
        self.assertFalse(merge.process(self.hub, 45, BASE))

    def test_verified_squash_and_explicit_deployment(self):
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
        self.assertFalse(merge.delivered(self.hub, BASE))
        self.assertEqual(self.hub.api.call_count, 5)

    def test_screenshot_capture_does_not_replace_main_delivery(self):
        run = {"id": 8, "status": "completed", "event": "workflow_dispatch", "conclusion": "success"}
        self.hub.api.side_effect = [[{**PR, "merge_commit_sha": BASE}], {"workflow_runs": [run, {**run, "id": 7}]}]
        self.hub.pages.side_effect = [[{"name": "Candidate baseline capture", "conclusion": "success"}],
                                      [{"name": name, "conclusion": "success"}
                                       for name in ("Quality gate", "Publish documentation")]]
        self.assertTrue(merge.delivered(self.hub, BASE))

    @patch.dict(os.environ, GITHUB_EVENT_NAME="schedule", GITHUB_REPOSITORY=policy.REPO,
                GITHUB_REF="refs/heads/main", GITHUB_SHA=BASE)
    @patch.object(merge, "GitHub")
    @patch.object(merge, "delivered", return_value=True)
    @patch.object(merge, "process", side_effect=[policy.WorkflowError("Stale PR"), True])
    def test_unavailable_pr_does_not_block_the_next_update(self, process, delivered, github):
        github.return_value.pages.return_value = [PR, {**PR, "number": 46}, {**PR, "number": 47}]
        merge.main()
        self.assertEqual(process.call_args_list, [call(github.return_value, n, BASE) for n in (45, 46)])
