<?php if (!defined('MIKHMON_ROOT')) { require_once __DIR__ . '/../bootstrap.php'; }

if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.php?id=login");
  } else {
        $_SESSION["v"] = "3.20 06-30-2021";
    
    }
