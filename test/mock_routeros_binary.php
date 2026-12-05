<?php
/**
 * Minimal RouterOS binary API (port 8728 protocol) mock for tests — NOT a full emulator.
 * Uses the same JSON state file format as test/mock_routeros_rest.php.
 *
 *   php test/mock_routeros_binary.php <port> <state.json>
 *
 * - /login =name=admin =password=secret  -> !done   (anything else -> !trap)
 * - /<menu>/print [?prop=value ...] [=count-only=] [=.proplist=...]
 * - /<menu>/add =prop=value ...           -> !done =ret=<new id>
 * - /<menu>/set =.id=<id> =prop=value     (singleton menus: no .id)
 * - /<menu>/remove =.id=<id>
 * - any other command                     -> !done (recorded in __commands)
 * Each connection is served to the end before the next one is accepted.
 * Every sentence except /login is appended to <state>.requests.log as "BIN <words>".
 */

if (php_sapi_name() !== 'cli') {
    exit(1);
}
$port = (int)($argv[1] ?? 8728);
$stateFile = $argv[2] ?? (sys_get_temp_dir() . '/mikhmon_mock_state.json');
$server = stream_socket_server('tcp://127.0.0.1:' . $port, $errno, $errstr);
if (!$server) {
    fwrite(STDERR, "listen failed: $errstr\n");
    exit(1);
}

function bin_len($len) {
    if ($len < 0x80) {
        return chr($len);
    }
    if ($len < 0x4000) {
        $len |= 0x8000;
        return chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
    }
    if ($len < 0x200000) {
        $len |= 0xC00000;
        return chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
    }
    $len |= 0xE0000000;
    return chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
}

function bin_read_exact($c, $n) {
    $buf = '';
    while (strlen($buf) < $n) {
        $chunk = fread($c, $n - strlen($buf));
        if ($chunk === false || $chunk === '') {
            return null;
        }
        $buf .= $chunk;
    }
    return $buf;
}

function bin_read_word($c) {
    $b = bin_read_exact($c, 1);
    if ($b === null) {
        return null;
    }
    $b = ord($b);
    if (($b & 0x80) === 0) {
        $len = $b;
    } elseif (($b & 0xC0) === 0x80) {
        $len = (($b & 0x3F) << 8) + ord(bin_read_exact($c, 1));
    } elseif (($b & 0xE0) === 0xC0) {
        $r = bin_read_exact($c, 2);
        $len = (($b & 0x1F) << 16) + (ord($r[0]) << 8) + ord($r[1]);
    } else {
        $r = bin_read_exact($c, 3);
        $len = (($b & 0x0F) << 24) + (ord($r[0]) << 16) + (ord($r[1]) << 8) + ord($r[2]);
    }
    return $len === 0 ? '' : bin_read_exact($c, $len);
}

function bin_send($c, $words) {
    $out = '';
    foreach ($words as $w) {
        $out .= bin_len(strlen($w)) . $w;
    }
    fwrite($c, $out . chr(0));
}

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

function is_list($v) {
    return is_array($v) && (empty($v) || array_keys($v) === range(0, count($v) - 1));
}

