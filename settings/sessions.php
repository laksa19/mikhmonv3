<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }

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
if (!isset($_SESSION["mikhmon"])) {
  header("Location:../admin.php?id=login");
  exit;
}

$configStore = $configStore ?? new ConfigStore();

// array color
$color = array('1' => 'bg-blue', 'bg-indigo', 'bg-purple', 'bg-pink', 'bg-red', 'bg-yellow', 'bg-green', 'bg-teal', 'bg-cyan', 'bg-grey', 'bg-light-blue');

if (isset($_POST['save'])) {
  if (!csrf_verify($_POST['_csrf'] ?? null)) {
    die('Invalid CSRF token.');
  }
  $suseradm = (string) ($_POST['useradm'] ?? '');
  $spassadm = encrypt((string) ($_POST['passadm'] ?? ''));
  $qrbt = (string) ($_POST['qrbt'] ?? 'disable');

  $configStore->setAdmin($suseradm, $spassadm, $qrbt);

  $gen = '<?php $qrbt="' . preg_replace('/[^a-z]/', '', $qrbt) . '";?>';
  $key = './include/quickbt.php';
  $handle = fopen($key, 'w');
  if ($handle) {
    fwrite($handle, $gen);
    fclose($handle);
  }
  echo "<script>window.location='./admin.php?id=sessions'</script>";
  exit;
}
?>
<script>
  function Pass(id){
    var x = document.getElementById(id);
    if (x.type === 'password') {
    x.type = 'text';
    } else {
    x.type = 'password';
    }}
</script>

