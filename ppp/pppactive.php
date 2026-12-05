<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Active PPP sessions with disconnect.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$active = $API->comm('/ppp/active/print');
$ids = array();
foreach ((array)$API->comm('/ppp/secret/print') as $s) {
    if (isset($s['name'], $s['.id'])) {
        $ids[$s['name']] = $s['.id'];
    }
}
$n = 0;
foreach ((array)$active as $a) {
    if (isset($a['.id'])) {
        $n++;
    }
}
?>
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
    <h3><i class="fa fa-plug"></i> <?= h(ppp_t('active')) ?> &nbsp; <small><?= $n ?></small>
        &nbsp;|&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer" title="Reload"></i>
    </h3>
</div>
<div class="card-body">
    <input id="filterTable" type="text" style="padding:6px; max-width:250px;" class="group-item mr-b-10" placeholder="<?= h($_search) ?>">
    <div class="overflow box-bordered" style="max-height: 70vh">
    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
        <thead><tr>
            <th style="width:40px;"></th>
            <th><?= h(ppp_t('name')) ?></th>
            <th><?= h(ppp_t('service')) ?></th>
            <th><?= h(ppp_t('caller_id')) ?></th>
            <th><?= h(ppp_t('address')) ?></th>
            <th><?= h(ppp_t('uptime')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ((array)$active as $a) {
            if (!isset($a['.id'])) {
                continue;
            } ?>
        <tr>
            <td style="text-align:center;">
                <i class="fa fa-minus-square text-danger pointer" title="<?= h(ppp_t('kick') . ' ' . ($a['name'] ?? '')) ?>"
                   onclick="if(confirm('<?= js_str(ppp_t('kick') . ' ' . ($a['name'] ?? '')) ?>?')){loadpage('./?remove-pactive=<?= rawurlencode($a['.id']) ?>&session=<?= $ses ?>')}"></i>
            </td>
            <td>
                <?php if (isset($ids[$a['name'] ?? ''])) { ?>
                    <a href="./?secret=<?= rawurlencode($ids[$a['name']]) ?>&session=<?= $ses ?>"><i class="fa fa-edit"></i> <?= h($a['name']) ?></a>
                <?php } else { ?>
                    <?= h($a['name'] ?? '') ?>
                <?php } ?>
            </td>
            <td><?= h($a['service'] ?? '') ?></td>
            <td><?= h($a['caller-id'] ?? '') ?></td>
            <td><?= h($a['address'] ?? '') ?></td>
            <td><?= h($a['uptime'] ?? '') ?></td>
        </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div>
</div>
</div>
</div>
