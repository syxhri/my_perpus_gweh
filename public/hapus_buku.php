<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verifikasi_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID tidak valid.');
}

try {
    $stmt = $pdo->prepare('DELETE FROM buku WHERE id = :id');
    $stmt->execute(['id' => $id]);
    flash_set('sukses', 'Data buku berhasil dihapus.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    if ($e->getCode() === '23000') {
        flash_set('galat', 'Buku tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
    } else {
        flash_set('galat', 'Gagal menghapus buku.');
    }
}

header('Location: index.php', true, 303);
exit;