<div class="row">
	<div class="col-12">
  	<div class="card">
  		<div class="card-header">
  			<h3 class="card-title"><i class="fa fa-gear"></i> <?= e($_admin_settings) ?> &nbsp; | &nbsp;&nbsp;<i onclick="location.reload();" class="fa fa-refresh pointer " title="Reload data"></i></h3>
  		</div>
      <div class="card-body">
        <div class="row">
          <div class="col-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fa fa-server"></i> <?= e($_router_list) ?></h3>
              </div>
            <div class="card-body">
            <div class="row">
              <?php
              foreach ($configStore->allSessionNames() as $value) {
                $row = $configStore->getSession($value);
                $hsName = (string) ($row['hotspotname'] ?? '');
                if ($value === '') { continue; }
                $colorClass = $color[rand(1, 11)];
                ?>
                    <div class="col-12">
                        <div class="box bmh-75 box-bordered <?= e($colorClass); ?>">
                                <div class="box-group">
                                  <div class="box-group-icon">
                                    <span class="connect pointer" id="<?= e($value); ?>">
                                    <i class="fa fa-server"></i>
                                    </span>
                                  </div>
                                  <div class="box-group-area">
                                    <span>
                                      <?= e($_hotspot_name) ?> : <?= e($hsName); ?><br>
                                      <?= e($_session_name) ?> : <?= e($value); ?><br>
                                      <span class="connect pointer"  id="<?= e($value); ?>"><i class="fa fa-external-link"></i> <?= e($_open) ?></span>&nbsp;
                                      <a href="./admin.php?id=settings&amp;session=<?= urlencode($value); ?>"><i class="fa fa-edit"></i> <?= e($_edit) ?></a>&nbsp;
                                      <a href="javascript:void(0)" onclick="if(confirm('Delete router session <?= e(addslashes($value)); ?> (<?= e(addslashes($hsName)); ?>)?')){loadpage('./admin.php?id=remove-session&amp;session=<?= urlencode($value); ?>&amp;_csrf=<?= urlencode(csrf_token()); ?>')}else{}"><i class="fa fa-remove"></i> <?= e($_delete) ?></a>
                                    </span>
                                  </div>
                                </div>
                            </div>
                          </div>
              <?php
            }
          ?>
              </div>
            </div>
          </div>
        </div>
		    <div class="col-6">
          <form autocomplete="off" method="post" action="">
            <?= csrf_field(); ?>
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fa fa-user-circle"></i> <?= e($_admin) ?></h3>
              </div>
            <div class="card-body">
      <table class="table table-sm">
        <tr>
          <td class="align-middle"><?= e($_user_name) ?> </td><td><input class="form-control" id="useradm" type="text" size="10" name="useradm" title="Admin username" value="<?= e($useradm); ?>" required="1"/></td>
        </tr>
        <tr>
          <td class="align-middle"><?= e($_password) ?> </td>
          <td>
          <div class="input-group">
          <div class="input-group-11 col-box-10">
                <input class="group-item group-item-l" id="passadm" type="password" size="10" name="passadm" title="Admin password" value="<?= e(decrypt($passadm)); ?>" required="1"/>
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
          <td class="align-middle"><?= e($_quick_print) ?> QR</td>
          <td>
            <select class="form-control" name="qrbt">
            <option><?= e($qrbt) ?></option>
              <option>enable</option>
              <option>disable</option>
            </select>
          </td>
        </tr>
        <tr>
          <td></td><td class="text-right">
              <div class="input-group-4">
                  <input class="group-item group-item-l" type="submit" style="cursor: pointer;" name="save" value="<?= e($_save) ?>"/>
                </div>
                <div class="input-group-2">
                  <div style="cursor: pointer;" class="group-item group-item-r pd-2p5 text-center" onclick="location.reload();" title="Reload Data"><i class="fa fa-refresh"></i></div>
                </div>
                </div>
          </td>
        </tr>
      </table>
      <div id="loadV">v<?= e($_SESSION['v'] ?? ''); ?> </div>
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
  var _0x7470=["\x68\x6f\x73\x74\x6e\x61\x6d\x65","\x6c\x6f\x63\x61\x74\x69\x6f\x6e","\x2e","\x73\x70\x6c\x69\x74","\x6d\x69\x6b\x68\x6d\x6f\x6e\x2e\x6f\x6e\x6c\x69\x6e\x65","\x78\x62\x61\x6e\x2e\x78\x79\x7a","\x6c\x6f\x67\x61\x6d\x2e\x69\x64","\x6d\x69\x6e\x69\x73\x2e\x69\x64","\x69\x6e\x64\x65\x78\x4f\x66","\x3c\x73\x70\x61\x6e\x20\x3e\x3c\x69\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x77\x68\x69\x74\x65\x20\x66\x61\x20\x66\x61\x2d\x69\x6e\x66\x6f\x2d\x63\x69\x72\x63\x6c\x65\x22\x3e\x3c\x2f\x69\x3e\x20\x3c\x61\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x62\x6c\x75\x65\x22\x20\x68\x72\x65\x66\x3d\x22\x2e\x2f\x61\x64\x6d\x69\x6e\x2e\x70\x68\x70\x3f\x69\x64\x3d\x61\x62\x6f\x75\x74\x22\x3e\x43\x68\x65\x63\x6b\x20\x55\x70\x64\x61\x74\x65\x3c\x2f\x61\x3e\x3c\x2f\x73\x70\x61\x6e\x3e","\x68\x74\x6d\x6c","\x23\x6e\x65\x77\x56\x65\x72","\x68\x74\x74\x70\x73\x3a\x2f\x2f\x72\x61\x77\x2e\x67\x69\x74\x68\x75\x62\x75\x73\x65\x72\x63\x6f\x6e\x74\x65\x6e\x74\x2e\x63\x6f\x6d\x2f\x6c\x61\x6b\x73\x61\x31\x39\x2f\x6d\x69\x6b\x68\x6d\x6f\x6e\x76\x33\x2f\x6d\x61\x73\x74\x65\x72\x2f\x76\x65\x72\x73\x6f\x6e\x2e\x74\x78\x74\x3f\x74\x3d","\x72\x61\x6e\x64\x6f\x6d","\x66\x6c\x6f\x6f\x72","\x76","\x76\x65\x72\x73\x69\x6f\x6e","","\x72\x65\x70\x6c\x61\x63\x65","\x69\x6e\x6e\x65\x72\x48\x54\x4d\x4c","\x6c\x6f\x61\x64\x56","\x67\x65\x74\x45\x6c\x65\x6d\x65\x6e\x74\x42\x79\x49\x64","\x20","\x75\x70\x64\x61\x74\x65\x64","\x2d","\x4e\x65\x77\x20\x56\x65\x72\x73\x69\x6f\x6e\x20","\x3c\x62\x72\x3e\x3c\x73\x70\x61\x6e\x20\x3e\x3c\x69\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x77\x68\x69\x74\x65\x20\x66\x61\x20\x66\x61\x2d\x69\x6e\x66\x6f\x2d\x63\x69\x72\x63\x6c\x65\x22\x3e\x3c\x2f\x69\x3e\x20\x3c\x61\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x62\x6c\x75\x65\x22\x20\x68\x72\x65\x66\x3d\x22\x2e\x2f\x61\x64\x6d\x69\x6e\x2e\x70\x68\x70\x3f\x69\x64\x3d\x61\x62\x6f\x75\x74\x22\x3e\x43\x68\x65\x63\x6b\x20\x55\x70\x64\x61\x74\x65\x3c\x2f\x61\x3e\x3c\x2f\x73\x70\x61\x6e\x3e","\x3c\x73\x70\x61\x6e\x20\x3e\x3c\x69\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x77\x68\x69\x74\x65\x20\x66\x61\x20\x66\x61\x2d\x69\x6e\x66\x6f\x2d\x63\x69\x72\x63\x6c\x65\x22\x3e\x3c\x2f\x69\x3e\x20\x3c\x61\x20\x63\x6c\x61\x73\x73\x3d\x22\x74\x65\x78\x74\x2d\x62\x6c\x75\x65\x22\x20\x68\x72\x65\x66\x3d\x22\x2e\x2f\x61\x64\x6d\x69\x6e\x2e\x70\x68\x70\x3f\x69\x64\xx3d\x61\x62\x6f\x75\x74\x22\x3e\x43\x68\x65\x63\x6b\x20\x55\x70\x64\x61\x74\x65\x3c\x2f\x61\x3e\x3c\x2f\x73\x70\x61\x6e\x3e","\x6c\x6f\x67","\x67\x65\x74\x4a\x53\x4f\x4e"];var hname=window[_0x7470[1]][_0x7470[0]];var dom=hname[_0x7470[3]](_0x7470[2])[1]+ _0x7470[2]+ hname[_0x7470[3]](_0x7470[2])[2];var domArray=[_0x7470[4],_0x7470[5],_0x7470[6],_0x7470[7]];var a=domArray[_0x7470[8]](hname);var b=domArray[_0x7470[8]](dom);if(a>  -1|| b>  -1){}else{$(_0x7470[12])[_0x7470[11]](_0x7470[10])};$[_0x7470[31]](_0x7470[13]+ Math[_0x7470[15]](Math[_0x7470[14]]()* 999999999)+ _0x7470[2]+ Math[_0x7470[15]](Math[_0x7470[14]]()* 999999999),function(_0xc7b4x7){var _0xc7b4x8=_0xc7b4x7[_0x7470[16]];var _0xc7b4x9=_0xc7b4x8[_0x7470[17]];var _0xc7b4xa=document[_0x7470[22]](_0x7470[21])[_0x7470[20]][_0x7470[19]](_0x7470[16],_0x7470[18]);var _0xc7b4xb=_0xc7b4xa[_0x7470[3]](_0x7470[23])[1];var _0xc7b4xc=_0xc7b4xa[_0x7470[3]](_0x7470[23])[0];var _0xc7b4xd=_0xc7b4x9[_0x7470[3]](_0x7470[23])[1];var _0xc7b4xe=_0xc7b4x9[_0x7470[3]](_0x7470[23])[0];var _0xc7b4xf=_0xc7b4xa[_0x7470[3]](_0x7470[23])[2];var _0xc7b4x10=_0xc7b4x9[_0x7470[3]](_0x7470[23])[2];var _0xc7b4x11=_0xc7b4x10[_0x7470[3]](_0x7470[2])[0];var _0xc7b4x12=_0xc7b4x10[_0x7470[3]](_0x7470[2])[1];var _0xc7b4x13=_0xc7b4x10[_0x7470[3]](_0x7470[2])[2];var _0xc7b4x14=_0xc7b4xf[_0x7470[3]](_0x7470[2])[0];var _0xc7b4x15=_0xc7b4xf[_0x7470[3]](_0x7470[2])[1];var _0xc7b4x16=_0xc7b4xf[_0x7470[3]](_0x7470[2])[2];var _0xc7b4x17=(_0xc7b4x11+ _0xc7b4x12+ _0xc7b4x13);var _0xc7b4x18=(_0xc7b4x14+ _0xc7b4x15+ _0xc7b4x16);console[_0x7470[30]](_0xc7b4x18+ _0x7470[23]+ _0xc7b4x17);if(parseInt(_0xc7b4xe)> parseInt(_0xc7b4xc)){$(_0x7470[12])[_0x7470[11]](_0x7470[27]+ _0xc7b4x9+ _0x7470[28])}else {if(parseInt(_0xc7b4xe)== parseInt(_0xc7b4xc)){if(parseInt(_0xc7b4xd)> parseInt(_0xc7b4xb)){$(_0x7470[12])[_0x7470[11]](_0x7470[27]+ _0xc7b4x9+ _0x7470[28])}else {if(parseInt(_0xc7b4x17)> parseInt(_0xc7b4x18)){$(_0x7470[12])[_0x7470[11]](_0x7470[27]+ _0xc7b4x9+ _0x7470[28])}else {$(_0x7470[12])[_0x7470[11]](_0x7470[29])}}}else {$(_0x7470[12])[_0x7470[11]](_0x7470[29])}}})
</script>