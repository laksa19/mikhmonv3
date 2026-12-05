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

// hide all error
error_reporting(0);
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
} else {

// array color
  $color = array('1' => 'bg-blue', 'bg-indigo', 'bg-purple', 'bg-pink', 'bg-red', 'bg-yellow', 'bg-green', 'bg-teal', 'bg-cyan', 'bg-grey', 'bg-light-blue');

  if (isset($_POST['save'])) {
    csrf_verify();
    $suseradm = trim((string)($_POST['useradm'] ?? ''));
    $spassadm = (string)($_POST['passadm'] ?? '');
    $qrbt = (($_POST['qrbt'] ?? '') === 'enable') ? 'enable' : 'disable';

    if (!is_valid_admin_username($suseradm)) {
      echo "<script>alert('Username admin hanya boleh huruf, angka, titik, garis bawah, @, dan tanda minus (maks. 64 karakter).')</script>";
    } elseif ($spassadm !== '' && strlen($spassadm) < 8) {
      echo "<script>alert('Password admin minimal 8 karakter.')</script>";
    } else {
      // Empty password field = keep the current password.
      $newStored = ($spassadm !== '') ? admin_password_hash($spassadm) : null;
      config_update_admin($suseradm, $newStored);
      if ($suseradm !== $useradm) {
        $_SESSION['mikhmon'] = $suseradm;
      }

      write_audit_log($_SESSION['mikhmon'] ?? 'admin', 'UPDATE_ADMIN_SETTINGS', 'Updated admin username/password');

      file_put_contents('./include/quickbt.php', '<?php $qrbt="' . $qrbt . '";?>', LOCK_EX);
      php_file_written('./include/quickbt.php');
      echo "<script>window.location='./admin.php?id=sessions'</script>";
    }
  }

}
?>
<script>
  function Pass(id){
    var x = document.getElementById(id);
    if (x.type === 'password') {
    x.type = 'text';
    } else {
    x.type = 'password';
    }
  }
</script>

