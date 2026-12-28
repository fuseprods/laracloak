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

    @property
    def clean(self):
        return not self.findings and not self.unavailable

    def summary(self):
        lines = [f"Audit incomplete for {name}" for name in sorted(self.unavailable)]
        return lines + sorted(self.findings)


def composer_findings(data, lock):
    versions = {p["name"]: p["version"] for p in lock["packages"] + lock["packages-dev"]}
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
            found.add(f"composer {name}@{versions[name]} {item['advisoryId']}")
    for key in ("abandoned", "filter", "cooldown"):
        entries = data[key]
        if entries == []:
            continue
        if not isinstance(entries, dict):
            raise ValueError()
        for name in entries:
            found.add(f"composer {name}${versions[name]} {key}")
    if data.get("malware"):
        raise ValueError()
    return found


def npm_findings(data, lock):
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
                found.add(f"npm {name}@{version} via {source}")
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
    parse = composer_findings if tool == "composer" else npm_findings
    findings = parse(data, lock)
    if result.returncode not in (0, 1) or (result.returncode and not findings):
        raise ValueError()
    if any(not re.fullmatch(r"[a-zA-Z0-9_@/ .:+~-]{1,300}", item) for item in findings):
        raise ValueError()
    return findings


def audit(ref):
    report = Report()
    with tempfile.TemporaryDirectory() as directory:
        for path in FILES:
            Path(directory, path).write_text(git("show", ref + ":" + path), encoding="utf-8")
        for tool, filename in (("composer", "composer.lock"), ("npm", "package-lock.json")):
            lock = json.loads(Path(directory, filename).read_text(encoding="utf-8"))
            for attempt in range(2):
                try:
                    report.findings.update(scan(tool, directory, lock))
                    break
                except (OSError, ValueError, KeyError, TypeError, subprocess.TimeoutExpired):
                    if attempt:
                        report.unavailable.add(tool)
                    else:
                        time.sleep(2)
    for line in report.summary():
        print(line)
    return report
