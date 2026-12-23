---
name: jobpilot-plan
description: Work through the JobPilot roadmap and keep project Markdown documents aligned with verified progress.
---

# JobPilot plan workflow

Use this skill for every JobPilot implementation, review, or planning task.

1. Read `AGENTS.md`, the relevant section of `plan/ROADMAP.md`, and the matching pages in `docs/`. Inspect `git status` and actual code before deciding what is complete.
2. Record the current task and its acceptance criteria in the relevant roadmap section.
3. Implement only when the developer requests implementation. For a review or planning request, inspect code and update planning documents without changing application code.
4. Verify the affected user path, access rules, tests, and quality checks. Record commands and results. Treat blocked checks as unverified.
5. Mark an item `[x]` when its stated scope is implemented and supported by inspection or a passing check. Keep unfinished items `[ ]` and describe remaining work.
6. Update `docs/STATUS.md` for current behavior, blockers, and verification. Update other `docs/` pages only when their facts change. Keep `README.md` links accurate.
7. Review the final diff and report completed items, pending items, and verification. Follow Git Flow and PR instructions before GitHub operations.
