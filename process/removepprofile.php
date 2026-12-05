<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Remove a PPP profile (refused while secrets still use it).
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$prof = $API->comm('/ppp/profile/print', array('?.id' => (string)$removepprofile));
if (is_array($prof) && isset($prof[0]['.id'])) {
    $pname = $prof[0]['name'];
    $used = 0;
    foreach ((array)$API->comm('/ppp/secret/print') as $s) {
        $tag = ppp_parse_comment($s['comment'] ?? '');
        if (($s['profile'] ?? '') === $pname || $tag['orig'] === $pname) {
            $used++;
        }
    }
    if ($used > 0) {
        echo "<script>alert('" . js_str(sprintf(ppp_t('in_use'), $used)) . "');window.location='./?ppp=profiles&session=" . $ses . "'</script>";
        exit;
    }
    $API->comm('/ppp/profile/remove', array('.id' => $prof[0]['.id']));
    write_audit_log($_SESSION['mikhmon'], 'PPP_PROFILE_REMOVE', 'Removed PPP profile ' . preg_replace('/[^A-Za-z0-9._@-]/', '?', $pname));
}
echo "<script>window.location='./?ppp=profiles&session=" . $ses . "'</script>";
