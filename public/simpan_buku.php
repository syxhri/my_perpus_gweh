<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verifikasi_csrf();

$kode = strtoupper(trim($_POST['kode'] ?? ''));
$judul = trim($_POST['judul'] ?? '');
$penulis = trim($_POST['penulis'] ?? '');
$penerbit = trim($_POST['penerbit'] ?? '');
$stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);

if ($kode === '' || strlen($kode) > 20 || $judul === '' || strlen($judul) > 150 || $penulis === ''
    || strlen($penulis) > 100 || $penerbit === '' || strlen($penerbit) > 100 || $stok === false || $stok < 0) {
    flash_set('galat', 'Input tidak valid. Periksa kembali seluruh data buku.');
    header('Location: index.php', true, 303);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO buku (kode, judul, penulis, penerbit, stok) VALUES (:kode, :judul, :penulis, :penerbit, :stok)');
    $stmt->execute([
        'kode' => $kode,
        'judul' => $judul,
        'penulis' => $penulis,
        'penerbit' => $penerbit,
        'stok' => $stok,
    ]);
    flash_set('sukses', 'Data buku "' . $judul . '" berhasil disimpan.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    flash_set('galat', 'Gagal menyimpan. Kode buku mungkin sudah digunakan.');
}

header('Location: index.php', true, 303);
exit;
