<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Edit a PPP secret: settings, due date, extend / isolate / lift isolation, disconnect.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$pppcfg = ppp_config_load();
$pppset = ppp_router_settings($pppcfg, $session);
$today = ppp_today($pppcfg);
$msg = '';
$okmsg = '';
$secretId = (string)$secretbyname;
$secret = ppp_find_secret($API, $secretId);
$selfUrl = './?secret=' . rawurlencode($secretId) . '&session=' . $ses;

if ($secret !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $tag = ppp_parse_comment($secret['comment'] ?? '');
    $safeName = preg_replace('/[^A-Za-z0-9._@-]/', '?', $secret['name']);

    if (isset($_POST['save'])) {
        list($in, $err) = ppp_secret_input($_POST, true);
        if ($err === null && $in['name'] !== $secret['name']) {
            $dup = $API->comm('/ppp/secret/print', array('?name' => $in['name']));
            if (is_array($dup) && isset($dup[0]['.id'])) {
                $err = ppp_t('name') . ' "' . $in['name'] . '" sudah ada / already exists.';
            }
        }
        if ($err === null) {
            $isolatedByProfile = ($tag['iso'] === 'profile');
            $orig = $isolatedByProfile ? $in['profile'] : $tag['orig'];
            $values = array(
                'name' => $in['name'],
                'service' => $in['service'],
                'local-address' => $in['local-address'],
                'remote-address' => $in['remote-address'],
                'comment' => ppp_build_comment($in['comment'], $in['due'] !== '' ? $in['due'] : null, $tag['iso'], $orig),
            );
            if (!$isolatedByProfile) {
                $values['profile'] = $in['profile'];
            }
            if ($in['password'] !== '') {
                $values['password'] = $in['password'];
            }
            $err = ppp_set_with_unset($API, '/ppp/secret', $secret['.id'], $values, $secret);
        }
        if ($err === null) {
            $changedConn = (!$isolatedByProfile && $in['profile'] !== ($secret['profile'] ?? ''))
                || $in['local-address'] !== ($secret['local-address'] ?? '')
                || $in['remote-address'] !== ($secret['remote-address'] ?? '');
            // Due date moved to today or later while isolated: lift the isolation now
            $fresh = ppp_find_secret($API, $secret['.id']);
            if ($fresh !== null && $tag['iso'] !== null && $in['due'] !== '' && $in['due'] >= $today) {
                $err = ppp_unisolate($API, $fresh);
            } elseif ($changedConn) {
                ppp_kick($API, $in['name']);
            }
        }
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_SECRET_EDIT', 'Edited PPP secret ' . $safeName);
            echo "<script>window.location='" . $selfUrl . "&ok=1'</script>";
            exit;
        }
        $msg = (strpos($err, ':') === false && strpos($err, '?') === false ? 'MikroTik: ' : '') . $err;
    } elseif (isset($_POST['ppp_action'])) {
        $action = (string)$_POST['ppp_action'];
        $err = null;
        if ($action === 'extend') {
            list($newDue, $err) = ppp_extend($API, $secret, (int)($_POST['months'] ?? 1), $today);
        } elseif ($action === 'isolate') {
            $err = ppp_isolate($API, $secret, $pppset);
        } elseif ($action === 'unisolate') {
            $err = ppp_unisolate($API, $secret);
        } elseif ($action === 'kick') {
            ppp_kick($API, $secret['name']);
        }
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_' . strtoupper($action), 'PPP secret ' . $safeName);
            echo "<script>window.location='" . $selfUrl . "&ok=1'</script>";
            exit;
        }
        $msg = 'MikroTik: ' . $err;
    }
}

if ($secret === null) {
    echo '<div class="card"><div class="card-body"><div class="bg-danger pd-5 radius-3">' . h(ppp_t('not_found')) . '</div>'
        . '<a class="btn bg-warning mr-t-10" href="./?ppp=secrets&session=' . $ses . '">' . h(ppp_t('close')) . '</a></div></div>';
    return;
}
if (isset($_GET['ok'])) {
    $okmsg = ppp_t('saved');
}