<div class="row">
	<div class="col-12">
  	<div class="card">
  		<div class="card-header">
  			<h3 class="card-title"><i class="fa fa-gear"></i> <?= $_admin_settings ?> &nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer " title="Reload data"></i></h3>
  		</div>
      <div class="card-body">
        <div class="row">
          <div class="col-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fa fa-server"></i> <?= $_router_list ?></h3>
              </div>
            <div class="card-body">
            <div class="row">
              <?php
              foreach (file('./include/config.php') as $line) {
                $value = explode("'", $line)[1];
                if ($value == "" || $value == "mikhmon") {
                } else { ?>
                    <div class="col-12">
                        <div class="box bmh-75 box-bordered <?= $color[rand(1, 11)]; ?>">
                                <div class="box-group">
                                  
                                  <div class="box-group-icon">
                                    <span class="connect pointer" id="<?= $value; ?>">
                                    <i class="fa fa-server"></i>
                                    </span>
                                  </div>
                                
                                  <div class="box-group-area">
                                    <span>
                                      <?= $_hotspot_name ?> : <?= explode('%', $data[$value][4])[1]; ?><br>
                                      <?= $_session_name ?> : <?= $value; ?><br>
                                      <span class="connect pointer"  id="<?= $value; ?>"><i class="fa fa-external-link"></i> <?= $_open ?></span>&nbsp;
                                      <a href="./admin.php?id=settings&session=<?= $value; ?>"><i class="fa fa-edit"></i> <?= $_edit ?></a>&nbsp;
                                      <a href="javascript:void(0)" onclick="if(confirm('Are you sure to delete data <?= $value;
                                      echo " (" . explode('%', $data[$value][4])[1] . ")"; ?>?')){loadpage('./admin.php?id=remove-session&session=<?= rawurlencode($value); ?>&csrf_token=<?= csrf_generate_token(); ?>')}else{}"><i class="fa fa-remove"></i> <?= $_delete ?></a>
                                    </span>

                                  </div>
                                </div>
                              
                            </div>
                          </div>
              <?php
            }
          }
          ?>
              </div>
            </div>
          </div>
        </div>
			    <div class="col-6">
          <form autocomplete="off" method="post" action="">
            <?php echo csrf_field(); ?>
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fa fa-user-circle"></i> <?= $_admin ?></h3>
              </div>
            <div class="card-body">
      <table class="table table-sm">
        <tr>
          <td class="align-middle"><?= $_user_name ?> </td><td><input class="form-control" id="useradm" type="text" size="10" name="useradm" title="User Admin" value="<?= h($useradm); ?>" required="1"/></td>
        </tr>
        <tr>
          <td class="align-middle"><?= $_password ?> </td>
          <td>
          <div class="input-group">
          <div class="input-group-11 col-box-10">
                <input class="group-item group-item-l" id="passadm" type="password" size="10" name="passadm" title="Password Admin" value="" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password"/>
              </div>
                <div class="input-group-1 col-box-2">
                  <div class="group-item group-item-r pd-2p5 text-center align-middle">
                      <input title="Show/Hide Password" type="checkbox" onclick="Pass('passadm')">
                  </div>
                </div>
            </div>
          </td>
        </tr>
        <tr>
          <td class="align-middle"><?= $_quick_print ?> QR</td>
          <td>
            <select class="form-control" name="qrbt">
            <option><?= h($qrbt) ?></option>
              <option>enable</option>
              <option>disable</option>
            </select>
          </td>
        </tr>
        <tr>
          <td></td><td class="text-right">
              <div class="input-group-4">
                  <input class="group-item group-item-l" type="submit" style="cursor: pointer;" name="save" value="<?= $_save ?>"/>
                </div>
                <div class="input-group-2">
                  <div style="cursor: pointer;" class="group-item group-item-r pd-2p5 text-center" onclick="location.reload();" title="Reload Data"><i class="fa fa-refresh"></i></div>
                </div>
                </div>
          </td>
        </tr>
        
      </table>
      <div id="loadV">v<?= h($_SESSION['v'] ?? ''); ?> </div>
      <div><b id="newVer" class="text-green"></b></div>
    </div>
    </div>
    </form>
  </div>
</div>
</div>
</div>
</div>
</div>
<script>
$(document).ready(function() {
  var hname = window.location.hostname;
  var dom = hname.split('.')[1] + '.' + hname.split('.')[2];
  var domArray = ["mikhmon.online", "xban.xyz", "logam.id", "minis.id"];
  var a = domArray.indexOf(hname);
  var b = domArray.indexOf(dom);
  
  if (dom === "mikhmon.online") {
    $("#newVer").html('<span><i class="text-white fa fa-info-circle"></i> <a class="text-blue" href="./admin.php?id=about">Check Update</a></span>');
  } else if (a > 0 || b > 0) {
    // do nothing
  } else {
    var rand = Math.floor((Math.random() * 999999999) + 1) * 128;
    // Update check against this fork's version.txt; remote text is inserted as text, never as HTML
    $.getJSON("https://raw.githubusercontent.com/lightnet19/mikhmonv3/master/version.txt?t=" + rand, function(data) {
      var num = function(v) {
        var m = String(v || "").match(/(\d+)\.(\d+)/);
        return m ? parseInt(m[1], 10) * 1000 + parseInt(m[2], 10) : 0;
      };
      var current = num(document.getElementById("loadV").textContent);
      if (data && num(data.version) > current) {
        $("#newVer").empty()
          .append(document.createTextNode("New Version " + String(data.version) + " " + String(data.updated || "")))
          .append("<br>")
          .append('<span><i class="text-white fa fa-info-circle"></i> <a class="text-blue" href="./admin.php?id=about">Check Update</a></span>');
      }
    });
  }
});
</script>









