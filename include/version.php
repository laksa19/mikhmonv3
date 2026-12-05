<?php
if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.php?id=login");
} else {
    // Single source of truth: version.txt, e.g. {"version" : "v3.24", "updated" : "12-05-2026 00:00"}
    $verinfo = json_decode((string)@file_get_contents(__DIR__ . '/../version.txt'), true);
    $_SESSION["v"] = ltrim((string)($verinfo['version'] ?? '3.23'), 'vV') . ' ' . explode(' ', (string)($verinfo['updated'] ?? ''))[0];
}
