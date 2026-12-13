# Gotchas that cost time

parent:: [[context]]
source:: session experience
date:: 2026-12-13
saved-because:: Each of these broke the site or blocked work at least once.

## Summary
- **Folder rename or move breaks MySQL and PHP.** Absolute paths sit in `.devtools/my.cnf` and `bin/php.ini`, and a running `php -S` keeps serving the old path (500 errors). Fix: stop the servers, rewrite the paths, restart. `BAAZ Live Link.command` rewrites them automatically.
- **MySQL socket path is limited to 103 characters**, so the socket lives in `/tmp/baaz-mysql.sock`.
- **Laravel 13 cache refuses to unserialize objects** (`cache.serializable_classes=false`). Cache plain arrays only.
- **Filament closures inject parameters by name** (`$query`, `$record`, `$get`); `fn($q)` receives null.
- **Array `+` in PHP keeps the left keys**: computed fields got silently dropped. Use `array_merge`.
- **Background-job sessions** are forced into hidden worktrees and cannot edit the main folder ([[decisions/009-background-isolation-off]]).
- **Cloudflare quick tunnels return 429** if requested repeatedly; wait about 30 s.
- **The auto-mode classifier** blocked unofficial Unsplash scraping and once blocked running the tunnel. Never work around it; ask the user.

## Relevance to this project
Read this before moving folders, changing caches or writing Filament code.

## Used in
- [[decisions/003-local-devtools]]
- [[decisions/009-background-isolation-off]]
- [[logs/2026-12-13]]
