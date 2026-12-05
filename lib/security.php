<?php
/**
 * MIKHMON v3.21+ - Central Security Library
 * CSRF protection, AES encryption (sodium/openssl), Rate Limiting, Audit Logging, and HTML escaping.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Session cookie hardening: HttpOnly + SameSite=Lax (+ Secure on HTTPS).
 * Re-sends the session cookie with these flags; safe to call on every request.
 */
function harden_session_cookie() {
    if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }
    $p = session_get_cookie_params();
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (PHP_VERSION_ID >= 70300) {
        setcookie(session_name(), session_id(), array(
            'expires'  => $p['lifetime'] ? time() + $p['lifetime'] : 0,
            'path'     => $p['path'] ?: '/',
            'domain'   => $p['domain'],
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ));
    } else {
        setcookie(session_name(), session_id(), $p['lifetime'] ? time() + $p['lifetime'] : 0,
            ($p['path'] ?: '/') . '; SameSite=Lax', $p['domain'], $secure, true);
    }
}
harden_session_cookie();

/**
 * CSRF (Fetch Metadata / Origin check): true only when the request was made by a
 * page of this same site. "Sec-Fetch-Site: none" is NOT accepted: browsers also
 * send it for links opened from other apps (chat, e-mail), which would let a
 * crafted link trigger an action. Older browsers fall back to Origin, then Referer.
 */
function request_is_same_origin() {
    $site = isset($_SERVER['HTTP_SEC_FETCH_SITE']) ? strtolower($_SERVER['HTTP_SEC_FETCH_SITE']) : '';
    if ($site !== '') {
        return $site === 'same-origin';
    }
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    foreach (array('HTTP_ORIGIN', 'HTTP_REFERER') as $hdr) {
        if (!empty($_SERVER[$hdr]) && $_SERVER[$hdr] !== 'null') {
            $u = parse_url($_SERVER[$hdr]);
            if (!is_array($u) || empty($u['host'])) {
                return false;
            }
            $origin = strtolower($u['host']) . (isset($u['port']) ? ':' . $u['port'] : '');
            $hostNoPort = preg_replace('/:(80|443)$/', '', $host);
            return $origin === $host || $origin === $hostNoPort;
        }
    }
    return false;
}

/**
 * True when the query string carries a state-changing action parameter
 * (remove-*, enable-*, disable-*, reset-*, or one of $extra).
 */
