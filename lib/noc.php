<?php
/**
 * MIKHMON — router health check shared by the NOC dashboard (dashboard/noc_fetch.php)
 * and the cron job (tools/noc-check.php).
 *
 * Both use the same state file (logs/router_states.json) and cooldowns, so an alert is
 * sent once per transition whether the dashboard or cron noticed it first.
 */

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/routeros_api.class.php';
require_once __DIR__ . '/notification.php';

/**
 * Connection settings of one router session from include/config.php ($data).
 */
function noc_router_settings($data, $session) {
    $row = $data[$session];
    $apiMode = isset($row[12]) ? (string)(explode('~', $row[12])[1] ?? 'binary') : 'binary';
    $restPort = isset($row[13]) ? (int)(explode('{', $row[13])[1] ?? 0) : 0;
    if ($restPort <= 0) {
        $restPort = ($apiMode === 'rest') ? 443 : 8728;
    }
    $restSsl = isset($row[14]) ? (int)(explode('}', $row[14])[1] ?? 0) : ($restPort === 443 ? 1 : 0);
    return array(
        'ip'        => (string)(explode('!', $row[1] ?? '')[1] ?? ''),
        'user'      => (string)(explode('@|@', $row[2] ?? '')[1] ?? ''),
        'password'  => (string)(explode('#|#', $row[3] ?? '')[1] ?? ''),
        'api_mode'  => $apiMode === 'rest' ? 'rest' : 'binary',
        'rest_port' => $restPort,
        'rest_ssl'  => $restSsl ? 1 : 0,
    );
}

/**
 * Router sessions configured in include/config.php (everything except the admin entry).
 */
function noc_router_sessions($data) {
    $out = array();
    foreach (array_keys((array)$data) as $key) {
        if ($key !== 'mikhmon' && is_string($key) && $key !== '') {
            $out[] = $key;
        }
    }
    return $out;
}

/**
 * Check one router, update its online/offline state and send alerts
 * (router down/up, high CPU, high memory) according to include/notif_config.php.
 */
function noc_check_router($data, $session, $timeout = 3) {
    global $notif_config, $api_mode, $rest_port, $rest_ssl;

    $cfg = noc_router_settings($data, $session);
    // RouterosAPI::connect() reads the API mode from these globals
    $api_mode = $cfg['api_mode'];
    $rest_port = $cfg['rest_port'];
    $rest_ssl = $cfg['rest_ssl'];

    $result = array(
        'name' => $session,
        'ip' => $cfg['ip'],
        'online' => false,
        'cpu' => 0,
        'memory_percent' => 0,
        'uptime' => '-',
        'active_users' => 0,
        'version' => '-',
    );

    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = $timeout;
    $API->attempts = 1;
    $API->delay = 0;
    // A health check must really check: never use the per-session "offline" cache,
    // otherwise the dashboard could record a false offline state and send a false alert.
    $API->offlineCacheSeconds = 0;

    if ($cfg['ip'] === '' || !$API->connect($cfg['ip'], $cfg['user'], decrypt($cfg['password']))) {
        notify_router_down($session, $cfg['ip']);
        return $result;
    }

    $getresource = $API->comm('/system/resource/print');
    $resource = $getresource[0] ?? array();
    $getidentity = $API->comm('/system/identity/print');
    $active = $API->comm('/ip/hotspot/active/print', array('count-only' => ''));
    $API->disconnect();

    $cpu = isset($resource['cpu-load']) ? (int)$resource['cpu-load'] : 0;
    $free = isset($resource['free-memory']) ? (float)$resource['free-memory'] : 0;
    $total = isset($resource['total-memory']) ? (float)$resource['total-memory'] : 0;
    $mem = $total > 0 ? (int)round((($total - $free) / $total) * 100) : 0;

    $result['name'] = $getidentity[0]['name'] ?? $session;
    $result['online'] = true;
    $result['cpu'] = $cpu;
    $result['memory_percent'] = $mem;
    $result['uptime'] = $resource['uptime'] ?? '-';
    $result['active_users'] = is_numeric($active) ? (int)$active : 0;
    $result['version'] = $resource['version'] ?? '-';

    notify_router_up($session, $cfg['ip']);

    $thresholdCpu = (float)($notif_config['router_thresholds'][$session]['cpu'] ?? $notif_config['cpu_threshold'] ?? 80.0);
    $thresholdMem = (float)($notif_config['router_thresholds'][$session]['mem'] ?? $notif_config['memory_threshold'] ?? 85.0);
    if ($cpu >= $thresholdCpu) {
        notify_high_cpu($session, $cpu, $thresholdCpu);
    }
    if ($mem >= $thresholdMem) {
        notify_high_memory($session, $mem, $thresholdMem);
    }
    return $result;
}
