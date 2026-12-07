---
name: laracloak-dependency-maintenance
description: Review or update Laracloak Composer packages, npm packages, supported runtimes and GitHub Actions.
---

Read both lockfiles and the workflow. Run `composer audit --locked` and `npm audit` against the full trees. Check official advisory ranges, releases and runtime support. Record the date, installed version, advisory, applicability and patched version.

The documentation and the application can resolve different Vite versions. Confirm both paths with `npm ls vite --all`. Verify supported PHP versions and run the test suite and both builds from clean installs. Pin workflow actions to upstream commit SHAs.
