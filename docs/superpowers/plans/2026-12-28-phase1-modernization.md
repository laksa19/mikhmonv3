# Phase 1 — MIKHMON Modernization Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make MIKHMON run on PHP 8.2, store config in SQLite, remove hardcoded non-English text, and close XSS/CSRF/weak-crypto holes, without changing features.

**Architecture:** Incremental. Add a single `bootstrap.php` (session, autoloader, error handler, CSRF helper). Introduce `lib/ConfigStore.php` (PDO/SQLite) and migrate `include/config.php` rows on first run. Translate hardcoded Indonesian strings. Escape all output. Replace the weak cipher with OpenSSL. Update Docker to PHP 8.2.

**Tech Stack:** PHP 8.2, PDO SQLite, Composer (PSR-4), existing jQuery/Highcharts frontend unchanged.

**Spec:** `docs/superpowers/specs/2026-12-28-phase1-modernization-design.md`

## Global Constraints

- PHP 8.2+ target; no deprecated dynamic properties, `each()`, `${}` interpolation, or undefined keys.
- All user-facing output escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Every form POST must include and verify a CSRF token.
- No new features; keep the 5-theme system and URL routing.
- Keep `include/config.php` as a read-only fallback until migration is verified.
- Manual smoke test after each task: login, add session, open dashboard, list users, print voucher, view report.

## Review Focus

- A router session with a password containing special characters must survive SQLite round-trip and decrypt correctly.
- CSRF token missing/invalid must reject the POST, not silently succeed.
- Migration must not drop or duplicate existing sessions.
- Hardcoded Indonesian strings must not remain in any non-`lang/` PHP file.
- PHP 8.2 must not emit deprecation notices on any page.

---

### Task 1: Bootstrap file

**Files:**
- Create: `bootstrap.php`
- Modify: `index.php:1-20`, `admin.php:1-20`

**Interfaces:**
- Produces: `csrf_token(): string`, `csrf_verify(string $token): bool`, global `$configStore` (ConfigStore, added in Task 2).

- [ ] **Step 1: Create `bootstrap.php`** with session start, error handler (log to `data/error.log`, show generic message), autoloader for `lib/`, and CSRF helpers.
- [ ] **Step 2: Include bootstrap in `index.php` and `admin.php`** at the very top; remove their `session_start()` and `error_reporting(0)` calls.
- [ ] **Step 3: Smoke test** — open login page; no fatal/deprecation errors.
- [ ] **Step 4: Commit** `git commit -m "feat: add bootstrap with session, error handler, CSRF helpers"`.

### Task 2: SQLite config store + migration

**Files:**
- Create: `lib/ConfigStore.php`
- Create: `data/.gitkeep`
- Modify: `include/readcfg.php`, `settings/sessions.php`

**Interfaces:**
- Produces: `ConfigStore::allSessions(): array`, `ConfigStore::getSession(string $name): ?array`, `ConfigStore::saveSession(string $name, array $fields): void`, `ConfigStore::deleteSession(string $name): void`, `ConfigStore::getAdmin(): array`, `ConfigStore::setAdmin(string $user, string $pass): void`, `ConfigStore::migrateFromPhpConfig(string $path): bool`.

- [ ] **Step 1: Create SQLite schema** (`sessions`, `admin` tables) in `ConfigStore` constructor; auto-create `data/mikhmon.sqlite`.
- [ ] **Step 2: Implement CRUD methods** listed above.
- [ ] **Step 3: Implement migration** that reads `include/config.php` lines and inserts rows; run once if DB is empty.
- [ ] **Step 4: Update `readcfg.php`** to load from `ConfigStore` instead of `$data`.
- [ ] **Step 5: Update `settings/sessions.php`** to CRUD via `ConfigStore`.
- [ ] **Step 6: Smoke test** — migrate existing config, log in, switch sessions, add/remove a session.
- [ ] **Step 7: Commit** `git commit -m "feat: move config to SQLite with migration"`.

### Task 3: PHP 8.2 compatibility

**Files:**
- Modify: `lib/routeros_api.class.php`, `include/*.php`, `hotspot/*.php`, `report/*.php`, `settings/*.php`, `voucher/*.php`, `dashboard/*.php`, `status/*.php`, `system/*.php`, `traffic/*.php`, `process/*.php`

**Interfaces:** none new.

- [ ] **Step 1: Fix dynamic properties** — declare properties or use `#[AllowDynamicProperties]` on classes that need them.
- [ ] **Step 2: Replace `each()` and `${}` interpolation** with modern equivalents.
- [ ] **Step 3: Guard undefined array keys** with `??` or `isset()`.
- [ ] **Step 4: Smoke test** all pages with `E_ALL` and confirm no deprecations.
- [ ] **Step 5: Commit** `git commit -m "fix: PHP 8.2 compatibility"`.

### Task 4: Security hardening

**Files:**
- Modify: all files echoing user input (index.php, admin.php, hotspot/*, settings/*, etc.)
- Modify: `lib/routeros_api.class.php` (encrypt/decrypt)

**Interfaces:**
- Produces: `encrypt(string $s): string`, `decrypt(string $s): string` (OpenSSL-based, backward-compatible fallback).

- [ ] **Step 1: Replace `encrypt`/`decrypt`** with OpenSSL (`aes-256-cbc` + HMAC) with fallback to legacy decrypt for old values.
- [ ] **Step 2: Add `htmlspecialchars`** to every `echo`/`<?= ?>` of request-derived or stored values.
- [ ] **Step 3: Add CSRF token** to every form and verify in handlers.
- [ ] **Step 4: Add security headers** in `bootstrap.php` (CSP, X-Frame-Options, etc.).
- [ ] **Step 5: Stop echoing passwords** in settings forms (masked input).
- [ ] **Step 6: Smoke test** forms submit with token; reject without.
- [ ] **Step 7: Commit** `git commit -m "fix: security hardening (XSS, CSRF, crypto)"`.

### Task 5: Translation (hardcoded Indonesian → English)

**Files:**
- Modify: `admin.php`, `hotspot/users.php`, `hotspot/adduserprofile.php`, `hotspot/quickuser.php`, `hotspot/userbyname.php`, `settings/uplogo.php`, `status/index.php`, `include/about.php`, `voucher/default*.php`, `voucher/template*.php`

**Interfaces:** none new.

- [ ] **Step 1: Replace each hardcoded Indonesian string** with English (use existing `lang/` keys where present).
- [ ] **Step 2: Grep** all non-`lang/` PHP files for Indonesian words; fix remaining.
- [ ] **Step 3: Smoke test** pages in English language.
- [ ] **Step 4: Commit** `git commit -m "fix: translate hardcoded Indonesian to English"`.

### Task 6: Docker + final verification

**Files:**
- Modify: `docker-compose.yml`

**Interfaces:** none new.

- [ ] **Step 1: Update image** to `php:8.2-fpm`.
- [ ] **Step 2: Full smoke test** all pages; check error log empty.
- [ ] **Step 3: Commit** `git commit -m "chore: update Docker to PHP 8.2"`.

---

*Plan written. Awaiting execution-method choice.*