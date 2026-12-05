<?php
/**
 * MIKHMON — PPP / PPPoE module: due dates and automatic isolation (isolir).
 *
 * Customer billing data stays on the router, in the PPP secret comment, as a tag:
 *
 *   "Pak Budi RT 03 [mk:due=2026-12-31;iso=profile;orig=paket%2010M]"
 *
 *   due  = due date (Y-m-d)
 *   iso  = isolation mode while isolated: "profile" (moved to the isolir profile)
 *          or "disable" (secret disabled); absent when not isolated
 *   orig = profile to restore when the isolation is lifted (rawurlencode'd)
 *
 * Used by the PPP pages (ppp/*.php) and the cron job tools/ppp-isolir.php.
 */

require_once __DIR__ . '/security.php';

// ------------------------------------------------------------------ texts

/**
 * PPP module texts (Indonesian when the UI language is "id", English otherwise).
 */
function ppp_t($key) {
    static $texts = array(
        'en' => array(
            'ppp' => 'PPP', 'secrets' => 'PPP Secrets', 'add_secret' => 'Add Secret', 'edit_secret' => 'Edit Secret',
            'profiles' => 'PPP Profiles', 'add_profile' => 'Add Profile', 'edit_profile' => 'Edit Profile',
            'active' => 'PPP Active', 'isolir' => 'Isolation (Isolir)', 'name' => 'Name', 'password' => 'Password',
            'service' => 'Service', 'profile' => 'Profile', 'local_address' => 'Local Address',
            'remote_address' => 'Remote Address', 'due_date' => 'Due Date', 'status' => 'Status',
            'comment' => 'Comment', 'last_logout' => 'Last Logged Out', 'caller_id' => 'Caller ID',
            'address' => 'Address', 'uptime' => 'Uptime', 'rate_limit' => 'Rate Limit (rx/tx)',
            'only_one' => 'Only One', 'dns_server' => 'DNS Server', 'address_list' => 'Address List',
            'users' => 'Users', 'save' => 'Save', 'close' => 'Close', 'delete' => 'Delete',
            'extend' => 'Extend', 'months' => 'month(s)', 'isolate_now' => 'Isolate now',
            'unisolate' => 'Lift isolation', 'kick' => 'Disconnect', 'st_none' => 'No due date',
            'st_ok' => 'Active', 'st_soon' => 'Due soon', 'st_grace' => 'Grace period',
            'st_overdue' => 'Overdue', 'st_isolated' => 'Isolated', 'st_disabled' => 'Disabled',
            'all' => 'All', 'keep_blank' => 'Leave blank to keep', 'optional' => 'optional',
            'settings' => 'Settings', 'enabled' => 'Automatic isolation', 'mode' => 'Isolation mode',
            'mode_profile' => 'Move to isolir profile (recommended)', 'mode_disable' => 'Disable the secret',
            'isolir_profile' => 'Isolir profile', 'grace_days' => 'Grace period (days)',
            'reminder_days' => 'Remind admin N days before due (0 = off)', 'default_months' => 'Default extension (months)',
            'timezone' => 'Time zone', 'create_profile' => 'Create isolir profile on router',
            'profile_missing' => 'Isolir profile does not exist on this router yet.',
            'profile_exists' => 'Isolir profile found on router.', 'preview' => 'Preview (dry run)',
            'run_now' => 'Run isolation now', 'will_isolate' => 'Will be isolated',
            'will_restore' => 'Will be restored (due date already extended)', 'due_soon_list' => 'Due soon',
            'nothing' => 'Nothing to do.', 'cron_hint' => 'Automatic isolation runs from cron (see README):',
            'saved' => 'Saved.', 'done' => 'Done.', 'in_use' => 'This profile is still used by %d secret(s).',
            'not_found' => 'Item not found.', 'name_required' => 'Name is required.',
            'pay_title' => 'Your Internet Service Is Suspended', 'pay_intro' => 'Your subscription has expired. Please make a payment to restore the service.',
            'pay_customer' => 'Customer', 'pay_how' => 'How to pay', 'pay_confirm' => 'Confirm payment via WhatsApp',
            'pay_after' => 'Your internet will be restored automatically once the payment is confirmed.',
            'pay_wa_text' => 'Hello, I am customer %s and I would like to confirm my payment.',
            'redirect' => 'Payment page & redirect', 'isp_name' => 'ISP / business name', 'pay_info' => 'Payment instructions (bank account, e-wallet, ...)',
            'wa_number' => 'Admin WhatsApp number', 'server_ip' => 'Mikhmon server IP (reachable from customers)', 'page_url' => 'Payment page URL',
            'proxy_port' => 'Router web proxy port', 'apply_rules' => 'Install redirect on router', 'remove_rules' => 'Remove redirect rules',
            'rules_installed' => 'Redirect rules on router', 'rules_none' => 'No redirect rules on the router yet.',
            'script_hint' => 'Or paste this script into the router terminal:', 'open_page' => 'Open payment page',
            'redirect_needs_profile' => 'The redirect needs isolation mode "Move to isolir profile".',
            'proxy_in_use' => 'The router web proxy is already in use (port %d). The redirect was not installed so other proxy users are not affected; install it manually with care.',
            'no_address_list' => 'The isolir profile does not put customers in address list "isolir": the redirect will not catch them.',
            'redirect_note' => 'Isolated customers: web (HTTP) requests open the payment page, phones show "Sign in to network"; HTTPS and other traffic are blocked; DNS and the Mikhmon server stay reachable.',
            'invalid_date' => 'Invalid due date.', 'disconnect_hint' => 'Active session will be disconnected so the change applies.',
        ),
        'id' => array(
            'ppp' => 'PPP', 'secrets' => 'User PPP', 'add_secret' => 'Tambah User PPP', 'edit_secret' => 'Edit User PPP',
            'profiles' => 'Profil PPP', 'add_profile' => 'Tambah Profil', 'edit_profile' => 'Edit Profil',
            'active' => 'PPP Aktif', 'isolir' => 'Isolir', 'name' => 'Nama', 'password' => 'Password',
            'service' => 'Layanan', 'profile' => 'Profil', 'local_address' => 'Local Address',
            'remote_address' => 'Remote Address', 'due_date' => 'Jatuh Tempo', 'status' => 'Status',
            'comment' => 'Keterangan', 'last_logout' => 'Terakhir Logout', 'caller_id' => 'Caller ID',
            'address' => 'Alamat IP', 'uptime' => 'Lama Terhubung', 'rate_limit' => 'Rate Limit (rx/tx)',
            'only_one' => 'Only One', 'dns_server' => 'DNS Server', 'address_list' => 'Address List',
            'users' => 'Pengguna', 'save' => 'Simpan', 'close' => 'Tutup', 'delete' => 'Hapus',
            'extend' => 'Perpanjang', 'months' => 'bulan', 'isolate_now' => 'Isolir sekarang',
            'unisolate' => 'Buka isolir', 'kick' => 'Putuskan', 'st_none' => 'Tanpa jatuh tempo',
            'st_ok' => 'Aktif', 'st_soon' => 'Segera jatuh tempo', 'st_grace' => 'Masa tenggang',
            'st_overdue' => 'Lewat jatuh tempo', 'st_isolated' => 'Terisolir', 'st_disabled' => 'Nonaktif',
            'all' => 'Semua', 'keep_blank' => 'Kosongkan jika tidak diubah', 'optional' => 'opsional',
            'settings' => 'Pengaturan', 'enabled' => 'Isolir otomatis', 'mode' => 'Cara isolir',
            'mode_profile' => 'Pindah ke profil isolir (disarankan)', 'mode_disable' => 'Nonaktifkan user',
            'isolir_profile' => 'Profil isolir', 'grace_days' => 'Masa tenggang (hari)',
            'reminder_days' => 'Ingatkan admin H-n sebelum jatuh tempo (0 = mati)', 'default_months' => 'Perpanjangan default (bulan)',
            'timezone' => 'Zona waktu', 'create_profile' => 'Buat profil isolir di router',
            'profile_missing' => 'Profil isolir belum ada di router ini.',
            'profile_exists' => 'Profil isolir sudah ada di router.', 'preview' => 'Pratinjau (tanpa mengubah)',
            'run_now' => 'Jalankan isolir sekarang', 'will_isolate' => 'Akan diisolir',
            'will_restore' => 'Akan dibuka (jatuh tempo sudah diperpanjang)', 'due_soon_list' => 'Segera jatuh tempo',
            'nothing' => 'Tidak ada yang perlu diproses.', 'cron_hint' => 'Isolir otomatis dijalankan oleh cron (lihat README):',
            'saved' => 'Tersimpan.', 'done' => 'Selesai.', 'in_use' => 'Profil ini masih dipakai %d user.',
            'not_found' => 'Data tidak ditemukan.', 'name_required' => 'Nama wajib diisi.',
            'pay_title' => 'Layanan Internet Anda Diisolir', 'pay_intro' => 'Masa aktif langganan Anda sudah berakhir. Silakan lakukan pembayaran agar layanan aktif kembali.',
            'pay_customer' => 'Pelanggan', 'pay_how' => 'Cara pembayaran', 'pay_confirm' => 'Konfirmasi pembayaran via WhatsApp',
            'pay_after' => 'Internet akan aktif kembali otomatis setelah pembayaran dikonfirmasi admin.',
            'pay_wa_text' => 'Halo, saya pelanggan %s ingin konfirmasi pembayaran.',
            'redirect' => 'Halaman bayar & pengalihan', 'isp_name' => 'Nama ISP / usaha', 'pay_info' => 'Instruksi pembayaran (rekening, e-wallet, ...)',
            'wa_number' => 'Nomor WhatsApp admin', 'server_ip' => 'IP server Mikhmon (bisa dijangkau pelanggan)', 'page_url' => 'URL halaman bayar',
            'proxy_port' => 'Port web proxy router', 'apply_rules' => 'Pasang pengalihan di router', 'remove_rules' => 'Hapus aturan pengalihan',
            'rules_installed' => 'Aturan pengalihan di router', 'rules_none' => 'Belum ada aturan pengalihan di router.',
            'script_hint' => 'Atau tempel skrip ini di terminal router:', 'open_page' => 'Buka halaman bayar',
            'redirect_needs_profile' => 'Pengalihan butuh cara isolir "Pindah ke profil isolir".',
            'proxy_in_use' => 'Web proxy router sudah dipakai (port %d). Pengalihan tidak dipasang agar pengguna proxy lain tidak terganggu; pasang manual dengan hati-hati.',
            'no_address_list' => 'Profil isolir tidak memasukkan pelanggan ke address-list "isolir": pengalihan tidak akan berlaku.',
            'redirect_note' => 'Pelanggan terisolir: akses web (HTTP) membuka halaman bayar, ponsel menampilkan "Login ke jaringan"; HTTPS dan lalu lintas lain diblokir; DNS dan server Mikhmon tetap bisa diakses.',
            'invalid_date' => 'Tanggal jatuh tempo tidak valid.', 'disconnect_hint' => 'Sesi aktif akan diputus agar perubahan berlaku.',
        ),
    );
    $lang = (isset($GLOBALS['langid']) && $GLOBALS['langid'] === 'id') ? 'id' : 'en';
    return $texts[$lang][$key] ?? ($texts['en'][$key] ?? $key);
}

