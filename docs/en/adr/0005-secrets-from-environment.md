# ADR 0005 — Load secrets from environment variables

- Status: Accepted
- Date: 2026-12

## Context

`libraries/config.php` contained hard-coded DB password, hashing secret/salt, reCAPTCHA secret,
OneSignal REST key and a master admin password (`pass_admin`). The production host name was
derived from the client-supplied `Host` header.

## Decision

- Read `MYSQL*`, `APP_SECRET`, `APP_SALT`, `RECAPTCHA_SITEKEY`, `RECAPTCHA_SECRET`,
  `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_KEY` with `getenv()`, falling back to the legacy values so an
  unconfigured deployment behaves as before.
- Remove `pass_admin`.
- `$server_name` = `APP_HOST`, else the `Host` header only if it matches a hostname[:port] pattern.
- Full list in [INFRASTRUCTURE.md](../INFRASTRUCTURE.md#environment-variables).

## Consequences

- Secrets can be rotated without code changes (`fly secrets set`).
- Fallback values are still in the repository and its history: **rotate the external keys**;
  a later change should remove the fallbacks once production env vars are confirmed.
