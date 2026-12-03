<?php
// api/login.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abortJson(405, 'Metode HTTP tidak diizinkan');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$email    = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    abortJson(400, 'Email dan password wajib diisi dengan format yang benar');
}

try {
    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Tetap jalankan verifikasi walau user tidak ada, agar waktu respons seragam
    $hash    = $user['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
    $isValid = password_verify($password, $hash) && $user;

    if (!$isValid) {
        // Pesan sama untuk email salah maupun password salah
        abortJson(401, 'Email atau password salah');
    }

    // Upgrade hash otomatis bila algoritma/cost berubah
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['nama']       = $user['nama'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // token baru setelah login

    echo json_encode([
        'message'    => 'Login berhasil',
        'role'       => $user['role'],
        'csrf_token' => $_SESSION['csrf_token'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    abortJson(500, 'Terjadi kesalahan pada server');
}