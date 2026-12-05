# Contributing Guide — MIKHMON v3

Terima kasih atas minat Anda untuk berkontribusi ke MIKHMON! Dokumen ini menjelaskan cara terbaik untuk berkontribusi agar proses review dan merge berjalan lancar.

---

## Cara Berkontribusi

### 1. Fork & Clone

```bash
# Fork di GitHub, lalu clone fork Anda
git clone https://github.com/YOUR_USERNAME/mikhmonv3.git
cd mikhmonv3

# Tambahkan remote upstream
git remote add upstream https://github.com/laksa19/mikhmonv3.git
```

### 2. Buat Branch Baru

```bash
# Selalu buat branch dari master yang sudah up-to-date
git fetch upstream
git checkout -b feature/nama-fitur-anda upstream/master
```

**Konvensi nama branch:**
- `feature/` — fitur baru
- `fix/` — bug fix
- `security/` — perbaikan keamanan
- `docs/` — dokumentasi saja
- `hotfix/` — perbaikan kritis (langsung ke master)

### 3. Koding

Ikuti panduan coding di bawah. Commit secara berkala dengan pesan yang deskriptif.

### 4. Test

Jalankan test sebelum membuat PR:

```bash
# Suite utama: helper keamanan + klien REST/binary (mock RouterOS) + PPP + cron
php test/run.php

# Opsional: uji kompatibilitas API ke router nyata (CLI)
php test/api_compat_test.php --ip=<ip> --user=<user> --pass=<pass> [--mode=rest]
```

CI (GitHub Actions) menjalankan `php -l` + `php test/run.php` di PHP 7.4, 8.1, dan 8.3
pada setiap push/PR, jadi pastikan `php test/run.php` hijau secara lokal lebih dulu.

### 5. Buat Pull Request

Push branch Anda dan buat PR ke `master` di fork Anda terlebih dahulu. **CI harus hijau** (lint + tes di PHP 7.4/8.1/8.3) sebelum merge. Setelah stabil, buat PR ke upstream (`laksa19/mikhmonv3`).

> **Menemukan celah keamanan?** Laporkan secara **privat** (GitHub Security Advisory atau email pengelola), jangan lewat issue publik, dan jangan menyertakan langkah eksploitasi di PR/issue publik.

---

## Standar Coding

### PHP

#### File Header

Setiap file PHP baru **wajib** dimulai dengan header berikut:

```php
<?php
/*
 *  Copyright (C) 2026 [Nama Anda].
 *  Kontribusi untuk MIKHMON v3 (https://github.com/laksa19/mikhmonv3)
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  Deskripsi singkat fungsi file ini.
 */
```

#### Konvensi Kode

```php
// ✅ BENAR: Selalu escape output (data dari router dan tamu hotspot juga!)
echo h($variable);                 // teks / atribut HTML
onclick="x('<?= js_str($v) ?>')"   // di dalam string JavaScript
href="./?id=<?= rawurlencode($v) ?>" // bagian URL

// ❌ SALAH: Langsung echo variabel dari user/database
echo $variable;
echo $_GET['something'];

// ✅ BENAR: Docblock untuk fungsi baru
/**
 * Encrypt string menggunakan sodium.
 *
 * @param string $data  Data yang akan dienkripsi
 * @param string $key   Kunci enkripsi (32 bytes)
 * @return string       Data terenkripsi dalam format "sodium:base64"
 */
function secure_encrypt(string $data, string $key): string { ... }

// ✅ BENAR: Gunakan type hints (PHP 7.4+)
function my_function(string $param1, int $param2): array { ... }

// ✅ BENAR: CSRF
//  - Semua POST dan aksi GET (parameter diawali remove-/enable-/disable-/reset-)
//    sudah diperiksa asal permintaannya secara terpusat di index.php/admin.php.
//  - Form tetap menyertakan token dan memverifikasinya:
echo csrf_field();                       // di dalam <form>
if (isset($_POST['save'])) {
    csrf_verify();                       // menghentikan request (403) jika token salah
}
// Halaman baru yang berdiri sendiri (bukan lewat index.php/admin.php) harus memanggil
// protect_state_changing_request() atau require_same_origin() sendiri.

// ✅ BENAR: Menulis ke include/config.php (berisi kode PHP!) — validasi dan escape
if (is_valid_session_name($name)) { $v = cfg_escape($value); /* ... */ }
// Setelah menulis berkas PHP yang di-include: php_file_written($path);
```

#### Yang TIDAK Boleh Dilakukan

