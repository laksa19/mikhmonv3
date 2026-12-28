<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }
 
if(substr($_SERVER["REQUEST_URI"], -10) == "config.php"){header("Location:./");}; 
$data['mikhmon'] = array ('1'=>'mikhmon<|<mikhmon','mikhmon>|>aWNlbA==');
