<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Add a PPP profile (bandwidth package).
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$msg = '';
$okmsg = '';
$form = array('name' => '', 'local-address' => '', 'remote-address' => '', 'rate-limit' => '',
    'only-one' => 'yes', 'dns-server' => '', 'address-list' => '', 'comment' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    csrf_verify();
    list($form, $msg) = ppp_profile_input($_POST);
    $msg = (string)$msg;
    if ($msg === '') {
        $add = array('name' => $form['name'], 'only-one' => $form['only-one']);
        foreach (array('local-address', 'remote-address', 'rate-limit', 'dns-server', 'address-list', 'comment') as $k) {
            if ($form[$k] !== '') {
                $add[$k] = $form[$k];
            }
        }
        $err = ppp_trap_message($API->comm('/ppp/profile/add', $add));
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_PROFILE_ADD', 'Added PPP profile ' . preg_replace('/[^A-Za-z0-9._@-]/', '?', $form['name']));
            echo "<script>window.location='./?ppp=profiles&session=" . $ses . "'</script>";
            exit;
        }
        $msg = 'MikroTik: ' . $err;
    }
}

$pools = array();
foreach ((array)$API->comm('/ip/pool/print') as $pl) {
    if (isset($pl['name'])) {
        $pools[] = $pl['name'];
    }
}
$formTitle = ppp_t('add_profile');
include './ppp/profileform.php';
