<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }

$langid="id"; 
$langname = "Indonesia";
$language = "Bahasa";

$_about = "Tentang";
$_action = "Aksi";
$_add_router = "Tambah Router";
$_add = "Tambah";
$_add_user_profile = "Tambah Profil";
$_add_user = "Tambah Pengguna";
$_admin = "Admin";
$_admin_settings = "Pengaturan Admin";
$_all = "Semua";
$_auto_reload = "Memuat Otomatis";
$_bluetooth_ac = "Kode akses Cetak BT";
$_board_name = "Nama Papan";
$_by_comment = "Berdasarkan Komentar";
$_cancel = "Batal";
$_character = "Karakter";
$_close = "Tutup";
$_comment = "Komentar";
$_confirm = "Konfirmasi";
$_connecting = "Mengkoneksikan";
$_cpu_load = "Beban CPU";
$_currency = "Mata Uang";
$_dashboard = "Dasbor";
$_data_limit = "Batas Kuota";
$_date ="Tanggal";
$_days = "hari";
$_delete_data = "Hapus data";
$_delete = "Hapus";
$_dhcp_leases = "DHCP Leases";
$_dns_name = "Nama DNS";
$_edit = "Edit";
$_edit_user = "Edit Pengguna";
$_end = "Berakhir";
$_expired = "Kedaluwarsa";
$_expired_mode = "Mode Kedaluwarsa";
$_extend_expired_date = "Menambah Tanggal Expired";
$_format_file_name = "Format nama file";
$_free_hdd = "HDD Bebas";
$_free_memory = "Memori Bebas";
$_generate_code = "Kode Hasil";
$_generate = "Hasilkan";
$_generate_user = "Hasilkan Pengguna";
$_grace_period = "Masa Tenggang";
$_help = "Bantuan";
$_hosts = "Hosts";
$_hotspot_active = "Hotspot Aktif";
$_hotspot_cookies = "Cookies";
$_hotspot_log = "Log Hotspot";
$_hotspot_name = "Nama Hotspot";
$_hotspot_users = "Pengguna Hotspot";
$_hours = "jam";
$_income = "Pendapatan";
$_idle_timeout = "Idle Timeout";
$_interface = "Antarmuka";
$_ip_bindings = "Mengikat IP";
$_last_generate = "Terakhir Dihasilkan";
$_list_logo = "Daftar Logo";
$_live_report = "Laporan Langsung";
$_loading = "Memuat";
$_loading_interface = "Memuat Antarmuka";
$_loading_theme = "Megganti tema";
$_lock_user = "Kunci Pengguna";
$_log = "Log";
$_logout = "Keluar";
$_messages = "Pesan";
$_min = "mnt";
$_minutes = "menit";
$_model = "Model";
$_name = "Nama";
$_no = "Tidak";
$_open = "Buka";
$_package = "Paket";
$_password = "Password";
$_please_login = "Silakan Login";
$_ppp_active = "PPP Aktif";
$_ppp_profiles = "Profil PPP";
$_ppp_secrets = "User PPP";
$_prefix = "Awalan";
$_price = "Harga";
$_print = "Cetak";
$_print_default = "Standar";
$_print_qr = "QR";
$_print_small = "Kecil";
$_processing = "Memproses...";
$_profile = "Profil";
$_qty = "Jumlah";
$_quick_print = "Cetak Cepat";
$_random = "Acak";
$_readme = "Baca Saya";
$_reboot = "Yakin akan menyakan ulang";
$_reduce_expired_date = "Mengurangi Tanggal Expired";
$_remove = "Hapus";
$_report = "Laporan";
$_reset_start_date = "Atur Ulang Tanggal Mulai";
$_resume = "Ringkasan";
$_router_list = "Daftar Router";
$_save = "Simpan";
$_search = "Cari";
$_sec = "dtk";
$_seconds = "detik";
$_selected = "Terpilih";
$_select_interface = "Pilih Antarmuka";
$_selling_price = "Harga Jual";
$_selling_report = "Laporan Penjualan";
$_send_to_WA = "Kirim ke WhatsApp";
$_session_name = "Nama Sesi";
$_session = "Sesi";
$_session_settings = "Pengaturan Sesi";
$_settings = "Pengaturan";
$_share = "Bagikan";
$_show_all = "Tampilkan semua";
$_shutdown = "Yakin akan mematikan";
$_start = "Mulai";
$_system_date_time = "Tanggal & Waktu Sistem";
$_system_off = "Matikan";
$_system_reboot = "Menghidupkan Ulang";
$_system_scheduler = "Jadwal";
$_system = "Sistem";
$_template_editor = "Ubah Templat";
$_theme = "Tema";
$_this_month = "Bulan ini";
$_time_limit = "Batas Waktu";
$_time = "Waktu";
$_today = "Hari ini";
$_total = "Total";
$_traffic_interface = "Antarmuka Lalu Lintas";
$_traffic = "Lalu Lintas";
$_traffic_monitor = "Monitor Lalu lintas";
$_upload = "Unggah";
$_upload_logo = "Unggah Logo";
$_uptime = "Hidup";
$_uptime_user = "Terkoneksi";
$_user_length = "Panjang Nama";
$_user_list = "Daftar Pengguna";
$_user_log = "Log Pengguna";
$_user_mode = "Mode Pengguna";
$_user_name = "Username";
$_user_pass = "Username & Password";
$_user_profile_list = "Daftar Profil";
$_user_profile = "Profil Pengguna";
$_users = "Pengguna";
$_user_user = "Username = Password";
$_validity = "Masa Berlaku";
$_voucher_code ="Kode Voucher";
$_vouchers = "Voucher";
$_yes = "Ya";





