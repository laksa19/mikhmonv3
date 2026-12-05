<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
session_start();
// hide all error
error_reporting(0);
require_once('./lib/security.php');

ob_start("ob_gzhandler");

// check url
$url = $_SERVER['REQUEST_URI'];

// load session MikroTik
$session = $_GET['session'];
$id = $_GET['id'];
$c = $_GET['c'];
$router = $_GET['router'];
$logo = $_GET['logo'];

$ids = array(
  "editor",
  "uplogo",
  "settings",
);

// lang
include('./lang/isocodelang.php');
include('./include/lang.php');
include('./lang/'.$langid.'.php');

// quick bt
include('./include/quickbt.php');

// theme
include('./include/theme.php');
include('./settings/settheme.php');
include('./settings/setlang.php');
if ($_SESSION['theme'] == "") {
    $theme = $theme;
    $themecolor = $themecolor;
  } else {
    $theme = $_SESSION['theme'];
    $themecolor = $_SESSION['themecolor'];
}


// load config
include_once('./include/headhtml.php');
require_once('./lib/security.php');
ensure_config_exists();
include('./include/config.php');
include('./include/readcfg.php');

// CSRF: POST requests, actions in the query string, and destructive ids must come from this site
protect_state_changing_request(array('router', 'ajax'));
if (in_array($id, array('remove-session', 'remove-logo', 'reboot', 'shutdown'), true)) {
  require_same_origin();
}

// session must be an existing router key (blocks reflected XSS via ?session=)
if (isset($_GET['session']) && (!is_string($session) || ($session !== '' && (!isset($data[$session]) || $session === 'mikhmon')))) {
  echo "<script>window.location='./admin.php?id=sessions'</script>";
  exit;
}

include_once('./lib/routeros_api.class.php');
include_once('./lib/formatbytesbites.php');
?>
    
