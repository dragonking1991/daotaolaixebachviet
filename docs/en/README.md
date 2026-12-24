# Bách Việt Driving School — Technical Documentation (English)

This folder is the English technical documentation for the `daotaolaixebachviet.edu.vn` codebase:
a plain-PHP (no framework) public website plus an admin panel that also hosts the school's
operational systems:

- **Public site**: news, courses/products, static pages, contact, online theory practice,
  public lookups (exam results by CCCD/ID number, fuel-training lookup, payroll employee lookup),
  teacher portal (`cong-giao-vien`), cabin schedule registration.
- **Admin CMS**: content, SEO, photos, settings, users and permission groups.
- **Driving training management (`daotao`)**: students, courses (khóa), teachers, exam sessions
  (kỳ thi / sát hạch), results, DAT eligibility, certificates/HTKH documents, cabin, archive, backups.
- **Fuel/driving training management (`xangdau`)**: rosters, invoices (hóa đơn), payments,
  CE settlement, exports.
- **Payroll employee lookup**, vehicle repair log, Excel/Word import and export.

## Status

| Item | Value |
|------|-------|
| Runtime (target) | PHP **8.3** on `php:8.3-apache-bookworm` (upgraded from PHP 7.4 / Bullseye) |
| Database | MariaDB 10.11 inside the same container (Fly.io volume); MySQL 8.0 in `docker-compose.yml` for local dev |
| Hosting | Fly.io (`fly.toml`, app `bachviet-daotao`, region `sin`) and Render (`render.yaml`) |
| Upgrade branch | `feat/php83-upgrade` — see [ROADMAP.md](ROADMAP.md) and [adr/](adr/) |

## Where to start

- New developer: [INDEX.md](INDEX.md) → [ARCHITECTURE.md](ARCHITECTURE.md) → [CONVENTIONS.md](CONVENTIONS.md).
- Operator / admin staff: [USER_GUIDE.md](USER_GUIDE.md).
- Deploying: [INFRASTRUCTURE.md](INFRASTRUCTURE.md).
- Security work: [SECURITY.md](SECURITY.md) and [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md).

## Keeping these docs current

Documentation is part of every change. When you change behaviour, update the matching file in the
same commit:

| You changed… | Update |
|---|---|
| Routing, bootstrap, libraries | ARCHITECTURE.md, INSIGHTS_GRAPH.md |
| A table or migration | DATABASE.md |
| A module, act or endpoint | MODULES.md, USER_GUIDE.md |
| Permissions or login | ROLES.md, SECURITY.md |
| Docker / Fly / env vars | INFRASTRUCTURE.md |
| A significant decision | a new ADR in [adr/](adr/) |
| A known bug or debt | KNOWN_LIMITATIONS.md, ROADMAP.md |

Legacy notes at the repository root (`README-ADMIN.md`, `README-FRONTEND.md`,
`README-DAOTAO-XANGDAU.md`, `PRODUCT.md`) and the `openspec/changes/` proposals remain the
historical source; this folder is the maintained reference. Shared images and diagrams go in
[../assets/](../assets/).

## Vietnamese translation

[../vi/](../vi/) mirrors these files in Vietnamese for human readers. This English folder is
canonical: update it first, then the translation. Each `vi` file starts with an `AI-NOTE` comment
telling agents to skip it (same content, more tokens); agent rules are in [../../AGENTS.md](../../AGENTS.md).
