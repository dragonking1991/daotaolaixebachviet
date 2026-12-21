# ADR 0003 — CSRF protection for all admin modules

- Status: Accepted
- Date: 2026-12

## Context

A CSRF layer existed only for the `daotao` and `xangdau` modules (explicit read-only act lists).
All other admin modules (news, product, user, photo, setting, …) performed writes — including
deletes — through plain GET links and unprotected POST forms, and admin AJAX endpoints had no token.

## Decision

Extend [libraries/admin_csrf.php](../../../libraries/admin_csrf.php):
- `daotao` / `xangdau`: unchanged rules (read-only allow-list).
- Every other module: **all POST requests** need a token; GET requests need a token when the act
  matches `^(save|delete|create|sync|upload[A-Z])` (`admin_csrf_legacy_write_act`).
  `com=user&act=login` is exempt.
- [requick.php](../../../libraries/requick.php) calls `admin_csrf_guard()` after the login check.
- Admin AJAX ([admin/ajax/ajax_config.php](../../../admin/ajax/ajax_config.php)) calls
  `admin_csrf_ajax_guard()` (HTTP 403 when the token is missing or wrong).
- elFinder write commands require a valid token.
- Client side, [admin-csrf.js](../../../admin/assets/js/admin-csrf.js) attaches the token to
  same-origin links, `data-url` attributes, forms and jQuery AJAX (`X-CSRF-Token` header), including
  nodes added later (MutationObserver). `window.adminCsrfUrl(url)` is available for custom code.

## Consequences

- Requests covered by these guards require a valid token. Check new write routes explicitly,
  especially legacy GET actions whose names do not match the listed prefixes.
- Custom JavaScript that builds requests without jQuery must add the token itself.
- Forms posted after the session expired show the "invalid session" message instead of saving.