//details
$_format_time_limit = '
    Format '.$_time_limit.'.<br>
    [wdhm] Contoh : 30d = 30'.$_days.', 12h = 12'.$_hours.', 4w3d = 31'.$_days.'.
';
$_details_add_user = '
    '.$_add_user.' dengan '.$_time_limit.'.<br>
    Sebaiknya '.$_time_limit.' < '.$_validity.'.
';

$_details_user_profile = '
'.$_expired_mode.' adalah kontrol untuk user hotspot.<br>
        Pilihan : Remove, Notice, Remove & Record, Notice & Record.
        <ul>
        <li>Remove : User akan dihapus ketika sudah kedaluwarsa.</li>
        <li>Notice : User tidah dihapus dan akan mendapatkan notifikasi setelah user expired.</li>
        <li>Record : Menyimpan data harga tiap user yang login. Untuk menghitung total penjualan user hotspot dan ditampilkan dalam laporan penjualan.</li>
        </ul>
        </p>
        <p>'.$_lock_user.' : Username/Kode voucher hanya bisa digunakan pada 1 perangkat saja.</p>
';

$_format_validity = '
Format '.$_validity.'<br>
[wdhm] Contoh : 30d = 30'.$_days.', 12h = 12'.$_hours.', 30m = 30'.$_minutes.'<br>
5'.$_hours.' 30'.$_minutes.' = 5h30m';

$_format_ip_binding = '
    Format Upload/Download Max Limit<br>
    [k / M] Contoh : 512k, 1500k, 1M<br><br>
    Format '.$_validity.'<br>
    [d] Contoh : 30d = 30'.$_days.'.<br>
';

$_help_report = '
<ul>
    <li>Klik CSV untuk mengunduh.</li>
	<li>Untuk filter per bulan, pilih Day dan bulannya, kemudian klik Filter.<br>
	<img width="70%" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAATUAAAAsCAYAAAAEsS/jAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAAOlSURBVHhe7d09TtxAGMbxnCYSKOJDCggtqZIqHCRVpFwDiYJj0MARIq2i5QQUW6RH0CJST/x6bM/YM7Z38cfi1//iJ2F7PCvGfp+ZYQs+nH+7MACgBaEGQBVCDYAqhBoAVQg1AKoQagBUaQy1xdfv0fMA8F7VhtrBycLsH382Hz8dYgf2jxh74C2ioXZ4ujB7SVEdn33BjuQPKHYNmJtt6iEINdlyygrt+Ow8aIzxEGqA0ynUBMW0e4Qa4BBqChBqgEOoKUCoAQ6hpgChBjiEmgKEGuAQagoQaoBDqClAqAHOiKF2bZZP/8zLa+jhNtYem+oUardr8/J0by5j14AJGj3UggC7ujePBFsnhBrg7D7UhBTW69rc5MdZ0LnV3LNZXtlrN+vkeH3n3W/7fVxde+em7ffyj/e7W3Iu1lb0GmoNY2+vrc1y9eyue/deyvlSQN6Zh6SNe+bhat09N2nr9f3016yD51rtD3MwZD0MF2rpy5oVT7ByywohL5ZoAHrHCvz4+St4iHIu1lb0FmptY58HXjGp2JDJg6c51LK+vAkpbV+Epm0bXPf7Y1U5S0PWw4Ch1nSt+nKXZ+v0WmnlpoM/OzXNSqK3UIsojX0aat7KLeGvnIMQqjyrQKm/SNvK58lnaVqRY3ND1cPIoZbN3DmvWPyXW36uLZoJ82enpllJ9B9qNWPfU6il9xT9N4Ra6b2Qn8ufjfkYqh7G2X56BVW7rSkKUdrq2nr6ZEZqm5VEf6HWMvYdQ60Is2h/5ba5tE/pX9qW+sbcDFEP43xREFk5xIslKYZV0lbh1jMnM1LbrCS2eYhFSOTn/PFuG/tOoZY9M3+ltUGo2Tb2CwS2nvM2RD0ME2rpS+ud9wOuOPZm90w+60dDcma2eYjV8fVDqXXsW0LNtnfX05ArnlE1tOxx8/ZT2Pem9C0s0GD0UEuLpCR8WYttipCCqhRLqlqAM7ZVqCWC8W265o99W6hV7n9c3ZUnsjwkU9KPDTK7AqsLtdgKEKg3Yqj1TArE30bN2LahNjUSamw9sanJhpqsCGKz+hzpDjVZ4YereaDO9EIt+xscqzRHbahl21VWadjG9EINAbWhBrwBoaYAoQY4hJoChBrgEGoKEGqA0ynU3D8zjt+AcRBqgNMp1MTBycLsHfFf2neJUAOczqEmDk8X6Yot7wzj2k8mldh5AM1qQ03IVjR2HgDeq8ZQA4CpIdQAqEKoAVCFUAOgCqEGQBVCDYAiF+Y/bd3pxgv3MhEAAAAASUVORK5CYII=">
	</li>
	<li>Filter berdasarkan '.$_prefix.', isikan '.$_prefix.' '.$_user_name.' di kolom '.$_search.', kemudian klik filter.</li>
	<li>Filter berdasarkan '.$_comment.', isikan !!'.$_comment.' di kolom '.$_search.', kemudian klik filter. Atau klik salah satu '.$_comment.'. (Mikhmon Online).</li>
	<li>Disarankan untuk menghapus laporan penjualan setelah mengunduh laporan CSV.</li>
	</ul>
';

$_delete_report = '
<ul>
		        <li>Menghapus Selling Report akan menghapus User Log juga.</li>
		        <li>Disarankan untuk mengunduh '.$_user_log.' terlebih dahulu.</li>
		      </ul>
';