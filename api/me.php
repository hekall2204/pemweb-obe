<?php
// api/me.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
 
requireLogin();
 
try {
    $stmt = $pdo->prepare('SELECT id, nama, email, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
 
    if (!$user) {
        // User sudah dihapus dari database: akhiri session
        $_SESSION = [];
        session_destroy();
        abortJson(401, 'Sesi tidak valid');
    }
 
    echo json_encode($user);
} catch (Throwable $e) {
    error_log($e->getMessage());
    abortJson(500, 'Terjadi kesalahan pada server');
}
 