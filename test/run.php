<?php
/**
 * MIKHMON automated tests (no dependencies).
 *
 *   php test/run.php
 *
 * - lib/security.php helpers (config escaping, validation, admin password, CSRF helpers)
 * - RouterOS REST client (lib/routeros_rest_api.class.php) against test/mock_routeros_rest.php
 * Exit code 0 = all tests passed.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only.');
}

$_SERVER['REQUEST_URI'] = '';
require_once __DIR__ . '/../lib/security.php';

$pass = 0;
$fail = 0;
function check($name, $cond, $detail = '') {
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "  ok   $name\n";
    } else {
        $fail++;
        echo "  FAIL $name" . ($detail !== '' ? "  — $detail" : '') . "\n";
    }
}

// ---------------------------------------------------------------- security.php
echo "security.php\n";

foreach (array("biasa", "O'Neil", 'back\\slash', "a'.system('id').'b", "\\'", "multi\nline") as $v) {
    $code = '<?php return \'' . cfg_escape($v) . '\';';
    $tmp = tempnam(sys_get_temp_dir(), 'mk');
    file_put_contents($tmp, $code);
    $back = include $tmp;
    unlink($tmp);
    check('cfg_escape round-trip ' . json_encode($v), $back === str_replace(array("\r", "\n"), '', $v), var_export($back, true));
}

check('session name valid: kafe-1', is_valid_session_name('kafe-1'));
check('session name valid: new-1234', is_valid_session_name('new-1234'));
check('session name invalid: quote', !is_valid_session_name("a'b"));
check('session name invalid: space', !is_valid_session_name('a b'));
check('session name invalid: mikhmon', !is_valid_session_name('mikhmon'));
check('session name invalid: array', !is_valid_session_name(array('x')));
check('admin username invalid: quote', !is_valid_admin_username("x'y"));

$hash = admin_password_hash('RahasiaKuat#1');
check('admin hash prefix', strncmp($hash, 'hash:', 5) === 0);
$r = admin_verify_password('RahasiaKuat#1', $hash);
check('admin hash verify ok', $r['ok'] && !$r['rehash']);
$r = admin_verify_password('salah', $hash);
check('admin hash verify wrong', !$r['ok']);
check('admin empty stored -> not set', !admin_password_is_set(''));
$r = admin_verify_password('', '');
check('admin empty password never ok', !$r['ok']);
// legacy XOR value of "1234" (upstream default)
$xor = '';
foreach (str_split('1234') as $i => $c) {
    $xor .= chr(ord($c) + ord(substr('128', ($i % 3) - 1, 1)));
}
$r = admin_verify_password('1234', base64_encode($xor));
check('legacy XOR verify + rehash', $r['ok'] && $r['rehash']);
$r = admin_verify_password('1234', 'openssl:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
check('undecryptable value refused', !$r['ok']);

$raw = 'a\'"</script>&\\';
$enc = js_str($raw);
check('js_str escapes quotes/tags', strpbrk($enc, "'\"<>&") === false && json_decode('"' . $enc . '"') === $raw, $enc);
check('h escapes', h("<a href='x'>&") === '&lt;a href=&#039;x&#039;&gt;&amp;');

$_SERVER['HTTP_HOST'] = 'mikhmon.local';
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
check('fetch-metadata cross-site blocked', !request_is_same_origin());
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
check('fetch-metadata same-origin allowed', request_is_same_origin());
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'none';
check('fetch-metadata none (link from another app) blocked', !request_is_same_origin());
$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-site';
check('fetch-metadata same-site blocked', !request_is_same_origin());
unset($_SERVER['HTTP_SEC_FETCH_SITE']);
$_SERVER['HTTP_REFERER'] = 'http://evil.example/x';
check('referer other host blocked', !request_is_same_origin());
$_SERVER['HTTP_REFERER'] = 'http://mikhmon.local/index.php';
check('referer same host allowed', request_is_same_origin());
unset($_SERVER['HTTP_REFERER']);
check('no headers blocked', !request_is_same_origin());
$_GET = array('remove-hotspot-user' => '*1', 'session' => 'x');
check('action param detected', request_has_action_params());
$_GET = array('hotspot' => 'users', 'session' => 'x');
check('navigation is not an action', !request_has_action_params());
$_GET = array();

// A page that loads the API class *before* security.php must still decrypt
// sodium/openssl router passwords (previously a legacy XOR decrypt() won).
$enc = encrypt('RouterPass#9');
$php = escapeshellarg(PHP_BINARY);
$code = '$_SERVER["REQUEST_URI"]=""; require ' . var_export(__DIR__ . '/../lib/routeros_api.class.php', true) . '; echo decrypt(' . var_export($enc, true) . ');';
$outp = shell_exec($php . ' -r ' . escapeshellarg($code) . ' 2>/dev/null');
check('decrypt() correct when API class is loaded first', $outp === 'RouterPass#9', var_export($outp, true));

// ---------------------------------------------------------------- REST client
echo "\nREST client vs mock RouterOS\n";
if (!extension_loaded('curl')) {
    echo "  skip (curl extension missing)\n";
} else {
    $state = tempnam(sys_get_temp_dir(), 'mkstate');
    file_put_contents($state, json_encode(array(
        'system/resource' => array('uptime' => '1d', 'cpu-load' => '5', 'version' => '7.15'),
        'ip/hotspot/user' => array(
            array('.id' => '*1', 'name' => 'alice', 'profile' => 'default', 'disabled' => 'false', 'comment' => 'vc-1'),
            array('.id' => '*2', 'name' => 'bob', 'profile' => '1jam', 'disabled' => 'false', 'comment' => 'vc-1'),
        ),
    )));
    @unlink($state . '.requests.log');
    $port = 18000 + mt_rand(0, 999);
    $cmd = 'exec ' . escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' ' . escapeshellarg(__DIR__ . '/mock_routeros_rest.php');
    $proc = proc_open($cmd, array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pipes, null, array('MOCK_STATE' => $state) + getenv());
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
        usleep(100000);
    }

    $GLOBALS['api_mode'] = 'rest';
    $GLOBALS['rest_port'] = $port;
    $GLOBALS['rest_ssl'] = 0;
    require_once __DIR__ . '/../lib/routeros_api.class.php';

    $bad = new RouterosAPI();
    check('connect with wrong password fails', !$bad->connect('127.0.0.1', 'admin', 'wrong'));

    $API = new RouterosAPI();
    check('connect ok', $API->connect('127.0.0.1:8728', 'admin', 'secret'), 'host:port style IP must work');

    $all = $API->comm('/ip/hotspot/user/print');
    check('print list', is_array($all) && count($all) === 2);
    $one = $API->comm('/ip/hotspot/user/print', array('?name' => 'bob'));
    check('print ?name filter', count($one) === 1 && $one[0]['.id'] === '*2');
    $byId = $API->comm('/ip/hotspot/user/print', array('?.id' => '*1'));
    check('print ?.id filter', count($byId) === 1 && $byId[0]['name'] === 'alice');
    check('print count-only', $API->comm('/ip/hotspot/user/print', array('count-only' => '')) === '2');
    $res = $API->comm('/system/resource/print');
    check('print singleton wrapped', isset($res[0]['version']) && $res[0]['version'] === '7.15');

    $newId = $API->comm('/ip/hotspot/user/add', array('name' => 'carol', 'profile' => 'default', 'password' => 'x'));
    check('add returns new .id (PUT)', is_string($newId) && $newId !== '' && $newId[0] === '*', var_export($newId, true));
    $trap = $API->comm('/queue/simple/add', array('name' => '', 'target' => '10.0.0.1'));
    check('add error -> !trap', isset($trap['!trap'][0]['message']), json_encode($trap));

    $API->comm('/ip/hotspot/user/set', array('.id' => '*1', 'disabled' => 'yes'));
    $a = $API->comm('/ip/hotspot/user/print', array('?.id' => '*1'));
    check('set via PATCH /<id>', ($a[0]['disabled'] ?? '') === 'true');

    $API->comm('/ip/hotspot/user/remove', array('.id' => '*2'));
    check('remove via DELETE /<id>', count($API->comm('/ip/hotspot/user/print', array('?name' => 'bob'))) === 0);
    check('remove with empty id is a no-op', $API->comm('/system/script/remove', array('.id' => '')) === array());

    $API->comm('/ip/hotspot/user/reset-counters', array('.id' => '*1'));
    $API->comm('/system/reboot');
    $t = $API->comm('/interface/monitor-traffic', array('interface' => 'ether1', 'once' => ''));
    check('command monitor-traffic', ($t[0]['rx-bits-per-second'] ?? '') === '1000');

    // binary-style write()/read() used by the report pages
    $API->comm('/system/script/add', array('name' => 'dec/04/2026-|-10:00:00-|-alice', 'source' => 'dec/04/2026', 'owner' => 'dec2026', 'comment' => 'mikhmon'));
    $API->write('/system/script/print', false);
    $API->write('?=source=dec/04/2026');
    $rows = $API->read();
    check('write()/read() ?=prop query', count($rows) === 1 && ($rows[0]['owner'] ?? '') === 'dec2026', json_encode($rows));
    $API->write('/system/script/print', false);
    $API->write('?owner=dec2026', false);
    $API->write('=.proplist=.id');
    $ids = $API->read();
    check('write()/read() ?prop + =.proplist', count($ids) === 1);
    $API->write('/system/script/remove', false);
    $API->write('=.id=' . $ids[0]['.id']);
    $API->read();
    check('write()/read() remove', count($API->comm('/system/script/print')) === 0);

    $log = file_get_contents($state . '.requests.log');
    check('reset-counters sent as POST with .id', strpos($log, 'POST /rest/ip/hotspot/user/reset-counters {".id":"*1"}') !== false);
    check('reboot sent as POST /rest/system/reboot', strpos($log, 'POST /rest/system/reboot') !== false);
    check('add sent as PUT', strpos($log, 'PUT /rest/ip/hotspot/user {') !== false);
    check('no request to /set or /remove without id', strpos($log, '/set ') === false && strpos($log, '/remove ') === false);

    proc_terminate($proc);
    proc_close($proc);
    @unlink($state);
    @unlink($state . '.requests.log');
}

// ---------------------------------------------------------------- RouterOS date formats (v6 + v7)
echo "\nRouterOS expiry date helpers (lib/mikdate.php)\n";
require_once __DIR__ . '/../lib/mikdate.php';
check('v6 format recognised (nov/28/2026)', mik_is_exp_format('nov/28/2026 10:00:00'));
check('v7 ISO format recognised (2026-11-28)', mik_is_exp_format('2026-11-28 10:00:00'));
check('voucher tag not treated as a date', !mik_is_exp_format('vc-123-11.28.26-') && !mik_is_exp_format('up-abc') && !mik_is_exp_format(''));
$v6 = mik_parse_exp('nov/28/2026 10:30:00');
$v7 = mik_parse_exp('2026-11-28 10:30:00');
check('v6 and v7 parse to same ISO date', $v6 && $v7 && $v6['iso'] === '2026-11-28' && $v7['iso'] === '2026-11-28', json_encode(array($v6['iso'] ?? null, $v7['iso'] ?? null)));
check('v6 and v7 parse to same timestamp', $v6['ts'] === $v7['ts']);
check('date without time parses (ts at 00:00)', mik_parse_exp('2026-11-28')['ts'] === gmmktime(0,0,0,11,28,2026));
check('ordering: earlier < later across formats', mik_parse_exp('nov/28/2026 09:00:00')['ts'] < mik_parse_exp('2026-11-28 10:00:00')['ts']);
check('invalid month name rejected', mik_parse_exp('xxx/28/2026') === null);
check('invalid calendar date rejected (feb/30)', mik_parse_exp('2026-02-30') === null && mik_parse_exp('feb/30/2026') === null);
check('all month names map (jan..dec)', mik_parse_exp('jan/15/2026')['m'] === 1 && mik_parse_exp('dec/15/2026')['m'] === 12);

// ---------------------------------------------------------------- connect timing
echo "\nConnect timing when a router is down\n";
$code = '$_SERVER["REQUEST_URI"]=""; require ' . var_export(__DIR__ . '/../lib/routeros_api.class.php', true) . ';'
    . '$t=microtime(true); $A=new RouterosAPI(); $A->port=1; $A->connect("127.0.0.1","a","b"); $one=microtime(true)-$t;'
    . '@session_id("t".getmypid()); @session_start(); $_SESSION=array();'
    . '$A=new RouterosAPI(); $A->connect("127.0.0.1:1","a","b");'
    . '$t=microtime(true); $A=new RouterosAPI(); $r=$A->connect("127.0.0.1:1","a","b"); $two=microtime(true)-$t;'
    . 'echo json_encode(array("one"=>$one,"cached"=>$two,"r"=>$r,"flag"=>isset($_SESSION["ros_offline"])));';
$j = json_decode((string)shell_exec(escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -r ' . escapeshellarg($code) . ' 2>/dev/null'), true);
check('refused connection gives up in < 3 s (was 15 s)', isset($j['one']) && $j['one'] < 3, json_encode($j));
check('CLI does not use the offline cache (cron always checks)', isset($j['flag']) && $j['flag'] === false);
check('NOC check disables the offline cache (no false alerts from the dashboard)', strpos((string)file_get_contents(__DIR__ . '/../lib/noc.php'), '$API->offlineCacheSeconds = 0;') !== false);

// ---------------------------------------------------------------- binary API
echo "\nBinary API client vs mock RouterOS (port 8728 protocol)\n";
$bstate = tempnam(sys_get_temp_dir(), 'mkbin');
file_put_contents($bstate, json_encode(array(
    'system/resource' => array('version' => '6.49.10', 'cpu-load' => '3'),
    'ip/hotspot/user' => array(
        array('.id' => '*1', 'name' => 'alice', 'password' => 'p=w=x', 'profile' => 'default', 'comment' => 'vc-1 [mk:due=2026-12-31]', 'uptime' => '0s', 'disabled' => 'false'),
        array('.id' => '*2', 'name' => 'bob', 'password' => 'b', 'profile' => '1jam', 'comment' => 'vc-1', 'uptime' => '1h', 'disabled' => 'false'),
    ),
)));
$bport = 22000 + mt_rand(0, 999);
$bproc = proc_open('exec ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/mock_routeros_binary.php') . ' ' . $bport . ' ' . escapeshellarg($bstate),
    array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pp);
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $bport); $i++) {
    usleep(100000);
}
$saveMode = array($GLOBALS['api_mode'] ?? null, $GLOBALS['rest_port'] ?? null, $GLOBALS['rest_ssl'] ?? null);
$GLOBALS['api_mode'] = 'binary';
$BB = new RouterosAPI();
check('binary: wrong password fails', !$BB->connect('127.0.0.1:' . $bport, 'admin', 'nope'));
$BB = new RouterosAPI();
check('binary: connect with ip:port', $BB->connect('127.0.0.1:' . $bport, 'admin', 'secret'));
$r = $BB->comm('/ip/hotspot/user/print', array('?name' => 'alice'));
check('binary: values containing "=" are not cut', ($r[0]['password'] ?? '') === 'p=w=x' && ($r[0]['comment'] ?? '') === 'vc-1 [mk:due=2026-12-31]', json_encode($r));
check('binary: count-only', $BB->comm('/ip/hotspot/user/print', array('count-only' => '')) === '2');
check('binary: duration query (?uptime=00:00:00)', count($BB->comm('/ip/hotspot/user/print', array('?comment' => 'vc-1', '?uptime' => '00:00:00'))) === 0
    && count($BB->comm('/ip/hotspot/user/print', array('?uptime' => '0s'))) === 1);
$nid = $BB->comm('/ip/hotspot/user/add', array('name' => 'carol', 'comment' => 'x=y'));
check('binary: add returns new id', is_string($nid) && $nid[0] === '*', var_export($nid, true));
check('binary: add error -> !trap', isset($BB->comm('/queue/simple/add', array('name' => ''))['!trap'][0]['message']));
$BB->comm('/ip/hotspot/user/set', array('.id' => '*1', 'disabled' => 'yes'));
check('binary: set', ($BB->comm('/ip/hotspot/user/print', array('?.id' => '*1'))[0]['disabled'] ?? '') === 'true');
$BB->write('/ip/hotspot/user/print', false);
$BB->write('?profile=1jam');
check('binary: write()/read()', count($BB->read()) === 1);
$BB->comm('/ip/hotspot/user/remove', array('.id' => '*2'));
check('binary: remove', count($BB->comm('/ip/hotspot/user/print')) === 2);
// PPP isolation through the binary API keeps the comment tag intact
require_once __DIR__ . '/../lib/ppp.php';
$BB->comm('/ppp/secret/add', array('name' => 'dina', 'profile' => 'paket5M', 'comment' => ppp_build_comment('Dina Blok A', '2026-11-01')));
$bset = array('isolir_mode' => 'profile', 'isolir_profile' => 'isolir', 'grace_days' => 0, 'reminder_days' => 0) + ppp_default_router_settings();
$br = ppp_isolir_check($BB, $bset, '2026-12-10', false);
$dina = $BB->comm('/ppp/secret/print', array('?name' => 'dina'))[0];
$dt = ppp_parse_comment($dina['comment']);
check('binary: PPP isolate keeps due date + text', $br['isolated'] === array('dina') && $dina['profile'] === 'isolir' && $dt['due'] === '2026-11-01' && $dt['text'] === 'Dina Blok A' && $dt['orig'] === 'paket5M', $dina['comment']);
list($nd) = ppp_extend($BB, $dina, 1, '2026-12-10');
$dina = $BB->comm('/ppp/secret/print', array('?name' => 'dina'))[0];
check('binary: PPP extend restores profile', $dina['profile'] === 'paket5M' && ppp_parse_comment($dina['comment'])['due'] === '2027-01-10');
$BB->disconnect();
list($GLOBALS['api_mode'], $GLOBALS['rest_port'], $GLOBALS['rest_ssl']) = $saveMode;
proc_terminate($bproc);
proc_close($bproc);
@unlink($bstate);

// ---------------------------------------------------------------- PPP module
echo "\nPPP module (lib/ppp.php)\n";
require_once __DIR__ . '/../lib/ppp.php';
check('add_months clamps end of month', ppp_add_months('2026-01-31', 1) === '2026-02-28' && ppp_add_months('2024-01-31', 1) === '2024-02-29');
check('add_months crosses year', ppp_add_months('2026-12-15', 1) === '2027-01-15' && ppp_add_months('2026-11-30', 3) === '2027-02-28');
$c = ppp_build_comment('Pak Budi [RT 3]', '2026-12-31', 'profile', 'paket 10M;x=y');
$t = ppp_parse_comment($c);
check('comment tag round-trip', $t['text'] === 'Pak Budi [RT 3]' && $t['due'] === '2026-12-31' && $t['iso'] === 'profile' && $t['orig'] === 'paket 10M;x=y', $c);
check('comment without tag', ppp_parse_comment('biasa')['due'] === null && ppp_parse_comment('biasa')['text'] === 'biasa');
check('user text cannot forge a tag', ppp_parse_comment(ppp_build_comment('x [mk:due=2000-01-01]', null))['due'] === null);
check('invalid date in tag ignored', ppp_parse_comment('a [mk:due=2026-02-30]')['due'] === null);
$set = array('grace_days' => 2, 'reminder_days' => 3, 'isolir_mode' => 'profile', 'isolir_profile' => 'isolir');
$st = function ($due, $extra = array()) use ($set) {
    return ppp_secret_status(array('comment' => ppp_build_comment('', $due)) + $extra, '2026-12-10', $set);
};
check('status ok / soon / grace / overdue', $st('2026-12-20') === 'ok' && $st('2026-12-13') === 'soon' && $st('2026-12-08') === 'grace' && $st('2026-12-07') === 'overdue', $st('2026-12-08'));
check('status none / disabled', $st(null) === 'none' && $st('2026-12-01', array('disabled' => 'true')) === 'disabled');

if (extension_loaded('curl')) {
    $pstate = tempnam(sys_get_temp_dir(), 'mkppp');
    $today = '2026-12-10';
    $mk = function ($due, $iso = null, $orig = null) { return ppp_build_comment('cust', $due, $iso, $orig); };
    file_put_contents($pstate, json_encode(array(
        'system/resource' => array('version' => '7.15'),
        'ppp/profile' => array(
            array('.id' => '*P0', 'name' => 'default', 'default' => 'true'),
            array('.id' => '*P1', 'name' => 'paket10M', 'rate-limit' => '5M/10M', 'default' => 'false'),
        ),
        'ppp/secret' => array(
            array('.id' => '*S1', 'name' => 'late', 'profile' => 'paket10M', 'disabled' => 'false', 'comment' => $mk('2026-11-30')),
            array('.id' => '*S2', 'name' => 'grace', 'profile' => 'paket10M', 'disabled' => 'false', 'comment' => $mk('2026-12-09')),
            array('.id' => '*S3', 'name' => 'soon', 'profile' => 'paket10M', 'disabled' => 'false', 'comment' => $mk('2026-12-12')),
            array('.id' => '*S4', 'name' => 'paid', 'profile' => 'isolir', 'disabled' => 'false', 'comment' => $mk('2027-01-09', 'profile', 'paket10M')),
            array('.id' => '*S5', 'name' => 'nodue', 'profile' => 'paket10M', 'disabled' => 'false', 'comment' => 'tanpa tanggal'),
            array('.id' => '*S6', 'name' => 'admin-off', 'profile' => 'paket10M', 'disabled' => 'true', 'comment' => $mk('2026-10-01')),
        ),
        'ppp/active' => array(
            array('.id' => '*A1', 'name' => 'late', 'address' => '10.0.0.2'),
            array('.id' => '*A4', 'name' => 'paid', 'address' => '10.0.0.4'),
            array('.id' => '*A5', 'name' => 'nodue', 'address' => '10.0.0.5'),
        ),
    )));
    $pport = 20000 + mt_rand(0, 999);
    $pproc = proc_open('exec ' . escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $pport . ' ' . escapeshellarg(__DIR__ . '/mock_routeros_rest.php'),
        array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pp, null, array('MOCK_STATE' => $pstate) + getenv());
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $pport); $i++) {
        usleep(100000);
    }
    $GLOBALS['api_mode'] = 'rest';
    $GLOBALS['rest_port'] = $pport;
    $GLOBALS['rest_ssl'] = 0;
    $P = new RouterosAPI();
    check('ppp: connect to mock', $P->connect('127.0.0.1', 'admin', 'secret'));
    $byName = function ($name) use ($P) { $r = $P->comm('/ppp/secret/print', array('?name' => $name)); return $r[0] ?? null; };
    $activeNames = function () use ($P) { return array_map(function ($a) { return $a['name']; }, (array)$P->comm('/ppp/active/print')); };
    $settings = array('isolir_enabled' => true, 'isolir_mode' => 'profile', 'isolir_profile' => 'isolir', 'grace_days' => 2, 'reminder_days' => 3, 'default_months' => 1);

    $before = file_get_contents($pstate);
    $dry = ppp_isolir_check($P, $settings, $today, true);
    check('dry run lists late/paid/soon', $dry['isolated'] === array('late') && $dry['restored'] === array('paid') && count($dry['due_soon']) === 1, json_encode($dry));
    check('dry run changes nothing', file_get_contents($pstate) === $before);

    $run = ppp_isolir_check($P, $settings, $today, false);
    $late = $byName('late');
    $lt = ppp_parse_comment($late['comment']);
    check('overdue -> moved to isolir profile', $late['profile'] === 'isolir' && $lt['iso'] === 'profile' && $lt['orig'] === 'paket10M' && $lt['text'] === 'cust', json_encode($late));
    check('grace period respected', $byName('grace')['profile'] === 'paket10M');
    $paid = $byName('paid');
    check('extended elsewhere -> restored', $paid['profile'] === 'paket10M' && ppp_parse_comment($paid['comment'])['iso'] === null && ppp_parse_comment($paid['comment'])['due'] === '2027-01-09');
    check('admin-disabled secret untouched', $byName('admin-off')['disabled'] === 'true' && ppp_parse_comment($byName('admin-off')['comment'])['iso'] === null);
    check('sessions of changed users disconnected, others kept', $activeNames() === array('nodue'), json_encode($activeNames()));

    list($newDue, $err) = ppp_extend($P, $byName('late'), 1, $today);
    $late = $byName('late');
    check('extend from today when overdue + restore', $err === null && $newDue === '2027-01-10' && $late['profile'] === 'paket10M' && ppp_parse_comment($late['comment'])['due'] === '2027-01-10');
    list($newDue) = ppp_extend($P, $byName('soon'), 2, $today);
    check('extend from current due when not yet due', $newDue === '2027-02-12');

    $dset = array('isolir_mode' => 'disable') + $settings;
    check('disable mode: isolate', ppp_isolate($P, $byName('grace'), $dset) === null && $byName('grace')['disabled'] === 'true' && ppp_parse_comment($byName('grace')['comment'])['iso'] === 'disable');
    check('disable mode: unisolate', ppp_unisolate($P, $byName('grace')) === null && $byName('grace')['disabled'] === 'false' && $byName('grace')['profile'] === 'paket10M');

    check('create isolir profile', ppp_create_isolir_profile($P, 'isolir') === null && count($P->comm('/ppp/profile/print', array('?name' => 'isolir'))) === 1);
    check('create isolir profile is idempotent', ppp_create_isolir_profile($P, 'isolir') === null && count($P->comm('/ppp/profile/print', array('?name' => 'isolir'))) === 1);

    $nd = $byName('nodue');
    check('unset empty property', ppp_set_with_unset($P, '/ppp/secret', $nd['.id'], array('remote-address' => '10.9.9.9'), $nd) === null && $byName('nodue')['remote-address'] === '10.9.9.9');
    $log = (string)@file_get_contents($pstate . '.requests.log');
    ppp_set_with_unset($P, '/ppp/secret', $nd['.id'], array('remote-address' => ''), $byName('nodue'));
    $log = (string)@file_get_contents($pstate . '.requests.log');
    check('clearing a field sends unset', strpos($log, 'POST /rest/ppp/secret/unset {".id":"*S5","value-name":"remote-address"}') !== false);

    // --- payment page redirect rules
    $rset = array('isolir_mode' => 'profile', 'server_ip' => '192.168.88.10', 'page_url' => 'http://192.168.88.10/isolir/?session=rt1', 'proxy_port' => 8082) + ppp_default_router_settings();
    check('redirect needs server IP and URL', ppp_redirect_problem(ppp_default_router_settings()) !== null && ppp_redirect_problem($rset) === null);
    check('redirect needs profile mode', ppp_redirect_problem(array('isolir_mode' => 'disable') + $rset) !== null);
    $scr = ppp_redirect_script($rset, 7);
    check('script: v7 proxy redirect, escaped ?, NAT excludes server', strpos($scr, 'action=redirect action-data="http://192.168.88.10/isolir/\?session=rt1"') !== false
        && strpos($scr, 'dst-address=!192.168.88.10 action=redirect to-ports=8082') !== false);
    check('script: v6 uses deny + redirect-to', strpos(ppp_redirect_script($rset, 6), 'action=deny redirect-to=') !== false);
    // existing admin rules that must stay below ours and untouched
    $P->comm('/ip/firewall/filter/add', array('chain' => 'forward', 'action' => 'fasttrack-connection', 'comment' => 'admin-1'));
    $P->comm('/ip/firewall/filter/add', array('chain' => 'input', 'action' => 'drop', 'comment' => 'admin-2'));
    $P->comm('/ip/firewall/nat/add', array('chain' => 'srcnat', 'action' => 'masquerade', 'comment' => 'admin-nat'));
    $owned = null;
    check('apply redirect: no errors', ppp_redirect_apply($P, $rset, $owned) === array());
    check('apply reports that Mikhmon switched the proxy on', $owned === true);
    $filters = $P->comm('/ip/firewall/filter/print');
    $order = array_map(function ($r) { return ($r['comment'] ?? '') . ':' . ($r['chain'] ?? '') . ':' . ($r['action'] ?? ''); }, $filters);
    check('filter rules placed above admin rules, in order', count($filters) === 9
        && $order[0] === 'mikhmon-isolir:input:accept' && $order[1] === 'mikhmon-isolir:input:drop'
        && $order[6] === 'mikhmon-isolir:forward:reject' && $order[7] === 'admin-1:forward:fasttrack-connection' && $order[8] === 'admin-2:input:drop', implode(' | ', $order));
    $nat = $P->comm('/ip/firewall/nat/print');
    check('NAT redirect above masquerade', ($nat[0]['comment'] ?? '') === 'mikhmon-isolir' && ($nat[0]['to-ports'] ?? '') === '8082' && ($nat[1]['comment'] ?? '') === 'admin-nat');
    $px = $P->comm('/ip/proxy/print');
    $acc = $P->comm('/ip/proxy/access/print');
    check('web proxy enabled + redirect access rule', ($px[0]['enabled'] ?? '') === 'yes' && ($px[0]['port'] ?? '') === '8082' && ($acc[0]['action'] ?? '') === 'redirect' && ($acc[0]['action-data'] ?? '') === $rset['page_url']);
    ppp_redirect_apply($P, $rset);
    $st2 = ppp_redirect_status($P);
    check('re-apply is idempotent (no duplicates)', $st2['/ip/firewall/filter'] === 7 && $st2['/ip/firewall/nat'] === 1 && $st2['/ip/proxy/access'] === 1, json_encode($st2));
    // proxy already running on another port: reuse it
    $P->comm('/ip/proxy/set', array('enabled' => 'true', 'port' => '3128'));
    ppp_redirect_apply($P, $rset);
    $nat = $P->comm('/ip/firewall/nat/print', array('?comment' => 'mikhmon-isolir'));
    check('existing proxy port reused', ($nat[0]['to-ports'] ?? '') === '3128');
    check('remove deletes only Mikhmon rules', ppp_redirect_remove($P) === 9 && count($P->comm('/ip/firewall/filter/print')) === 2 && count($P->comm('/ip/firewall/nat/print')) === 1);
    // the proxy is now enabled (port 3128) without Mikhmon rules = used by the admin: refuse
    $errs = ppp_redirect_apply($P, $rset);
    check('proxy already used by admin -> refuse, nothing installed', count($errs) === 1 && strpos($errs[0], '3128') !== false
        && count($P->comm('/ip/firewall/filter/print')) === 2 && count($P->comm('/ip/proxy/access/print')) === 0, json_encode($errs));
    check('URL host must be the server IP', ppp_redirect_problem(array('page_url' => 'http://10.9.9.9/isolir/?session=rt1') + $rset) !== null
        && ppp_redirect_problem(array('page_url' => 'http://mikhmon.lan/isolir/?session=rt1') + $rset) === null);
    // dynamic rule first (RouterOS v7 fasttrack dummy rule): our rules go after it, before static admin rules
    $P->comm('/ip/proxy/set', array('enabled' => 'false'));
    $raw = json_decode(file_get_contents($pstate), true);
    array_unshift($raw['ip/firewall/filter'], array('.id' => '*FFFFFFFE', 'chain' => 'forward', 'action' => 'passthrough', 'dynamic' => 'true', 'comment' => 'special dummy rule'));
    file_put_contents($pstate, json_encode($raw));
    check('apply with a dynamic first rule: no errors', ppp_redirect_apply($P, $rset) === array());
    $order = array_map(function ($r) { return $r['comment'] ?? ''; }, $P->comm('/ip/firewall/filter/print'));
    check('dynamic rule stays first, ours next, admin rules last', $order[0] === 'special dummy rule' && $order[1] === 'mikhmon-isolir' && $order[7] === 'mikhmon-isolir'
        && $order[8] === 'admin-1' && $order[9] === 'admin-2', implode(' | ', $order));
    // install -> remove -> install again (the proxy Mikhmon switched on must not count as "in use")
    $ownedSet = array('proxy_owned' => true) + $rset;
    ppp_redirect_remove($P);                                  // rules gone, proxy still on
    check('re-install after remove when the proxy is ours', ppp_redirect_apply($P, $ownedSet) === array());
    ppp_redirect_remove($P, true);
    $px = $P->comm('/ip/proxy/print');
    check('remove with proxy owned switches the proxy off', in_array($px[0]['enabled'] ?? '', array('no', 'false'), true));
    $o2 = null;
    check('install again from a clean router', ppp_redirect_apply($P, $rset, $o2) === array() && $o2 === true);
    ppp_redirect_remove($P, true);

    proc_terminate($pproc);
    proc_close($pproc);
    @unlink($pstate);
    @unlink($pstate . '.requests.log');
}

// ---------------------------------------------------------------- NOC cron
echo "\nNOC cron (tools/noc-check.php)\n";
if (!extension_loaded('curl')) {
    echo "  skip (curl extension missing)\n";
} else {
    $root = realpath(__DIR__ . '/..');
    $app = sys_get_temp_dir() . '/mikhmon_noc_' . getmypid();
    foreach (array('lib', 'tools', 'include', 'logs', 'test') as $d) {
        @mkdir("$app/$d", 0777, true);
    }
    foreach (glob("$root/lib/*.php") as $f) {
        copy($f, "$app/lib/" . basename($f));
    }
    copy("$root/tools/noc-check.php", "$app/tools/noc-check.php");
    copy("$root/test/mock_routeros_rest.php", "$app/test/mock_routeros_rest.php");
    $key = base64_encode(random_bytes(32));
    file_put_contents("$app/include/.key.php", "<?php \$encryption_key = '$key';\n");
    $encPass = trim(shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('$_SERVER["REQUEST_URI"]=""; require "' . $app . '/lib/security.php"; echo encrypt("secret");')));
    $mport = 19000 + mt_rand(0, 999);
    file_put_contents("$app/include/config.php", "<?php\n"
        . "\$data['mikhmon'] = array ('1'=>'mikhmon<|<admin','mikhmon>|>');\n"
        . "\$data['r-up'] = array ('1'=>'r-up!127.0.0.1','r-up@|@admin','r-up#|#$encPass','r-up%x','r-up^x','r-up&Rp','r-up*10','r-up(1','r-up)','r-up=10','r-up@!@enable','r-up~rest','r-up{" . $mport . "','r-up}0');\n"
        . "\$data['r-down'] = array ('1'=>'r-down!127.0.0.1:1','r-down@|@admin','r-down#|#$encPass','r-down%x','r-down^x','r-down&Rp','r-down*10','r-down(1','r-down)','r-down=10','r-down@!@enable');\n");
    file_put_contents("$app/include/notif_config.php", "<?php \$notif_config = array('telegram_enabled'=>false,'wa_enabled'=>false,'cpu_threshold'=>50.0,'memory_threshold'=>99.0,'router_thresholds'=>array());\n");
    $mstate = "$app/mock.json";
    file_put_contents($mstate, json_encode(array(
        'system/resource' => array('cpu-load' => '90', 'free-memory' => '100', 'total-memory' => '1000', 'uptime' => '1d', 'version' => '7.15'),
        'system/identity' => array('name' => 'R1'),
        'ip/hotspot/active' => array(array('.id' => '*1', 'user' => 'a')),
    )));
    $startMock = function () use ($app, $mport, $mstate) {
        $p = proc_open('exec ' . escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $mport . ' ' . escapeshellarg("$app/test/mock_routeros_rest.php"),
            array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pp, null, array('MOCK_STATE' => $mstate) + getenv());
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $mport); $i++) {
            usleep(100000);
        }
        return $p;
    };
    $runNoc = function ($args = '') use ($app) {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$app/tools/noc-check.php") . ' --timeout=1 ' . $args . ' 2>&1', $o, $code);
        return array($code, implode("\n", $o));
    };
    $notifLog = function () use ($app) {
        return (string)@file_get_contents("$app/logs/notif.log");
    };

    $mock = $startMock();
    list($code, $out) = $runNoc('--verbose');
    $states = json_decode((string)@file_get_contents("$app/logs/router_states.json"), true);
    check('run 1: exit 1 (one router offline)', $code === 1, "code=$code $out");
    check('run 1: states saved (r-up online, r-down offline)', ($states['r-up'] ?? '') === 'online' && ($states['r-down'] ?? '') === 'offline', json_encode($states));
    check('run 1: verbose output', strpos($out, 'r-up') !== false && strpos($out, 'ONLINE  cpu=90% mem=90% active=1') !== false, $out);
    check('run 1: HIGH_CPU alert logged', strpos($notifLog(), '[HIGH_CPU]') !== false && strpos($notifLog(), 'r-up') !== false);
    check('run 1: no down/up alert on first run', strpos($notifLog(), 'ROUTER_') === false);
    list($code) = $runNoc();
    check('run 2: HIGH_CPU not repeated within cooldown', substr_count($notifLog(), '[HIGH_CPU]') === 1);

    proc_terminate($mock);
    proc_close($mock);
    usleep(300000);
    list($code) = $runNoc();
    check('router goes down -> ROUTER_OFFLINE alert', strpos($notifLog(), '[ROUTER_OFFLINE]') !== false && strpos($notifLog(), 'r-up') !== false);
    $mock = $startMock();
    list($code) = $runNoc('--session=r-up');
    check('router comes back -> ROUTER_ONLINE alert', strpos($notifLog(), '[ROUTER_ONLINE]') !== false);
    check('--session checks one router (exit 0)', $code === 0, "code=$code");
    list($code, $out) = $runNoc('--session=nope');
    check('--session unknown -> exit 2', $code === 2);

    $lock = fopen("$app/logs/noc-check.lock", 'c');
    flock($lock, LOCK_EX);
    list($code, $out) = $runNoc();
    check('second run while one is running -> exit 2 (lock)', $code === 2, $out);
    flock($lock, LOCK_UN);
    fclose($lock);

    // 20 parallel writers (dashboard + cron at the same time) must not lose updates
    @unlink("$app/logs/router_states.json");
    $procs = array();
    for ($i = 0; $i < 20; $i++) {
        $code = '$_SERVER["REQUEST_URI"]=""; require "' . $app . '/lib/notification.php"; check_and_update_router_state("par' . $i . '", true);';
        $procs[] = proc_open('exec ' . escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code), array(), $pp);
    }
    foreach ($procs as $pr) {
        proc_close($pr);
    }
    $states = json_decode((string)@file_get_contents("$app/logs/router_states.json"), true);
    check('20 parallel state updates, none lost (file lock)', is_array($states) && count($states) === 20, 'count=' . (is_array($states) ? count($states) : 0));

    proc_terminate($mock);
    proc_close($mock);
    exec('rm -rf ' . escapeshellarg($app));
}

// ---------------------------------------------------------------- PPP isolation cron
echo "\nPPP isolation cron (tools/ppp-isolir.php)\n";
if (extension_loaded('curl')) {
    $root = realpath(__DIR__ . '/..');
    $app = sys_get_temp_dir() . '/mikhmon_ppp_' . getmypid();
    foreach (array('lib', 'tools', 'include', 'logs', 'test') as $d) {
        @mkdir("$app/$d", 0777, true);
    }
    foreach (glob("$root/lib/*.php") as $f) {
        copy($f, "$app/lib/" . basename($f));
    }
    copy("$root/tools/ppp-isolir.php", "$app/tools/ppp-isolir.php");
    copy("$root/test/mock_routeros_rest.php", "$app/test/mock_routeros_rest.php");
    file_put_contents("$app/include/.key.php", "<?php \$encryption_key = '" . base64_encode(random_bytes(32)) . "';\n");
    $encPass = trim(shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('$_SERVER["REQUEST_URI"]=""; require "' . $app . '/lib/security.php"; echo encrypt("secret");')));
    $mport = 21000 + mt_rand(0, 999);
    file_put_contents("$app/include/config.php", "<?php\n"
        . "\$data['mikhmon'] = array ('1'=>'mikhmon<|<admin','mikhmon>|>');\n"
        . "\$data['rt1'] = array ('1'=>'rt1!127.0.0.1','rt1@|@admin','rt1#|#$encPass','rt1%x','rt1^x','rt1&Rp','rt1*10','rt1(1','rt1)','rt1=10','rt1@!@enable','rt1~rest','rt1{" . $mport . "','rt1}0');\n"
        . "\$data['rt2'] = array ('1'=>'rt2!127.0.0.1','rt2@|@admin','rt2#|#$encPass','rt2%x','rt2^x','rt2&Rp','rt2*10','rt2(1','rt2)','rt2=10','rt2@!@enable','rt2~rest','rt2{" . $mport . "','rt2}0');\n");
    file_put_contents("$app/include/notif_config.php", "<?php \$notif_config = array('telegram_enabled'=>false,'wa_enabled'=>false);\n");
    file_put_contents("$app/include/ppp_config.php", "<?php \$ppp_config = " . var_export(array('timezone' => 'Asia/Jakarta', 'routers' => array(
        'rt1' => array('isolir_enabled' => true, 'isolir_mode' => 'profile', 'isolir_profile' => 'isolir', 'grace_days' => 0, 'reminder_days' => 3, 'default_months' => 1),
    )), true) . ";\n");
    $todayJkt = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    $past = ppp_add_months($todayJkt, -1);
    $mstate = "$app/mock.json";
    file_put_contents($mstate, json_encode(array(
        'system/resource' => array('version' => '7.15'),
        'ppp/secret' => array(
            array('.id' => '*S1', 'name' => 'telat', 'profile' => 'paket5M', 'disabled' => 'false', 'comment' => ppp_build_comment('', $past)),
            array('.id' => '*S2', 'name' => 'besok', 'profile' => 'paket5M', 'disabled' => 'false', 'comment' => ppp_build_comment('', date('Y-m-d', strtotime($todayJkt . ' +1 day')))),
        ),
    )));
    $mp = proc_open('exec ' . escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $mport . ' ' . escapeshellarg("$app/test/mock_routeros_rest.php"),
        array(array('pipe', 'r'), array('file', '/dev/null', 'w'), array('file', '/dev/null', 'w')), $pp, null, array('MOCK_STATE' => $mstate) + getenv());
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $mport); $i++) {
        usleep(100000);
    }
    $runIso = function ($args = '') use ($app) {
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$app/tools/ppp-isolir.php") . ' ' . $args . ' 2>&1', $o, $code);
        return array($code, implode("\n", $o));
    };
    $profileOf = function ($name) use ($mstate) {
        foreach (json_decode(file_get_contents($mstate), true)['ppp/secret'] as $s) {
            if ($s['name'] === $name) {
                return $s['profile'];
            }
        }
        return null;
    };
    list($code, $out) = $runIso('--dry-run');
    check('cron dry-run reports, changes nothing', $code === 0 && strpos($out, 'isolated: telat') !== false && strpos($out, 'due_soon: besok') !== false && $profileOf('telat') === 'paket5M', $out);
    check('cron dry-run sends no notification', !file_exists("$app/logs/notif.log") || strpos(file_get_contents("$app/logs/notif.log"), 'PPP_') === false);
    list($code, $out) = $runIso();
    $nlog = (string)@file_get_contents("$app/logs/notif.log");
    check('cron isolates overdue customer', $code === 0 && $profileOf('telat') === 'isolir', "code=$code $out");
    check('cron notifies summary + due-soon reminder', strpos($nlog, '[PPP_ISOLIR]') !== false && strpos($nlog, 'telat') !== false && strpos($nlog, '[PPP_DUE_SOON]') !== false, $nlog);
    list($code) = $runIso();
    check('due-soon reminder at most once a day', substr_count((string)file_get_contents("$app/logs/notif.log"), '[PPP_DUE_SOON]') === 1);
    list($code, $out) = $runIso('--session=rt2 --verbose');
    check('router without automatic isolation is skipped', $code === 0 && strpos($out, 'disabled') !== false, $out);
    proc_terminate($mp);
    proc_close($mp);
    usleep(200000);
    list($code, $out) = $runIso('--verbose');
    check('unreachable router -> exit 1', $code === 1 && strpos($out, 'not reachable') !== false, "code=$code $out");
    exec('rm -rf ' . escapeshellarg($app));
}

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
