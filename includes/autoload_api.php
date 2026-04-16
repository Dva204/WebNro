<?php
declare(strict_types=1);

// KHÔNG echo, KHÔNG HTML, KHÔNG var_dump

// Start session (chỉ 1 lần)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load config DB
require_once __DIR__ . '/../config/database.php';

// Load core class (DB wrapper)
require_once __DIR__ . '/functions.php';

// Init DB object
$CVH = new System;

// Nếu DB không kết nối được → throw exception
if (!$CVH) {
    throw new Exception('Cannot initialize database');
}
