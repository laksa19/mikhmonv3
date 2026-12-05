<?php
/*
 *  Copyright (C) 2026 lightnet19
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 */
session_start();
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_SESSION["mikhmon"])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$session = $_GET['session'];
if (empty($session)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing session parameter']);
    exit;
}

$configFile = __DIR__ . '/../include/config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'Config file not found']);
    exit;
}

include_once $configFile;

if (!is_string($session) || !isset($data[$session]) || $session === 'mikhmon') {
    http_response_code(404);
    echo json_encode(['error' => 'Session not found']);
    exit;
}

require_once __DIR__ . '/../lib/noc.php';

// Same check (and alerts) as the cron job tools/noc-check.php
echo json_encode(noc_check_router($data, $session, 3));
