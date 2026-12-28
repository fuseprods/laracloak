# Contributor workflow

Use the following process for changes to code, documentation, configuration, dependencies and assets. Only [eligible Dependabot updates](#dependabot-and-release-dates) follow the automated process.

**Issue → Project → task branch → implementation and documentation → local validation → PR and GitHub checks → user approval → squash merge → delivery verification.**

Read-only questions need no issue. If GitHub is unavailable, investigate connectivity or authorization and wait before changing repository files. A network restriction is different from an invalid token. Never retry a user-rejected operation through another tool.

## Tracking and responsibilities

Use the [repository issues](https://github.com/fuseprods/laracloak/issues) and the public [Laracloak Project](https://github.com/users/fuseprods/projects/4), also linked from the repository's Projects tab. Reuse an issue only when its scope matches. Record objective, scope, acceptance criteria, documentation impact and validation plan. Split large features into verifiable subtasks.

Classify each item with work type (bug, feature or task in the issue), priority (**P2** by default), area and status. Statuses are **Backlog**, **Ready**, **In progress**, **In review** and **Done**. Areas include Documentation. Mark technical blockers with `blocked`, explaining the cause and next action on the issue while preserving its actual work status.

The main agent coordinates and owns Git, GitHub writes, shared dependency installation and integration. Canonical skills live under `.agents/skills/`; shared roles under `.agents/roles/`. Codex discovers `.codex/agents/*.toml`; Claude discovers `.claude/agents/*.md` and skill adapters. `AGENTS.md`, imported by `CLAUDE.md`, routes work automatically.

| Skill | Responsibility |
| --- | --- |
| `laracloak-delivery-workflow` | Entry point and lifecycle prerequisites |
| `laracloak-github-workflow` | Issues, Project, branches, PRs and delivery cleanup |
| `laracloak-validation` | Proportional local checks, SHA evidence and GitHub checks |
| `laracloak-documentation-workflow` | Documentation impact, current behavior and EN/ES parity |
| `laracloak-page-workflow` | Forms, dashboards, editor and widgets |
| `laracloak-proxy-security` | Upstream, credentials and authorization |
| `laracloak-dependency-maintenance` | Packages, supported runtimes and Actions |

Delegate according to scope:

| Agent | When to call | Task permissions |
| --- | --- | --- |
| `laracloak-work-tracker` | Ambiguous scope or several deliverables | Read-only classification, related issues and acceptance proposal |
| `laracloak-documentation-maintainer` | Substantial documentation work | Edit only explicitly assigned guides |
| `laracloak-quality-review` | Features, refactors, UI or workflow changes | Independent read-only correctness, documentation and tests review |
| `laracloak-proxy-review` | Changed upstream, credentials or authorization | Read-only security review |
| `laracloak-dependency-review` | Changed dependencies, runtimes or Actions | Read-only compatibility, security and CI review |

Small changes can stay with the coordinator. Give delegates raw evidence, explicit file ownership and side-effect boundaries. They do not commit, switch branches, mutate GitHub or install shared dependencies. Avoid overlapping edits. Models and permissions inherit from the parent; do not change global configuration or approval policy. Codex read-only roles are behavioral instructions within inherited permissions. If a client cannot load a native profile, pass its canonical instructions explicitly; report clients that were not actually tested.

## Helper and branches

`scripts/workflow.py` requires Python 3.11+, Git and an authenticated GitHub CLI with repository/Project access. The connected integration can perform supported steps too. `.github/laracloak-workflow.json` owns repository/Project identity and conventions; API IDs are resolved dynamically. CI receives no personal Project token.

The helper previews Git and remote mutations. Add `--apply` after reviewing the target and confirming task authorization. `validate` runs the explicit local commands supplied by the caller and stores evidence in Git's private metadata. `inspect` and `check-ci` are read-only.

```sh
python scripts/workflow.py inspect --issue 15
python scripts/workflow.py register --key example-task --kind task --title "Concrete task" --body-file /path/to/issue.md --area Documentation
python scripts/workflow.py start --issue 15 --type docs --slug current-guides
```

Prose files are UTF-8. Use a stable registration key: retries read back existing issues and Project items and preserve their state/classification. Inspect interrupted requests before retrying. Do not copy example issue numbers into unrelated tasks. Set `LARACLOAK_GH` to an authorized CLI executable path if needed; never put tokens in arguments or tracked files.

Verify Project membership and classification before implementation. Branch from current `origin/main` using `<type>/<issue>-<slug>` with `feat`, `fix`, `docs`, `refactor`, `test`, `ci`, `deps` or `chore`. Resume the existing task branch when appropriate. For manual review of a Dependabot PR, fetch and check out the original branch, skip `start` and verify the primary issue and Project item. Preserve unrelated work, using a separate worktree when it interferes. Never stash, reset or delete it implicitly.

Set **In progress**, implement the scoped behavior and update affected English/Spanish guides and screenshots. Guides describe current supported behavior; task decisions and delivery history belong on the issue/PR. The broad application-documentation audit is separate from adoption of this workflow.

## Local validation and evidence

Finish all participating edits and commit before recording final validation. Choose tests according to risk. [Testing and CI/CD](./testing.md) describes the database guards and existing matrix.

| Change | Relevant local verification |
| --- | --- |
| Documentation | VitePress build, links and English/Spanish parity |
| Skills, agents, helper or CI | Agent/configuration validators, Python tests with mocked GitHub and temporary Git repositories, independent routing/workflow review |
| Backend, security or data | PHP suite and relevant regressions on MySQL/MariaDB |
| UI | Application build, browser regressions, accepted mockup comparison; review Linux screenshot candidates |
| Dependencies or Actions | Release dates for all changed versions, full-tree audits before locked installs, compatibility, PHP tests and both builds |

Use explicit JSON argument arrays in an external or ignored commands file, without a shell or embedded secrets:

```json
[
  ["python", "scripts/validate_agent_config.py"],
  ["python", "-m", "unittest", "discover", "-s", "scripts/tests"],
  ["npm", "run", "docs:build"]
]
```

On Windows use `npm.cmd`; if the environment requires an interpreter for batch executables, explicitly supply `["cmd.exe", "/d", "/c", "npm.cmd", "run", "docs:build"]`. Use actual executable paths and relevant runtime versions.

```sh
python scripts/workflow.py validate --commands-file /path/to/commands.json --tool-version node=24.23.0
python scripts/workflow.py pr --issue 15 --title "Describe final behavior" --body-file /path/to/pr.md --documentation updated --documentation-note "Current contributor guides added in English and Spanish."
```

`validate` refuses dirty or main checkouts. It invalidates previous evidence for the SHA before running commands and saves only a fully successful run. Commit/branch changes or edits during validation invalidate it. Evidence includes SHA, timestamp, argument arrays, exit codes, durations and tool versions; captured logs are not saved. Inspect arguments for private information before publishing. Any later commit needs fresh evidence.

`pr` attaches this evidence and the primary `Closes #<issue>` line to a draft PR. Push a changed validated commit before updating an existing PR's metadata. Declare documentation `updated` or `none` with a concrete reason. Existing translated guide counterparts must change together.

## Dependabot and release dates

### Automatic review

Dependabot checks weekly and groups routine patches and minor updates separately for Composer and npm. Keep Dependabot alerts and security updates enabled in GitHub. [GitHub can open security PRs before the configured cooldown ends](https://docs.github.com/en/code-security/reference/supply-chain-security/dependabot-options-reference#cooldown). The automatic process always waits **seven full days** from publication on Packagist or npm for every changed version, including development and transitive dependencies.

Only verified, signed updates from `dependabot[bot]` on a `dependabot/` branch in this repository targeting `main` qualify. Changes must be limited to compatible stable patch or minor upgrades of existing Composer or npm packages. Major upgrades, Actions changes, unrelated edits and PRs with coordinator review metadata require manual review.

For eligible updates the PR and its CI results serve as the work record. No separate issue, Project item, local evidence or user approval is required. CI runs [both audits and the full test matrix](./testing.md#continuous-verification-and-delivery). The daily job on trusted `main` revisits waiting PRs. Before a squash merge it verifies eligibility, release age, the current head SHA and successful **Work traceability** and **Quality gate** checks, then repeats both audits. After merging it explicitly starts `deploy.yml` on `main` to verify delivery and publish Pages.

The automation accepts one verified Dependabot commit. New or removed packages, pre-releases and minor changes to 0.x packages require review. Apply `blocked` to opt out before taking over a PR. PRs opened before this workflow was deployed need a rebase onto the updated `main`. Rerunning the old workflow alone keeps the old rules.

### Manual review

If a bot branch predates these commands, have Dependabot rebase it on the updated main branch before validating. Each worktree runs its own copy of the helper. Use the registry publication time when a lockfile lists both a commit time and a later `published-time`.

1. In a trusted checkout, fetch `origin` and preview `python scripts/workflow.py dependabot --pr 36`. Replace `36` with the PR number. Verify the author, repository, branch and SHA. Repeat with `--apply` to register or reuse the issue in the Project. Keep the original PR and branch. Use a separate worktree for its head.
2. Before installing, check every new or changed release in the inventory, including development and transitive packages and pinned Actions. Run `python scripts/workflow.py check-releases` on the task branch to print the JSON template. Record each publication timestamp with timezone and an HTTPS source in a file outside Git. Use the registry publication time or the upstream release for that pin. A commit timestamp alone is insufficient.
3. Allow **seven full days** per version. If an urgent fix cannot wait, stop and ask the user to confirm the exact versions, affected range, advisory, urgency and remaining wait. Only after confirmation, add an `exception` to each affected entry with `advisory`, `affected`, `urgency`, `approval` (public summary) and `approved_sha` (full reviewed SHA). Include required transitive updates in that decision. The coordinator verifies the sources and actual approval. CI checks the record.
4. Run `python scripts/workflow.py check-releases --releases-file /path/to/releases.json` and [audit both lockfiles](./testing.md#before-installing-dependencies) before installing. An age exception still requires complete audits and a successful comparison. Supply the same flag to `validate` after locked installation and compatibility review. This also applies to manual version updates. Keep the normal checks and separate merge approval.
5. For a bot PR, use `pr` with the existing issue and a body file containing only the coordinator's review. The helper keeps the bot title and release notes, and replaces its own review section on retries. Verify the preview before applying. Editing the PR triggers traceability again. After any rebase, refresh the inventory and local evidence for the new SHA.

## CI, review and approval

[Inherited advisories on unchanged packages](./testing.md#continuous-verification-and-delivery) allow partial fixes and unrelated changes to complete CI. Document the unresolved advisories and obtain explicit approval for the tested SHA. For a Dependabot PR, use the manual review steps above. Automatic merging always requires two clean audits. A new advisory, a modified package with an outstanding advisory or an incomplete scan blocks delivery.

When CI reports `Manual review required for inherited advisories`, the tests run and the required `Quality gate` remains pending. Attach coordinator evidence for the current SHA, then rerun the verification workflow. The rerun checks the updated PR body. Review the residual risk before approving the merge.

If a new advisory appears after a successful Dependabot check, the scheduled job requests revalidation. A previous green gate still visible during the rerun is explicitly failed to prevent reuse. The bot does not keep retrying that failure while inherited advisories await review.

The daily job retries waiting Dependabot PRs once release age and the audit comparison allow validation. GitHub allows reruns for 30 days after the original run. After that, trigger a fresh run with a new commit or rebase. Investigate test failures before retrying.

Manual review requires relevant local checks **and** GitHub verification. Explain a blocked local check and obtain an explicit user-approved exception, recording its reason and limits in the PR. Keep required checks intact. CI checks metadata consistency. Independent reviewers assess behavior and coverage.

For manually reviewed PRs, **Work traceability** validates the primary open issue, branch convention, current head-SHA evidence, command results and documentation declaration against actual changed files. It runs with read access on PR metadata edits and commits. Editing prose does not rerun the technical matrix. The coordinator separately verifies Project membership and classification with existing account authorization.

**Quality gate** retains the PHP 8.4/8.5 × MySQL/MariaDB matrix, configuration/translations, both builds and browser checks. Daily/manual browser expansion, isolated database guards and reviewed Linux screenshots remain. Candidate screenshots cannot satisfy Quality gate. Pages publishes only from validated main; Laravel stays local.

```sh
python scripts/workflow.py review --pr 16
```

After blockers are resolved and required checks pass, apply `review` to mark ready and set **In review**. Request explicit user approval with the PR URL, exact head SHA, results, unresolved risks and any testing exception. A changed SHA needs renewed review and approval. A general implementation request is not merge approval. GitHub does not prove a chat approval; respecting it is the coordinator's responsibility.

```sh
python scripts/workflow.py merge --pr 16 --approved-sha <approved-40-character-sha>
```

Use `--apply` only after that approval. The helper uses squash merge and GitHub's head-SHA match, never an admin bypass. Keep both Work traceability and Quality gate required on `main`.

## Delivery verification

```sh
python scripts/workflow.py finish --pr 16
```

Wait for main CI and Pages for the actual merge commit. If pending, retain the branch. Failed delivery reopens the issue, marks `blocked`, records the failure once and returns the Project item to **In progress**; fix through a new branch/PR without rewriting main history.

After success, apply `finish` to confirm closure and **Done**, synchronize main and delete only task refs still matching the merged PR. Other worktrees, divergent task commits and unrelated branches are preserved; resolve these explicitly before cleanup. Native Project automations for added items, closed issues and merged PRs remain enabled; the coordinator verifies final delivery and corrects prematurely closed failures.
