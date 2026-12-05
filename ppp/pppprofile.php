<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// PPP profiles list with number of users per profile.
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
    header("Location:./admin.php?id=login");
    exit;
}
require_once './lib/ppp.php';

$ses = rawurlencode($session);
$profiles = $API->comm('/ppp/profile/print');
$usage = array();
foreach ((array)$API->comm('/ppp/secret/print') as $s) {
    $tag = ppp_parse_comment($s['comment'] ?? '');
    $p = ($tag['iso'] === 'profile' && $tag['orig'] !== null) ? $tag['orig'] : ($s['profile'] ?? '');
    $usage[$p] = ($usage[$p] ?? 0) + 1;
}
?>
<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
    <h3><i class="fa fa-pie-chart"></i> <?= h(ppp_t('profiles')) ?> &nbsp;|&nbsp;
        <a href="./?ppp=add-profile&session=<?= $ses ?>"><i class="fa fa-plus-square"></i> <?= h(ppp_t('add_profile')) ?></a>
    </h3>
</div>
<div class="card-body">
    <input id="filterTable" type="text" style="padding:6px; max-width:250px;" class="group-item mr-b-10" placeholder="<?= h($_search) ?>">
    <div class="overflow box-bordered" style="max-height: 70vh">
    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
        <thead><tr>
            <th style="width:40px;"></th>
            <th><?= h(ppp_t('name')) ?></th>
            <th><?= h(ppp_t('rate_limit')) ?></th>
            <th><?= h(ppp_t('local_address')) ?></th>
            <th><?= h(ppp_t('remote_address')) ?></th>
            <th><?= h(ppp_t('only_one')) ?></th>
            <th><?= h(ppp_t('users')) ?></th>
            <th><?= h(ppp_t('comment')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ((array)$profiles as $p) {
            if (!isset($p['.id'])) {
                continue;
            }
            $isDefault = ($p['default'] ?? 'false') === 'true';
            $idq = rawurlencode($p['.id']); ?>
        <tr>
            <td style="text-align:center;">
                <?php if (!$isDefault) { ?>
                <i class="fa fa-minus-square text-danger pointer" title="<?= h(ppp_t('delete') . ' ' . $p['name']) ?>"
                   onclick="if(confirm('<?= js_str(ppp_t('delete') . ' ' . $p['name']) ?>?')){loadpage('./?remove-pprofile=<?= $idq ?>&session=<?= $ses ?>')}"></i>
                <?php } ?>
            </td>
            <td><a href="./?ppp=edit-profile&id=<?= $idq ?>&session=<?= $ses ?>"><i class="fa fa-edit"></i> <?= h($p['name']) ?></a></td>
            <td><?= h($p['rate-limit'] ?? '') ?></td>
            <td><?= h($p['local-address'] ?? '') ?></td>
            <td><?= h($p['remote-address'] ?? '') ?></td>
            <td><?= h($p['only-one'] ?? '') ?></td>
            <td><?= (int)($usage[$p['name']] ?? 0) ?></td>
            <td><?= h($p['comment'] ?? '') ?></td>
        </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div>
</div>
</div>
</div>
