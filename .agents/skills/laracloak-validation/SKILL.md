---
name: laracloak-validation
description: Choose proportional local and GitHub verification for Laracloak changes and record evidence for the final PR commit.
---

The scheduled GitHub job alone may squash eligible signed Dependabot patch/minor PRs under docs/contributing.md. That path uses the PR and full CI as its record, with all three required checks, seven full days, clean audits and a fresh head check. All coordinator operations below retain manual review and approval.

Use within `laracloak-delivery-workflow`; read `docs/testing.md` and `docs/contributing.md`. Identify behavior and risks before choosing commands. Local and GitHub verification are both required. Explain a blocked check and obtain an explicit user-approved exception rather than silently treating CI as a substitute.

- Documentation: build VitePress, check links and English/Spanish parity where counterparts exist.
- Skills, agents and lifecycle helpers: agent validator, Python unit/integration tests with mocked GitHub and temporary Git repositories, and a realistic independent routing/workflow review. Test behavior and failure paths rather than matching prose.
- Backend, security or data: PHP suite and relevant regressions on MySQL/MariaDB. Do not use SQLite as a verification substitute. Database resets require an explicit isolated `*_test` schema and guards. Use the shared development database only when authorized, with rollback-only tests and before/after checksums; schema changes require an isolated database.
- UI: application build and browser regressions, compare actual screens with the accepted mockups, review Linux screenshot candidates before accepting changes.
- Dependencies or Actions: use `laracloak-dependency-maintenance`; lockfile installs, both builds, full-tree audits, compatibility and release-age checks for changed transitives too.

Wait for all participating edits, commit, and run `workflow.py validate` with explicit JSON argument arrays. Supply relevant tool versions; evidence lives under Git's private metadata and contains no captured logs. Inspect command arguments before publishing: they must contain no secrets or real payloads. Changes to the tested commit invalidate its evidence. PR metadata records the actual command results and SHA; CI checks consistency, not whether a claim is truthful or sufficient. Reviewers assess coverage and meaning.

Required checks are `Quality gate`, `Work traceability` and `Merge authorization`. A skipped, failed or pending required check is not success; candidate screenshot jobs cannot satisfy Quality gate. Keep evidence and approved exceptions visible in the PR and final report. Do not weaken assertions, branch protection, translation checks or dependency policy to get green checks.
