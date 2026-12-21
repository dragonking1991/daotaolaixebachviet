# ADR 0004 — Migrate admin passwords to `password_hash`

- Status: Accepted
- Date: 2026-12

## Context

Admin passwords were stored as `md5(secret . password . salt)` with a global secret/salt in
`config.php` — fast to brute force once the DB or config leaks. `table_user.password` is
`varchar(225)`, large enough for bcrypt/argon hashes.

## Decision

- New/changed passwords use `password_hash($pw, PASSWORD_DEFAULT)`
  (`Functions::hash_admin_password`).
- Login uses `Functions::verify_admin_password()`: `password_verify` for modern hashes; otherwise
  the legacy md5 compared with `hash_equals`. A successful legacy (or outdated-algorithm) login
  **rehashes** and stores the new hash before the session hash is computed.
- `session_regenerate_id(true)` after login; login tokens from `random_bytes`.

## Consequences

- Transparent migration, no forced reset. Accounts that never log in keep md5 hashes —
  consider resetting them.
- `APP_SECRET`/`APP_SALT` must keep their current values until migration is complete.
- Member and front-end passwords are out of scope (still md5) — see
  [KNOWN_LIMITATIONS.md](../KNOWN_LIMITATIONS.md#security).
