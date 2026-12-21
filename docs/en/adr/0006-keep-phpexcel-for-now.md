# ADR 0006 — Keep patched PHPExcel for now

- Status: Accepted
- Date: 2026-12

## Context

All Excel import/export (student imports, exam results `.xls`, payroll, fuel-training reports)
uses the abandoned PHPExcel library vendored under `libraries/PHPExcel/`. Its successor
PhpSpreadsheet has a different API (namespaces, renamed methods) and would touch dozens of
business files.

## Decision

For the PHP 8.3 upgrade, keep PHPExcel and patch it minimally (string offsets, parameter order,
declared dynamic property, Excel5 autofilter TypeError). Validate with fixtures: 12 workbooks
read and round-tripped to `.xls`/`.xlsx` produce identical output on original/7.4 and patched/8.3.

## Consequences

- Upgrade risk stays small and reviewable.
- PHPExcel remains unmaintained; deprecations may appear in code paths not covered by fixtures.
- Migration to PhpSpreadsheet is on the [ROADMAP](../ROADMAP.md) as a separate project, ideally
  behind a thin adapter so business code changes once.
