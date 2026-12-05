<?php
/**
 * MIKHMON — check every router and send NOC alerts (router down/up, high CPU/memory),
 * without needing the NOC dashboard to be open in a browser.
 *
 * Run from cron, e.g. every minute (as the web server user, so it can write logs/):
 *   * * * * * php /path/to/mikhmon/tools/noc-check.php >/dev/null 2>&1
 *
 * Options:
 *   --session=NAME   check only this router session
 *   --timeout=SEC    connection timeout per router (default 3)
 *   --verbose        print one line per router
 * Exit code: 0 = all checked routers online, 1 = at least one offline, 2 = error.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from CLI.');
}

$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? 'cron';

$opts = getopt('', array('session:', 'timeout:', 'verbose'));
$verbose = isset($opts['verbose']);
$timeout = isset($opts['timeout']) ? max(1, (int)$opts['timeout']) : 3;

$configFile = __DIR__ . '/../include/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "include/config.php not found.\n");
    exit(2);
}

// One run at a time: a slow router must not make cron runs pile up.
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$lock = @fopen($logDir . '/noc-check.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another noc-check is still running.\n");
    exit(2);
}

$data = array();
include $configFile;

require_once __DIR__ . '/../lib/noc.php';

$sessions = noc_router_sessions($data);
if (isset($opts['session'])) {
    if (!in_array($opts['session'], $sessions, true)) {
        fwrite(STDERR, "Unknown session: {$opts['session']}\n");
        exit(2);
    }
    $sessions = array($opts['session']);
}

$offline = 0;
foreach ($sessions as $session) {
    $r = noc_check_router($data, $session, $timeout);
    if (!$r['online']) {
        $offline++;
    }
    if ($verbose) {
        printf("%-20s %-22s %s%s\n", $session, $r['ip'], $r['online'] ? 'ONLINE' : 'OFFLINE',
            $r['online'] ? sprintf('  cpu=%d%% mem=%d%% active=%d', $r['cpu'], $r['memory_percent'], $r['active_users']) : '');
    }
}

flock($lock, LOCK_UN);
fclose($lock);
exit($offline > 0 ? 1 : 0);
