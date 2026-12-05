<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// PPP secrets list: due date / isolation status, extend, isolate, enable/disable/remove.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$pppcfg = ppp_config_load();
$pppset = ppp_router_settings($pppcfg, $session);
$today = ppp_today($pppcfg);
$ses = rawurlencode($session);
$msg = '';

// Row actions (POST + CSRF): extend, isolate, lift isolation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ppp_action'])) {
    csrf_verify();
    $secret = ppp_find_secret($API, (string)($_POST['id'] ?? ''));
    if ($secret === null) {
        $msg = ppp_t('not_found');
    } else {
        $action = (string)$_POST['ppp_action'];
        $err = null;
        if ($action === 'extend') {
            list($newDue, $err) = ppp_extend($API, $secret, (int)($_POST['months'] ?? $pppset['default_months']), $today);
            $detail = 'due ' . $newDue;
        } elseif ($action === 'isolate') {
            $err = ppp_isolate($API, $secret, $pppset);
            $detail = 'isolated';
        } elseif ($action === 'unisolate') {
            $err = ppp_unisolate($API, $secret);
            $detail = 'isolation lifted';
        }
        if ($err === null) {
            write_audit_log($_SESSION['mikhmon'], 'PPP_' . strtoupper($action), 'PPP secret ' . preg_replace('/[^A-Za-z0-9._@-]/', '?', $secret['name']) . ': ' . $detail);
            echo "<script>window.location='./?ppp=secrets&session=" . $ses . (isset($_GET['status']) ? '&status=' . rawurlencode((string)$_GET['status']) : '') . "'</script>";
            exit;
        }
        $msg = 'MikroTik: ' . $err;
    }
}

$secrets = $API->comm('/ppp/secret/print');
$filter = isset($_GET['status']) ? (string)$_GET['status'] : '';
$rows = array();
$counts = array('all' => 0, 'soon' => 0, 'overdue' => 0, 'grace' => 0, 'isolated' => 0);
foreach ((array)$secrets as $s) {
    if (!isset($s['.id'])) {
        continue;
    }
    $st = ppp_secret_status($s, $today, $pppset);
    $counts['all']++;
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
    if ($filter === '' || $filter === $st) {
        $s['_status'] = $st;
        $s['_tag'] = ppp_parse_comment($s['comment'] ?? '');
        $rows[] = $s;
    }
}
?>
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
    <h3><i class="fa fa-users"></i> <?= h(ppp_t('secrets')) ?> &nbsp;
        <small><?= count($rows) ?> / <?= $counts['all'] ?></small> &nbsp;|&nbsp;
        <a href="./?ppp=addsecret&session=<?= $ses ?>"><i class="fa fa-user-plus"></i> <?= h(ppp_t('add_secret')) ?></a>
        <small id="loader" style="display: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?></i></small>
    </h3>
</div>
<div class="card-body">
    <?php if ($msg !== '') { ?>
        <div class="bg-danger pd-5 radius-3 mr-b-10"><i class="fa fa-warning"></i> <?= h($msg) ?></div>
    <?php } ?>
    <div class="mr-b-10">
        <?php foreach (array('' => 'all', 'soon' => 'st_soon', 'grace' => 'st_grace', 'overdue' => 'st_overdue', 'isolated' => 'st_isolated') as $k => $label) {
            $n = $k === '' ? $counts['all'] : $counts[$k]; ?>
            <a class="btn <?= $filter === $k ? 'bg-primary' : 'bg-grey' ?>" href="./?ppp=secrets&session=<?= $ses ?><?= $k !== '' ? '&status=' . $k : '' ?>"><?= h(ppp_t($label)) ?> (<?= $n ?>)</a>
        <?php } ?>
        <input id="filterTable" type="text" style="padding:6px; max-width:250px;" class="group-item mr-t-10" placeholder="<?= h($_search) ?>">
    </div>
    <div class="overflow box-bordered" style="max-height: 70vh">
    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
        <thead>
        <tr>
            <th style="min-width:60px;"></th>
            <th><?= h(ppp_t('name')) ?></th>
            <th><?= h(ppp_t('service')) ?></th>
            <th><?= h(ppp_t('profile')) ?></th>
            <th><?= h(ppp_t('remote_address')) ?></th>
            <th><?= h(ppp_t('due_date')) ?></th>
            <th><?= h(ppp_t('status')) ?></th>
            <th></th>
            <th><?= h(ppp_t('last_logout')) ?></th>
            <th><?= h(ppp_t('comment')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $s) {
            $id = $s['.id'];
            $idq = rawurlencode($id);
            $disabled = ppp_is_disabled($s);
            $tag = $s['_tag'];
            ?>
        <tr>
            <td style="text-align:center;">
                <i class="fa fa-minus-square text-danger pointer" title="<?= h(ppp_t('delete') . ' ' . $s['name']) ?>"
                   onclick="if(confirm('<?= js_str(ppp_t('delete') . ' ' . $s['name']) ?>?')){loadpage('./?remove-pppsecret=<?= $idq ?>&session=<?= $ses ?>')}"></i>&nbsp;
                <?php if ($disabled) { ?>
                    <span class="pointer text-warning" title="Enable <?= h($s['name']) ?>" onclick="loadpage('./?enable-pppsecret=<?= $idq ?>&session=<?= $ses ?>')"><i class="fa fa-lock"></i></span>
                <?php } else { ?>
                    <span class="pointer" title="Disable <?= h($s['name']) ?>" onclick="loadpage('./?disable-pppsecret=<?= $idq ?>&session=<?= $ses ?>')"><i class="fa fa-unlock"></i></span>
                <?php } ?>
            </td>
            <td><a href="./?secret=<?= $idq ?>&session=<?= $ses ?>" title="<?= h(ppp_t('edit_secret')) ?>"><i class="fa fa-edit"></i> <?= h($s['name']) ?></a></td>
            <td><?= h($s['service'] ?? '') ?></td>
            <td><?= h($s['profile'] ?? '') ?></td>
            <td><?= h($s['remote-address'] ?? '') ?></td>
            <td><?= h($tag['due'] ?? '-') ?></td>
            <td><?= ppp_status_badge($s['_status']) ?></td>
            <td>
                <?php if ($tag['due'] !== null || $tag['iso'] !== null) { ?>
                <form method="post" style="display:inline" onsubmit="loader()">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= h($id) ?>">
                    <input type="hidden" name="months" value="<?= (int)$pppset['default_months'] ?>">
                    <button class="btn bg-primary" name="ppp_action" value="extend" title="<?= h(ppp_t('extend') . ' ' . $pppset['default_months'] . ' ' . ppp_t('months')) ?>"><i class="fa fa-calendar-plus-o"></i> +<?= (int)$pppset['default_months'] ?></button>
                    <?php if ($tag['iso'] !== null) { ?>
                        <button class="btn bg-green" name="ppp_action" value="unisolate"><i class="fa fa-unlock"></i> <?= h(ppp_t('unisolate')) ?></button>
                    <?php } else { ?>
                        <button class="btn bg-red" name="ppp_action" value="isolate" onclick="return confirm('<?= js_str(ppp_t('isolate_now') . ': ' . $s['name']) ?>?')"><i class="fa fa-ban"></i> <?= h(ppp_t('isolate_now')) ?></button>
                    <?php } ?>
                </form>
                <?php } ?>
            </td>
            <td><?= h($s['last-logged-out'] ?? '') ?></td>
            <td><?= h($tag['text']) ?></td>
        </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div>
</div>
</div>
</div>
