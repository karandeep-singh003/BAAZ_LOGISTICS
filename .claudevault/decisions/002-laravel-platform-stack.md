# [002] — Laravel 13 + MySQL + Bootstrap 5 + Filament for the platform

parent:: [[context]]
date:: 2026-12-12
status:: accepted

## Context
The user asked a "senior PHP developer" to make the site client-ready on Laravel/Bootstrap with MySQL, covering public pages, tracking, quotes, RFQ, the portal, the API, the CMS, DPDP and languages.
See [[context#Stack]] for project background.

## Research that informed this
- [[knowledge/references/requirements-coverage]]

## Decision
Laravel 13 (PHP 8.4) with MySQL 8.4. Blade with Bootstrap 5 Sass and vanilla JS modules for the public site and portal. Filament 5 for the admin and headless CMS. Sanctum for the API. Translatable JSON columns hold the content. Seeders carry a complete realistic demo dataset. 72 feature tests run against a MySQL test database.

## Consequences
Mature, hireable stack and a fast admin. The portal and public site share one design system. The Filament admin uses its own styling (Tailwind internally), which is acceptable for an internal tool.

## Related decisions
- [[decisions/003-local-devtools]]
- [[decisions/004-integrations-as-placeholders]]
- [[decisions/005-multilingual-strategy]]

## Session
- [[logs/2026-12-12]]
