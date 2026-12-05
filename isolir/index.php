<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Public "please pay" page for isolated PPP customers (no login).
// Isolated customers are redirected here by the router (PPP > Isolir > Payment page & redirect).
// The customer is recognised by source IP via /ppp/active (works when Mikhmon sees the
// customer's address, i.e. no NAT between them); otherwise a generic page is shown.
error_reporting(0);

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'none'");

$session = isset($_GET['session']) && is_string($_GET['session']) ? $_GET['session'] : '';
include(__DIR__ . '/../include/config.php');
if ($session === '' || !isset($data[$session]) || $session === 'mikhmon') {
    http_response_code(404);
    exit('Not found');
}
include(__DIR__ . '/../include/lang.php');
$langid = (isset($langid) && $langid === 'id') ? 'id' : ($langid ?? 'en');
include(__DIR__ . '/../include/readcfg.php');
require_once __DIR__ . '/../lib/routeros_api.class.php';
require_once __DIR__ . '/../lib/ppp.php';

$pppcfg = ppp_config_load();
$set = ppp_router_settings($pppcfg, $session);
$today = ppp_today($pppcfg);
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

// Look up the customer by IP; cached 60 s per IP (phones re-check connectivity often)
$customer = null;
if (filter_var($ip, FILTER_VALIDATE_IP)) {
    $cacheFile = sys_get_temp_dir() . '/mikhmon_isolir_' . md5($session . '|' . $ip) . '.json';
    $cached = @json_decode((string)@file_get_contents($cacheFile), true);
    if (is_array($cached) && time() - (int)($cached['t'] ?? 0) < 60) {
        $customer = $cached['c'];
    } else {
        $API = new RouterosAPI();
        $API->debug = false;
        $API->timeout = 2;
        $API->attempts = 1;
        $API->delay = 0;
        $API->offlineCacheSeconds = 0;
        if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
            $act = $API->comm('/ppp/active/print', array('?address' => $ip));
            if (is_array($act) && isset($act[0]['name'])) {
                $sec = $API->comm('/ppp/secret/print', array('?name' => $act[0]['name']));
                $tag = ppp_parse_comment($sec[0]['comment'] ?? '');
                $customer = array(
                    'name' => (string)$act[0]['name'],
                    'due' => $tag['due'],
                    'isolated' => $tag['iso'] !== null,
                );
            }
            $API->disconnect();
        }
        @file_put_contents($cacheFile, json_encode(array('t' => time(), 'c' => $customer)), LOCK_EX);
    }
}

$isp = $set['isp_name'] !== '' ? $set['isp_name'] : $hotspotname;
$waText = sprintf(ppp_t('pay_wa_text'), $customer !== null ? $customer['name'] : '-');
$waLink = $set['wa_number'] !== '' ? 'https://wa.me/' . rawurlencode($set['wa_number']) . '?text=' . rawurlencode($waText) : '';
include(__DIR__ . '/../include/theme.php');
$theme = in_array($theme ?? '', array('dark', 'light', 'blue', 'green', 'pink'), true) ? $theme : 'light';
?>
<!DOCTYPE html>
<html lang="<?= $langid === 'id' ? 'id' : 'en' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(ppp_t('pay_title')) ?> — <?= h($isp) ?></title>
    <link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= h($theme) ?>.min.css">
    <link rel="icon" href="../img/favicon.png">
    <style>
        body { padding: 10px; }
        .pay-box { max-width: 520px; margin: 30px auto; }
        .pay-info { white-space: pre-wrap; font-size: 15px; line-height: 1.5; }
        .wa-btn { display: block; text-align: center; padding: 12px; font-size: 16px; background: #25d366; color: #fff; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>
<div class="pay-box">
    <div class="card">
        <div class="card-header text-center">
            <h3><i class="fa fa-ban"></i> <?= h(ppp_t('pay_title')) ?></h3>
            <div><b><?= h($isp) ?></b></div>
        </div>
        <div class="card-body">
            <p><?= h(ppp_t('pay_intro')) ?></p>
            <?php if ($customer !== null) { ?>
                <table class="table">
                    <tr><td><?= h(ppp_t('pay_customer')) ?></td><td><b><?= h($customer['name']) ?></b></td></tr>
                    <?php if ($customer['due'] !== null) { ?>
                        <tr><td><?= h(ppp_t('due_date')) ?></td><td><b><?= h($customer['due']) ?></b></td></tr>
                    <?php } ?>
                </table>
            <?php } ?>
            <?php if ($set['pay_info'] !== '') { ?>
                <h4><i class="fa fa-money"></i> <?= h(ppp_t('pay_how')) ?></h4>
                <div class="pay-info box bmh-75 box-bordered pd-5"><?= h($set['pay_info']) ?></div>
            <?php } ?>
            <?php if ($waLink !== '') { ?>
                <p class="mr-t-10"><a class="wa-btn" href="<?= h($waLink) ?>"><i class="fa fa-whatsapp"></i> <?= h(ppp_t('pay_confirm')) ?></a></p>
            <?php } ?>
            <p class="text-muted mr-t-10"><small><?= h(ppp_t('pay_after')) ?></small></p>
        </div>
    </div>
</div>
</body>
</html>
