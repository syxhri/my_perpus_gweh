<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verifikasi_csrf();

$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($nama === '' || $email === '' || strlen($nama) > 100) {
    header('Location: tambah_anggota.php?galat=kosong', true, 303);
    exit;
}

if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: tambah_anggota.php?galat=email', true, 303);
    exit;
}

try {
    $stmt = $pdo->prepare('INSERT INTO anggota (nama, email) VALUES (:nama, :email)');
    $stmt->execute(['nama' => $nama, 'email' => $email]);
    flash_set('sukses', 'Anggota "' . $nama . '" berhasil ditambahkan.');
    header('Location: anggota.php', true, 303);
    exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        header('Location: tambah_anggota.php?galat=duplikat', true, 303);
        exit;
    }
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menyimpan anggota.');
}
