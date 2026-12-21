# ADR 0002 — Use the Debian Bookworm base image

- Status: Accepted
- Date: 2026-12

## Context

The PHP 8.3 official images are published for Debian Bookworm (12) and Trixie (13). The previous
image was Bullseye-based and installed LibreOffice from a downloaded `.deb` bundle to get a
version able to read `.xlsb` files. MariaDB runs inside the same container on a Fly volume that
was initialised by MariaDB 10.5 (Bullseye).

## Decision

Use `php:8.3-apache-bookworm`:
- LibreOffice (calc, writer, core, without recommends) comes from the Debian repository (7.4.x),
  which reads `.xlsb` — the manual `.deb` step is removed.
- MariaDB becomes 10.11 (LTS). `start.sh` runs `mariadb-upgrade` after the server is ready so a
  10.5 data directory is upgraded in place; it is a no-op afterwards.

Trixie was not chosen to limit simultaneous changes (newer MariaDB 11.x, newer ICU/LibreOffice).

## Consequences

- Smaller, reproducible image; security updates via `apt`.
- The data-directory upgrade is one-way: **snapshot the Fly volume before deploying**; rollback
  requires restoring the snapshot together with the old image.
- Verified build: PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7.
