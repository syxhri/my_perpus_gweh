<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

$user = wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
verifikasi_csrf();

$anggotaId = filter_var($_POST['anggota_id'] ?? null, FILTER_VALIDATE_INT);
$bukuId = filter_var($_POST['buku_id'] ?? null, FILTER_VALIDATE_INT);
$jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
$tanggalPinjam = trim($_POST['tanggal_pinjam'] ?? '');
$tanggalTempo = trim($_POST['tanggal_jatuh_tempo'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');

if (!$anggotaId || !$bukuId || $jumlah === false || $jumlah < 1
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPinjam)
    || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalTempo)
    || $tanggalTempo < $tanggalPinjam
    || strlen($catatan) > 255) {
    flash_set('galat', 'Data peminjaman tidak valid. Pastikan tanggal jatuh tempo >= tanggal pinjam.');
    header('Location: peminjaman.php', true, 303);
    exit;
}

try {
    $pdo->beginTransaction();

    $cekAnggota = $pdo->prepare('SELECT id, nama FROM anggota WHERE id = :id');
    $cekAnggota->execute(['id' => $anggotaId]);
    $anggota = $cekAnggota->fetch();
    if (!$anggota) {
        throw new RuntimeException('Anggota tidak ditemukan.');
    }

    $cekBuku = $pdo->prepare('SELECT id, judul, stok FROM buku WHERE id = :id FOR UPDATE');
    $cekBuku->execute(['id' => $bukuId]);
    $buku = $cekBuku->fetch();
    if (!$buku) {
        throw new RuntimeException('Buku tidak ditemukan.');
    }
    if ((int) $buku['stok'] < $jumlah) {
        throw new RuntimeException('Stok buku "' . $buku['judul'] . '" tidak mencukupi (sisa ' . (int) $buku['stok'] . ').');
    }

    $upStok = $pdo->prepare('UPDATE buku SET stok = stok - :jumlah WHERE id = :id');
    $upStok->execute(['jumlah' => $jumlah, 'id' => $bukuId]);

    $kodePeminjaman = 'PJM-' . date('Ymd', strtotime($tanggalPinjam)) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $ins = $pdo->prepare('
        INSERT INTO peminjaman (
            kode_peminjaman, anggota_id, buku_id, petugas_id, jumlah,
            tanggal_pinjam, tanggal_jatuh_tempo, status, catatan
        ) VALUES (
            :kode, :anggota_id, :buku_id, :petugas_id, :jumlah,
            :tanggal_pinjam, :tanggal_jatuh_tempo, :status, :catatan
        )
    ');
    $ins->execute([
        'kode' => $kodePeminjaman,
        'anggota_id' => $anggotaId,
        'buku_id' => $bukuId,
        'petugas_id' => $user['id'],
        'jumlah' => $jumlah,
        'tanggal_pinjam' => $tanggalPinjam,
        'tanggal_jatuh_tempo' => $tanggalTempo,
        'status' => 'dipinjam',
        'catatan' => $catatan,
    ]);

    $peminjamanId = (int) $pdo->lastInsertId();
    $pdo->commit();

    flash_set(
        'sukses',
        'Peminjaman ' . $kodePeminjaman . ' untuk ' . $anggota['nama'] . ' berhasil dicatat.',
        ['cetak_id' => $peminjamanId]
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pesan = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menyimpan peminjaman.';
    if (!($e instanceof RuntimeException)) {
        error_log($e->getMessage());
    }
    flash_set('galat', $pesan);
}

header('Location: peminjaman.php', true, 303);
exit;
