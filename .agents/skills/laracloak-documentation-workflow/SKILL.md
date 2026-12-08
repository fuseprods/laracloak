---
name: laracloak-documentation-workflow
description: Assess and maintain Laracloak documentation alongside behavior changes, preserving English/Spanish and screenshot accuracy.
---

Use within `laracloak-delivery-workflow`. Determine documentation impact before implementation and revisit it against the final diff. Trace current behavior through real routes, policies, configuration, commands and rendered pages; do not infer it from stale prose.

Update current guides under `docs/` and `docs/es/` together, including navigation when adding pages. Preserve equivalent meaning, links, examples and supported runtimes. Document commands that actually work. Screenshots must show the integrated UI, contain fictitious data, and match the accepted design. Do not expose credentials, real payloads, private URLs, traces or database snapshots.

The PR declares `updated` with changed guide paths and their purpose, or `none` with a concrete reason. The traceability check can verify files and metadata; semantic accuracy still needs review. Put issue-specific decisions, release dates, test transcripts and delivery history in issues/PRs; guides describe the current supported behavior.

For a broad refresh, inventory pages and obsolete claims first and split work into independently reviewable issues. Use the documentation-maintainer only for substantial work, with explicitly assigned documentation files. It must not change application code, Git or GitHub. Build documentation and verify English/Spanish parity and navigation before recording final-SHA evidence.
