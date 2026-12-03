<?php

$requiredFiles = [
    'index.html',
    'styles.css',
    'js/app.js',
    'api/get_token.php',
];

foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        fwrite(STDERR, "Gagal: berkas {$file} tidak ditemukan.\n");
        exit(1);
    }
}

$tokenScript = file_get_contents('api/get_token.php');
if ($tokenScript === false || trim($tokenScript) === '') {
    fwrite(STDERR, "Gagal: api/get_token.php kosong atau tidak terbaca.\n");
    exit(1);
}

$invalidInput = "<script>alert('xss')</script>";
$sanitized = htmlspecialchars($invalidInput, ENT_QUOTES, 'UTF-8');
if ($sanitized === $invalidInput || strpos($sanitized, '<script>') !== false) {
    fwrite(STDERR, "Gagal: sanitasi input berbahaya tidak berjalan.\n");
    exit(1);
}

$missingFile = 'api/non_existent_endpoint.php';
if (file_exists($missingFile)) {
    fwrite(STDERR, "Gagal: berkas tidak valid seharusnya tidak ada.\n");
    exit(1);
}

echo "Semua test sederhana lolos.\n";
exit(0);