function handle($sentence, &$state, &$loggedIn) {
    $cmd = array_shift($sentence);
    $attrs = array();
    $query = array();
    foreach ($sentence as $w) {
        if ($w === '' || $w[0] === '.') {
            continue; // .tag
        }
        if ($w[0] === '?') {
            $kv = ltrim(substr($w, 1), '=');
            $p = strpos($kv, '=');
            if ($p !== false) {
                $query[substr($kv, 0, $p)] = substr($kv, $p + 1);
            }
        } elseif ($w[0] === '=') {
            $p = strpos($w, '=', 1);
            if ($p === false) {
                $attrs[substr($w, 1)] = '';
            } else {
                $attrs[substr($w, 1, $p - 1)] = substr($w, $p + 1);
            }
        }
    }
    if ($cmd === '/login') {
        if (($attrs['name'] ?? '') === 'admin' && ($attrs['password'] ?? '') === 'secret') {
            $loggedIn = true;
            return array(array('!done'));
        }
        return array(array('!trap', '=message=invalid user name or password (6)'), array('!done'));
    }
    if (!$loggedIn) {
        return array(array('!fatal', '=message=not logged in'));
    }
    $parts = explode('/', trim($cmd, '/'));
    $action = array_pop($parts);
    $menu = implode('/', $parts);
    foreach (array('disabled') as $bk) {
        if (isset($attrs[$bk]) && in_array($attrs[$bk], array('yes', 'no'), true)) {
            $attrs[$bk] = $attrs[$bk] === 'yes' ? 'true' : 'false';
        }
    }
    $data = $state[$menu] ?? array();
    switch ($action) {
        case 'print':
            $rows = is_list($data) ? $data : array($data);
            $out = array();
            foreach ($rows as $row) {
                $ok = true;
                foreach ($query as $k => $v) {
                    if (!mock_equal($row[$k] ?? '', $v)) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok && $row) {
                    $out[] = $row;
                }
            }
            if (array_key_exists('count-only', $attrs)) {
                return array(array('!done', '=ret=' . count($out)));
            }
            $resp = array();
            foreach ($out as $row) {
                $s = array('!re');
                foreach ($row as $k => $v) {
                    $s[] = '=' . $k . '=' . $v;
                }
                $resp[] = $s;
            }
            $resp[] = array('!done');
            return $resp;
        case 'add':
            if (array_key_exists('name', $attrs) && $attrs['name'] === '') {
                return array(array('!trap', '=message=failure: name must not be empty'), array('!done'));
            }
            $state['__seq'] = ($state['__seq'] ?? 100) + 1;
            $id = '*' . strtoupper(dechex($state['__seq']));
            $row = array('.id' => $id) + $attrs;
            if ($menu === 'ip/hotspot/user') {
                $row += array('uptime' => '0s', 'bytes-in' => '0', 'bytes-out' => '0', 'disabled' => 'false');
            } elseif ($menu === 'ppp/secret') {
                $row += array('disabled' => 'false');
            }
            $state[$menu][] = $row;
            return array(array('!done', '=ret=' . $id));
        case 'set':
            if (!isset($attrs['.id']) && !isset($attrs['numbers'])) {
                $state[$menu] = array_merge(is_list($data) ? array() : $data, $attrs);
                return array(array('!done'));
            }
            $id = $attrs['.id'] ?? $attrs['numbers'];
            unset($attrs['.id'], $attrs['numbers']);
            foreach ($data as $i => $row) {
                if (($row['.id'] ?? '') === $id) {
                    $state[$menu][$i] = array_merge($row, $attrs);
                    return array(array('!done'));
                }
            }
            return array(array('!trap', '=message=no such item'), array('!done'));
        case 'remove':
            $id = $attrs['.id'] ?? $attrs['numbers'] ?? '';
            foreach ($data as $i => $row) {
                if (($row['.id'] ?? '') === $id) {
                    array_splice($state[$menu], $i, 1);
                    return array(array('!done'));
                }
            }
            return array(array('!trap', '=message=no such item'), array('!done'));
        default:
            $state['__commands'][] = array('menu' => $menu, 'command' => $action, 'args' => $attrs);
            return array(array('!done'));
    }
}

while (true) {
    $conn = @stream_socket_accept($server, -1);
    if (!$conn) {
        continue;
    }
    stream_set_timeout($conn, 10);
    $loggedIn = false;
    while (true) {
        $sentence = array();
        while (($w = bin_read_word($conn)) !== null && $w !== '') {
            $sentence[] = $w;
        }
        if ($w === null || !$sentence) {
            break;
        }
        if ($sentence[0] !== '/login') {
            file_put_contents($stateFile . '.requests.log', 'BIN ' . implode(' ', $sentence) . "\n", FILE_APPEND | LOCK_EX);
        }
        $state = file_exists($stateFile) ? (json_decode(file_get_contents($stateFile), true) ?: array()) : array();
        $before = json_encode($state);
        $responses = handle($sentence, $state, $loggedIn);
        if (json_encode($state) !== $before) {
            file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT), LOCK_EX);
        }
        foreach ($responses as $r) {
            bin_send($conn, $r);
        }
    }
    fclose($conn);
}