// ------------------------------------------------------------------ comment tag

/**
 * Split a secret comment into free text and the Mikhmon tag.
 * @return array('text' => string, 'due' => ?string, 'iso' => ?string, 'orig' => ?string)
 */
function ppp_parse_comment($comment) {
    $comment = (string)$comment;
    $out = array('text' => $comment, 'due' => null, 'iso' => null, 'orig' => null);
    if (preg_match('/\s*\[mk:([^\]]*)\]\s*$/', $comment, $m, PREG_OFFSET_CAPTURE)) {
        $out['text'] = rtrim(substr($comment, 0, $m[0][1]));
        foreach (explode(';', $m[1][0]) as $pair) {
            $kv = explode('=', $pair, 2);
            if (count($kv) !== 2) {
                continue;
            }
            $val = rawurldecode($kv[1]);
            if ($kv[0] === 'due' && ppp_valid_date($val)) {
                $out['due'] = $val;
            } elseif ($kv[0] === 'iso' && in_array($val, array('profile', 'disable'), true)) {
                $out['iso'] = $val;
            } elseif ($kv[0] === 'orig' && $val !== '') {
                $out['orig'] = $val;
            }
        }
    }
    return $out;
}

/**
 * Build a comment from free text + tag fields (tag omitted when all fields are empty).
 */
