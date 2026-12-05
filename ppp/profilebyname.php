<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Edit a PPP profile.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$msg = '';
$okmsg = isset($_GET['ok']) ? ppp_t('saved') : '';
$pid = (string)($_GET['id'] ?? '');
$found = $API->comm('/ppp/profile/print', array('?.id' => $pid));
$prof = (is_array($found) && isset($found[0]['.id'])) ? $found[0] : null;
if ($prof === null) {
    echo '<div class="card"><div class="card-body"><div class="bg-danger pd-5 radius-3">' . h(ppp_t('not_found')) . '</div>'
        . '<a class="btn bg-warning mr-t-10" href="./?ppp=profiles&session=' . $ses . '">' . h(ppp_t('close')) . '</a></div></div>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    csrf_verify();
    list($in, $err) = ppp_profile_input($_POST);
    if ($err === null) {
        $err = ppp_set_with_unset($API, '/ppp/profile', $prof['.id'], $in, $prof);
    }
    if ($err === null) {
        // Secrets that were isolated from this profile must restore to the new name
        if ($in['name'] !== $prof['name']) {
            foreach ((array)$API->comm('/ppp/secret/print') as $s) {
                $tag = ppp_parse_comment($s['comment'] ?? '');
                if ($tag['orig'] === $prof['name']) {
                    $API->comm('/ppp/secret/set', array('.id' => $s['.id'], 'comment' => ppp_build_comment($tag['text'], $tag['due'], $tag['iso'], $in['name'])));
                }
            }
        }
        write_audit_log($_SESSION['mikhmon'], 'PPP_PROFILE_EDIT', 'Edited PPP profile ' . preg_replace('/[^A-Za-z0-9._@-]/', '?', $in['name']));
        echo "<script>window.location='./?ppp=edit-profile&id=" . rawurlencode($prof['.id']) . "&session=" . $ses . "&ok=1'</script>";
        exit;
    }
    $msg = (strpos($err, ':') === false ? 'MikroTik: ' : '') . $err;
    $form = $in;
} else {
    $form = array();
    foreach (array('name', 'local-address', 'remote-address', 'rate-limit', 'dns-server', 'address-list', 'comment') as $k) {
        $form[$k] = (string)($prof[$k] ?? '');
    }
    $form['only-one'] = in_array($prof['only-one'] ?? '', array('yes', 'no'), true) ? $prof['only-one'] : 'default';
}

$pools = array();
foreach ((array)$API->comm('/ip/pool/print') as $pl) {
    if (isset($pl['name'])) {
        $pools[] = $pl['name'];
    }
}
$formTitle = ppp_t('edit_profile') . ': ' . $prof['name'];
include './ppp/profileform.php';
