<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Add a PPP secret (PPPoE customer) with optional due date.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$msg = '';
$okmsg = '';
$profiles = ppp_profile_names($API);
$form = array('name' => '', 'password' => '', 'service' => 'pppoe', 'profile' => $profiles[0],
    'local-address' => '', 'remote-address' => '', 'due' => '', 'comment' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    csrf_verify();
    list($form, $msg) = ppp_secret_input($_POST, false);
    $msg = (string)$msg;
    if ($msg === '') {
        $exists = $API->comm('/ppp/secret/print', array('?name' => $form['name']));
        if (is_array($exists) && isset($exists[0]['.id'])) {
            $msg = ppp_t('name') . ' "' . $form['name'] . '" sudah ada / already exists.';
        }
    }
    if ($msg === '') {
        $add = array(
            'name' => $form['name'],
            'password' => $form['password'],
            'service' => $form['service'],
            'profile' => $form['profile'],
        );
        foreach (array('local-address', 'remote-address') as $k) {
            if ($form[$k] !== '') {
                $add[$k] = $form[$k];
            }
        }
        $comment = ppp_build_comment($form['comment'], $form['due'] !== '' ? $form['due'] : null);
        if ($comment !== '') {
            $add['comment'] = $comment;
        }
        $err = ppp_trap_message($API->comm('/ppp/secret/add', $add));
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_SECRET_ADD', 'Added PPP secret ' . preg_replace('/[^A-Za-z0-9._@-]/', '?', $form['name']));
            echo "<script>window.location='./?ppp=secrets&session=" . $ses . "'</script>";
            exit;
        }
        $msg = 'MikroTik: ' . $err;
    }
}

$formTitle = ppp_t('add_secret');
$isEdit = false;
include './ppp/secretform.php';
echo '</div>';
