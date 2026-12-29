---
name: laracloak-dependency-maintenance
description: Review or update Laracloak Composer packages, npm packages, supported runtimes and GitHub Actions.
---

The scheduled GitHub job alone may squash eligible signed Dependabot patch/minor PRs under docs/contributing.md. That path uses the PR and full CI as its record, with all three required checks, seven full days, clean audits and a fresh head check. All coordinator operations below retain manual review and approval.

For repository changes, enter through `laracloak-delivery-workflow` before implementation. Read-only reviews need no new task.


Read both lockfiles and the workflow. Run `composer audit --locked` and `npm audit` against the full trees. Check official advisory ranges, releases and runtime support. Record the date, installed version, advisory, applicability and patched version.

The documentation and the application can resolve different Vite versions. Confirm both paths with `npm ls vite --all`. Verify supported PHP versions and run the test suite and both builds from clean installs. Pin workflow actions to upstream commit SHAs.

Check the publication date of every new direct and transitive version and every changed Action pin. Wait seven full days. For an urgent security fix, give the user the advisory, affected range, exact versions including necessary transitives, publication dates and remaining wait. Obtain explicit confirmation before applying the exception. Record only the approved scope and verify it again if the head changes. Merge approval is separate.

Follow the release review in `docs/contributing.md`. Fetch origin, run `python scripts/workflow.py dependabot --pr NUMBER` for bot PRs and retain the original branch and notes. Run `check-releases` before installation and supply the reviewed dates to `validate`. Use exact npm versions, locked installs and supported pinned runtimes. Never use `latest`. Link the primary issue and record final-SHA local evidence. Require the dependency-review specialist for dependency, runtime or Actions changes.
