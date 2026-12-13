# [009] — Background-job worktree isolation disabled for this repo

parent:: [[context]]
date:: 2026-12-13
status:: accepted

## Context
Background Claude sessions are forced into hidden git worktrees. That caused the early "I can’t see the folders" confusion and blocked editing the live site folder.
See [[context#Stack]] for project background.

## Research that informed this
- [[knowledge/references/gotchas]]

## Decision
With the user’s explicit approval, `.claude/settings.json` sets `{"worktree": {"bgIsolation": "none"}}` for Project3D only.

## Consequences
Background sessions can edit the real folder. The risk is two background sessions editing at once. A session started before the change still enforces the old guard, so open a fresh session.

## Related decisions
- [[decisions/003-local-devtools]]

## Session
- [[logs/2026-12-13]]
