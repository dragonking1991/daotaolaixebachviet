# Documentation Index

| Document | Audience | Contents |
|----------|----------|----------|
| [README.md](README.md) | Everyone | Project overview, status, doc maintenance rules |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Developers | Entry points, request lifecycle, libraries, directory map |
| [CONVENTIONS.md](CONVENTIONS.md) | Developers | Coding conventions, Vietnamese glossary, tests |
| [DATABASE.md](DATABASE.md) | Developers, DBA | Tables, relationships, migrations, sensitive columns |
| [MODULES.md](MODULES.md) | Developers | Catalogue of admin/public modules, acts and endpoints |
| [ROLES.md](ROLES.md) | Developers, admins | Actors, permissions, permission matrix |
| [SECURITY.md](SECURITY.md) | Developers, ops | Security model, audit findings and fixes, secrets |
| [INFRASTRUCTURE.md](INFRASTRUCTURE.md) | Ops | Docker image, Fly.io/Render, env vars, DB, backups, rollback |
| [DEPLOY_DIRECTADMIN_DEV.md](DEPLOY_DIRECTADMIN_DEV.md) | Ops | PHP 8.3 setup, isolated DB, release upload, and smoke tests for the dev subdomain |
| [EXTENSIONS.md](EXTENSIONS.md) | Developers | How to add modules/endpoints; third-party libraries |
| [I18N.md](I18N.md) | Developers | Language handling and Vietnamese text |
| [UX.md](UX.md) | Developers, designers | Admin/front UI structure, assets, patterns |
| [USER_GUIDE.md](USER_GUIDE.md) | Admin staff, teachers | Day-to-day workflows |
| [INSIGHTS_GRAPH.md](INSIGHTS_GRAPH.md) | Developers | Dependency and data-flow graphs, hotspots |
| [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md) | Everyone | Known issues, technical debt, untested areas |
| [ROADMAP.md](ROADMAP.md) | Everyone | PHP 8.3 upgrade status and next steps |
| [adr/](adr/) | Developers | Architecture Decision Records |

## Architecture Decision Records

| ADR | Title | Status |
|-----|-------|--------|
| [0001](adr/0001-upgrade-php-8.3.md) | Upgrade runtime from PHP 7.4 to PHP 8.3 | Accepted |
| [0002](adr/0002-debian-bookworm-base-image.md) | Use the Debian Bookworm base image | Accepted |
| [0003](adr/0003-csrf-for-all-admin-modules.md) | CSRF protection for all admin modules | Accepted |
| [0004](adr/0004-password-hash-migration.md) | Migrate admin passwords to `password_hash` | Accepted |
| [0005](adr/0005-secrets-from-environment.md) | Load secrets from environment variables | Accepted |
| [0006](adr/0006-keep-phpexcel-for-now.md) | Keep patched PHPExcel for now | Accepted |

New ADRs: copy the structure of an existing one (Context / Decision / Consequences), number
sequentially, and add a row above.
