---
name: laracloak-dependency-maintenance
description: Review or update Laracloak Composer packages, npm packages, supported runtimes and GitHub Actions.
---

For repository changes, enter through `laracloak-delivery-workflow` before implementation. Read-only reviews need no new task.


Read both lockfiles and the workflow. Run `composer audit --locked` and `npm audit` against the full trees. Check official advisory ranges, releases and runtime support. Record the date, installed version, advisory, applicability and patched version.

The documentation and the application can resolve different Vite versions. Confirm both paths with `npm ls vite --all`. Verify supported PHP versions and run the test suite and both builds from clean installs. Pin workflow actions to upstream commit SHAs.

Check the release age of every changed direct and transitive package: allow at least seven days unless a documented security fix justifies an exception. Use exact npm versions, locked installs and supported pinned runtimes; never use `latest`. Reuse authentic Dependabot branches but still link the primary issue and record final-SHA local evidence. Require the dependency-review specialist for dependency, runtime or Actions changes.
