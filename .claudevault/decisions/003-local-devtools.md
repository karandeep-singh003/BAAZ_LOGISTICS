# [003] — PHP, Composer, MySQL and cloudflared live in the project (.devtools), not the system

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
The Mac had no PHP or MySQL, and the user required the Mac to stay safe: no sudo and no system changes.
See [[context#Stack]] for project background.

## Research that informed this
- [[knowledge/references/runbook]]

## Decision
Keep the Herd-lite PHP 8.4 binary (signed), the Oracle MySQL 8.4 tarball (notarized), Composer and cloudflared in `.devtools/`. MySQL listens on 127.0.0.1 only, with its socket in /tmp and a random root password in `.devtools/credentials.env`. No XAMPP and no shell-profile edits.

## Consequences
Deleting the folder removes everything. Paths are absolute in `my.cnf` and `php.ini`; `BAAZ Live Link.command` rewrites them on every run, so renaming or moving the folder needs that script or a manual edit (see [[knowledge/references/gotchas]]).

## Related decisions
- [[decisions/002-laravel-platform-stack]]

## Session
- [[logs/2026-12-12]]
