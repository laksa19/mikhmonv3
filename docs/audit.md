# MIKHMON v3 — Codebase Audit

**Project:** MIKHMON V3 (MikroTik Hotspot Monitor)
**Type:** PHP 7.4 web app (no framework, no database, file-based config)
**Size:** 100 PHP files, ~13,200 lines
**Date:** 2026-12-28

## 1. Overview

MIKHMON is a single-page-ish PHP application that manages MikroTik RouterOS
hotspots via the RouterOS API. It stores router sessions in a hand-parsed PHP
config file (`include/config.php`) and uses `$_SESSION` for state. UI is
server-rendered HTML with jQuery and minified theme CSS/JS.

## 2. Tech stack

- PHP (tested on 7.4; uses `var` properties, old-style)
- RouterOS API class (`lib/routeros_api.class.php`)
- jQuery + Highcharts + Pace + Font Awesome 4
- No composer, no autoloader, no tests, no build step
- Docker compose for a test lab (php:7.4-fpm + nginx + routeros)

## 3. Findings

### 3.1 Security

| # | Issue | Location | Risk |
|---|-------|----------|------|
| S1 | `error_reporting(0)` in 63 files hides all errors | everywhere | High |
| S2 | No input validation/escaping on `$_GET`/`$_POST` echoed into HTML | index.php, admin.php, hotspot/*.php | High (XSS) |
| S3 | Weak home-grown cipher for passwords (`encrypt`/`decrypt` with key 128, Caesar+base64) | lib/routeros_api.class.php | High |
| S4 | Passwords shown in plain text in settings forms (`value="<?= decrypt($passwdhost) ?>"`) | settings/settings.php | Medium |
| S5 | No CSRF protection on any form | all forms | Medium |
| S6 | Config file is PHP code parsed by `explode` delimiters; a malformed value breaks parsing | include/readcfg.php | Medium |
| S7 | `unlink()` on user-controlled logo name | admin.php | Medium |
| S8 | No Content-Security-Policy / security headers | include/headhtml.php | Low |
| S9 | SSL verification disabled in RouterOS API stream context | lib/routeros_api.class.php | Medium |
| S10 | Admin password compared with `==` (timing) | admin.php | Low |

### 3.2 Code quality

| # | Issue | Notes |
|---|-------|-------|
| Q1 | No autoloading/namespaces; `include`/`require` chains | 100 files |
| Q2 | `session_start()` called in 53 files | Should be once in bootstrap |
| Q3 | Mixed HTML/PHP with business logic in views | everywhere |
| Q4 | Global functions in `lib/routeros_api.class.php` (encrypt, rand*, formatDTM) | should be classes |
| Q5 | `formatDTM()` is a 120-line if/elseif ladder | unmaintainable |
| Q6 | Duplicated RouterOS connect code in ~30 files | DRY violation |
| Q7 | Dead/empty files (`css/index.php`, `js/index.php`, `img/index.php`, `lib/index.php`) | clutter |
| Q8 | Minified vendor JS/CSS checked in (jquery, highcharts, mikhmon-ui themes) | bloat |
| Q9 | No PHPDoc/typing; `var` properties | modernization |
| Q10 | Inconsistent indentation and brace style | style |

### 3.3 Internationalization (non-English text)

Hardcoded Indonesian strings found in source (outside `lang/`):

- `admin.php` — alert "Silakan periksa kembali IP, User, Password..."
- `hotspot/users.php` — alert "Silakan pilih salah satu Comment..."
- `hotspot/adduserprofile.php` — "Nama Profile tidak boleh berisi spasi"
- `hotspot/quickuser.php` and `hotspot/userbyname.php` — "Hari", "Jam", "Menit" unit labels
- `settings/uplogo.php` — "File tidak diupload..."
- `status/index.php` — Indonesian title array (English array exists, chosen by lang)
- `include/about.php` — "Aplikasi ini dipersembahkan...", "Terima kasih..."
- `voucher/*.php` templates — "Kode Voucher" (default templates)

Also `lang/id.php` is the Indonesian translation; other lang files (en, es, tl, tr) exist.

### 3.4 UI / UX (web-design-guidelines)

- Inline styles everywhere (`style="..."`), no design tokens
- No responsive grid beyond Bootstrap-like classes; tables not mobile-friendly
- Accessibility: missing labels, `alt` on images, keyboard nav, focus states
- Color contrast unknown; theme switching via minified CSS
- No loading/empty/error states in many views
- jQuery 1.x-era patterns; no modern component structure
- Voucher templates use inline HTML tables with hardcoded "Kode Voucher"

### 3.5 Performance

- `ob_gzhandler` output buffering
- No caching; every page hits RouterOS API synchronously
- AJAX `.load()` polling every few seconds for dashboard
- `ini_set('max_execution_time', 300)` in long pages

### 3.6 Maintainability

- No tests, no CI
- No dependency management (composer)
- Config stored as executable PHP with delimiter parsing
- RouterOS API class is v1.6 (2009-era)
- README is Indonesian changelog

## 4. Recommended roadmap

**Phase 0 — Audit (done).**

**Phase 1 — Safety & i18n (low risk, high value)**
- Replace `error_reporting(0)` with proper error handling + logging.
- Escape all output (`htmlspecialchars`), validate inputs.
- Translate hardcoded Indonesian strings to English (and route through `lang/`).
- Add CSRF tokens to forms.

**Phase 2 — Security hardening**
- Replace weak cipher with `password_hash`/`openssl_encrypt` for stored secrets.
- Stop echoing passwords; use masked inputs.
- Add security headers.

**Phase 3 — Refactor to modern PHP**
- Introduce composer + PSR-4 autoloading.
- Bootstrap with single `session_start()`.
- Extract RouterOS service class; remove duplicated connect code.
- Replace `formatDTM` ladder with a parser.
- Move config to JSON/SQLite instead of parsed PHP.

**Phase 4 — UI modernization**
- Modern CSS (variables, responsive), accessible components.
- Replace jQuery polling with fetch + intervals; keep progressive enhancement.

**Phase 5 — Features**
- TBD with user (see questions).

## 5. Translation checklist (files to edit)

1. `admin.php` (alert text)
2. `hotspot/users.php` (alert text)
3. `hotspot/adduserprofile.php` (validation message)
4. `hotspot/quickuser.php` (Hari/Jam/Menit → Day/Hour/Minute)
5. `hotspot/userbyname.php` (Hari/Jam/Menit → Day/Hour/Minute)
6. `settings/uplogo.php` (upload error)
7. `status/index.php` (Indonesian title array → English)
8. `include/about.php` (two paragraphs)
9. `voucher/default*.php`, `voucher/template*.php` ("Kode Voucher" → "Voucher Code")

## 6. Open questions for the user

1. **Scope:** Do you want the full modernization (Phases 1–4) or only translation + security (Phases 1–2)?
2. **PHP version target:** Stay on 7.4 (Docker) or move to 8.x?
3. **Config storage:** Keep file-based config or move to SQLite/JSON?
4. **UI:** Keep the existing theme system (5 themes) or redesign?
5. **Features:** Any new features you want (e.g., user management, API, mobile)?
6. **Tests:** Should I add a test harness, or skip tests?

---

*This audit is read-only. No code was changed.*