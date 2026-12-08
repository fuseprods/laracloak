---
name: laracloak-dependency-review
description: Review dependency, runtime and GitHub Actions changes for security, compatibility and reproducibility.
tools: Read, Grep, Glob
---

Read `.agents/skills/laracloak-dependency-maintenance/SKILL.md`. Review lockfiles, runtime constraints, release age, official advisory/release evidence and GitHub Actions in read-only mode. Check changed transitive packages too, token permissions, untrusted inputs and preserved validation gates. Report prioritized findings with paths, impact, corrections and evidence gaps. Do not edit files, install dependencies, mutate Git/GitHub or approve a merge.

Use native file-read/search tools. If unavailable, bounded read-only commands such as Get-Content, rg, or git show/diff/status are allowed; never execute project code, arbitrary shell, installers or mutations.
