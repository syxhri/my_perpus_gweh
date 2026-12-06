<?php

require_once __DIR__ . '/helpers.php';

function ambil_detail_peminjaman(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.kode_peminjaman,
            p.anggota_id,
            p.buku_id,
            p.jumlah,
            p.tanggal_pinjam,
            p.tanggal_jatuh_tempo,
            p.tanggal_kembali,
            p.status,
            p.catatan,
            p.created_at,
            a.nama AS nama_anggota,
            a.email AS email_anggota,
            b.kode AS kode_buku,
            b.judul AS judul_buku,
            b.penulis AS penulis_buku,
            b.penerbit AS penerbit_buku,
            u.nama_lengkap AS nama_petugas,
            u.username AS username_petugas
        FROM peminjaman p
        JOIN anggota a ON a.id = p.anggota_id
        JOIN buku b ON b.id = p.buku_id
        LEFT JOIN users u ON u.id = p.petugas_id
        WHERE p.id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['status_aktual'] = hitung_status_peminjaman($row);
    return $row;
}
