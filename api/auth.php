<?php
// api/auth.php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

/** Kirim error JSON dengan format seragam lalu hentikan eksekusi. */
function abortJson(int $code, string $message): never
{
    http_response_code($code);
    echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    exit;
}

function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        abortJson(401, 'Silakan login terlebih dahulu');
    }
}

function requireRole(array $roles): void
{
    requireLogin();

    $userRole = $_SESSION['role'] ?? '';
    if (!in_array($userRole, $roles, true)) {
        abortJson(403, 'Akses ditolak');
    }
}