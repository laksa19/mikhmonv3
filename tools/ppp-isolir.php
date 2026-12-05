<?php
/**
 * MIKHMON — automatic PPP isolation (isolir) by due date.
 *
 * For every router with "Automatic isolation" enabled (PPP > Isolir):
 *   - secrets past due date + grace period are isolated
 *     (moved to the isolir profile, or disabled), active session disconnected;
 *   - isolated secrets whose due date was extended are restored;
 *   - admin gets one WhatsApp/Telegram summary per run, and a daily
 *     "due soon" reminder (Settings > Notifications).
 *
 * Run from cron, e.g. daily at 01:00 (as the web server user):
 *   0 1 * * * php /path/to/mikhmon/tools/ppp-isolir.php >/dev/null 2>&1
 *
 * Options:
 *   --session=NAME   only this router
 *   --dry-run        show what would change, change nothing, send nothing
 *   --verbose        print the result per router
 * Exit code: 0 = ok, 1 = a router could not be reached or an action failed, 2 = error.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from CLI.');
}

$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? 'cron';

$opts = getopt('', array('session:', 'dry-run', 'verbose'));
$dryRun = isset($opts['dry-run']);
$verbose = isset($opts['verbose']) || $dryRun;

$configFile = __DIR__ . '/../include/config.php';
if (!file_exists($configFile)) {
    fwrite(STDERR, "include/config.php not found.\n");
    exit(2);
}

$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
$lock = @fopen($logDir . '/ppp-isolir.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another ppp-isolir run is still in progress.\n");
    exit(2);
}

$data = array();
include $configFile;

require_once __DIR__ . '/../lib/noc.php';   // connection settings, notifications
require_once __DIR__ . '/../lib/ppp.php';

$pppcfg = ppp_config_load();
$today = ppp_today($pppcfg);

$sessions = noc_router_sessions($data);
if (isset($opts['session'])) {
    if (!in_array($opts['session'], $sessions, true)) {
        fwrite(STDERR, "Unknown session: {$opts['session']}\n");
        exit(2);
    }
    $sessions = array($opts['session']);
}

$exit = 0;
foreach ($sessions as $session) {
    $settings = ppp_router_settings($pppcfg, $session);
    if (!$settings['isolir_enabled']) {
        if ($verbose && isset($opts['session'])) {
            echo "$session: automatic isolation is disabled (PPP > Isolir)\n";
        }
        continue;
    }

    $cfg = noc_router_settings($data, $session);
    $GLOBALS['api_mode'] = $cfg['api_mode'];
    $GLOBALS['rest_port'] = $cfg['rest_port'];
    $GLOBALS['rest_ssl'] = $cfg['rest_ssl'];
    $API = new RouterosAPI();
    $API->debug = false;
    if ($cfg['ip'] === '' || !$API->connect($cfg['ip'], $cfg['user'], decrypt($cfg['password']))) {
        $exit = 1;
        if ($verbose) {
            echo "$session: router not reachable\n";
        }
        write_notif_log('PPP_ISOLIR', "Router {$session} not reachable, isolation skipped");
        continue;
    }

    $r = ppp_isolir_check($API, $settings, $today, $dryRun);
    $API->disconnect();
    if (!empty($r['errors'])) {
        $exit = 1;
    }

    if ($verbose) {
        echo ($dryRun ? '[dry-run] ' : '') . "$session ($today): isolated " . count($r['isolated'])
            . ', restored ' . count($r['restored']) . ', due soon ' . count($r['due_soon'])
            . ', errors ' . count($r['errors']) . "\n";
        foreach (array('isolated', 'restored', 'due_soon', 'errors') as $k) {
            foreach ($r[$k] as $name) {
                echo "  $k: $name\n";
            }
        }
    }
    if ($dryRun) {
        continue;
    }

    $list = function ($names) {
        $more = count($names) > 20 ? "\n… +" . (count($names) - 20) : '';
        return implode("\n", array_slice($names, 0, 20)) . $more;
    };
    if ($r['isolated'] || $r['restored'] || $r['errors']) {
        $msg = "Router *{$session}* ({$today})";
        if ($r['isolated']) {
            $msg .= "\n\n🔒 Diisolir (" . count($r['isolated']) . "):\n" . $list($r['isolated']);
        }
        if ($r['restored']) {
            $msg .= "\n\n🔓 Dibuka kembali (" . count($r['restored']) . "):\n" . $list($r['restored']);
        }
        if ($r['errors']) {
            $msg .= "\n\n⚠️ Gagal (" . count($r['errors']) . "):\n" . $list($r['errors']);
        }
        notify_all('PPP_ISOLIR', $msg);
    }
    if ($r['due_soon']) {
        notify_all('PPP_DUE_SOON', "⏰ Router *{$session}*: segera jatuh tempo (" . count($r['due_soon']) . "):\n" . $list($r['due_soon']),
            'ppp_due_' . $session . '_' . $today, 86400);
    }
}

flock($lock, LOCK_UN);
fclose($lock);
exit($exit);
