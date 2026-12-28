"""Audit lockfiles as data. A partial response can never authorize installation."""
from dataclasses import dataclass, field
import json
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
import time

from workflow import git

FILES = ("composer.json", "package.json", "composer.lock", "package-lock.json")
COMMANDS = {
    "composer": ["audit", "--locked", "--no-plugins", "--no-scripts", "--no-interaction", "--format=json"],
    "npm": ["audit", "--package-lock-only", "--ignore-scripts", "--include=dev",
            "--include=optional", "--include=peer", "--audit-level=low", "--json"],
}


@dataclass
class Report:
    findings: set[str] = field(default_factory=set)
    unavailable: set[str] = field(default_factory=set)
    # Match the exact locked entry and location, including nested npm copies.
    evidence: dict = field(default_factory=dict)

    def inherited_from(self, before):
        return (not self.unavailable and not before.unavailable
                and self.findings <= before.findings
                and all(self.evidence.get(key) and self.evidence[key] <= before.evidence.get(key, set())
                        for key in self.findings))

    @property
    def clean(self):
        return not self.findings and not self.unavailable

    def summary(self):
        lines = [f"Audit incomplete for {name}" for name in sorted(self.unavailable)]
        return lines + sorted(self.findings)


def composer_findings(data, lock, details=None):
    packages = {p["name"]: (section, p) for section in ("packages", "packages-dev") for p in lock[section]}
    versions = {name: p["version"] for name, (_, p) in packages.items()}
    if data.get("unreachable-repositories") or data.get("ignored-advisories"):
        raise ValueError()
    advisories = data["advisories"]
    if advisories == []:
        advisories = {}
    if not isinstance(advisories, dict):
        raise ValueError()
    found = set()
    for name, items in advisories.items():
        if not isinstance(items, list) or not items:
            raise ValueError()
        for item in items:
            key = f"composer {name}@{versions[name]} {item['advisoryId']}"
            if (key in found or item.get("packageName", name) != name
                    or not isinstance(item["advisoryId"], str) or not item["advisoryId"]):
                raise ValueError()
            found.add(key)
            if details is not None:
                section, entry = packages[name]
                locked = {k: v for k, v in entry.items() if k != "published-time"}
                details[key] = {json.dumps([section, locked, item.get("severity"), item.get("affectedVersions")],
                                           sort_keys=True)}
    for key in ("abandoned", "filter", "cooldown"):
        entries = data[key]
        if entries == []:
            continue
        if not isinstance(entries, dict):
            raise ValueError()
        for name in entries:
            found.add(f"composer {name}@{versions[name]} {key}")
    if data.get("malware"):
        raise ValueError()
    return found


def npm_findings(data, lock, details=None):
    vulnerabilities = data["vulnerabilities"]
    counts = data["metadata"]["vulnerabilities"]
    buckets = [counts[k] for k in ("info", "low", "moderate", "high", "critical")]
    inventory = data["metadata"]["dependencies"]["total"]
    if (data["auditReportVersion"] != 2 or not isinstance(vulnerabilities, dict)
            or any(type(n) is not int or n < 0 for n in [inventory, counts["total"], *buckets])
            or (not inventory and len(lock["packages"]) > 1)
            or counts["total"] != len(vulnerabilities) or sum(buckets) != len(vulnerabilities)):
        raise ValueError()
    found = set()
    for name, item in vulnerabilities.items():
        if not all(isinstance(item[k], list) and item[k] for k in ("nodes", "via")):
            raise ValueError()
        for path in item["nodes"]:
            version = lock["packages"][path]["version"]
            for via in item["via"]:
                source = via["source"] if isinstance(via, dict) else via
                key = f"npm {name}@{version} via {source}"
                found.add(key)
                if details is not None:
                    # The aggregate severity can fall when a different copy is fixed.
                    details.setdefault(key, set()).add(json.dumps(
                        [path, lock["packages"][path], via], sort_keys=True))
    return found


def scan(tool, directory, lock):
    executable = shutil.which(tool)
    if not executable:
        raise FileNotFoundError(tool)
    result = subprocess.run([executable, *COMMANDS[tool]], cwd=directory, timeout=90,
                            capture_output=True, encoding="utf-8",
                            env={k: v for k, v in os.environ.items()
                                 if k not in ("GH_TOKEN", "GITHUB_TOKEN", "GITHUB_OUTPUT", "GITHUB_ENV")})
    data = json.loads(result.stdout)
    if not isinstance(data, dict) or data.get("error"):
        raise ValueError()
    details = {}
    findings = composer_findings(data, lock, details) if tool == "composer" else npm_findings(data, lock, details)
    if result.returncode not in (0, 1) or (result.returncode and not findings):
        raise ValueError()
    if any(not re.fullmatch(r"[a-zA-Z0-9_@/ .:+~-]{1,300}", item) for item in findings):
        raise ValueError()
    return findings, details


def audit(ref, *, display=True):
    report = Report()
    with tempfile.TemporaryDirectory() as directory:
        for path in FILES:
            Path(directory, path).write_text(git("show", ref + ":" + path), encoding="utf-8")
        for tool, filename in (("composer", "composer.lock"), ("npm", "package-lock.json")):
            lock = json.loads(Path(directory, filename).read_text(encoding="utf-8"))
            for attempt in range(2):
                try:
                    findings, details = scan(tool, directory, lock)
                    report.findings.update(findings)
                    report.evidence.update(details)
                    break
                except (OSError, ValueError, KeyError, TypeError, AttributeError, subprocess.TimeoutExpired):
                    if attempt:
                        report.unavailable.add(tool)
                    else:
                        time.sleep(2)
    if display:
        for line in report.summary():
            print(line)
    return report


def classify(report, base, head, *, scan=audit):
    """Compare two complete scans. Never treat missing data as an inherited finding."""
    if report.unavailable:
        return "incomplete"
    if report.clean:
        return "clean"
    if report.findings != report.evidence.keys():
        return "blocked"  # Non-advisory policy failures cannot be waived.
    if base == head or not git("diff", "--name-only", base, head, "--", *FILES):
        return "inherited"
    before = scan(base, display=False)
    if before.unavailable:
        return "incomplete"
    return "inherited" if report.inherited_from(before) else "blocked"


if __name__ == "__main__":
    if git("status", "--porcelain", "--", *FILES):
        raise SystemExit("Commit the dependency files before auditing HEAD.")
    decision = classify(audit("HEAD"), "origin/main", "HEAD")
    if decision == "inherited":
        print("Inherited advisories on unchanged packages. Manual approval required.")
    elif decision != "clean":
        raise SystemExit("Dependency audit blocked installation: " + decision)
    else:
        print("Both lockfile audits are clean.")
