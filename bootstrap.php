<?php
/**
 * MIKHMON bootstrap.
 *
 * Included at the very top of index.php and admin.php. Centralises
 * session handling, error reporting, autoloading and CSRF helpers so
 * that individual pages no longer call session_start() themselves.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Paths
// ---------------------------------------------------------------------------
define('MIKHMON_ROOT', __DIR__);
define('MIKHMON_DATA', MIKHMON_ROOT . '/data');

if (!is_dir(MIKHMON_DATA)) {
    @mkdir(MIKHMON_DATA, 0755, true);
}

// ---------------------------------------------------------------------------
// Error handling: log everything, never leak details to the browser.
// ---------------------------------------------------------------------------
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', MIKHMON_DATA . '/error.log');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log(sprintf('[%s] %s in %s:%d', date('c'), $message, $file, $line));
    return true;
});

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[%s] Uncaught %s: %s in %s:%d', date('c'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<b class="cl-w">An internal error occurred. Please check the error log.</b>';
});

// ---------------------------------------------------------------------------
// Session
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ---------------------------------------------------------------------------
// Autoloader (PSR-4-ish for lib/)
// ---------------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $file = MIKHMON_ROOT . '/lib/' . str_replace('\\', '/', $class) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------------------------------------------------------------------------
// Security headers
// ---------------------------------------------------------------------------
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------------------------------------------------------------------------
// CSRF helpers
// ---------------------------------------------------------------------------
if (empty($_SESSION['_csrf'])) {
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

function csrf_token(): string
{
    return (string) ($_SESSION['_csrf'] ?? '');
}

function csrf_verify(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['_csrf'])) {
        return false;
    }
    return hash_equals((string) $_SESSION['_csrf'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_query(): string
{
    return '_csrf=' . urlencode(csrf_token());
}

// ---------------------------------------------------------------------------
// Convenience: escape helper
// ---------------------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}