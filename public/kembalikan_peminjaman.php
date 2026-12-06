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
    flash_set('galat', 'ID peminjaman tidak valid.');
    header('Location: peminjaman.php', true, 303);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, kode_peminjaman, buku_id, jumlah, status FROM peminjaman WHERE id = :id FOR UPDATE');
    $stmt->execute(['id' => $id]);
    $pinjam = $stmt->fetch();

    if (!$pinjam) {
        throw new RuntimeException('Data peminjaman tidak ditemukan.');
    }
    if ($pinjam['status'] === 'dikembalikan') {
        throw new RuntimeException('Buku untuk transaksi ini sudah dikembalikan sebelumnya.');
    }

    $upPinjam = $pdo->prepare("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = CURDATE() WHERE id = :id");
    $upPinjam->execute(['id' => $id]);

    $upStok = $pdo->prepare('UPDATE buku SET stok = stok + :jumlah WHERE id = :buku_id');
    $upStok->execute(['jumlah' => (int) $pinjam['jumlah'], 'buku_id' => (int) $pinjam['buku_id']]);

    $pdo->commit();
    flash_set('sukses', 'Pengembalian ' . $pinjam['kode_peminjaman'] . ' berhasil dicatat dan stok buku diperbarui.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pesan = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memproses pengembalian.';
    if (!($e instanceof RuntimeException)) {
        error_log($e->getMessage());
    }
    flash_set('galat', $pesan);
}

header('Location: peminjaman.php', true, 303);
exit;