<?php
if (!admin_password_is_set($passadm)) {
  // Fresh install: no admin password yet -> first-run setup (no shell needed)
  include_once('./include/setup.php');
} elseif ($id == "login" || substr($url, -1) == "p") {

  if (isset($_POST['login'])) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if (!rate_limit_check($ip, 5, 300)) {
      $error = '<div style="width: 100%; padding:5px 0px 5px 0px; border-radius:5px;" class="bg-danger"><i class="fa fa-ban"></i> Alert!<br>Too many login attempts. Please try again in 5 minutes.</div>';
    } else {
      csrf_verify();
      $user = isset($_POST['user']) ? (string)$_POST['user'] : '';
      $pass = isset($_POST['pass']) ? (string)$_POST['pass'] : '';
      $check = admin_verify_password($pass, $passadm);
      if (!admin_password_is_set($passadm)) {
        write_audit_log('system', 'LOGIN_BLOCKED', 'Login refused: admin password is not set or cannot be decrypted.');
        $error = '<div style="width: 100%; padding:5px 0px 5px 0px; border-radius:5px;" class="bg-danger"><i class="fa fa-ban"></i> Alert!<br>Password admin tidak dapat dibaca. Buka halaman ini di browser untuk setup ulang, atau jalankan <code>php tools/set-admin-password.php</code> di server.</div>';
      } elseif ($useradm !== '' && $user !== '' && hash_equals($useradm, $user) && $check['ok']) {
        session_regenerate_id(true);
        harden_session_cookie(); // the regenerated cookie must keep HttpOnly/SameSite
        rate_limit_reset($ip);
        if ($check['rehash']) {
          config_update_admin(null, admin_password_hash($pass));
        }
        $_SESSION["mikhmon"] = $user;
        write_audit_log($user, 'LOGIN_SUCCESS', 'User logged in successfully.');
        echo "<script>window.location='./admin.php?id=sessions'</script>";
      } else {
        write_audit_log('system', 'LOGIN_FAILURE', "Failed login attempt for user '" . preg_replace('/[^A-Za-z0-9._@-]/', '?', substr($user, 0, 64)) . "'");
        $error = '<div style="width: 100%; padding:5px 0px 5px 0px; border-radius:5px;" class="bg-danger"><i class="fa fa-ban"></i> Alert!<br>Invalid username or password.</div>';
      }
    }
  }
  

  include_once('./include/login.php');
} elseif (!isset($_SESSION["mikhmon"])) {
  echo "<script>window.location='./admin.php?id=login'</script>";
} elseif (substr($url, -1) == "/" || substr($url, -4) == ".php") {
  echo "<script>window.location='./admin.php?id=sessions'</script>";

} elseif ($id == "noc") {
  $_SESSION["connect"] = "";
  include_once('./include/menu.php');
  include_once('./dashboard/noc.php');
} elseif ($id == "notif" && isset($_GET['ajax'])) {
  // AJAX endpoints return JSON only: drop the page header already buffered above
  while (ob_get_level() > 0) {
    ob_end_clean();
  }
  include_once('./settings/notif_settings.php');
  exit;
} elseif ($id == "notif") {
  $_SESSION["connect"] = "";
  include_once('./include/menu.php');
  include_once('./settings/notif_settings.php');
} elseif ($id == "sessions") {
  $_SESSION["connect"] = "";
  include_once('./include/menu.php');
  include_once('./settings/sessions.php');
  /*echo '
  <script type="text/javascript">
    document.getElementById("sessname").onkeypress = function(e) {
    var chr = String.fromCharCode(e.which);
    if (" _!@#$%^&*()+=;|?,~".indexOf(chr) >= 0)
        return false;
    };
    </script>';*/
} elseif ($id == "settings" && !empty($session) || $id == "settings" && !empty($router)) {
  include_once('./include/menu.php');
  include_once('./settings/settings.php');
  echo '
  <script type="text/javascript">
    document.getElementById("sessname").onkeypress = function(e) {
    var chr = String.fromCharCode(e.which);
    if (" _!@#$%^&*()+=;|?,~".indexOf(chr) >= 0)
        return false;
    };
    </script>';
} elseif ($id == "connect"  && !empty($session)) {
  ini_set("max_execution_time",5);  
  include_once('./include/menu.php');
  // explicit "Connect" always retries, even if the router was recently seen offline
  unset($_SESSION['ros_offline']);
  $API = new RouterosAPI();
  $API->debug = false;
  if ($API->connect($iphost, $userhost, decrypt($passwdhost))){
    $_SESSION["connect"] = "<b class='text-green'>Connected</b>";
    echo "<script>window.location='./?session=" . $session . "'</script>";
  } else {
    $_SESSION["connect"] = "<b class='text-red'>Not Connected</b>";
    $nl = '\n';
    if ($currency == in_array($currency, $cekindo['indo'])) {
      echo "<script>alert('Mikhmon not connected!".$nl."Silakan periksa kembali IP, User, Password dan port API harus enable.".$nl."Jika menggunakan koneksi VPN, pastikan VPN tersebut terkoneksi.')</script>";
    }else{
      echo "<script>alert('Mikhmon not connected!".$nl."Please check the IP, User, Password and port API must be enabled.')</script>";
    }
    if($c == "settings"){
      echo "<script>window.location='./admin.php?id=settings&session=" . $session . "'</script>";
    }else{
      echo "<script>window.location='./admin.php?id=sessions'</script>";
    }
  }
} elseif ($id == "uplogo"  && !empty($session)) {
  include_once('./include/menu.php');
  include_once('./settings/uplogo.php');
} elseif ($id == "reboot"  && !empty($session)) {
  include_once('./process/reboot.php');
} elseif ($id == "shutdown"  && !empty($session)) {
  include_once('./process/shutdown.php');
} elseif ($id == "remove-session" && $session != "") {
  csrf_verify_get();
  include_once('./include/menu.php');
  if ($session !== 'mikhmon' && isset($data[$session])) {
    $fc = file("./include/config.php");
    $rem = "\$data['" . $session . "']";
    $out = '';
    foreach ($fc as $line) {
      if (strncmp(ltrim($line), $rem, strlen($rem)) !== 0) {
        $out .= $line;
      }
    }
    file_put_contents("./include/config.php", $out, LOCK_EX);
    php_file_written("./include/config.php");
    write_audit_log($_SESSION['mikhmon'], 'REMOVE_SESSION', 'Removed router session: ' . preg_replace('/[^A-Za-z0-9._-]/', '?', $session));
  }
  echo "<script>window.location='./admin.php?id=sessions'</script>";
} elseif ($id == "about") {
  include_once('./include/menu.php');
  include_once('./include/about.php');
} elseif ($id == "logout") {
  include_once('./include/menu.php');
  echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Logout...</b>";
  session_destroy();
  echo "<script>window.location='./admin.php?id=login'</script>";
} elseif ($id == "remove-logo" && $logo != ""  && !empty($session)) {
  csrf_verify_get();
  include_once('./include/menu.php');
  $logo = basename((string)$logo);
  if (preg_match('/^logo-[A-Za-z0-9._-]+\.png$/', $logo) && is_file("./img/" . $logo)) {
    unlink("./img/" . $logo);
  }
  echo "<script>window.location='./admin.php?id=uplogo&session=" . rawurlencode($session) . "'</script>";
} elseif ($id == "editor"  && !empty($session)) {
  include_once('./include/menu.php');
  include_once('./settings/vouchereditor.php');
} elseif (empty($id)) {
  echo "<script>window.location='./admin.php?id=sessions'</script>";
} elseif(in_array($id, $ids) && empty($session)){
	echo "<script>window.location='./admin.php?id=sessions'</script>";
}
?>
<script src="js/mikhmon-ui.<?= $theme; ?>.min.js"></script>
<script src="js/mikhmon.js?t=<?= str_replace(" ","_",date("Y-m-d H:i:s")); ?>"></script>
<?php include('./include/info.php'); ?>
</body>
</html>

