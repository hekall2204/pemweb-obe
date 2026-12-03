<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

requireRole(['admin', 'petugas']);

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];

function jsonError(int $code, string $message): never
{
    http_response_code($code);
    echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    exit;
}

/** Validasi & normalisasi data alat. Mengembalikan array bersih atau null jika tidak valid. */
function validateAlat(array $in): ?array
{
    $nama     = trim((string) ($in['nama'] ?? ''));
    $kategori = trim((string) ($in['kategori'] ?? ''));
    $jumlah   = filter_var($in['jumlah'] ?? null, FILTER_VALIDATE_INT);
    $kondisi  = trim((string) ($in['kondisi'] ?? 'Baik'));
    $tanggal  = trim((string) ($in['tanggal'] ?? date('Y-m-d')));
    $lokasi   = trim((string) ($in['lokasi'] ?? 'Umum'));

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    $tanggalValid = $d !== false && $d->format('Y-m-d') === $tanggal;

    if ($nama === '' || $kategori === '' || $jumlah === false || $jumlah < 0 || !$tanggalValid) {
        return null;
    }
    return compact('nama', 'kategori', 'jumlah', 'kondisi', 'tanggal', 'lokasi');
}

try {
    // Body dibaca sekali saja
    $input = [];
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        // Validasi CSRF untuk metode yang mengubah data
        $clientToken = (string) ($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $clientToken)) {
            jsonError(403, 'CSRF token tidak valid atau kadaluarsa');
        }
    }

    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
                if (!$id) {
                    jsonError(400, 'ID tidak valid');
                }
                $stmt = $pdo->prepare('SELECT * FROM alat WHERE id = ?');
                $stmt->execute([$id]);
                $result = $stmt->fetch();
                if (!$result) {
                    jsonError(404, 'Data tidak ditemukan');
                }
                echo json_encode($result);
                break;
            }

            // Koleksi: pencarian nama, filter kategori, pagination
            $search   = trim((string) ($_GET['search'] ?? ''));
            $kategori = trim((string) ($_GET['kategori'] ?? ''));
            $page     = max(1, (int) ($_GET['page'] ?? 1));
            $limit    = 5;
            $offset   = ($page - 1) * $limit;

            $sql = 'SELECT * FROM alat WHERE nama LIKE :search';
            $useKategori = $kategori !== '' && $kategori !== 'Semua';
            if ($useKategori) {
                $sql .= ' AND kategori = :kategori';
            }
            $sql .= ' ORDER BY id DESC LIMIT :limit OFFSET :offset';

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
            if ($useKategori) {
                $stmt->bindValue(':kategori', $kategori, PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            // Hasil kosong tetap 200 dengan array kosong
            echo json_encode($stmt->fetchAll());
            break;

        case 'POST':
            $data = validateAlat($input);
            if ($data === null) {
                jsonError(400, 'Data alat tidak valid');
            }

            $stmt = $pdo->prepare('INSERT INTO alat (nama, kategori, jumlah, kondisi, tanggal, lokasi) VALUES (:nama, :kategori, :jumlah, :kondisi, :tanggal, :lokasi)');
            $stmt->execute($data);

            http_response_code(201);
            echo json_encode(['id' => (int) $pdo->lastInsertId()] + $data);
            break;

        case 'PUT':
        case 'PATCH':
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                jsonError(400, 'ID tidak valid');
            }

            $check = $pdo->prepare('SELECT nama, kategori, jumlah, kondisi, tanggal, lokasi FROM alat WHERE id = ?');
            $check->execute([$id]);
            $existing = $check->fetch();
            if (!$existing) {
                jsonError(404, 'Data tidak ditemukan');
            }

            // PATCH = update parsial (field yang tidak dikirim tetap), PUT = penggantian penuh
            $source = $method === 'PATCH' ? array_merge($existing, $input) : $input;
            $data = validateAlat($source);
            if ($data === null) {
                jsonError(400, 'Data pembaruan tidak valid');
            }

            $stmt = $pdo->prepare('UPDATE alat SET nama = :nama, kategori = :kategori, jumlah = :jumlah, kondisi = :kondisi, tanggal = :tanggal, lokasi = :lokasi WHERE id = :id');
            $stmt->execute($data + ['id' => $id]);

            echo json_encode(['message' => 'Data berhasil diperbarui']);
            break;

        case 'DELETE':
            // Hanya admin yang boleh menghapus
            if (($_SESSION['role'] ?? '') !== 'admin') {
                jsonError(403, 'Akses ditolak: hanya admin yang dapat menghapus data');
            }

            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                jsonError(400, 'ID tidak valid');
            }

            $check = $pdo->prepare('SELECT id FROM alat WHERE id = ?');
            $check->execute([$id]);
            if (!$check->fetch()) {
                jsonError(404, 'Data tidak ditemukan');
            }

            $stmt = $pdo->prepare('DELETE FROM alat WHERE id = ?');
            $stmt->execute([$id]);

            http_response_code(204);
            break;

        default:
            jsonError(405, 'Metode HTTP tidak diizinkan');
    }
} catch (Throwable $e) {
    error_log($e->getMessage()); // detail hanya di log server
    jsonError(500, 'Terjadi kesalahan pada server');
}