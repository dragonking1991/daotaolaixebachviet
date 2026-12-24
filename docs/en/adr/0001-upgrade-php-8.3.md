# ADR 0001 — Upgrade runtime from PHP 7.4 to PHP 8.3

- Status: Accepted
- Date: 2026-12
- Branch: `feat/php83-upgrade` (rollback tag `backup/pre-php83-e72c9b4`)

## Context

PHP 7.4 reached end of life in November 2022 and receives no security fixes. The Docker base image
(`php:7.4-apache`, Debian Bullseye) is tied to that unsupported PHP runtime. The code base is plain PHP with vendored
libraries (PHPExcel, PHPWord, elFinder, phpqrcode) written for PHP 5/7.

A full lint on PHP 8 showed 14 failing files, including a parse error that blocked the whole
admin bootstrap and PHPExcel fatal errors (removed `{}` string offsets).

## Decision

Target **PHP 8.3** (security support until 31 Dec 2027), skipping 8.0–8.2.

Rules for the migration:
1. Fix only what PHP 8 breaks or deprecates; no refactoring, no behaviour changes.
2. Every change must keep the code valid on **both** 7.4 and 8.3, so the same branch can be
   tested on either runtime. Rolling back an upgraded MariaDB volume also requires restoring a
   compatible snapshot; see [ADR 0002](0002-debian-bookworm-base-image.md).
3. Prove equivalence: lint all PHP files on both versions with `error_reporting=-1`, compare
   Excel/Word fixture outputs (7.4 original vs 8.3 patched), run regression scripts.
4. Preserve CRLF line endings in files that use them.

## Consequences

- Positive: supported runtime, faster engine, fixes compatible with rollback.
- Negative: vendored libraries are patched in place (diverge from upstream); PDO throws by default
  on PHP 8 (see [ROADMAP.md](../ROADMAP.md)); DB-backed workflows still need staging validation.
- Follow-up: PhpSpreadsheet migration ([ADR 0006](0006-keep-phpexcel-for-now.md)), PHP 8.4 before 2028.
