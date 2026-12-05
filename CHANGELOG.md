# CHANGELOG

Semua perubahan penting pada proyek ini didokumentasikan di file ini.

Format berdasarkan [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [v3.24] — 2026-12-05

Rilis pengerasan keamanan, perbaikan, dan fitur. Mikhmon tetap bisa dipasang
dengan menyalin folder; lihat README.

### Security
- Password admin disimpan sebagai `password_hash()` (prefix `hash:`); format lama dikonversi otomatis saat login. Tidak ada lagi password bawaan `1234`; login ditolak bila password belum diset.
- **Halaman setup pertama kali (web)** untuk instalasi baru — membuat akun admin dari browser tanpa command line (`include/setup.php`); hanya aktif selama password belum diset.
- `include/config.php` tidak lagi dilacak Git (ada `include/config.php.example`); dibuat otomatis, berisi password admin ter-hash.
- Proteksi CSRF (Fetch Metadata / Origin / Referer) pada semua POST dan aksi GET (`remove-*`, `enable-*`, dll.); cookie sesi `HttpOnly` + `SameSite=Lax`; `session_regenerate_id()` setelah login; reset rate-limit setelah login berhasil.
- Escaping keluaran di seluruh halaman: data dari tamu hotspot (log, DHCP, host, user aktif, cookie) maupun data dari router (profil, user, scheduler, laporan penjualan, ekspor); parameter `session` divalidasi.
- Blokir akses web ke `wa-gateway/`, `logs/`, `tools/`, `test/`, dan dotfiles (`.htaccess` + `nginx.conf`); validasi panjang `include/.key.php`.
- WA Gateway: wajib `API_KEY` ≥ 32 karakter (tanpa key bawaan), default listen `127.0.0.1`, perbandingan key constant-time, validasi tipe input.

### Added
- **Modul PPP / PPPoE**: User PPP (daftar + status jatuh tempo + filter, tambah, edit, enable/disable, hapus), Profil PPP, PPP Aktif.
- **Isolir otomatis**: jatuh tempo per pelanggan disimpan sebagai tag di komentar secret (`[mk:due=…]`); Perpanjang / Isolir / Buka isolir; cron `tools/ppp-isolir.php` (`--dry-run`, `--session`, lock).
- **Halaman "silakan bayar"** publik (`isolir/`) + pengalihan di router (web proxy redirect + NAT + filter; RouterOS v6 & v7) yang bisa dipasang/dihapus dari UI atau skrip.
- **Alert NOC via cron** (`tools/noc-check.php`): router mati/hidup, CPU/memori tinggi, ke WhatsApp/Telegram.
- `lib/ppp.php`, `lib/noc.php` (logika bersama UI + cron); `include/ppp_config.php` (dibuat otomatis).

### Changed
- Grafik (Highcharts) dimuat lokal dari `js/highcharts/`, tidak lagi dari CDN — berfungsi tanpa internet.
- Koneksi API gagal-cepat saat router mati (2 percobaan, cache offline 15 dtk per sesi) — halaman tidak lagi menggantung belasan–puluhan detik.
- README ditulis ulang: pemasangan inti (salin folder) vs fitur tambahan.
- Berkas versi di-rename `verson.txt` → `version.txt` (perbaikan ejaan warisan upstream); semua rujukan kode (`include/version.php`, cek-update di `settings/sessions.php`) ikut diperbarui.

### Fixed
- **Dukungan RouterOS v6 & v7**: tanggal kedaluwarsa dibaca dalam format v6 (`nov/28/2026`) maupun v7 ISO (`2026-11-28`) di sisi PHP (`lib/mikdate.php`); monitor auto-expiry (`bgservice`) kini mengenali kedua format (cabang v6 dipertahankan apa adanya). Perlu validasi di router v7 nyata.
- **Mode REST API** kini berfungsi penuh: edit/hapus/filter berdasarkan `.id`, tambah (`PUT`), pesan error, IP `host:port`, laporan, reboot/shutdown.
- **API binary** tidak lagi memotong nilai yang mengandung `=` (komentar, password, skrip) — sebelumnya tag jatuh tempo PPP bisa hilang saat user diedit.
- Halaman status voucher publik & info harga bisa login ke router lagi (dua fungsi `decrypt()` yang bertabrakan).
- PHP 8: halaman tidak error 500 saat router tidak terjangkau; ganti tema/bahasa tidak merusak halaman; interface non-angka aman.
- Opsi Live Report tersimpan (pemisah `@|@` vs `@!@`); AJAX notifikasi mengembalikan JSON murni; QR WhatsApp dirender lokal; pengecekan versi membaca `version.txt` fork ini.

### Tests / CI
- `test/run.php`: 139 pemeriksaan (helper keamanan, klien REST & binary terhadap mock RouterOS, PPP, cron NOC & isolir, tanggal v6/v7), lulus di PHP 7.4, 8.1, 8.3.
- Mock RouterOS REST (`test/mock_routeros_rest.php`) dan API binary (`test/mock_routeros_binary.php`).
- GitHub Actions (`.github/workflows/ci.yml`): lint + tes di PHP 7.4/8.1/8.3, `node --check` WA gateway.

## [v3.23] — 2026-07-13

### Added
- **WhatsApp Anti-Ban Protection**:
  - Implemented asynchronous memory queue processing with human-like randomized delays (3s–8s).
  - Implemented hourly and daily rate limits with adaptive **Warm-up Mode** for newly activated numbers.
  - Implemented **Circuit Breaker** pausing (stops sending for 30 minutes after 5 consecutive message transmission failures) to protect gateway reputability.
  - Integrated recipient JID validation via `onWhatsApp()` check to skip invalid/non-WhatsApp targets.
  - Added JSON-based file persistence for rate limit counters at `wa-gateway/data/send_counter.json`.
  - Added the **Anti-Ban Protection Dashboard** UI card under notification settings with AJAX real-time status updates (limits, warm-up day progress, queue length, circuit-breaker status).
- **WhatsApp Gateway Microservice**: Decoupled Node.js gateway in `wa-gateway/` utilizing `@whiskeysockets/baileys` for multi-device pairing (QR code) and session persistence, exposing secure REST API `/status` and `/send` endpoints.
- **Notification Dispatcher**: Abstract API layer `lib/notification.php` with file-based JSON persistence to track router status transitions and enforce notification cooldowns.
- **Notification Configuration UI**: Built `settings/notif_settings.php` with real-time gateway status badges, credential forms, custom alert thresholds, and inline test dispatcher buttons.
- **Operational Alerts Triggers**: Integrated notification event hooks for router connection losses/threshold excesses (`dashboard/noc_fetch.php`), single voucher generation (`hotspot/adduser.php`), and summary alerts for batch voucher runs (`hotspot/generateuser.php`).
- **Dark Mode Theme Engine**: Created CSS variables stylesheet `css/mikhmon-theme.css` and navbar toggle button (`include/menu.php`) with browser `localStorage` state persistence.
- **Typography & Icons Upgrades**: Bundled Inter font family locally (`css/fonts/inter/`) and upgraded icons library to Font Awesome 6 Free with legacy v4-shims.

### Security
- **`.gitignore`**: Tambah perlindungan untuk `include/.key.php` (sodium encryption key) dan `include/notif_config.php` (runtime notification config berisi token/key asli) agar tidak ter-commit ke repository publik.
- **`wa-gateway/.env.example`**: Ganti nilai default `API_KEY` dengan placeholder eksplisit agar pengguna tidak menggunakan key default yang sudah diketahui publik.
- **`settings/notif_settings.php`**: Tambah `file_exists()` guard untuk `notif_config.php` — aplikasi tidak crash saat fresh install sebelum konfigurasi notifikasi disimpan pertama kali.

### Fixed
- **`hotspot/userbyname.php`** (line 280): De-obfuscate `_0x7baa` JavaScript array — diganti dengan kode jQuery yang terbaca: `$(document).ready(function(){ $(".printBT").click(...) })`. Memperbaiki inkonsistensi antara klaim devlog Sprint 1 dan implementasi aktual.
- **`hotspot/userbyname.php`**: Resolved a critical syntax error caused by an unclosed `echo` statement wrapping Javascript block on line 79, which produced a cascade of PHP parsing errors when viewing hotspot user details.

### Changed
- `include/headhtml.php`: Added FA6 styles, theme variables, and migrated Highcharts scripts to high-speed CDNs.
- `admin.php`: Registered routing endpoint for notifications configuration page.
- `verson.txt` (and typo-fallback reference): Maintained consistent version numbering scheme across system version outputs.

---

## [v3.22] — 2026-07-12

### Added
- **NOC Multi-Router Dashboard**: Asynchronous real-time dashboard aggregating statuses of all configured routers in parallel using AJAX. Features auto-refresh, offline detection, and custom status color alerts.
- **QoS / Simple Queue Manager**: Interface for viewing, searching, adding, editing, and deleting MikroTik Simple Queues, with nested queue hierarchy support and preset rate templates.
- **QoS RouterOS Integrations**: Custom route registration and CSRF-protected deletion endpoints.

### Changed
- `include/menu.php`: Added NOC Dashboard and Simple Queue sidebar navigation items with active page highlighted states.
- `index.php` and `admin.php`: Added routing endpoints for QoS features and NOC multi-router administration.
- Table search filter component: Integrated simple queue search matching dynamically with Mikhmon's filterTable JS framework.

---

## [v3.21] — 2026-07-12

### Security
- Enkripsi password router: ganti XOR+base64 dengan `sodium_crypto_secretbox()` atau `openssl` AES-256-CBC (soft-migration otomatis dari format lama)
- Tambah CSRF token protection pada form login dan form pengaturan
- Tambah rate limiting login (maks 5 percobaan / 5 menit per IP)
- Tambah security headers: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, X-XSS-Protection, Referrer-Policy
- Tambah audit log untuk aksi-aksi sensitif (logs/audit.log)
- Bersihkan obfuscated JavaScript di settings, dashboard, hotspot, dan traffic monitor

### Added
- `lib/security.php`: Library keamanan terpusat (CSRF, enkripsi, rate limiting, audit log)
- `lib/routeros_rest_api.class.php`: Client untuk RouterOS REST API (ROS 7.1+)
- Transparent dual-mode routing (Binary & REST API) di dalam `lib/routeros_api.class.php`
- `test/api_compat_test.php`: Script verifikasi kompatibilitas API

### Changed
- `settings/settings.php`: UI pengaturan sesi mendukung pilihan API Mode (Binary/REST)
- `include/readcfg.php`: Logika parser session config terintegrasi dengan parameter REST baru
- `include/headhtml.php`: Penambahan security headers HTTP
- `verson.txt`: Update versi ke v3.21


---

## [v3.20] — 2021-06-30

*Rilis terakhir dari upstream (laksa19/mikhmonv3)*

### Fixed
- Perbaikan typo script profile `on-login`

---

## [v3.19] — 2020-08-09

### Added
- Penambahan jumlah sisa voucher di "option comment" laman user list

---

## [v3.18] — 2019-08-16

### Added
- Penambahan harga jual (harga yang tampil di voucher)

---

> *Untuk changelog versi sebelumnya, lihat [README.md](../README.md) asli*
