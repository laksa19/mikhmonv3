<?php
/**
 * Minimal RouterOS v7 REST API mock for tests (NOT a full emulator).
 *
 *   MOCK_STATE=/path/state.json php -S 127.0.0.1:18080 test/mock_routeros_rest.php
 *
 * - Basic auth: admin / secret (else 401)
 * - GET    /rest/<menu>[?prop=value]  list (exact-match filters) or singleton object
 * - GET    /rest/<menu>/<id>          one item (404 if missing)
 * - PUT    /rest/<menu>               create item, returns it with ".id"  (400 if "name" is "" )
 * - PATCH  /rest/<menu>/<id>          update item
 * - DELETE /rest/<menu>/<id>          delete item (204)
 * - POST   /rest/<menu>/<command>     console command (recorded; monitor-traffic returns sample data)
 * Every request is appended to <state>.requests.log as "METHOD PATH BODY".
 */

// Test tool only: run under "php -S" (cli-server), never through the web server
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$stateFile = getenv('MOCK_STATE') ?: sys_get_temp_dir() . '/mikhmon_mock_state.json';
$logFile = $stateFile . '.requests.log';

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);
$body = file_get_contents('php://input');
file_put_contents($logFile, $method . ' ' . $uri . ' ' . $body . "\n", FILE_APPEND | LOCK_EX);

header('Content-Type: application/json');

// RouterOS compares durations by value: "00:00:00" == "0s", "01:00:00" == "1h"
function mock_duration($v) {
    if (preg_match('/^(\d+):(\d{2}):(\d{2})$/', $v, $m)) {
        return $m[1] * 3600 + $m[2] * 60 + $m[3];
    }
    if ($v !== '' && preg_match('/^(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $v, $m)) {
        return (int)($m[1] ?? 0) * 604800 + (int)($m[2] ?? 0) * 86400 + (int)($m[3] ?? 0) * 3600 + (int)($m[4] ?? 0) * 60 + (int)($m[5] ?? 0);
    }
    return null;
}

function mock_equal($a, $b) {
    $a = (string)$a;
    $b = (string)$b;
    if ($a === $b) {
        return true;
    }
    $da = mock_duration($a);
    $db = mock_duration($b);
    return $da !== null && $db !== null && $da === $db;
}

function out($code, $data = null) {
    http_response_code($code);
    if ($data !== null) {
        echo json_encode($data);
    }
    exit;
}

if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'admin' || ($_SERVER['PHP_AUTH_PW'] ?? '') !== 'secret') {
    out(401, array('error' => 401, 'message' => 'Unauthorized'));
}
if (strpos($path, '/rest/') !== 0) {
    out(404, array('error' => 404, 'message' => 'Not Found'));
}

$state = file_exists($stateFile) ? json_decode(file_get_contents($stateFile), true) : array();
if (!is_array($state)) {
    $state = array();
}
$save = function () use (&$state, $stateFile) {
    file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT), LOCK_EX);
};

$segments = explode('/', trim(substr($path, 6), '/'));
$segments = array_map('rawurldecode', $segments);
$last = end($segments);
$id = null;
if ($last !== false && $last !== '' && $last[0] === '*') {
    $id = array_pop($segments);
}
$menu = implode('/', $segments);
$input = $body !== '' ? json_decode($body, true) : array();
if (!is_array($input)) {
    $input = array();
}
// RouterOS stores yes/no booleans and prints them as "true"/"false"
foreach (array('disabled') as $boolKey) {
    if (isset($input[$boolKey]) && in_array($input[$boolKey], array('yes', 'no'), true)) {
        $input[$boolKey] = $input[$boolKey] === 'yes' ? 'true' : 'false';
    }
}

