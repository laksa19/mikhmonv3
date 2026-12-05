<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Shared PPP profile form. Expects: $form, $formTitle, $pools, $msg, $okmsg, $ses.
if (!isset($_SESSION["mikhmon"])) {
    exit;
}
?>
<div class="row">
<div class="col-8 col-box-12">
<div class="card box-bordered">
<div class="card-header">
    <h3><i class="fa fa-pie-chart"></i> <?= h($formTitle) ?>
        <small id="loader" style="display: none;"><i><i class='fa fa-circle-o-notch fa-spin'></i> <?= $_processing ?></i></small>
    </h3>
</div>
<div class="card-body">
    <?php if ($msg !== '') { ?>
        <div class="bg-danger pd-5 radius-3 mr-b-10"><i class="fa fa-warning"></i> <?= h($msg) ?></div>
    <?php } ?>
    <?php if ($okmsg !== '') { ?>
        <div class="bg-green pd-5 radius-3 mr-b-10"><i class="fa fa-check"></i> <?= h($okmsg) ?></div>
    <?php } ?>
    <form autocomplete="off" method="post" action="" onsubmit="loader()">
        <?= csrf_field() ?>
        <div class="mr-b-10">
            <a class="btn bg-warning" href="./?ppp=profiles&session=<?= $ses ?>"><i class="fa fa-close"></i> <?= h(ppp_t('close')) ?></a>
            <button type="submit" class="btn bg-primary" name="save" value="1"><i class="fa fa-save"></i> <?= h(ppp_t('save')) ?></button>
        </div>
        <datalist id="ppppools">
            <?php foreach ($pools as $pl) { ?><option value="<?= h($pl) ?>"><?php } ?>
        </datalist>
        <table class="table">
            <tr><td class="align-middle" style="width:200px;"><?= h(ppp_t('name')) ?></td>
                <td><input class="form-control" type="text" name="name" maxlength="64" required="1" value="<?= h($form['name']) ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('local_address')) ?></td>
                <td><input class="form-control" type="text" name="local-address" list="ppppools" maxlength="64" value="<?= h($form['local-address']) ?>" placeholder="10.10.10.1"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('remote_address')) ?> (pool)</td>
                <td><input class="form-control" type="text" name="remote-address" list="ppppools" maxlength="64" value="<?= h($form['remote-address']) ?>" placeholder="pool-pppoe"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('rate_limit')) ?></td>
                <td>
                    <div class="input-group">
                        <div class="input-group-9 col-box-8"><input class="group-item group-item-l" id="ratelimit" type="text" name="rate-limit" maxlength="100" value="<?= h($form['rate-limit']) ?>" placeholder="2M/5M"></div>
                        <div class="input-group-3 col-box-4">
                            <select class="group-item group-item-r" onchange="if(this.value){document.getElementById('ratelimit').value=this.value}">
                                <option value="">Preset</option>
                                <?php foreach (array('1M/2M', '2M/5M', '3M/10M', '5M/10M', '5M/20M', '10M/20M', '10M/30M', '20M/50M') as $rl) { ?>
                                    <option value="<?= $rl ?>"><?= $rl ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('only_one')) ?></td>
                <td><select class="form-control" name="only-one">
                    <?php foreach (array('default', 'yes', 'no') as $o) { ?>
                        <option value="<?= $o ?>" <?= $form['only-one'] === $o ? 'selected' : '' ?>><?= $o ?></option>
                    <?php } ?>
                </select></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('dns_server')) ?> <small>(<?= h(ppp_t('optional')) ?>)</small></td>
                <td><input class="form-control" type="text" name="dns-server" maxlength="100" value="<?= h($form['dns-server']) ?>" placeholder="8.8.8.8,1.1.1.1"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('address_list')) ?> <small>(<?= h(ppp_t('optional')) ?>)</small></td>
                <td><input class="form-control" type="text" name="address-list" maxlength="64" value="<?= h($form['address-list']) ?>"></td></tr>
            <tr><td class="align-middle"><?= h(ppp_t('comment')) ?></td>
                <td><input class="form-control" type="text" name="comment" maxlength="200" value="<?= h($form['comment']) ?>"></td></tr>
        </table>
    </form>
</div>
</div>
</div>
</div>