function ppp_build_comment($text, $due, $iso = null, $orig = null) {
    $text = trim(str_replace(array('[mk:', "\r", "\n"), array('(mk:', ' ', ' '), (string)$text));
    $parts = array();
    if ($due !== null && $due !== '') {
        $parts[] = 'due=' . $due;
    }
    if ($iso !== null && $iso !== '') {
        $parts[] = 'iso=' . $iso;
    }
    if ($orig !== null && $orig !== '') {
        $parts[] = 'orig=' . rawurlencode($orig);
    }
    if (!$parts) {
        return $text;
    }
    return ltrim($text . ' [mk:' . implode(';', $parts) . ']');
}

function ppp_valid_date($ymd) {
    if (!is_string($ymd) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

/**
 * Add months, clamping to the last day of the month (2026-01-31 + 1 = 2026-02-28).
 */
function ppp_add_months($ymd, $months) {
    list($y, $m, $d) = array_map('intval', explode('-', $ymd));
    $total = $y * 12 + ($m - 1) + (int)$months;
    $y = intdiv($total, 12);
    $m = $total % 12 + 1;
    $last = (int)date('t', mktime(0, 0, 0, $m, 1, $y));
    return sprintf('%04d-%02d-%02d', $y, $m, min($d, $last));
}

function ppp_days_between($fromYmd, $toYmd) {
    $a = new DateTime($fromYmd . ' 00:00:00', new DateTimeZone('UTC'));
    $b = new DateTime($toYmd . ' 00:00:00', new DateTimeZone('UTC'));
    return (int)$a->diff($b)->format('%r%a');
}

// ------------------------------------------------------------------ settings

function ppp_config_file() {
    return __DIR__ . '/../include/ppp_config.php';
}

function ppp_default_router_settings() {
    return array(
        'isolir_enabled' => false,
        'isolir_mode'    => 'profile',
        'isolir_profile' => 'isolir',
        'grace_days'     => 0,
        'reminder_days'  => 3,
        'default_months' => 1,
        // payment ("silakan bayar") page + router redirect
        'isp_name'       => '',
        'pay_info'       => '',
        'wa_number'      => '',
        'server_ip'      => '',
        'page_url'       => '',
        'proxy_port'     => 8082,
        'proxy_owned'    => false,   // web proxy was switched on by Mikhmon
    );
}

function ppp_config_load() {
    $ppp_config = array();
    if (file_exists(ppp_config_file())) {
        include ppp_config_file();
    }
    if (!is_array($ppp_config)) {
        $ppp_config = array();
    }
    $ppp_config += array('timezone' => 'Asia/Jakarta', 'routers' => array());
    return $ppp_config;
}

function ppp_router_settings($config, $session) {
    $s = isset($config['routers'][$session]) && is_array($config['routers'][$session]) ? $config['routers'][$session] : array();
    return $s + ppp_default_router_settings();
}

/**
 * Validate and store the settings of one router.
 */
function ppp_config_save_router($session, $input, $timezone = null) {
    $config = ppp_config_load();
    // Only the keys present in $input change (the isolation form and the payment page
    // form are saved separately).
    $cur = ppp_router_settings($config, $session);
    $in = function ($k) use ($input) { return array_key_exists($k, $input); };
    if ($in('isolir_enabled')) {
        $cur['isolir_enabled'] = !empty($input['isolir_enabled']);
    }
    if ($in('isolir_mode')) {
        $cur['isolir_mode'] = ($input['isolir_mode'] === 'disable') ? 'disable' : 'profile';
    }
    if ($in('isolir_profile')) {
        $p = ppp_clean_text($input['isolir_profile'], 64);
        $cur['isolir_profile'] = $p !== '' ? $p : 'isolir';
    }
    foreach (array('grace_days' => array(0, 60), 'reminder_days' => array(0, 30), 'default_months' => array(1, 24),
        'proxy_port' => array(1024, 65535)) as $k => $range) {
        if ($in($k)) {
            $cur[$k] = max($range[0], min($range[1], (int)$input[$k]));
        }
    }
    if ($in('proxy_owned')) {
        $cur['proxy_owned'] = !empty($input['proxy_owned']);
    }
    if ($in('isp_name')) {
        $cur['isp_name'] = ppp_clean_text($input['isp_name'], 80);
    }
    if ($in('pay_info')) {
        // multi-line text shown on the payment page (escaped there)
        $cur['pay_info'] = substr(str_replace(array("\r\n", "\r", "\0"), array("\n", "\n", ''), trim((string)$input['pay_info'])), 0, 2000);
    }
    if ($in('wa_number')) {
        $wa = preg_replace('/[^0-9]/', '', (string)$input['wa_number']);
        if (strpos($wa, '0') === 0) {
            $wa = '62' . substr($wa, 1);
        }
        $cur['wa_number'] = substr($wa, 0, 16);
    }
    if ($in('server_ip')) {
        $ip = trim((string)$input['server_ip']);
        $cur['server_ip'] = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false ? $ip : '';
    }
    if ($in('page_url')) {
        $url = trim((string)$input['page_url']);
        $cur['page_url'] = (preg_match('#^https?://[^\s"\'<>]+$#', $url) && strlen($url) <= 300) ? $url : '';
    }
    $config['routers'][$session] = $cur;
    if ($timezone !== null && in_array($timezone, timezone_identifiers_list(), true)) {
        $config['timezone'] = $timezone;
    }
    $content = "<?php\n// Mikhmon PPP module settings (generated by ppp/isolir.php)\n\$ppp_config = " . var_export($config, true) . ";\n";
    $ok = file_put_contents(ppp_config_file(), $content, LOCK_EX) !== false;
    php_file_written(ppp_config_file());
    return $ok;
}

function ppp_today($config) {
    $tz = $config['timezone'] ?? 'Asia/Jakarta';
    try {
        $now = new DateTime('now', new DateTimeZone($tz));
    } catch (Exception $e) {
        $now = new DateTime('now');
    }
    return $now->format('Y-m-d');
}

// ------------------------------------------------------------------ status

/**
 * Status of a secret: none | ok | soon | grace | overdue | isolated | disabled
 */
function ppp_is_disabled($item) {
    return in_array((string)($item['disabled'] ?? 'false'), array('true', 'yes'), true);
}

function ppp_secret_status($secret, $today, $settings) {
    $tag = ppp_parse_comment($secret['comment'] ?? '');
    if ($tag['iso'] !== null) {
        return 'isolated';
    }
    if (ppp_is_disabled($secret)) {
        return 'disabled';
    }
    if ($tag['due'] === null) {
        return 'none';
    }
    $daysLeft = ppp_days_between($today, $tag['due']);
    if ($daysLeft < 0) {
        return (-$daysLeft <= (int)$settings['grace_days']) ? 'grace' : 'overdue';
    }
    if ((int)$settings['reminder_days'] > 0 && $daysLeft <= (int)$settings['reminder_days']) {
        return 'soon';
    }
    return 'ok';
}

function ppp_status_badge($status) {
    $cls = array('none' => 'bg-grey', 'ok' => 'bg-green', 'soon' => 'bg-yellow', 'grace' => 'bg-yellow',
        'overdue' => 'bg-red', 'isolated' => 'bg-red', 'disabled' => 'bg-grey');
    return '<span class="pd-5 radius-3 ' . ($cls[$status] ?? 'bg-grey') . '">' . h(ppp_t('st_' . $status)) . '</span>';
}

// ------------------------------------------------------------------ router actions

function ppp_find_secret($API, $id) {
    $r = $API->comm('/ppp/secret/print', array('?.id' => (string)$id));
    return (is_array($r) && isset($r[0]['.id'])) ? $r[0] : null;
}

function ppp_trap_message($result) {
    return (is_array($result) && isset($result['!trap'])) ? (string)($result['!trap'][0]['message'] ?? 'error') : null;
}

/**
 * Disconnect the active session(s) of a PPP user (so profile changes apply).
 */
function ppp_kick($API, $name) {
    $active = $API->comm('/ppp/active/print', array('?name' => (string)$name));
    $n = 0;
    foreach ((array)$active as $a) {
        if (isset($a['.id'])) {
            $API->comm('/ppp/active/remove', array('.id' => $a['.id']));
            $n++;
        }
    }
    return $n;
}

/**
 * Isolate one secret. Returns null on success or an error message.
 */
function ppp_isolate($API, $secret, $settings) {
    $tag = ppp_parse_comment($secret['comment'] ?? '');
    if ($tag['iso'] !== null) {
        return null; // already isolated
    }
    $mode = $settings['isolir_mode'] === 'disable' ? 'disable' : 'profile';
    $orig = (string)($secret['profile'] ?? 'default');
    $set = array('.id' => $secret['.id'], 'comment' => ppp_build_comment($tag['text'], $tag['due'], $mode, $orig));
    if ($mode === 'profile') {
        $set['profile'] = $settings['isolir_profile'];
    } else {
        $set['disabled'] = 'yes';
    }
    $err = ppp_trap_message($API->comm('/ppp/secret/set', $set));
    if ($err !== null) {
        return $err;
    }
    ppp_kick($API, $secret['name'] ?? '');
    return null;
}

/**
 * Lift the isolation of one secret (restore profile / enable). Returns null or an error message.
 */
function ppp_unisolate($API, $secret, $newDue = null) {
    $tag = ppp_parse_comment($secret['comment'] ?? '');
    $due = $newDue !== null ? $newDue : $tag['due'];
    $set = array('.id' => $secret['.id'], 'comment' => ppp_build_comment($tag['text'], $due));
    if ($tag['iso'] === 'profile' && $tag['orig'] !== null) {
        $set['profile'] = $tag['orig'];
    } elseif ($tag['iso'] === 'disable') {
        $set['disabled'] = 'no';
    }
    $err = ppp_trap_message($API->comm('/ppp/secret/set', $set));
    if ($err !== null) {
        return $err;
    }
    if ($tag['iso'] !== null) {
        ppp_kick($API, $secret['name'] ?? '');
    }
    return null;
}

/**
 * Extend the due date by $months (from the current due date, or from today when it has
 * already passed) and lift the isolation. Returns array(newDue, error|null).
 */
function ppp_extend($API, $secret, $months, $today) {
    $tag = ppp_parse_comment($secret['comment'] ?? '');
    $base = ($tag['due'] !== null && $tag['due'] >= $today) ? $tag['due'] : $today;
    $newDue = ppp_add_months($base, max(1, (int)$months));
    return array($newDue, ppp_unisolate($API, $secret, $newDue));
}

/**
 * Run the isolation rules for one router.
 * - overdue (past due + grace) and not isolated -> isolate
 * - isolated but due date is in the future again (edited/extended elsewhere) -> restore
 * - due within reminder_days -> listed in 'due_soon'
 * With $dryRun nothing is changed on the router.
 */
function ppp_isolir_check($API, $settings, $today, $dryRun = false) {
    $result = array('isolated' => array(), 'restored' => array(), 'due_soon' => array(), 'errors' => array());
    $secrets = $API->comm('/ppp/secret/print');
    foreach ((array)$secrets as $s) {
        if (!isset($s['.id'], $s['name'])) {
            continue;
        }
        $tag = ppp_parse_comment($s['comment'] ?? '');
        if ($tag['due'] === null) {
            continue;
        }
        $daysLeft = ppp_days_between($today, $tag['due']);
        if ($tag['iso'] !== null) {
            if ($daysLeft >= 0) {
                $err = $dryRun ? null : ppp_unisolate($API, $s);
                if ($err === null) {
                    $result['restored'][] = $s['name'];
                } else {
                    $result['errors'][] = $s['name'] . ': ' . $err;
                }
            }
            continue;
        }
        if (ppp_is_disabled($s)) {
            continue; // disabled by the admin, not by us
        }
        if ($daysLeft < 0 && -$daysLeft > (int)$settings['grace_days']) {
            $err = $dryRun ? null : ppp_isolate($API, $s, $settings);
            if ($err === null) {
                $result['isolated'][] = $s['name'];
            } else {
                $result['errors'][] = $s['name'] . ': ' . $err;
            }
        } elseif ($daysLeft >= 0 && (int)$settings['reminder_days'] > 0 && $daysLeft <= (int)$settings['reminder_days']) {
            $result['due_soon'][] = $s['name'] . ' (' . $tag['due'] . ')';
        }
    }
    return $result;
}

/**
 * Create the isolir profile on the router (slow rate limit + address list "isolir"
 * that a firewall/redirect rule can use). Returns null or an error message.
 */
function ppp_create_isolir_profile($API, $name) {
    $exists = $API->comm('/ppp/profile/print', array('?name' => (string)$name));
    if (is_array($exists) && isset($exists[0]['.id'])) {
        return null;
    }
    $r = $API->comm('/ppp/profile/add', array(
        'name' => (string)$name,
        'rate-limit' => '128k/128k',
        'address-list' => 'isolir',
        'only-one' => 'yes',
        'comment' => 'Mikhmon: profil isolir pelanggan',
    ));
    return ppp_trap_message($r);
}

/**
 * Set or clear optional properties of a secret/profile: empty value -> unset.
 */
function ppp_set_with_unset($API, $menu, $id, $values, $current) {
    $set = array('.id' => $id);
    $unset = array();
    foreach ($values as $k => $v) {
        $v = (string)$v;
        if ($v === '') {
            if (isset($current[$k]) && $current[$k] !== '') {
                $unset[] = $k;
            }
        } else {
            $set[$k] = $v;
        }
    }
    $err = ppp_trap_message($API->comm($menu . '/set', $set));
    if ($err !== null) {
        return $err;
    }
    foreach ($unset as $k) {
        $API->comm($menu . '/unset', array('.id' => $id, 'value-name' => $k));
    }
    return null;
}

// ------------------------------------------------------------------ form input

function ppp_clean_text($v, $max = 200) {
    return substr(trim(str_replace(array("\r", "\n", "\0"), ' ', (string)$v)), 0, $max);
}

/**
 * Validate the PPP secret form. Returns array(values, errorMessage|null).
 */
function ppp_secret_input($post, $isEdit) {
    $services = array('pppoe', 'any', 'pptp', 'l2tp', 'ovpn', 'sstp');
    $v = array(
        'name'           => ppp_clean_text($post['name'] ?? '', 64),
        'password'       => (string)($post['password'] ?? ''),
        'service'        => in_array($post['service'] ?? '', $services, true) ? $post['service'] : 'pppoe',
        'profile'        => ppp_clean_text($post['profile'] ?? 'default', 64),
        'local-address'  => trim((string)($post['local-address'] ?? '')),
        'remote-address' => trim((string)($post['remote-address'] ?? '')),
        'due'            => trim((string)($post['due'] ?? '')),
        'comment'        => ppp_clean_text($post['comment'] ?? '', 200),
    );
    if ($v['name'] === '') {
        return array($v, ppp_t('name_required'));
    }
    if (!$isEdit && $v['password'] === '') {
        return array($v, ppp_t('password') . '?');
    }
    if (strlen($v['password']) > 64 || preg_match('/[\r\n\0]/', $v['password'])) {
        return array($v, ppp_t('password') . '?');
    }
    foreach (array('local-address', 'remote-address') as $k) {
        if ($v[$k] !== '' && filter_var($v[$k], FILTER_VALIDATE_IP) === false) {
            return array($v, ppp_t($k === 'local-address' ? 'local_address' : 'remote_address') . ': IP?');
        }
    }
    if ($v['due'] !== '' && !ppp_valid_date($v['due'])) {
        return array($v, ppp_t('invalid_date'));
    }
    if ($v['profile'] === '') {
        $v['profile'] = 'default';
    }
    return array($v, null);
}

/**
 * Names of the PPP profiles on the router (for select boxes).
 */
function ppp_profile_names($API) {
    $names = array();
    foreach ((array)$API->comm('/ppp/profile/print') as $p) {
        if (isset($p['name'])) {
            $names[] = $p['name'];
        }
    }
    return $names ?: array('default');
}

/**
 * Validate the PPP profile form. Returns array(values, errorMessage|null).
 */
function ppp_profile_input($post) {
    $v = array(
        'name'           => ppp_clean_text($post['name'] ?? '', 64),
        'local-address'  => ppp_clean_text($post['local-address'] ?? '', 64),
        'remote-address' => ppp_clean_text($post['remote-address'] ?? '', 64),
        'rate-limit'     => ppp_clean_text($post['rate-limit'] ?? '', 100),
        'only-one'       => in_array($post['only-one'] ?? '', array('default', 'yes', 'no'), true) ? $post['only-one'] : 'default',
        'dns-server'     => ppp_clean_text($post['dns-server'] ?? '', 100),
        'address-list'   => ppp_clean_text($post['address-list'] ?? '', 64),
        'comment'        => ppp_clean_text($post['comment'] ?? '', 200),
    );
    if ($v['name'] === '') {
        return array($v, ppp_t('name_required'));
    }
    if ($v['rate-limit'] !== '' && !preg_match('/^[0-9kKmMgG\/ .]+$/', $v['rate-limit'])) {
        return array($v, ppp_t('rate_limit') . ': 2M/5M');
    }
    if ($v['dns-server'] !== '') {
        foreach (explode(',', $v['dns-server']) as $ip) {
            if (filter_var(trim($ip), FILTER_VALIDATE_IP) === false) {
                return array($v, ppp_t('dns_server') . ': IP?');
            }
        }
    }
    return array($v, null);
}

// ------------------------------------------------------------------ payment page redirect

/** Comment put on every router rule created by Mikhmon for the isolation redirect. */
const PPP_RULE_TAG = 'mikhmon-isolir';
/** Address list the isolir profile puts customers in. */
const PPP_ISOLIR_LIST = 'isolir';

function ppp_ros_major($API) {
    $r = $API->comm('/system/resource/print');
    $major = (int)($r[0]['version'] ?? 7);
    return $major >= 6 ? $major : 7;
}

/**
 * Why the redirect cannot be installed yet (null when it can).
 */
function ppp_redirect_problem($settings) {
    if ($settings['isolir_mode'] !== 'profile') {
        return ppp_t('redirect_needs_profile');
    }
    if ($settings['server_ip'] === '') {
        return ppp_t('server_ip') . '?';
    }
    if ($settings['page_url'] === '') {
        return ppp_t('page_url') . '?';
    }
    $host = (string)parse_url($settings['page_url'], PHP_URL_HOST);
    if (filter_var($host, FILTER_VALIDATE_IP) !== false && $host !== $settings['server_ip']) {
        // customers may only reach server_ip; any other address would be blocked or loop
        return ppp_t('page_url') . ' ≠ ' . ppp_t('server_ip');
    }
    return null;
}

/**
 * Router rules that send isolated customers to the payment page, per menu, in order:
 * - web proxy answers every request with a redirect to the payment page URL;
 * - NAT sends HTTP from the "isolir" address list to that proxy (except traffic to the Mikhmon server);
 * - filter: proxy port only for isolated customers; isolated customers may reach the Mikhmon
 *   server and DNS, everything else is rejected (HTTPS gets a TCP reset).
 */
function ppp_redirect_rules($settings, $rosMajor, $proxyPort = null) {
    $port = (string)($proxyPort ?: $settings['proxy_port']);
    $ip = $settings['server_ip'];
    $url = $settings['page_url'];
    $L = PPP_ISOLIR_LIST;
    $T = PPP_RULE_TAG;
    $access = $rosMajor >= 7
        ? array('action' => 'redirect', 'action-data' => $url, 'comment' => $T)
        : array('action' => 'deny', 'redirect-to' => $url, 'comment' => $T);
    return array(
        '/ip/proxy/access' => array($access),
        '/ip/firewall/nat' => array(
            array('chain' => 'dstnat', 'src-address-list' => $L, 'protocol' => 'tcp', 'dst-port' => '80',
                'dst-address' => '!' . $ip, 'action' => 'redirect', 'to-ports' => $port, 'comment' => $T),
        ),
        '/ip/firewall/filter' => array(
            array('chain' => 'input', 'src-address-list' => $L, 'protocol' => 'tcp', 'dst-port' => $port, 'action' => 'accept', 'comment' => $T),
            array('chain' => 'input', 'src-address-list' => '!' . $L, 'protocol' => 'tcp', 'dst-port' => $port, 'action' => 'drop', 'comment' => $T),
            array('chain' => 'forward', 'src-address-list' => $L, 'dst-address' => $ip, 'action' => 'accept', 'comment' => $T),
            array('chain' => 'forward', 'src-address-list' => $L, 'protocol' => 'udp', 'dst-port' => '53', 'action' => 'accept', 'comment' => $T),
            array('chain' => 'forward', 'src-address-list' => $L, 'protocol' => 'tcp', 'dst-port' => '53', 'action' => 'accept', 'comment' => $T),
            array('chain' => 'forward', 'src-address-list' => $L, 'protocol' => 'tcp', 'action' => 'reject', 'reject-with' => 'tcp-reset', 'comment' => $T),
            array('chain' => 'forward', 'src-address-list' => $L, 'action' => 'reject', 'reject-with' => 'icmp-network-prohibited', 'comment' => $T),
        ),
    );
}

/**
 * The same rules as a RouterOS script to paste into the terminal.
 */
function ppp_redirect_script($settings, $rosMajor) {
    $q = function ($v) {
        return '"' . str_replace(array('\\', '"', '$', '?'), array('\\\\', '\\"', '\\$', '\\?'), (string)$v) . '"';
    };
    $lines = array(
        '# Mikhmon: redirect isolated PPP customers to the payment page',
        '# remove previous Mikhmon rules',
        '/ip proxy access remove [find comment=' . $q(PPP_RULE_TAG) . ']',
        '/ip firewall nat remove [find comment=' . $q(PPP_RULE_TAG) . ']',
        '/ip firewall filter remove [find comment=' . $q(PPP_RULE_TAG) . ']',
        '/ip proxy set enabled=yes port=' . (int)$settings['proxy_port'],
    );
    foreach (ppp_redirect_rules($settings, $rosMajor) as $menu => $rules) {
        $cli = str_replace('/', ' ', trim($menu, '/'));
        foreach ($rules as $r) {
            $parts = array();
            foreach ($r as $k => $v) {
                $parts[] = $k . '=' . (preg_match('/^[A-Za-z0-9.:!\/_-]+$/', (string)$v) ? $v : $q($v));
            }
            $lines[] = '/' . $cli . ' add ' . implode(' ', $parts);
        }
        $lines[] = ':do { /' . $cli . ' move [find comment=' . $q(PPP_RULE_TAG) . '] destination=0 } on-error={}';
    }
    return implode("\n", $lines) . "\n";
}

/**
 * Remove every rule created by Mikhmon (the web proxy itself is left as it is).
 */
function ppp_redirect_remove($API, $disableProxy = false) {
    $n = 0;
    if ($disableProxy) {
        // only when Mikhmon switched the proxy on (settings 'proxy_owned')
        $API->comm('/ip/proxy/set', array('enabled' => 'no'));
    }
    foreach (array('/ip/proxy/access', '/ip/firewall/nat', '/ip/firewall/filter') as $menu) {
        foreach ((array)$API->comm($menu . '/print', array('?comment' => PPP_RULE_TAG)) as $r) {
            if (isset($r['.id'])) {
                $API->comm($menu . '/remove', array('.id' => $r['.id']));
                $n++;
            }
        }
    }
    return $n;
}

/**
 * Number of Mikhmon redirect rules per menu + web proxy state.
 */
function ppp_redirect_status($API) {
    $out = array();
    foreach (array('/ip/proxy/access', '/ip/firewall/nat', '/ip/firewall/filter') as $menu) {
        $out[$menu] = count(array_filter((array)$API->comm($menu . '/print', array('?comment' => PPP_RULE_TAG)), function ($r) {
            return isset($r['.id']);
        }));
    }
    $px = $API->comm('/ip/proxy/print');
    $out['proxy_enabled'] = in_array((string)($px[0]['enabled'] ?? 'false'), array('true', 'yes'), true);
    $out['proxy_port'] = (int)($px[0]['port'] ?? 0);
    return $out;
}

/**
 * Install (or re-install) the redirect rules at the top of their lists.
 * Returns a list of error messages (empty on success).
 */
function ppp_redirect_apply($API, $settings, &$proxyOwned = null) {
    $proxyOwned = !empty($settings['proxy_owned']);
    $problem = ppp_redirect_problem($settings);
    if ($problem !== null) {
        return array($problem);
    }
    $errors = array();
    $major = ppp_ros_major($API);

    // Web proxy. Its access rules cannot match an address list, so our "redirect everything"
    // rule would hit every user of an existing proxy: refuse when the proxy is already in use
    // by something else (it is "ours" when Mikhmon rules are present from a previous install).
    $px = $API->comm('/ip/proxy/print');
    $enabled = in_array((string)($px[0]['enabled'] ?? 'false'), array('true', 'yes'), true);
    $ours = count(array_filter((array)$API->comm('/ip/proxy/access/print', array('?comment' => PPP_RULE_TAG)), function ($r) {
        return isset($r['.id']);
    })) > 0;
    if ($enabled && !$ours && !$proxyOwned) {
        return array(sprintf(ppp_t('proxy_in_use'), (int)($px[0]['port'] ?? 0)));
    }
    ppp_redirect_remove($API);
    $port = (int)$settings['proxy_port'];
    if ($enabled && (int)($px[0]['port'] ?? 0) > 0) {
        $port = (int)$px[0]['port'];
    } else {
        $err = ppp_trap_message($API->comm('/ip/proxy/set', array('enabled' => 'yes', 'port' => (string)$port)));
        if ($err !== null) {
            return array('/ip proxy: ' . $err);
        }
        $proxyOwned = true;
    }

    foreach (ppp_redirect_rules($settings, $major, $port) as $menu => $rules) {
        // first static rule: RouterOS refuses to move a rule before dynamic ones
        // (fasttrack counter dummy rule, hotspot rules, ...)
        $firstId = null;
        foreach ((array)$API->comm($menu . '/print') as $row) {
            if (isset($row['.id']) && !in_array((string)($row['dynamic'] ?? 'false'), array('true', 'yes'), true)) {
                $firstId = $row['.id'];
                break;
            }
        }
        foreach ($rules as $rule) {
            $newId = $API->comm($menu . '/add', $rule);
            $err = ppp_trap_message($newId);
            if ($err !== null || !is_string($newId) || $newId === '') {
                $errors[] = $menu . ': ' . ($err ?? 'add failed');
                continue;
            }
            if ($firstId !== null) {
                // place before the first existing rule, keeping our rules in order
                $err = ppp_trap_message($API->comm($menu . '/move', array('numbers' => $newId, 'destination' => $firstId)));
                if ($err !== null) {
                    $errors[] = $menu . ' move: ' . $err;
                }
            }
        }
    }
    return $errors;
}

/**
 * Default payment page URL for this Mikhmon installation and router session.
 */
function ppp_default_page_url($settings, $session) {
    $host = $settings['server_ip'] !== '' ? $settings['server_ip'] : (string)($_SERVER['HTTP_HOST'] ?? '');
    $host = preg_replace('/[^A-Za-z0-9.:\[\]-]/', '', $host);
    if ($settings['server_ip'] !== '' && isset($_SERVER['HTTP_HOST']) && preg_match('/:(\d+)$/', $_SERVER['HTTP_HOST'], $m)) {
        $host .= ':' . $m[1];
    }
    $base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    return 'http://' . $host . $base . '/isolir/?session=' . rawurlencode($session);
}
