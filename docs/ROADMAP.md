# ROADMAP — MIKHMON v3 Revitalisasi 2026

**Versi Dokumen:** 2.0.0  
**Diperbarui:** 2026-12-05  
**Status:** v3.24 dirilis — Sprint 1–4 selesai; lihat [Status terkini](#status-terkini-v324) dan [Backlog berikutnya](#backlog-berikutnya)

---

## Visi

Menjadikan MIKHMON sebagai **standar de-facto** tool manajemen MikroTik open-source berbasis PHP yang aman, modern, dan relevan untuk ekosistem jaringan 2026 — dengan tetap mempertahankan filosofi "zero-dependency deployment" yang membuatnya populer.

---

## Milestone Overview

```
2026 Q3                  2026 Q4                  2027 Q1
│                        │                        │
├── Sprint 1 ────────────┤                        │
│   Foundation &         │                        │
│   Security (v3.21)     │                        │
│                        ├── Sprint 2 ────────────┤
│                        │   Feature Value        │
│                        │   (v3.22)              │
│                        │                        ├── Sprint 3 ──────
│                        │                        │   UX & Integration
│                        │                        │   (v3.23)
```

Setelah Sprint 3, dikerjakan **Sprint 4 — Hardening, PPP/PPPoE & Kesiapan Produksi (v3.24, Des 2026)**.
Rincian ada di bagian Sprint 4 di bawah.

> **Catatan keakuratan.** Beberapa butir Sprint 1–3 di bawah awalnya ditandai selesai, tetapi saat
> ditinjau ulang untuk v3.24 ternyata tidak persis seperti yang tertulis. Koreksinya diberi tanda
> **⚠️ Koreksi v3.24** pada baris terkait, dan pekerjaan yang melengkapinya ada di Sprint 4.
---

## Sprint 1 — Foundation & Security
**Target Release:** v3.21  
**Estimasi Durasi:** 2–3 minggu  
**Branch:** `feature/sprint-1-security`

### Tujuan Sprint
Membangun fondasi keamanan yang solid dan menambahkan dukungan RouterOS REST API sebagai opsi, tanpa breaking change.

### Backlog

#### 🔴 KRITIS — Security Hardening

| ID | Task | File Utama | Status |
|---|---|---|---|
| S1-001 | Buat `lib/security.php` dengan fungsi CSRF, enkripsi sodium, rate limiting, audit log, helper `h()` | `lib/security.php` | `[x]` |
| S1-002 | Implementasi soft-migration enkripsi (XOR → sodium) di `readcfg.php` | `include/readcfg.php` | `[x]` |
| S1-003 | Tambah CSRF token di semua form POST | `admin.php`, `settings/settings.php`, semua `process/*.php` | `[x]` ⚠️ Koreksi v3.24: baru sebagian form; aksi GET (hapus/reset/enable/dll.) belum terlindungi. Dilengkapi di Sprint 4 (S4-003) |
| S1-004 | Tambah rate limiting di login handler | `admin.php` | `[x]` |
| S1-005 | Tambah audit logging di aksi-aksi penting | Multiple files | `[x]` |
| S1-006 | Tambah security headers di `include/headhtml.php` | `include/headhtml.php` | `[x]` |
| S1-007 | Bersihkan semua obfuscated JavaScript | `settings/settings.php`, `dashboard/home.php` | `[x]` |
| S1-008 | Tambah `logs/.htaccess` untuk blokir akses HTTP langsung ke log | `logs/.htaccess` | `[x]` |
| S1-009 | Wrap semua output dinamis dengan `h()` (audit XSS) | Multiple files | `[x]` ⚠️ Koreksi v3.24: fungsi `h()` ada tetapi belum dipakai di halaman. Escaping menyeluruh dikerjakan di Sprint 4 (S4-004) |

#### 🟠 TINGGI — RouterOS REST API

| ID | Task | File Utama | Status |
|---|---|---|---|
| S1-010 | Buat `lib/routeros_rest_api.class.php` | `lib/routeros_rest_api.class.php` | `[x]` |
| S1-011 | Buat `lib/api_factory.php` (factory pattern untuk pilih API mode) | `lib/api_factory.php` | ⚠️ Koreksi v3.24: **tidak dibuat sebagai berkas terpisah**; pemilihan mode binary/REST ada di kelas pembungkus `RouterosAPI` (`lib/routeros_api.class.php`) |
| S1-012 | Update `include/readcfg.php` untuk baca field `api_mode`, `rest_port`, `rest_ssl` baru | `include/readcfg.php` | `[x]` |
| S1-013 | Update `include/config.php` format (tambah field baru, backward compatible) | `include/config.php` | `[x]` |
| S1-014 | Update `index.php` gunakan `api_factory.php` untuk inisialisasi `$API` | `index.php` | `[x]` (melalui pembungkus `RouterosAPI`) |
| S1-015 | Tambah UI pilihan API Mode di settings | `settings/settings.php` | `[x]` |
| S1-016 | Buat `test/api_compat_test.php` | `test/api_compat_test.php` | `[x]` |

#### 🟡 SEDANG — Dokumentasi & DX

| ID | Task | File Utama | Status |
|---|---|---|---|
| S1-017 | Update `README.md` dengan info versi baru, requirements, dan changelog | `README.md` | `[x]` |
| S1-018 | Buat `CHANGELOG.md` | `CHANGELOG.md` | `[x]` |
| S1-019 | Update `verson.txt` ke v3.21 (typo dipertahankan untuk backward compat) | `verson.txt` | `[x]` (berkas kemudian di-rename `version.txt` di v3.24) |

---

## Sprint 2 — Feature Value
**Target Release:** v3.22  
**Estimasi Durasi:** 3–4 minggu  
**Branch:** `feature/sprint-2-features`  
**Prerequisite:** Sprint 1 merged dan stabil

### Tujuan Sprint
Menambah fitur-fitur high-value yang dibutuhkan operator jaringan modern, khususnya untuk skala multi-router.

### Backlog

#### 🟠 NOC Multi-Router Dashboard

| ID | Task | File Utama | Status |
|---|---|---|---|
| S2-001 | Buat `dashboard/noc.php` — halaman grid semua router | `dashboard/noc.php` | `[x]` |
| S2-002 | Buat `dashboard/noc_fetch.php` — AJAX endpoint fetch status per-router | `dashboard/noc_fetch.php` | `[x]` |
| S2-003 | Implementasi parallel browser-driven AJAX fetch per-router | `dashboard/noc.php` | `[x]` |
| S2-004 | Tambah menu NOC di sidebar | `include/menu.php` | `[x]` |
| S2-005 | Routing NOC di `admin.php` | `admin.php` | `[x]` |
| S2-006 | Card component design per-router (status, CPU, RAM, users, uptime) | `dashboard/noc.php` | `[x]` |
| S2-007 | Color threshold system (green/yellow/red) berbasis parameter | `dashboard/noc.php` | `[x]` |

#### 🟠 Bandwidth/QoS Manager

| ID | Task | File Utama | Status |
|---|---|---|---|
| S2-008 | Buat `qos/` directory | `qos/` | `[x]` |
| S2-009 | `qos/queues.php` — list Simple Queue | `qos/queues.php` | `[x]` |
| S2-010 | `qos/addqueue.php` — form tambah Simple Queue | `qos/addqueue.php` | `[x]` |
| S2-011 | Gabungkan handling logic di `qos/addqueue.php` & `qos/queuebyname.php` | `qos/` | `[x]` |
| S2-012 | `process/removequeue.php` — proses hapus queue | `process/removequeue.php` | `[x]` |
| S2-013 | Dukungan parent queue dan preset limit dinamis | `qos/` | `[x]` |
| S2-014 | Routing di `index.php` | `index.php` | `[x]` |
| S2-015 | Tambah menu QoS di sidebar | `include/menu.php` | `[x]` |

---

## Sprint 3 — UX & Integration
**Target Release:** v3.23  
**Estimasi Durasi:** 2–3 minggu  
**Branch:** `feature/sprint-3-ux`  
**Prerequisite:** Sprint 2 merged dan stabil

### Tujuan Sprint
Modernisasi tampilan dan menambah integrasi notifikasi untuk workflow operator.

### Backlog

#### 🟡 UI Modernisasi

| ID | Task | File Utama | Status |
|---|---|---|---|
| S3-001 | Implementasi CSS variables untuk theming | `css/` | `[x]` |
| S3-002 | Dark mode toggle dengan CSS variables | `css/`, `js/mikhmon.js` | `[x]` |
| S3-003 | Upgrade Font Awesome 4.x → 6.x via CDN (update semua referensi ikon) | `include/headhtml.php` | `[x]` ⚠️ Koreksi v3.24: dimuat **lokal** (`css/font-awesome/`), bukan CDN |
| S3-004 | Mobile responsive improvements di grid/table | `css/` | `[x]` |
| S3-005 | Upgrade Highcharts ke versi terbaru via CDN | `include/headhtml.php` | `[x]` ⚠️ Koreksi v3.24: sempat via CDN, lalu **dikembalikan ke berkas lokal** `js/highcharts/` (v8.2.0) agar grafik tampil tanpa internet |

#### 🟡 Notifikasi & Anti-Ban (Fork Only — tidak di-PR ke upstream)

| ID | Task | File Utama | Status |
|---|---|---|---|
| S3-006 | `lib/notification.php` — abstract notification handler | `lib/notification.php` | `[x]` |
| S3-007 | Telegram Bot integration | `lib/telegram_notif.php` | `[x]` |
| S3-008 | WhatsApp Baileys Multi-Device integration | `wa-gateway/` | `[x]` |
| S3-009 | Settings UI untuk konfigurasi notifikasi | `settings/notif_settings.php` | `[x]` |
| S3-010 | Event trigger: user baru, router down, CPU tinggi | Multiple files | `[x]` ⚠️ Koreksi v3.24: alert router/CPU hanya terkirim saat halaman NOC terbuka; dilengkapi cron di Sprint 4 (S4-009) |
| S3-011 | WhatsApp Anti-Ban Protection suite (queue, rate limits, warm-up, circuit breaker, number check) | `wa-gateway/index.js`, `settings/notif_settings.php` | `[x]` |

---

## Sprint 4 — Hardening, PPP/PPPoE & Kesiapan Produksi
**Target Release:** v3.24 (dirilis 2026-12-05)  
**Branch:** `claude/*` → PR ke `master`  
**Prerequisite:** Sprint 3

### Tujuan Sprint
Menutup celah keamanan yang ditemukan pada audit penuh, memperbaiki bug fungsional, menambah modul PPP/PPPoE
(termasuk isolir otomatis), dan menyiapkan fork agar layak dipakai produksi — **tanpa mengorbankan prinsip
"salin folder"**.

### Backlog

#### 🔴 KRITIS — Keamanan

| ID | Task | File Utama | Status |
|---|---|---|---|
| S4-001 | Password admin disimpan sebagai `password_hash`; hapus password bawaan; migrasi lembut dari format lama | `lib/security.php`, `admin.php`, `include/readcfg.php` | `[x]` |
| S4-002 | Setup instalasi baru lewat browser (tanpa shell), CLI sebagai cadangan | `include/setup.php`, `tools/set-admin-password.php` | `[x]` |
| S4-003 | Proteksi CSRF terpusat (Fetch Metadata/Origin/Referer) untuk semua POST dan aksi GET; cookie sesi `HttpOnly`/`SameSite` | `lib/security.php`, `index.php`, `admin.php` | `[x]` |
| S4-004 | Escaping keluaran: data tamu hotspot dan data router; validasi parameter `session` | banyak berkas | `[x]` |
| S4-005 | Tutup injeksi kode ke `include/config.php` (validasi/escape penulisan config), hapus file sembarang, XSS sebelum login | `settings/`, `admin.php`, `lib/security.php` | `[x]` |
| S4-006 | `include/config.php` tidak dilacak Git; blokir akses web ke folder sensitif (`.htaccess`, `nginx.conf`); hardening WA Gateway | `.htaccess`, `nginx.conf`, `wa-gateway/` | `[x]` |

#### 🟠 TINGGI — Fungsional

| ID | Task | File Utama | Status |
|---|---|---|---|
| S4-007 | Perbaiki mode REST API (`.id`, `PUT`, error `!trap`, `host:port`, `write()/read()`) | `lib/routeros_rest_api.class.php` | `[x]` |
| S4-008 | Perbaiki parser API binary (nilai ber-`=` terpotong); gagal-cepat saat router mati | `lib/routeros_api.class.php` | `[x]` |
| S4-009 | Alert NOC lewat cron (`tools/noc-check.php`) + `lib/noc.php` bersama | `tools/`, `lib/` | `[x]` |
| S4-010 | Modul PPP/PPPoE: user, profil, aktif; jatuh tempo; isolir otomatis (cron); halaman "silakan bayar" + pengalihan router | `ppp/`, `isolir/`, `lib/ppp.php`, `tools/ppp-isolir.php` | `[x]` |
| S4-011 | Dukungan tanggal RouterOS v6 dan v7 (PHP + `bgservice`) | `lib/mikdate.php`, `hotspot/adduserprofile.php`, `hotspot/userprofilebyname.php` | `[x]` (skrip RouterOS perlu validasi di router v7 nyata) |
| S4-012 | Highcharts lokal; perbaiki AJAX notifikasi, QR WhatsApp lokal, Live Report | `index.php`, `settings/notif_settings.php` | `[x]` |

#### 🟡 SEDANG — Kualitas

| ID | Task | File Utama | Status |
|---|---|---|---|
| S4-013 | Tes otomatis (`test/run.php`, 139 pemeriksaan) + mock RouterOS REST & binary | `test/` | `[x]` |
| S4-014 | CI GitHub Actions (PHP 7.4/8.1/8.3 + `node --check` WA gateway) | `.github/workflows/ci.yml` | `[x]` |
| S4-015 | README ditulis ulang; sinkronkan dokumen; rename `verson.txt` → `version.txt` | `README.md`, `docs/` | `[x]` |

---

## Status terkini (v3.24)

- **Dirilis:** v3.24 (2026-12-05). Tes otomatis 139 pemeriksaan, CI hijau di PHP 7.4/8.1/8.3.
- **Teruji:** semua alur utama terhadap mock RouterOS (REST dan binary) dan lewat browser.
- **Belum teruji:** RouterOS sungguhan. Terutama skrip RouterOS pada profil hotspot (`bgservice`, auto-expiry)
  untuk komentar tanggal v7, serta pengalihan isolir di perangkat nyata. Uji dengan user percobaan sebelum diandalkan.

## Backlog berikutnya

Belum dijadwalkan; urutan di bawah hanya usulan.

| Prioritas | Item | Catatan |
|---|---|---|
| Tinggi | Validasi di RouterOS v6 dan v7 nyata (hotspot, PPP, isolir) | Hanya bisa dilakukan operator dengan router |
| Rendah | Migrasi konfigurasi ke JSON | **Ditunda**: injeksi sudah ditambal; manfaatnya kecil dibanding jarak dari upstream |
| Rendah | RADIUS / User Manager, payment gateway, FUP, monitor trafik klien aktif | Sering diminta di upstream; di luar lingkup saat ini |
| Rendah | `docker-compose.yml` naik ke PHP 8.3 | Image PHP 7.4 sudah EOL |

---

## Long-term (v4 — Jangka Panjang)

> Ini adalah rencana jangka panjang yang **tidak** dikerjakan dulu. Dokumentasi ini ada untuk memberikan arah strategis.

- **API-First Architecture**: PHP backend yang mengekspos REST API, bisa dikonsumsi oleh mobile app atau frontend SPA
- **Plugin System**: Mekanisme untuk menambah fitur tanpa mengubah core
- **SNMP Integration**: Monitoring tidak hanya via RouterOS API, tapi juga via SNMP untuk device non-MikroTik
- **Grafana Integration**: Export metrics ke Grafana via endpoint Prometheus-compatible

---

## Strategi Branching

```
master (stable, always deployable — branch default repo)
│
├── feature/sprint-1-security   ← Sprint 1 development (historis)
├── feature/sprint-2-features   ← Sprint 2 development (historis)
├── feature/sprint-3-ux         ← Sprint 3 development (historis)
├── <branch kerja> → PR → master ← Sprint 4 dst.: satu branch kerja, tiap PR ditinjau & CI hijau
│
└── hotfix/*                    ← Critical bug fixes, langsung merge ke master
```

**Aturan:**
- `master` selalu dalam kondisi bisa di-deploy
- Perubahan masuk lewat PR; **CI harus hijau** (lint + `php test/run.php` di PHP 7.4/8.1/8.3) sebelum merge
- Rilis ditandai dengan tag `vX.Y` dan GitHub Release
- Isu keamanan yang juga ada di upstream dilaporkan secara **privat** ke pengelola upstream (`laksa19/mikhmonv3`), bukan lewat issue publik

---

## Compatibility Promise

| Versi MIKHMON | RouterOS 6.x | RouterOS 7.x (Binary) | RouterOS 7.1+ (REST) | PHP 7.4 | PHP 8.x |
|---|---|---|---|---|---|
| v3.20 (existing) | ✅ | ✅ | ❌ | ✅ | ⚠️ |
| v3.21 (Sprint 1) | ✅ | ✅ | ✅ (opsional) | ✅ | ✅ |
| v3.22 (Sprint 2) | ✅ | ✅ | ✅ (opsional) | ✅ | ✅ |
| v3.23 (Sprint 3) | ✅ | ✅ | ✅ (opsional) | ⚠️ | ✅ |
| v3.24 (Sprint 4) | ✅ | ✅ | ✅ (opsional; diperbaiki) | ✅ (CI) | ✅ (CI: 8.1, 8.3) |

> v3.24: kompatibilitas diperiksa lewat mock RouterOS dan CI; belum diverifikasi pada router sungguhan. Tanggal kedaluwarsa dibaca dalam format v6 (`nov/28/2026`) maupun v7 (`2026-11-28`).

---

*Roadmap ini bersifat living document dan dapat berubah berdasarkan feedback komunitas dan perkembangan MikroTik RouterOS.*