function request_has_action_params($extra = array()) {
    foreach (array_keys($_GET) as $k) {
        if (preg_match('/^(remove|enable|disable|reset)(-|$)/', (string)$k) || in_array($k, $extra, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Stop the request with 403 unless it comes from this same site.
 */
function require_same_origin() {
    if (request_is_same_origin()) {
        return;
    }
    write_audit_log($_SESSION['mikhmon'] ?? 'system', 'CSRF_VIOLATION', 'Cross-site request blocked: ' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 200));
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    die("Error: permintaan ditolak karena tidak berasal dari halaman Mikhmon (proteksi CSRF).\nBuka Mikhmon langsung dari browser lalu ulangi aksi ini.");
}

/**
 * Apply the CSRF origin check to every POST and to GET requests that carry
 * an action parameter. Call once per entry point after the login check.
 */
function protect_state_changing_request($extraActionParams = array()) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || request_has_action_params($extraActionParams)) {
        require_same_origin();
    }
}

/**
 * HTML Escaping Helper (XSS Protection)
 */
function h($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Escape a value for use inside a quoted JavaScript string ('...' or "..."),
 * including when that JavaScript sits in an HTML attribute (onclick="...").
 * Quotes, <, >, & and backslashes are emitted as \uXXXX / \\ escapes.
 */
function js_str($string) {
    $json = json_encode((string)($string ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    return $json === false ? '' : substr($json, 1, -1);
}

/**
 * CSRF: Generate token
 */
function csrf_generate_token() {
    if (empty($_SESSION['csrf_token'])) {
        if (function_exists('random_bytes')) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } else {
            $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
        }
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF: Generate hidden input field
 */
function csrf_field() {
    $token = csrf_generate_token();
    return '<input type="hidden" name="csrf_token" value="' . h($token) . '">';
}

/**
 * CSRF: Verify token
 */
function csrf_verify() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        
        if (empty($sessionToken) || empty($token) || !hash_equals($sessionToken, $token)) {
            write_audit_log($_SESSION['mikhmon'] ?? 'system', 'CSRF_VIOLATION', 'CSRF token verification failed from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            http_response_code(403);
            die('Error: CSRF Token Validation Failed.');
        }
    }
}

/**
 * CSRF: Verify token passed in the query string (for legacy GET actions
 * that are triggered from links). Use only for state-changing GET requests.
 */
function csrf_verify_get() {
    $token = isset($_GET['csrf_token']) ? (string)$_GET['csrf_token'] : '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken) || $token === '' || !hash_equals($sessionToken, $token)) {
        write_audit_log($_SESSION['mikhmon'] ?? 'system', 'CSRF_VIOLATION', 'CSRF token (GET) verification failed from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        http_response_code(403);
        die('Error: CSRF Token Validation Failed.');
    }
}

/**
 * Validate a router session name before it is written to include/config.php
 * or used as a config key. Only letters, digits, dot, underscore and dash.
 */
function is_valid_session_name($name) {
    return is_string($name)
        && $name !== 'mikhmon'
        && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $name) === 1;
}

/**
 * Validate the admin username.
 */
function is_valid_admin_username($name) {
    return is_string($name) && preg_match('/^[A-Za-z0-9._@-]{1,64}$/', $name) === 1;
}

/**
 * Escape a value so it can be placed safely inside a single-quoted PHP string
 * in include/config.php. Strips line breaks/NUL (config is rewritten line by line).
 */
function cfg_escape($value) {
    $value = str_replace(array("\r", "\n", "\0"), '', (string)$value);
    return str_replace(array('\\', "'"), array('\\\\', "\\'"), $value);
}

/**
 * Call after writing a PHP file that is include()d later (config.php, theme.php, ...).
 * With OPcache (revalidate_freq, default 2 s) the next request could otherwise
 * still execute the old version, e.g. right after "Add Router" or saving settings.
 */
function php_file_written($path) {
    clearstatcache(true, $path);
    if (function_exists('opcache_invalidate')) {
        $real = realpath($path);
        @opcache_invalidate($real !== false ? $real : $path, true);
    }
}

/**
 * Create include/config.php from the template when it does not exist yet
 * (fresh clone). The template has no admin password, so login stays disabled
 * until the password is set with tools/set-admin-password.php.
 */
function ensure_config_exists() {
    $configFile = __DIR__ . '/../include/config.php';
    $template = __DIR__ . '/../include/config.php.example';
    if (!file_exists($configFile) && file_exists($template)) {
        @copy($template, $configFile);
        php_file_written($configFile);
    }
}

/**
 * Admin password: stored as "hash:<password_hash()>".
 * Legacy values (sodium:/openssl:/XOR) are still accepted once and then
 * re-hashed by the caller when $result['rehash'] is true.
 */
function admin_password_hash($plain) {
    return 'hash:' . password_hash((string)$plain, PASSWORD_DEFAULT);
}

function admin_password_is_set($stored) {
    if (!is_string($stored) || $stored === '') {
        return false;
    }
    if (strncmp($stored, 'hash:', 5) === 0) {
        return strlen($stored) > 5;
    }
    return secure_decrypt_with_fallback($stored) !== '';
}

function admin_verify_password($input, $stored) {
    $result = array('ok' => false, 'rehash' => false);
    $input = (string)$input;
    if ($input === '' || !is_string($stored) || $stored === '') {
        return $result;
    }
    if (strncmp($stored, 'hash:', 5) === 0) {
        $hash = substr($stored, 5);
        $result['ok'] = $hash !== '' && password_verify($input, $hash);
        $result['rehash'] = $result['ok'] && password_needs_rehash($hash, PASSWORD_DEFAULT);
        return $result;
    }
    // Legacy reversible formats: refuse when decryption fails (e.g. key missing).
    $plain = secure_decrypt_with_fallback($stored);
    if ($plain === '') {
        return $result;
    }
    $result['ok'] = hash_equals($plain, $input);
    $result['rehash'] = $result['ok'];
    return $result;
}

/**
 * Update the admin line ($data['mikhmon']) in include/config.php.
 * Pass null to keep the current username or stored password.
 */
function config_update_admin($username = null, $storedPassword = null) {
    $configFile = __DIR__ . '/../include/config.php';
    if (!file_exists($configFile)) {
        return false;
    }
    if ($username !== null && !is_valid_admin_username($username)) {
        return false;
    }
    $content = file_get_contents($configFile);
    $found = false;
    $content = preg_replace_callback('/^\$data\[\'mikhmon\'\].*$/m', function ($m) use ($username, $storedPassword, &$found) {
        $found = true;
        $line = $m[0];
        if ($username !== null) {
            $line = preg_replace_callback("/('1'=>'mikhmon<\\|<)[^']*(')/", function ($p) use ($username) {
                return $p[1] . cfg_escape($username) . $p[2];
            }, $line, 1);
        }
        if ($storedPassword !== null) {
            $line = preg_replace_callback("/('mikhmon>\\|>)[^']*(')/", function ($p) use ($storedPassword) {
                return $p[1] . cfg_escape($storedPassword) . $p[2];
            }, $line, 1);
        }
        return $line;
    }, $content, 1);
    if (!$found) {
        $user = cfg_escape($username !== null ? $username : 'mikhmon');
        $pass = cfg_escape($storedPassword !== null ? $storedPassword : '');
        $content = rtrim($content) . "\n\$data['mikhmon'] = array ('1'=>'mikhmon<|<" . $user . "','mikhmon>|>" . $pass . "');\n";
    }
    $ok = file_put_contents($configFile, $content, LOCK_EX) !== false;
    php_file_written($configFile);
    return $ok;
}

/**
 * Key Management: Get or generate encryption key
 */
function get_security_key() {
    $keyFile = __DIR__ . '/../include/.key.php';
    if (file_exists($keyFile)) {
        include $keyFile;
        if (isset($encryption_key)) {
            $key = base64_decode($encryption_key, true);
            if ($key === false || strlen($key) !== 32) {
                write_audit_log('system', 'INVALID_KEY', 'include/.key.php does not contain a valid 32-byte base64 key.');
                http_response_code(500);
                die('Security Error: include/.key.php berisi key yang tidak valid. Generate key 32 byte: php -r "echo base64_encode(random_bytes(32)) . PHP_EOL;"');
            }
            return $key;
        }
    }

    // Generate new key (32 bytes for secretbox / aes-256)
    if (function_exists('random_bytes')) {
        $key = random_bytes(32);
    } else {
        $key = openssl_random_pseudo_bytes(32);
    }

    $encodedKey = base64_encode($key);
    $content = "<?php\n// MIKHMON security key - DO NOT SHARE\n\$encryption_key = '$encodedKey';\n";
    file_put_contents($keyFile, $content, LOCK_EX);
    php_file_written($keyFile);
    @chmod($keyFile, 0600);
    write_audit_log('system', 'KEY_GENERATED', 'include/.key.php was missing; a new key was generated. Router passwords encrypted with an old key must be re-entered.');
    return $key;
}

/**
 * Secure Encrypt: Encrypt plaintext using sodium (primary) or openssl (fallback)
 */
function secure_encrypt($plaintext) {
    if (empty($plaintext)) {
        return '';
    }
    
    $key = get_security_key();
    
    // Try Libsodium first
    if (extension_loaded('sodium')) {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($plaintext, $nonce, $key);
        return 'sodium:' . base64_encode($nonce . $ciphertext);
    }
    
    // Fallback to OpenSSL
    if (extension_loaded('openssl')) {
        $iv = openssl_random_pseudo_bytes(16);
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        return 'openssl:' . base64_encode($iv . $ciphertext);
    }
    
    // Fatal if neither is available
    write_audit_log('system', 'ENCRYPTION_FAILED', 'No secure encryption extension (sodium/openssl) available.');
    die('Security Error: PHP sodium or openssl extension is required.');
}

/**
 * Secure Decrypt: Decrypt ciphertext using sodium or openssl
 */
function secure_decrypt($ciphertext) {
    if (empty($ciphertext)) {
        return '';
    }
    
    $key = get_security_key();
    
    if (strncmp($ciphertext, 'sodium:', 7) === 0) {
        if (!extension_loaded('sodium')) {
            die('Security Error: PHP sodium extension is required to decrypt this password.');
        }
        $raw = base64_decode(substr($ciphertext, 7));
        $nonceSize = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (strlen($raw) <= $nonceSize) {
            return '';
        }
        $nonce = substr($raw, 0, $nonceSize);
        $encrypted = substr($raw, $nonceSize);
        $decrypted = sodium_crypto_secretbox_open($encrypted, $nonce, $key);
        return $decrypted !== false ? $decrypted : '';
    }
    
    if (strncmp($ciphertext, 'openssl:', 8) === 0) {
        if (!extension_loaded('openssl')) {
            die('Security Error: PHP openssl extension is required to decrypt this password.');
        }
        $raw = base64_decode(substr($ciphertext, 8));
        $ivSize = 16;
        if (strlen($raw) <= $ivSize) {
            return '';
        }
        $iv = substr($raw, 0, $ivSize);
        $encrypted = substr($raw, $ivSize);
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        return $decrypted !== false ? $decrypted : '';
    }
    
    return '';
}

/**
 * Decrypt with legacy XOR fallback
 */
function secure_decrypt_with_fallback($ciphertext) {
    if (empty($ciphertext)) {
        return '';
    }
    
    // Check if it's new secure format
    if (strncmp($ciphertext, 'sodium:', 7) === 0 || strncmp($ciphertext, 'openssl:', 8) === 0) {
        return secure_decrypt($ciphertext);
    }
    
    // Legacy XOR decrypt fallback
    $result = '';
    $string = base64_decode($ciphertext);
    $key = 128;
    for ($i = 0, $k = strlen($string); $i < $k; $i++) {
        $char = substr($string, $i, 1);
        $keychar = substr($key, ($i % strlen($key)) - 1, 1);
        $char = chr(ord($char) - ord($keychar));
        $result .= $char;
    }
    return $result;
}

/**
 * Rate Limiting (File-based, no DB)
 */
function rate_limit_check($ip, $max_attempts = 5, $window = 300) {
    $tempDir = sys_get_temp_dir();
    $file = $tempDir . '/mikhmon_rl_' . md5($ip) . '.json';
    $now = time();
    $timestamps = [];
    
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $data = json_decode($content, true);
        if (is_array($data)) {
            $timestamps = $data;
        }
    }
    
    // Clean old timestamps outside the window
    $timestamps = array_filter($timestamps, function($ts) use ($now, $window) {
        return ($now - $ts) < $window;
    });
    
    if (count($timestamps) >= $max_attempts) {
        write_audit_log('system', 'RATE_LIMIT_HIT', "IP $ip blocked after $max_attempts attempts in $window seconds.");
        return false;
    }
    
    $timestamps[] = $now;
    file_put_contents($file, json_encode(array_values($timestamps)), LOCK_EX);
    return true;
}

/**
 * Rate Limiting: clear the counter for an IP (call after a successful login)
 */
function rate_limit_reset($ip) {
    $file = sys_get_temp_dir() . '/mikhmon_rl_' . md5($ip) . '.json';
    if (file_exists($file)) {
        @unlink($file);
    }
}

/**
 * Audit Logging
 */
function write_audit_log($session, $action, $detail) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
        // Ensure .htaccess exists
        file_put_contents($logDir . '/.htaccess', "# Deny access to log files from web\n<FilesMatch \"\\.log\$\">\n    Order allow,deny\n    Deny from all\n</FilesMatch>\n\n# Deny access to this directory entirely\nOrder deny,allow\nDeny from all\n");
    }
    
    $logFile = $logDir . '/audit.log';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $timestamp = date('Y-m-d H:i:s');
    $logLine = "$timestamp | $session | $ip | $action | $detail\n";
    file_put_contents($logFile, $logLine, FILE_APPEND);
}

/**
 * Global Compatibility Wrappers for Legacy Code
 */
if (!function_exists('encrypt')) {
    function encrypt($string, $key=128) {
        return secure_encrypt($string);
    }
}

if (!function_exists('decrypt')) {
    function decrypt($string, $key=128) {
        return secure_decrypt_with_fallback($string);
    }
}

