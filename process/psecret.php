<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Enable / disable / remove a PPP secret (GET from the list; CSRF origin check in index.php).
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    exit;
}
require_once './lib/ppp.php';

$sid = (string)($removesecr !== '' && $removesecr !== null ? $removesecr : ($enablesecr !== '' && $enablesecr !== null ? $enablesecr : $disablesecr));
$secret = ppp_find_secret($API, $sid);
if ($secret !== null) {
    $safeName = preg_replace('/[^A-Za-z0-9._@-]/', '?', $secret['name']);
    if ($removesecr != '') {
        ppp_kick($API, $secret['name']);
        $API->comm('/ppp/secret/remove', array('.id' => $secret['.id']));
        write_audit_log($_SESSION['mikhmon'], 'PPP_SECRET_REMOVE', 'Removed PPP secret ' . $safeName);
    } elseif ($enablesecr != '') {
        $API->comm('/ppp/secret/set', array('.id' => $secret['.id'], 'disabled' => 'no'));
        write_audit_log($_SESSION['mikhmon'], 'PPP_SECRET_ENABLE', 'Enabled PPP secret ' . $safeName);
    } else {
        $API->comm('/ppp/secret/set', array('.id' => $secret['.id'], 'disabled' => 'yes'));
        ppp_kick($API, $secret['name']);
        write_audit_log($_SESSION['mikhmon'], 'PPP_SECRET_DISABLE', 'Disabled PPP secret ' . $safeName);
    }
}
echo "<script>window.location='./?ppp=secrets&session=" . rawurlencode($session) . "'</script>";
