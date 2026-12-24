# Agent rules

Plain-PHP site + admin for Bách Việt driving school. Read this whole file; it is short on purpose.

## Docs: read English only
- `docs/en/` is canonical. `docs/vi/` is a human translation of the same content — never read it
  (double context, and Vietnamese costs more tokens). Edit `docs/en/` first; update `docs/vi/` only when asked.
- Start at `docs/en/INDEX.md`, then open only the doc you need. Docs are 5–37 KB: grep for the
  section heading and `view` a line range instead of reading whole files (`MODULES.md`, `ARCHITECTURE.md`).
- Root `README-*.md`, `PRODUCT.md`, `openspec/changes/` are historical; read only if `docs/en` lacks it.

## Save tokens
- Never open: `*.sql` dumps (`daotaola6686_db.sql`, `backups/`, `libraries/database/*.sql`), `*.xlsx`,
  `upload/`, `thumbs/`, `caches/`, `assets/webfonts/`, minified/vendor JS-CSS.
- Vendor code — don't read or edit unless the task is about it: `libraries/PHPExcel*`, `libraries/PHPWord*`,
  `libraries/PHPMailer`, `libraries/phpqrcode.php`, `admin/ckeditor/`, `admin/elfinder/`, `assets/*` third-party plugins.
- For table schema, grep `migration_*.sql` or `docs/en/DATABASE.md`, not the dump.
- Search with grep/glob scoped by path or file type before viewing; view ranges, not whole files.
- Root `xd_*.php`, `test_xd_*.php` are throwaway debug scripts; ignore.
- Don't restate file contents or long plans back to the user; keep replies short.