switch ($method) {
    case 'GET':
        if (!array_key_exists($menu, $state)) {
            out(200, array());
        }
        $data = $state[$menu];
        $isList = is_array($data) && (empty($data) || array_keys($data) === range(0, count($data) - 1));
        if (!$isList) {
            out(200, $data);
        }
        if ($id !== null) {
            foreach ($data as $row) {
                if (($row['.id'] ?? '') === $id) {
                    out(200, $row);
                }
            }
            out(404, array('error' => 404, 'message' => 'Not Found', 'detail' => 'no such item'));
        }
        // Parse the query string manually: PHP's $_GET turns ".proplist" into "_proplist"
        $filters = array();
        foreach (explode('&', (string)parse_url($uri, PHP_URL_QUERY)) as $pair) {
            if ($pair === '') {
                continue;
            }
            $kv = explode('=', $pair, 2);
            $filters[rawurldecode($kv[0])] = rawurldecode($kv[1] ?? '');
        }
        unset($filters['.proplist']);
        $rows = array();
        foreach ($data as $row) {
            $ok = true;
            foreach ($filters as $k => $v) {
                if (!mock_equal($row[$k] ?? '', $v)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $rows[] = $row;
            }
        }
        out(200, $rows);

    case 'PUT':
        if (array_key_exists('name', $input) && $input['name'] === '') {
            out(400, array('error' => 400, 'message' => 'Bad Request', 'detail' => 'failure: name must not be empty'));
        }
        $state['__seq'] = ($state['__seq'] ?? 100) + 1;
        $row = array('.id' => '*' . strtoupper(dechex($state['__seq']))) + array_map('strval', $input);
        // read-only counters RouterOS adds to new items
        $defaults = array(
            'ip/hotspot/user' => array('uptime' => '0s', 'bytes-in' => '0', 'bytes-out' => '0', 'packets-in' => '0', 'packets-out' => '0', 'disabled' => 'false'),
            'ppp/secret' => array('disabled' => 'false'),
        );
        if (isset($defaults[$menu])) {
            $row += $defaults[$menu];
        }
        $state[$menu][] = $row;
        $save();
        out(201, $row);

    case 'PATCH':
        foreach ($state[$menu] ?? array() as $i => $row) {
            if (($row['.id'] ?? '') === $id) {
                $state[$menu][$i] = array_merge($row, array_map('strval', $input));
                $save();
                out(200, $state[$menu][$i]);
            }
        }
        out(404, array('error' => 404, 'message' => 'Not Found', 'detail' => 'no such item'));

    case 'DELETE':
        foreach ($state[$menu] ?? array() as $i => $row) {
            if (($row['.id'] ?? '') === $id) {
                array_splice($state[$menu], $i, 1);
                $save();
                out(204);
            }
        }
        out(404, array('error' => 404, 'message' => 'Not Found', 'detail' => 'no such item'));

    case 'POST':
        $command = $id === null ? array_pop($segments) : $id;
        $menu = implode('/', $segments);
        $state['__commands'][] = array('menu' => $menu, 'command' => $command, 'args' => $input);
        $isList = isset($state[$menu]) && is_array($state[$menu]) && (empty($state[$menu]) || array_keys($state[$menu]) === range(0, count($state[$menu]) - 1));
        if ($command === 'set' && !$isList) {
            // singleton (e.g. /ip/proxy)
            $state[$menu] = array_merge(isset($state[$menu]) ? $state[$menu] : array(), array_map('strval', $input));
        } elseif ($command === 'move' && $isList) {
            // move numbers=<id[,id]> destination=<id>: place before destination
            $ids = explode(',', (string)($input['numbers'] ?? $input['.id'] ?? ''));
            $moving = array();
            foreach ($state[$menu] as $i => $row) {
                if (in_array($row['.id'] ?? '', $ids, true)) {
                    $moving[] = $row;
                    unset($state[$menu][$i]);
                }
            }
            $rest = array_values($state[$menu]);
            $pos = count($rest);
            foreach ($rest as $i => $row) {
                if (($row['.id'] ?? '') === (string)($input['destination'] ?? '')) {
                    $pos = $i;
                    break;
                }
            }
            array_splice($rest, $pos, 0, $moving);
            $state[$menu] = $rest;
        }
        $save();
        if ($command === 'monitor-traffic') {
            out(200, array(array('name' => $input['interface'] ?? '', 'rx-bits-per-second' => '1000', 'tx-bits-per-second' => '2000')));
        }
        out(200, array());
}
out(405, array('error' => 405, 'message' => 'Method Not Allowed'));
