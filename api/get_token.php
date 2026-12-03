<?php
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'csrf_token' => $_SESSION['csrf_token'] ?? 'Token belum digenerate'
]);