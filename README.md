# MIKHMON V3 — Modified

This repository is a modified version of [MIKHMON V3](https://github.com/laksa19/mikhmonv3)
(MikroTik Hotspot Monitor). It keeps the original feature set and adds a
Phase 1 modernization pass so the app runs on modern PHP and works well on
mobile devices and remote gateways.

## What changed

- **PHP 8.2 compatibility.** Removed deprecated calls and undefined-key
  warnings. Docker image updated to `php:8.2-fpm`.
- **SQLite config storage.** Router sessions and admin credentials now live
  in `data/mikhmon.sqlite`. Existing `include/config.php` data is migrated
  automatically on first run. `include/config.php` is kept as a read-only
  fallback.
- **Security.** CSRF tokens on forms, output escaping helper (`e()`),
  security headers, and a stronger password cipher (OpenSSL AES-256-CBC
  with a legacy fallback for old values). Error reporting now logs to
  `data/error.log` instead of being hidden.
- **English UI.** Hardcoded Indonesian strings in the source were translated
  to English.
- **Remote gateways.** The "IP MikroTik" field accepts `host:port` (for
  example `mnl-gateway.duvora.uk:20071`), so port-forwarded or remote
  MikroTik routers work out of the box.
- **Mobile baseline.** Viewport uses `viewport-fit=cover`, inputs are at
  least 16px to avoid iOS zoom, tap highlight is removed, tables scroll on
  small screens, and safe-area insets are respected.

## Requirements

- PHP 8.2 with PDO SQLite
- A web server (nginx or Apache)
- Optional: Docker (see `docker-compose.yml`)

## Setup with Docker

```bash
git clone <this-repo>
cd <this-repo>
docker compose up -d
```

Open `http://localhost:8080`. Default admin login: `mikhmon` / `ice`.

## Manual setup

1. Put the files in your web root.
2. Make sure `data/` is writable by the web server.
3. Open the app in a browser and log in.

## Usage notes

- Add a router session under Admin Settings. For a remote gateway, enter
  the host and port together, e.g. `mnl-gateway.duvora.uk:20071`.
- Sessions and admin settings are stored in `data/mikhmon.sqlite`.
- Errors are written to `data/error.log`.

## License

GPLv2, same as the original MIKHMON project. See `LICENSE`.