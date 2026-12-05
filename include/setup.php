<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
// First-run setup: a new install has no admin password yet. Instead of the
// upstream default mikhmon/1234, the admin sets the password here, in the browser
// (no shell needed). Reachable ONLY while no admin password is set; once set it
// redirects to the login page, so it cannot be used to reset the password later.
if (admin_password_is_set($passadm)) {
    echo "<script>window.location='./admin.php?id=login'</script>";
    return;
}

$setup_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    csrf_verify();
    $suser = trim((string)($_POST['user'] ?? ''));
    $spass = (string)($_POST['pass'] ?? '');
    $sconfirm = (string)($_POST['confirm'] ?? '');
    if (!is_valid_admin_username($suser)) {
        $setup_error = 'Username hanya boleh huruf, angka, titik, garis bawah, @, dan tanda minus (maks. 64 karakter).';
    } elseif (strlen($spass) < 8) {
        $setup_error = 'Password minimal 8 karakter.';
    } elseif (!hash_equals($spass, $sconfirm)) {
        $setup_error = 'Password dan konfirmasi tidak sama.';
    } elseif (!config_update_admin($suser, admin_password_hash($spass))) {
        $setup_error = 'Gagal menulis include/config.php. Pastikan file/folder dapat ditulis oleh web server.';
    } else {
        session_regenerate_id(true);
        harden_session_cookie();
        $_SESSION['mikhmon'] = $suser;
        write_audit_log($suser, 'ADMIN_PASSWORD_SET', 'Admin credentials set from first-run setup page.');
        echo "<script>window.location='./admin.php?id=sessions'</script>";
        return;
    }
}
?>
<div style="padding-top: 5%;" class="login-box">
  <div class="card">
    <div class="card-header">
      <h3><i class="fa fa-user-plus"></i> Setup Awal MIKHMON</h3>
    </div>
    <div class="card-body">
      <div class="text-center pd-5">
        <img src="img/favicon.png" alt="MIKHMON Logo">
      </div>
      <div class="text-center">
        <span style="font-size: 25px; margin: 10px;">MIKHMON</span>
      </div>
      <p class="text-center">Buat akun admin untuk mulai menggunakan Mikhmon.</p>
      <center>
      <form autocomplete="off" action="" method="post">
        <?= csrf_field(); ?>
        <input type="hidden" name="setup" value="1">
        <table class="table" style="width:90%">
          <tr><td class="align-middle text-center">
            <input style="width:100%; height:35px; font-size:16px;" class="form-control" type="text" name="user" value="<?= h($_POST['user'] ?? 'admin'); ?>" placeholder="Username admin" required="1" autofocus>
          </td></tr>
          <tr><td class="align-middle text-center">
            <input style="width:100%; height:35px; font-size:16px;" class="form-control" type="password" name="pass" placeholder="Password (min. 8 karakter)" required="1">
          </td></tr>
          <tr><td class="align-middle text-center">
            <input style="width:100%; height:35px; font-size:16px;" class="form-control" type="password" name="confirm" placeholder="Ulangi password" required="1">
          </td></tr>
          <tr><td class="align-middle text-center">
            <input style="width:100%; margin-top:20px; height:35px; font-weight:bold; font-size:17px;" class="btn-login bg-primary pointer" type="submit" name="save" value="Simpan & Masuk">
          </td></tr>
          <?php if ($setup_error !== '') { ?>
          <tr><td class="align-middle text-center">
            <div style="width:100%; padding:5px 0; border-radius:5px;" class="bg-danger"><i class="fa fa-ban"></i> <?= h($setup_error); ?></div>
          </td></tr>
          <?php } ?>
        </table>
      </form>
      </center>
    </div>
  </div>
</div>
</body>
</html>
