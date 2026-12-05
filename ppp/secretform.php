<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// Shared PPP secret form (used by ppp/addsecret.php and ppp/secretbyname.php).
// Expects: $form (array of field values), $formTitle, $isEdit, $profiles (list of names),
//          $msg, $okmsg, $ses.
if (!isset($_SESSION["mikhmon"])) {
    exit;
}
$services = array('pppoe', 'any', 'pptp', 'l2tp', 'ovpn', 'sstp');
?>
<div class="row">
<div class="col-8 col-box-12">
<div class="card box-bordered">
<div class="card-header">
    <h3><i class="fa fa-user-plus"></i> <?= h($formTitle) ?>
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
            <a class="btn bg-warning" href="./?ppp=secrets&session=<?= $ses ?>"><i class="fa fa-close"></i> <?= h(ppp_t('close')) ?></a>
            <button type="submit" class="btn bg-primary" name="save" value="1"><i class="fa fa-save"></i> <?= h(ppp_t('save')) ?></button>
        </div>
        <table class="table">
            <tr>
                <td class="align-middle" style="width:200px;"><?= h(ppp_t('name')) ?></td>
                <td><input class="form-control" type="text" name="name" maxlength="64" required="1" value="<?= h($form['name']) ?>" <?= $isEdit ? '' : 'autofocus' ?>></td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('password')) ?></td>
                <td>
                    <div class="input-group">
                        <div class="input-group-11 col-box-10">
                            <input class="group-item group-item-l" id="ppppass" type="password" name="password" maxlength="64" value="<?= h($form['password']) ?>" <?= $isEdit ? '' : 'required="1"' ?> autocomplete="new-password">
                        </div>
                        <div class="input-group-1 col-box-2">
                            <div class="group-item group-item-r pd-2p5 text-center"><input title="Show/Hide" type="checkbox" onclick="var x=document.getElementById('ppppass'); x.type = x.type === 'password' ? 'text' : 'password';"></div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('service')) ?></td>
                <td><select class="form-control" name="service">
                    <?php foreach ($services as $sv) { ?>
                        <option value="<?= h($sv) ?>" <?= $form['service'] === $sv ? 'selected' : '' ?>><?= h($sv) ?></option>
                    <?php } ?>
                </select></td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('profile')) ?></td>
                <td><select class="form-control" name="profile">
                    <?php foreach ($profiles as $p) { ?>
                        <option value="<?= h($p) ?>" <?= $form['profile'] === $p ? 'selected' : '' ?>><?= h($p) ?></option>
                    <?php } ?>
                </select>
                <?php if (!empty($form['isolated'])) { ?>
                    <small class="text-warning"><i class="fa fa-ban"></i> <?= h(ppp_t('st_isolated')) ?>: <?= h($form['current_profile']) ?></small>
                <?php } ?>
                </td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('local_address')) ?> <small>(<?= h(ppp_t('optional')) ?>)</small></td>
                <td><input class="form-control" type="text" name="local-address" maxlength="45" value="<?= h($form['local-address']) ?>" placeholder="10.10.10.1"></td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('remote_address')) ?> <small>(<?= h(ppp_t('optional')) ?>)</small></td>
                <td><input class="form-control" type="text" name="remote-address" maxlength="45" value="<?= h($form['remote-address']) ?>" placeholder="10.10.10.2"></td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('due_date')) ?> <small>(<?= h(ppp_t('optional')) ?>)</small></td>
                <td><input class="form-control" type="date" name="due" value="<?= h($form['due']) ?>"></td>
            </tr>
            <tr>
                <td class="align-middle"><?= h(ppp_t('comment')) ?></td>
                <td><input class="form-control" type="text" name="comment" maxlength="200" value="<?= h($form['comment']) ?>"></td>
            </tr>
        </table>
    </form>
</div>
</div>
</div>
