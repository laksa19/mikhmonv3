<div align="center">

<img src="img/logo.png" alt="MIKHMON" width="110">

# MIKHMON v3

**Manajemen Hotspot & PPPoE MikroTik berbasis web — ringan, tinggal salin folder.**

[![CI](https://github.com/lightnet19/mikhmonv3/actions/workflows/ci.yml/badge.svg)](https://github.com/lightnet19/mikhmonv3/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/lightnet19/mikhmonv3?label=release&color=2ea44f)](https://github.com/lightnet19/mikhmonv3/releases)
[![PHP](https://img.shields.io/badge/PHP-7.4%20%E2%80%93%208.3-777bb4)](#kompatibilitas)
[![RouterOS](https://img.shields.io/badge/RouterOS-v6%20%2B%20v7-1f6feb)](#kompatibilitas)
[![License](https://img.shields.io/badge/license-GPL--2.0-blue)](LICENSE)

[Pasang](#-pemasangan-cepat) ·
[Fitur](#-fitur) ·
[Keamanan](#-keamanan) ·
[PPP/PPPoE](#-pppoe--isolir-otomatis) ·
[Kompatibilitas](#kompatibilitas) ·
[Changelog](CHANGELOG.md)

</div>

> Fork dari [`laksa19/mikhmonv3`](https://github.com/laksa19/mikhmonv3) (Laksamadi Guko) dengan
> pengerasan keamanan, modul **PPP/PPPoE**, dukungan **RouterOS v6 + v7**, tes otomatis, dan CI.
> Kode inti sengaja dijaga dekat dengan upstream agar tetap bisa dipasang dengan **menyalin folder**.

---

## 🚀 Pemasangan cepat

Butuh: web server + **PHP 7.4+** dengan ekstensi `sodium` dan `curl` (ada di hampir semua PHP modern).

| | Langkah |
|:-:|---|
| **1** | Salin folder `mikhmonv3` ke web root server Anda |
| **2** | Buka di browser — pada instalasi baru muncul **halaman setup** |
| **3** | Buat username & password admin (tanpa password bawaan) → langsung masuk |
| **4** | Tambah router dari menu, lalu mulai kelola hotspot |

File `include/config.php`, `.key.php`, `notif_config.php`, dan `ppp_config.php` **dibuat otomatis**.
Grafik (Highcharts) sudah ikut terpasang lokal, jadi berfungsi **tanpa internet**.

<details>
<summary><b>Tanpa browser di server? Set password dari terminal</b></summary>

```bash
php tools/set-admin-password.php
```
</details>

<details>
<summary><b>⚠️ Upgrade dari ≤ v3.23 lewat <code>git pull</code></b></summary>

`include/config.php` tidak lagi dilacak Git, jadi `git pull` biasa akan menolak (atau menghapus file itu).
Jalankan sekali dari folder Mikhmon:

```bash
cp include/config.php include/config.php.bak
git rm --cached include/config.php
git pull
```

`config.php` tetap di tempat dan password admin lama tetap berlaku. Hapus `config.php.bak` setelah berhasil.
</details>

<details>
<summary><b>🔒 Amankan akses web sebelum dibuka ke internet</b></summary>

- Pastikan `wa-gateway/`, `logs/`, `tools/`, `test/`, dan file berawalan titik **tidak bisa diakses** dari browser.
- **Apache:** `.htaccess` sudah disertakan (butuh `AllowOverride All` atau `FileInfo`; default XAMPP/Laragon/cPanel).
- **Nginx:** lihat blok `deny` di `nginx.conf`.
- Jangan membuka Mikhmon langsung ke internet tanpa **HTTPS** dan pembatasan akses (VPN/firewall).
</details>

---

## ✨ Fitur

| | Fitur | Keterangan |
|:-:|---|---|
| 🎫 | **Voucher hotspot** | Generate, cetak (biasa/QR/kecil), quick print, template voucher |
| 👥 | **User & profil** | Tambah/edit/hapus, batas waktu & kuota, masa aktif, harga, kunci MAC |
| 📊 | **Laporan** | Penjualan harian/bulanan, resume + grafik, user log, live report, ekspor |
| 🖥️ | **Dashboard & NOC** | Resource router, log hotspot, banyak router sekaligus |
| 🌐 | **PPP / PPPoE** | User, profil, sesi aktif, jatuh tempo, **isolir otomatis** |
| 🔔 | **Notifikasi** | WhatsApp (anti-ban) & Telegram untuk alert router |
| 🔌 | **Mode API ganda** | API binary (port 8728) **dan** REST API (RouterOS v7) |
| 🌍 | **Multi bahasa** | Indonesia, English, Español, Türkçe, Tagalog |

---

## 🌐 PPPoE & isolir otomatis

Menu **PPP / PPPoE**: User PPP, Profil PPP, PPP Aktif, dan **Isolir**. Server PPPoE tetap diatur di Winbox.

| Fitur | Cara kerja |
|---|---|
| **Jatuh tempo** | Disimpan di router, di komentar secret sebagai tag `[mk:due=2026-12-31]` — tetap utuh saat diedit dari Winbox |
| **Isolir** | Lewat jatuh tempo (+ masa tenggang) → pindah ke profil `isolir` (profil asal dicatat) atau dinonaktifkan, sesi diputus |
| **Perpanjang** | Menggeser jatuh tempo dan **otomatis membuka isolir** |
| **Halaman bayar** | Pelanggan terisolir diarahkan ke halaman "silakan bayar" (`isolir/`): info rekening, tombol konfirmasi WhatsApp, jatuh tempo |
| **Pengalihan di router** | Pasang/hapus aturan web-proxy + NAT + filter dari **PPP › Isolir** (atau salin skrip RouterOS) |
| **Otomatis harian** | Cron `tools/ppp-isolir.php` + ringkasan & pengingat H-n ke WhatsApp/Telegram |

Uji dulu **tanpa mengubah apa pun** (menampilkan siapa yang akan diisolir):

```bash
php tools/ppp-isolir.php --dry-run
```

Lalu jadwalkan harian lewat cron (lihat [Fitur tambahan](#-fitur-tambahan-butuh-langkah-di-luar-salin-folder)):

```text
0 1 * * * php /var/www/mikhmon/tools/ppp-isolir.php >/dev/null 2>&1
```

> Ponsel/laptop pelanggan otomatis menampilkan notifikasi **"Login ke jaringan"** yang membuka halaman bayar.
> HTTPS tidak bisa dialihkan tanpa peringatan sertifikat, karena itu HTTPS diblokir (bukan dialihkan).

---

## 🧩 Fitur tambahan (butuh langkah di luar salin folder)

Semuanya **opsional** — inti tetap jalan tanpa ini.

| Fitur | Yang perlu disiapkan |
|---|---|
| **WhatsApp Gateway** | `cd wa-gateway && npm install`, isi `wa-gateway/.env` (`API_KEY` acak ≥ 32 karakter), jalankan sebagai layanan Node |
| **Alert NOC** (router mati, CPU/memori tinggi) | Cron: `* * * * * php /path/mikhmon/tools/noc-check.php >/dev/null 2>&1` |
| **Isolir otomatis PPP** | Cron: `0 1 * * * php /path/mikhmon/tools/ppp-isolir.php >/dev/null 2>&1` |
| **Pengalihan halaman bayar** | Pasang aturan di RouterOS dari **PPP › Isolir** |

<details>
<summary><b>Cron NOC — detail (Linux & Windows)</b></summary>

Alert router mati/hidup kembali, CPU tinggi, dan memori tinggi (Telegram/WhatsApp, diatur di **Settings › Notifications**)
dikirim oleh `tools/noc-check.php`, jadi tetap jalan walau halaman NOC tidak dibuka.

**Linux** — jalankan sebagai user web server agar bisa menulis ke `logs/`:

```bash
sudo crontab -u www-data -e
# tambahkan:
* * * * * php /var/www/mikhmon/tools/noc-check.php >/dev/null 2>&1
```

**Windows (XAMPP)** — Task Scheduler: program `C:\xampp\php\php.exe`, argumen
`C:\xampp\htdocs\mikhmon\tools\noc-check.php`, ulangi tiap 1 menit.

Cek manual: `php tools/noc-check.php --verbose` (opsi: `--session=NAMA`, `--timeout=DETIK`).
Alert dikirim sekali per perubahan status; alert CPU/memori dibatasi sekali per 5 menit per router.
</details>

---

## 🔒 Keamanan

Dibanding upstream, fork ini menambah pengerasan berikut (detail di [CHANGELOG](CHANGELOG.md)):

- 🔑 Password admin disimpan sebagai **hash** (`password_hash`), tanpa password bawaan; setup via halaman web.
- 🧱 **CSRF**: semua aksi memeriksa asal permintaan; cookie sesi `HttpOnly` + `SameSite`.
- 🧼 **Anti-XSS**: keluaran data dari tamu hotspot maupun dari router di-escape.
- 🔐 Password router **dienkripsi** (`sodium`/`openssl`); `include/config.php` tidak dilacak Git.
- 🚦 Rate limit login, **audit log** (`logs/audit.log`), security headers + CSP, dan blokir akses web ke folder sensitif.
- 📲 **WA Gateway** wajib `API_KEY` kuat dan secara default hanya mendengarkan `127.0.0.1`.

---

## Kompatibilitas

| Komponen | Didukung |
|---|---|
| **RouterOS** | v6 dan v7 — API binary (port 8728) dan **REST API** (v7+) |
| **PHP** | 7.4 hingga 8.3 (CI memeriksa 7.4, 8.1, 8.3) |
| **Web server** | Apache, Nginx (teruji), PHP built-in server |
| **Tanggal kedaluwarsa** | Format v6 (`nov/28/2026`) dan v7 ISO (`2026-11-28`) |

> **Catatan RouterOS v7:** monitor auto-expiry sudah mengenali tanggal ISO, tetapi skrip RouterOS tidak bisa diuji
> otomatis. Uji dengan satu user percobaan di router v7 sebelum mengandalkannya untuk pelanggan.

---

## 🧪 Pengembangan & tes

```bash
php test/run.php     # 139 pemeriksaan, tanpa dependensi tambahan (cukup ekstensi curl)
```

Tes menjalankan mock RouterOS lokal untuk **REST** (`test/mock_routeros_rest.php`) dan
**API binary** (`test/mock_routeros_binary.php`). GitHub Actions (`.github/workflows/ci.yml`)
menjalankan lint + tes di PHP 7.4, 8.1, dan 8.3 pada setiap push/PR.

<details>
<summary><b>Struktur folder</b></summary>

```text
mikhmonv3/
├── index.php, admin.php      # titik masuk (router terpilih / admin)
├── hotspot/ report/ voucher/ # hotspot, laporan, cetak voucher
├── ppp/                      # halaman PPP/PPPoE (butuh login)
├── isolir/                   # halaman "silakan bayar" (publik)
├── dashboard/ qos/ traffic/  # dashboard, NOC, simple queue, monitor trafik
├── settings/ include/        # pengaturan, config, menu, setup awal
├── lib/                      # security, API binary/REST, ppp, noc, notifikasi
├── tools/                    # CLI & cron (set password, NOC, isolir)
├── wa-gateway/               # gateway WhatsApp (Node.js, opsional)
├── test/                     # tes otomatis + mock RouterOS
└── docs/                     # arsitektur, kontribusi, catatan pengembangan
```
</details>

Dokumentasi lanjutan: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · [`docs/CONTRIBUTING.md`](docs/CONTRIBUTING.md) · [`CHANGELOG.md`](CHANGELOG.md)

---

## 📦 Unduh

Ambil versi terbaru dari halaman [**Releases**](https://github.com/lightnet19/mikhmonv3/releases)
(atau *Code › Download ZIP* untuk `master`).

## 🙏 Kredit & lisensi

Mikhmon dibuat oleh **Laksamadi Guko** — upstream: [`laksa19/mikhmonv3`](https://github.com/laksa19/mikhmonv3).
Terima kasih juga kepada para kontributor terjemahan (Spanyol, Turki, dan lainnya).
Dirilis di bawah [GNU General Public License v2](LICENSE).

---

## 📝 Changelog

### v3.24 — 2026-12-05 &nbsp; *(Hardening, PPP/PPPoE, RouterOS v6 + v7)*

- 🛡️ Pengerasan keamanan menyeluruh: password admin hash + setup web, CSRF, anti-XSS, blokir path sensitif.
- 🌐 Modul **PPP/PPPoE** + **isolir otomatis** + **halaman "silakan bayar"** + pengalihan router.
- 🔔 **Alert NOC via cron**; mode **REST API** diperbaiki; **API binary** tidak lagi memotong nilai ber-`=`.
- 📅 Dukungan tanggal kedaluwarsa **RouterOS v6 dan v7**.
- 📈 Grafik Highcharts lokal (tanpa internet); halaman gagal-cepat saat router mati.
- 🧪 **139 tes otomatis** + CI GitHub Actions (PHP 7.4/8.1/8.3); mock RouterOS REST & binary.
- 📦 Instalasi tetap cukup **salin folder** → buka browser → setup.

Rincian lengkap: [CHANGELOG.md](CHANGELOG.md).

<details>
<summary><b>Riwayat versi sebelumnya (v3.23 dan lebih lama)</b></summary>

#### Update 07-13 2026 V3.23 (Anti-Ban & Hotspot Fix)
1. **WhatsApp Anti-Ban Protection Suite**:
   - Integrated asynchronous memory queue processing with human-like randomized delays (3s–8s) to simulate natural user actions.
   - Dynamic hourly/daily rate limiting with adaptive **Warm-up Mode** for newly activated SIM cards.
   - Integrated **Circuit Breaker** pausing (shuts down outbound processing for 30 minutes after 5 consecutive failures) to prevent numbers from being flagged.
   - Recipient JID validation check via `onWhatsApp()` to skip invalid targets and write status logging to `logs/notif.log`.
   - Real-time **Anti-Ban Protection Dashboard** UI under Notification settings with AJAX-based status and usage monitoring.
2. **Dynamic Gateway Versioning**:
   - Dynamically fetches the latest WhatsApp protocol version to prevent connection failure error `405 Method Not Allowed`.
3. **Hotspot Fix**:
   - Resolved critical unclosed PHP echo block syntax error inside `hotspot/userbyname.php`.

#### Update 07-12 2026 V3.22
1. **Multi-Router NOC Dashboard**:
   - Consolidated NOC status monitoring dashboard tracking multiple MikroTik routers.
2. **Bandwidth Manager**:
   - Refined bandwidth monitoring and traffic control workflows.

#### Update 07-12 2026 V3.21
1. **Security Hardening**:
   - Modern encryption (`sodium_crypto_secretbox()` / OpenSSL AES-256-CBC) replacing insecure legacy XOR.
   - Centralized security library (`lib/security.php`) for CSRF tokens, Rate Limiting, Audit Logging.
   - HTTP Security Headers (CSP, X-Frame-Options, X-Content-Type-Options, etc.).
   - Cleaned/De-obfuscated JavaScript files across the application.
2. **REST API Support**:
   - Dual-mode RouterOS API client allowing transparent switching to the native RouterOS REST API for MikroTik RouterOS v7.1+.

#### Update 06-30 2021 V3.20
1. Perbaikan typo script profile ```on-login```.
	- Silakan update user profile dari Mikhmon, dengan cara membuka tiap user profile, kemudian klik Save.

#### Update 24-01 2021
1. Added docker-compose.yml for test-lab. added mikrotik routeros image.
	- git clone project
	- open project folder in terminal
	- run terminal command --> docker-compose up -d
	- go to localhost:8081. write ip address 192.168.88.1. write password 12345. apply configuration.
	- go to localhost:8080. set admin password first: `docker exec -it php_7_4 php /var/www/tools/set-admin-password.php`, then login. add router. ip address 172.27.0.7, user:admin, password: 12345. write 'test' other inputs.last click save button
	- for stop --> docker-compose down
	
#### Update 09-08 2020 V3.19
1. Penambahan jumlah sisa voucher di "option comment" laman user list.

#### Update 04-07 2020
1. Added Dockerfile for test
	- git clone project
	- docker build --tag mikhmonv3 .
	- docker run --rm -i -t -p 8080:80 --name="mkhmn1" mikhmonv3
	- go to localhost:8080

#### Update 08-16 2019 V3.18
1. Penambahan harga jual. (Harga yang tampil di voucher)

	*update user profile isi harga jual(selling price) dan update juga template vouchernya, silakan download di [website](https://laksa19.github.io/?mikhmon/v3/voucher)
	
2. Untuk pengguna Termux, uninstall Mikhmon kemudian install lagi. 

#### Update 08-06 2019 V3.17
1. Perbaikan live report.
2. Perbaikan generate users.
3. Penambahan idle tileout (auto logout).
4. Penambahan ping IP Mikrotik di session settings.

#### Update 07-14 2019 V3.16
1. Penambahan address pool di add user profile dan edit user profile
2. Notif new update di admin settings

#### Update 07-02 2019 V3.15
1. Update RouterOS API for support v6.45.x

#### Update 05-09 2019 V3.14
1. Perbaikan time zone untuk print / quick print.
2. Penambahan input comment setelah comment user berubah menjadi tanggal expired.

	![314](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/3.14.gif)

#### Update 04-06 2019 V3.13 r7
1. Perbaikan add user profile (gagal membuat monitor profile di scheduler).
2. Perbaikan edit profile (remove monitor profile untuk expired mode none).
3. Penambahan indikator monitor profile di laman list user profile dan edit user profile (Green = Monitor Profile aktif, Orange = Monitor Profile tidak aktif).

	``` Monitor Profile adalah scheduler yang mengecek expired user ```

	![indicator](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/profile-indicator.png)

#### Update 04-02 2019 V3.13 r6
1. Perbaikan penghitungan tanggal dan jam monitor user profile. 
2. Perubahan global function ke local function. 

	Silakan diupdate kembali user profilenya. (buka user profile dari Mikhmon, simpan kembali masing-masing user profile).

	Setelah update user profile hapus semua environment (system -> scripts -> environment).

	![delenvironment](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/delenvironment.gif)

	Link Video [Update Profile v3.13 r6](https://drive.google.com/file/d/1ezFG0yxr3LOTgymH_ivUulF8MVevO2-V/view?usp=sharing)

#### Update 03-31 2019 V3.13 r5
1. Perbaikan user profile. (user expired dipergantian bulan). Silakan diupdate kembali user profilenya.
	[https://github.com/laksa19/mikhmonv3/issues/5](https://github.com/laksa19/mikhmonv3/issues/5)

#### Update 03-30 2019 V3.13 r4
1. Perbaikan edit user.
2. Penambahan nama profile di filter comment (user list).
3. Penambahan hapus expired user (klik expired pada kolom comment user list).
4. Perbaikan print laporan penjualan.

#### Update 03-27 2019 V3.13 r3
1. Perbaikan edit profile.
2. Perbaikan userlist (dobel comment di pilihan/filter user berdasarkan comment).
3. Penambahan changelog di laman About.

#### Update 03-22 2019 V3.13 r2
1. Perbaikan user profile, untuk data penjualan dobel (user 2 digit angka). Silakan diupdate kembali user profilenya.

#### Update 03-21 2019 V3.13 r1
1. Perbaikan user profile, untuk data penjualan tidak muncul di Mikhmon. Silakan diupdate kembali user profilenya.

#### Update 03-20 2019 V3.13
1. Perbaikan QR Code. Tidak lagi menggunakan Google chart API.
2. Perubahan variable QR Code menjadi <?= $qrcode ?> tanpa tag ```<img>```. 
	  
   ! Perlu penyesuaian untuk template hotspot, ubah 
  ```<img src="<?= $qrcode ?>" >``` menjadi ```<?= $qrcode ?>``` tanpa tag ```<img>```. Bagi yang menggunakan template default bisa reset template default untuk menyesuaikan QR Code.
	  
   Untuk template voucher yang lain bisa menyesuaikan ukuran QR Code dapat menambahkan style sebagai berikut.
   
```html
<style>
  .qrcode{
  height:80px;
  width:80px;
  }
</style>
```

![newqr](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/newqr.gif)
   
3. Penghapusan Grace period. 
4. Pehapusan info start dan end user.
5. Perubahan mode expired. 
	
	Mode baru ini tidak lagi menggunakan scheduler per user. Sebagai gantinya informasi tanggal expired akan dipindahkan ke comment user setelah login. Silakan update user profile agar dapat menggunakan mode expired yang baru. Pengecekan expired user yang login sebelum user profile diupdate atau yang masih menggunakan mode expired versi 3.12, bisa melalui scheduler di Mikhmon.

    ! Untuk yang menggunakan expired mode dengan record jangan update user profile yang sudah ada, sampai user dengan profile tersebut sudah habis. Sebaiknya buat user profile baru dan generate user baru dengan user profile tersebut. Apa yang terjadi jika diupdate? Report penjualan akan menjadi bertambah untuk masing-user yang sudah login. Tapi kalau tidak ada masalah dengan data penjualan yang double, silakan update user profilenya.

    ! User yang login sebelum user profile diupdate akan tetap menggunakan sistem atau mode expired yang lama.
    
    ! Jangan hapus atau mengganti comment user jika sudah menggunakan format tanggal sebagai berikut :
 		
	```mar/20/2019 16:05:11```.

6. Cek status voucher tidak bisa untuk user yang masih menggunakan profile dengan mode expired versi 3.12.

#### Update 03-12 2019 V3.12 r1
1. Perbaikan user profile. Meminimalisir user terhapus sesaat setelah login. !Silakan update user profile dari Mikhmon.

#### Update 03-08 2019 V3.12
1. Perbaikan remove session.
2. Penambahan print untuk report
3. Penambahan filter berdasarkan comment dan range tanggal. (Mikhmon Online).

#### Update 02-14 2019 V3.11
1. Perbaikan dashboard blank.
2. Penggantian Print Bluetooth dengan Quick Printer
3. Penambahan Quick Print. Panduan, https://youtu.be/KGAsHU0qOBA

#### Update 02-06 2019 V3.10
1. Perbaikan delete logo.
2. Penambahan pilihan bahasa.
3. Dukungan untuk print voucher dari Android. Telah diuji untuk Zjiang Printer Thermal Bluetooth - ZJ-5802.
Panduan, https://laksa19.github.io/printBT.html

#### Update 02-01 2019 V3.9 r3
1. Perbaaikan cek empty session laman admin
2. Perbaikan resume report, untuk menampilkan resume bulan sebelumnya.

#### Update 01-29 2019 V3.9 r2
1. Perbaaikan load time laman dashboard.
2. Perbaikan laman uploaad logo.

#### Update 01-29 2019 V3.9 r1
1. Perbaikan template voucher editor.
2. Penambahan short tabel.
3. Perbaikan reset hotspot user.

#### Update 01-27-2019 V3.9
1. Perbaikan CSS, penambahan tema Blue dan Green.
2. Cek Koneksi sebelum masuk dashboard dan berganti session.
3. Penambahan Indikator session Mikhmon yang aktif.
4. Penambahan fitur Resume Report.

#### Update 01-22-2019 V3.8
1. Perbaikan Theme.
2. Traffic dashboard dengan Highchart.
3. Penambahan fitur Traffic Monitor.

#### Update 01-17-2019 V3.7
1. Penambahan Light Theme.
2. Pennambahan menu penngganttian tema di navbar.

#### Update 12-21-2018 V3.6 r1
1. Penambahan Live Report

#### Update 12-1-2018 V3.6
1. Penambahan progrss bar.
2. Enable price use decimal (.).
3. Filter report by prefix.
4. Export user to script.
5. Export user to csv.
6. Penggantian kolom print menjadi tombol dan penambahan pilihan comment di user list.
7. Perubahan cara print voucher dari user list.
6. Beautify template editor dan penambahan tombol view voucher.

#### Update 11-9-2018 V3.5
1. Penambahan chart traffic. Sesuaikan Max Rx dan Tx di Settings.
2. Penambahan pilihan filter di Report dan User Log. 

#### Update 10-30-2018 V3.4
1. Penambahan cek spasi di nama user profile.
2. Penambahan user profile dan comment di Report. Yang perlu dilakukan adalah update user profile dari Mikhmon, buka user profile yang ingin diupdate kemudian klik Save. 
3. Penambahan filter berdasarkan server hotspot di Hotspot Active.

#### Update 10-24-2018 V3.3
1. Perubahan struktur menu.
2. Penambahan Hotspot Cookie dan System Scheduler.
3. Perubahan Generate User. Menghilangkan huruf l,L,q,Q,o,O serta angka 1 dan 0.
4. Perbaikan remove user.

#### Update 09-10-2018 V3.2
1. Penambahan kolom Time Left di Hotspot Active.
2. Penambahan Parent Queue di Add dan Edit User Profile (Bagaimana cara penggunaannya? silakan pelajari Simple Queue Mikrotik).
3. Penyesuaian format Data Limit user menjadi Byte Binary ([base 2](https://www.gbmb.org/gigabytes)).
4. Reformat Uptime.

</details>
