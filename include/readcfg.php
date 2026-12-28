<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }

/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
if (substr($_SERVER["REQUEST_URI"], -11) == "readcfg.php") {
    header("Location:./");
    exit;
}

// Load config from SQLite (ConfigStore). Falls back to legacy config.php.
$configStore = $configStore ?? new ConfigStore();
$data = []; // legacy compat shape

// Admin credentials.
$admin = $configStore->getAdmin();
$useradm = (string) ($admin['useradm'] ?? 'mikhmon');
$passadm = (string) ($admin['passadm'] ?? '');

// Populate legacy $data['mikhmon'] shape for old code paths.
$data['mikhmon'] = [
    '1' => 'mikhmon<|<' . $useradm,
    'mikhmon>|>' . $passadm,
];

// Session settings.
$iphost = $userhost = $passwdhost = $hotspotname = $dnsname = $currency = $areload = $iface = $infolp = $idleto = $sesname = $livereport = '';
if (!empty($session)) {
    $row = $configStore->getSession((string) $session);
    if ($row) {
        $iphost      = (string) ($row['iphost'] ?? '');
        $userhost    = (string) ($row['userhost'] ?? '');
        $passwdhost  = (string) ($row['passwdhost'] ?? '');
        $hotspotname = (string) ($row['hotspotname'] ?? '');
        $dnsname     = (string) ($row['dnsname'] ?? '');
        $currency    = (string) ($row['currency'] ?? 'Rp');
        $areload     = (string) ($row['areload'] ?? '10');
        $iface       = (string) ($row['iface'] ?? '1');
        $infolp      = (string) ($row['infolp'] ?? '');
        $idleto      = (string) ($row['idleto'] ?? '10');
        $sesname     = (string) ($row['sesname'] ?? $session);
        $livereport  = (string) ($row['livereport'] ?? 'disable');
    } else {
        // Session not found in store; leave variables empty.
    }
    // Populate legacy $data[$session] shape for code that still reads it.
    $data[$session] = [
        1  => $session . '!' . $iphost,
        2  => $session . '@|@' . $userhost,
        3  => $session . '#|#' . $passwdhost,
        4  => $session . '%' . $hotspotname,
        5  => $session . '^' . $dnsname,
        6  => $session . '&' . $currency,
        7  => $session . '*' . $areload,
        8  => $session . '(' . $iface,
        9  => $session . ')' . $infolp,
        10 => $session . '=' . $idleto . '+' . $sesname,
        11 => $session . '@!@' . $livereport,
    ];
}

// Also populate all sessions into $data for pages that list them.
foreach ($configStore->allSessionNames() as $sname) {
    $r = $configStore->getSession($sname);
    if (!$r) continue;
    $data[$sname] = [
        1  => $sname . '!' . ($r['iphost'] ?? ''),
        2  => $sname . '@|@' . ($r['userhost'] ?? ''),
        3  => $sname . '#|#' . ($r['passwdhost'] ?? ''),
        4  => $sname . '%' . ($r['hotspotname'] ?? ''),
        5  => $sname . '^' . ($r['dnsname'] ?? ''),
        6  => $sname . '&' . ($r['currency'] ?? 'Rp'),
        7  => $sname . '*' . ($r['areload'] ?? '10'),
        8  => $sname . '(' . ($r['iface'] ?? '1'),
        9  => $sname . ')' . ($r['infolp'] ?? ''),
        10 => $sname . '=' . ($r['idleto'] ?? '10'),
        11 => $sname . '@!@' . ($r['livereport'] ?? 'disable'),
    ];
}

$cekindo['indo'] = array(
    'RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.',
);
