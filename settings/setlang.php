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

// check url
$url2 = explode("&setlang", $url)[0];

$getlang = is_string($_GET['setlang'] ?? null) ? $_GET['setlang'] : '';

if (empty($getlang) || !isset($_SESSION['mikhmon'])) {

} else {
    if (function_exists('require_same_origin')) {
        require_same_origin();
    }
    if (is_string($getlang) && preg_match('/^[a-z]{2}$/', $getlang) && !empty($isocodelang[$getlang]) && is_file(__DIR__ . '/../lang/' . $getlang . '.php')) {
        include_once('./include/headhtml.php');
        $gen = '<?php $langid="' . $getlang . '";?>';
        $slang = './include/lang.php';
        $handle = fopen($slang, 'w') or die('Cannot open file:  ' . $slang);
        fwrite($handle, $gen);
        fclose($handle);
        if (function_exists('php_file_written')) { php_file_written($slang); }
        $_SESSION['lang'] = $getlang;
        echo '<center><div style="padding-top:10%;"><i class="fa fa-circle-o-notch fa-spin" style="font-size:40px"></i></div><h3>Load '.htmlspecialchars($getlang, ENT_QUOTES, 'UTF-8').' lang...</h3></center>';
        echo "<script>window.location=" . json_encode($url2, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "</script>";
        
    } else {
        include_once('./include/headhtml.php');
        echo '<center><div style="padding-top:10%;"><i class="fa fa-circle-o-notch fa-spin" style="font-size:40px"></i></div><h3>'.htmlspecialchars($getlang, ENT_QUOTES, 'UTF-8').' lang not found...</h3></center>';
        echo "<script>window.location=" . json_encode($url2, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "</script>";
    }
}

?>