$tag = ppp_parse_comment($secret['comment'] ?? '');
$status = ppp_secret_status($secret, $today, $pppset);
$profiles = ppp_profile_names($API);
$profileShown = ($tag['iso'] === 'profile' && $tag['orig'] !== null) ? $tag['orig'] : ($secret['profile'] ?? 'default');
if (!in_array($profileShown, $profiles, true)) {
    $profiles[] = $profileShown;
}
$form = array(
    'name' => $secret['name'],
    'password' => $secret['password'] ?? '',
    'service' => $secret['service'] ?? 'any',
    'profile' => $profileShown,
    'local-address' => $secret['local-address'] ?? '',
    'remote-address' => $secret['remote-address'] ?? '',
    'due' => $tag['due'] ?? '',
    'comment' => $tag['text'],
    'isolated' => $tag['iso'] === 'profile',
    'current_profile' => $secret['profile'] ?? '',
);
$active = $API->comm('/ppp/active/print', array('?name' => $secret['name']));
$formTitle = ppp_t('edit_secret') . ': ' . $secret['name'];
$isEdit = true;
include './ppp/secretform.php';
?>
<div class="col-4 col-box-12">
<div class="card box-bordered">
<div class="card-header"><h3><i class="fa fa-calendar"></i> <?= h(ppp_t('due_date')) ?></h3></div>
<div class="card-body">
    <table class="table">
        <tr><td><?= h(ppp_t('due_date')) ?></td><td><b><?= h($tag['due'] ?? '-') ?></b></td></tr>
        <tr><td><?= h(ppp_t('status')) ?></td><td><?= ppp_status_badge($status) ?></td></tr>
    </table>
    <form method="post" onsubmit="loader()">
        <?= csrf_field() ?>
        <div class="input-group mr-b-10">
            <div class="input-group-4"><input class="group-item group-item-l" type="number" name="months" min="1" max="24" value="<?= (int)$pppset['default_months'] ?>"></div>
            <div class="input-group-8"><button class="group-item group-item-r bg-primary pointer" name="ppp_action" value="extend"><i class="fa fa-calendar-plus-o"></i> <?= h(ppp_t('extend')) ?> (<?= h(ppp_t('months')) ?>)</button></div>
        </div>
        <?php if ($tag['iso'] !== null) { ?>
            <button class="btn bg-green" name="ppp_action" value="unisolate"><i class="fa fa-unlock"></i> <?= h(ppp_t('unisolate')) ?></button>
        <?php } else { ?>
            <button class="btn bg-red" name="ppp_action" value="isolate" onclick="return confirm('<?= js_str(ppp_t('isolate_now') . ': ' . $secret['name']) ?>?')"><i class="fa fa-ban"></i> <?= h(ppp_t('isolate_now')) ?></button>
        <?php } ?>
    </form>
</div>
</div>
<div class="card box-bordered">
<div class="card-header"><h3><i class="fa fa-plug"></i> <?= h(ppp_t('active')) ?></h3></div>
<div class="card-body">
    <?php if (is_array($active) && isset($active[0]['.id'])) { $a = $active[0]; ?>
        <table class="table">
            <tr><td><?= h(ppp_t('address')) ?></td><td><?= h($a['address'] ?? '') ?></td></tr>
            <tr><td><?= h(ppp_t('caller_id')) ?></td><td><?= h($a['caller-id'] ?? '') ?></td></tr>
            <tr><td><?= h(ppp_t('uptime')) ?></td><td><?= h($a['uptime'] ?? '') ?></td></tr>
        </table>
        <form method="post" onsubmit="loader()">
            <?= csrf_field() ?>
            <button class="btn bg-warning" name="ppp_action" value="kick"><i class="fa fa-chain-broken"></i> <?= h(ppp_t('kick')) ?></button>
        </form>
    <?php } else { ?>
        <span class="text-muted">-</span>
    <?php } ?>
    <small class="text-muted"><?= h(ppp_t('disconnect_hint')) ?></small>
</div>
</div>
</div>
</div>
