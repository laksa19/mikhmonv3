# Phase 1 — MIKHMON Modernization Design

**Date:** 2026-12-28
**Scope:** Phase 1 only (translation + security + PHP 8.2 compatibility + SQLite config migration). No new features.
**Approach:** Approach 1 — incremental modernization in place.

## 1. Intent and why

MIKHMON v3 is a 2018-era PHP app. The goal of Phase 1 is to make it
run on PHP 8.2, store config in SQLite, remove hardcoded non-English
text, and close the obvious security holes — without rewriting the app
or changing its feature set. The user connects to remote MikroTik
routers over WireGuard by using the WireGuard peer IP as the router IP;
no code change is needed for that.

## 2. Goals

- Run on PHP 8.2 without deprecation/fatal errors.
- Move router sessions and admin credentials from `include/config.php`
  (parsed PHP) to a SQLite database (`data/mikhmon.sqlite`).
- Translate all hardcoded Indonesian strings to English.
- Escape all output and validate input to remove XSS risk.
- Add CSRF tokens to forms.
- Replace `error_reporting(0)` with a real error handler + logging.
- Replace the weak `encrypt`/`decrypt` cipher with `openssl_encrypt`
  for stored router passwords (backward-compatible migration).

## 3. Non-goals (Phase 1)

- No new features (including no WireGuard management UI).
- No framework (Slim/Laravel) and no template engine.
- No UI redesign beyond accessibility/escaping fixes.
- No test suite (manual smoke test only).
- No change to RouterOS API protocol handling.

## 4. Constraints

- Must keep working on every page after each step (incremental).
- Must not break existing user configs: provide a one-time migration
  from `include/config.php` to SQLite.
- Must keep the 5-theme system and existing URL routing.
- PHP 8.2 target; Docker image updated to `php:8.2-fpm`.
- SQLite (PDO) available in the PHP image.

## 5. Approach (chosen)

Approach 1: incremental modernization in place.

Steps (each a separate commit-sized change):

1. **Bootstrap** — create `bootstrap.php` (session, autoloader stub, error
   handler, CSRF helper). Include it from `index.php` and `admin.php`.
   Remove per-file `session_start()` and `error_reporting(0)`.
2. **SQLite migration** — create `data/mikhmon.sqlite` with tables
   `sessions`, `admin`. Write `lib/ConfigStore.php` (PDO). Migrate
   existing `include/config.php` rows on first run. Update `readcfg.php`
   and `sessions.php` to use the store. Keep `include/config.php` as a
   read-only fallback during migration.
3. **PHP 8.2 fixes** — fix deprecated dynamic properties, `each()`,
   `${}` string interpolation, and undefined array keys. Type-hint
   where safe.
4. **Security** — `htmlspecialchars` on all echoed values; CSRF tokens
   in forms; security headers; stop echoing passwords (masked inputs);
   replace weak cipher with `openssl_encrypt`/`openssl_decrypt`.
5. **Translation** — replace hardcoded Indonesian strings with English
   (and route through `lang/` where a key exists).
6. **Docker** — update `docker-compose.yml` to `php:8.2-fpm`.

## 6. Parts decided by the user

- Scope: Phase 1 only.
- PHP target: 8.2+.
- Config storage: SQLite.
- Features: none new.
- WireGuard: connection over tunnel via peer IP (no code change).

## 7. What is left to the builder

- Exact SQLite schema column names.
- CSRF token storage mechanism (session vs. cookie).
- Whether to keep `include/config.php` fallback after migration.
- Order of steps if a dependency blocks an earlier one.

## 8. Risks

- SQLite migration must not lose existing sessions; back up first.
- `formatDTM` and other helpers must not break under PHP 8.2.
- No tests; manual smoke test of login, session add, user list, voucher
  print, report after each step.

## 9. Approval

Pending user approval of this design doc. After approval, invoke
`superpowers:writing-plans` to create the implementation plan.