- ❌ Jangan gunakan `error_reporting(0)` di file baru (gunakan proper error handling)
- ❌ Jangan menulis input pengguna ke berkas PHP tanpa `cfg_escape()`/validasi (`include/config.php` dieksekusi sebagai PHP)
- ❌ Jangan memakai GET untuk aksi yang mengubah data tanpa pemeriksaan asal permintaan
- ❌ Jangan hardcode path absolut
- ❌ Jangan simpan data sensitif di `$_GET` parameter
- ❌ Jangan tambahkan library PHP via Composer (pertahankan zero-dependency)
- ❌ Jangan obfuscate JavaScript

### JavaScript

- Gunakan kode yang **terbaca** (tidak di-minify atau di-obfuscate)
- Tambahkan komentar untuk logika yang kompleks
- Gunakan jQuery (sudah tersedia) untuk AJAX dan DOM manipulation
- Hindari dependensi JavaScript baru yang perlu npm/build step

### CSS

- Tambah style baru di file yang sudah ada, jangan buat file baru kecuali benar-benar perlu
- Gunakan CSS variables untuk nilai yang berulang (warna, spacing)
- Pastikan perubahan CSS responsif (mobile-friendly)

---

## Checklist Sebelum Submit PR

- [ ] Kode tidak memiliki syntax error (jalankan `php -l namafile.php`)
- [ ] Semua form POST memiliki CSRF token; aksi GET yang mengubah data lolos pemeriksaan asal permintaan
- [ ] Semua output dinamis di-escape (`h()` / `js_str()` / `rawurlencode()`), termasuk data dari router
- [ ] Nilai yang ditulis ke `include/config.php` divalidasi/di-escape
- [ ] Tidak ada obfuscated JavaScript baru
- [ ] File baru memiliki copyright header
- [ ] Fungsi baru memiliki docblock
- [ ] Tidak ada dependensi baru (Composer package, npm package)
- [ ] Fitur baru tidak breaking change untuk konfigurasi yang sudah ada
- [ ] `CHANGELOG.md` dan `docs/devlog.md` sudah diupdate dengan perubahan yang dilakukan
- [ ] `php test/run.php` hijau; fitur baru yang menyentuh router punya tes terhadap mock (`test/mock_routeros_*.php`)
- [ ] Skrip RouterOS yang ditulis ke router diuji di router nyata (CI tidak bisa mengeksekusinya)

---

## Jenis Kontribusi yang Diterima untuk Upstream PR

✅ **Diterima untuk PR ke upstream (laksa19/mikhmonv3):**
- Bug fix
- Security patch
- Fitur universal (berlaku untuk semua pengguna)
- Perbaikan dokumentasi
- Peningkatan performa
- Dukungan RouterOS versi baru
- Perbaikan kompatibilitas PHP

⚠️ **Pertimbangkan fork dulu sebelum PR ke upstream:**
- Fitur yang sangat spesifik untuk region/negara tertentu
- Integrasi dengan layanan pihak ketiga yang tidak universal
- Perubahan UI besar yang opinionated

---

## Setup Development Environment

### Menggunakan Docker (Recommended)

```bash
# Clone project
git clone https://github.com/lightnet19/mikhmonv3.git
cd mikhmonv3

# Jalankan test environment (nginx + PHP-FPM + RouterOS CHR)
docker-compose up -d

# Akses Mikhmon
# → http://localhost:8080

# Akses RouterOS CHR (test router)
# → http://localhost:8081 (WebFig)
# → Winbox: 192.168.88.1, user: admin, pass: 12345
```

### Manual (XAMPP/LAMP)

1. Salin folder `mikhmonv3` ke direktori web server (htdocs / www)
2. Pastikan PHP 7.4+ dengan ekstensi `curl` dan `sodium` aktif
3. Akses via browser: `http://localhost/mikhmonv3/admin.php` — pada instalasi baru muncul halaman setup untuk membuat akun admin

---

## Melaporkan Bug

Buat Issue di GitHub dengan template berikut:

```markdown
**Versi MIKHMON:** v3.24
**Versi PHP:** 8.x
**RouterOS Version:** 7.15
**Browser:** Chrome 120

**Langkah Reproduksi:**
1. ...
2. ...

**Hasil yang Diharapkan:**
...

**Hasil Aktual:**
...

**Log Error (jika ada):**
```

---

## Komunikasi

- **Issues**: Untuk bug report dan feature request
- **Pull Requests**: Untuk kontribusi kode
- **Discussions**: Untuk pertanyaan umum dan diskusi

---

*Dokumen ini mengikuti [Contributor Covenant](https://www.contributor-covenant.org/) Code of Conduct.*
