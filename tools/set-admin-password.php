<?php
/**
 * MIKHMON — set or reset the admin username/password from the command line.
 *
 *   php tools/set-admin-password.php
 *   php tools/set-admin-password.php --user=admin
 *   echo 'passwordbaru' | php tools/set-admin-password.php --user=admin   (non-interaktif)
 *
 * The password is stored in include/config.php as password_hash() ("hash:" prefix).
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from CLI.');
}

require_once __DIR__ . '/../lib/security.php';

ensure_config_exists();
$configFile = __DIR__ . '/../include/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "include/config.php tidak ada dan include/config.php.example tidak ditemukan.\n");
    exit(1);
}
if (!is_writable($configFile)) {
    fwrite(STDERR, "include/config.php tidak bisa ditulis. Jalankan sebagai user pemilik file (mis. www-data).\n");
    exit(1);
}

$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '';
$data = array();
include $configFile;
$currentUser = isset($data['mikhmon'][1]) ? (string)(explode('<|<', $data['mikhmon'][1])[1] ?? '') : '';

$opts = getopt('', array('user:'));
$interactive = function_exists('posix_isatty') ? posix_isatty(STDIN) : true;

function prompt_line($label) {
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    return $line === false ? '' : rtrim($line, "\r\n");
}

function prompt_hidden($label, $interactive) {
    if (!$interactive) {
        $line = fgets(STDIN);
        return $line === false ? '' : rtrim($line, "\r\n");
    }
    fwrite(STDOUT, $label);
    $canHide = DIRECTORY_SEPARATOR === '/' && trim((string)@shell_exec('stty -g 2>/dev/null')) !== '';
    if ($canHide) {
        @shell_exec('stty -echo 2>/dev/null');
    }
    $line = fgets(STDIN);
    if ($canHide) {
        @shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, "\n");
    }
    return $line === false ? '' : rtrim($line, "\r\n");
}

if (isset($opts['user'])) {
    $user = (string)$opts['user'];
} elseif ($interactive) {
    $default = $currentUser !== '' ? $currentUser : 'mikhmon';
    $user = prompt_line("Username admin [$default]: ");
    if ($user === '') {
        $user = $default;
    }
} else {
    $user = $currentUser !== '' ? $currentUser : 'mikhmon';
}

if (!is_valid_admin_username($user)) {
    fwrite(STDERR, "Username tidak valid. Gunakan huruf, angka, titik, garis bawah, @, atau tanda minus (maks. 64 karakter).\n");
    exit(1);
}

$pass = prompt_hidden('Password baru (min. 8 karakter): ', $interactive);
if (strlen($pass) < 8) {
    fwrite(STDERR, "Password minimal 8 karakter.\n");
    exit(1);
}
if ($interactive) {
    $confirm = prompt_hidden('Ulangi password: ', $interactive);
    if (!hash_equals($pass, $confirm)) {
        fwrite(STDERR, "Password tidak sama.\n");
        exit(1);
    }
}

if (!config_update_admin($user, admin_password_hash($pass))) {
    fwrite(STDERR, "Gagal menulis include/config.php.\n");
    exit(1);
}

write_audit_log('cli', 'ADMIN_PASSWORD_SET', 'Admin credentials set from CLI for user ' . $user);
fwrite(STDOUT, "Selesai. Login dengan username '$user' dan password yang baru.\n");
exit(0);
