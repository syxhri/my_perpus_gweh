<?php

require_once __DIR__ . '/helpers.php';

/**
 * Mengambil parameter filter laporan dan seluruh data + ringkasannya.
 * Dipakai bersama oleh laporan.php, cetak_laporan.php, dan laporan_pdf.php.
 */
function ambil_data_laporan(PDO $pdo, array $query): array
{
    $jenis = $query['jenis'] ?? 'harian';
    if (!in_array($jenis, ['harian', 'bulanan', 'tahunan'], true)) {
        $jenis = 'harian';
    }

    $tanggal = $query['tanggal'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $tanggal = date('Y-m-d');
    }

    $bulan = filter_var($query['bulan'] ?? date('n'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 12],
    ]);
    if ($bulan === false) {
        $bulan = (int) date('n');
    }

    $tahun = filter_var($query['tahun'] ?? date('Y'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 2000, 'max_range' => 2100],
    ]);
    if ($tahun === false) {
        $tahun = (int) date('Y');
    }

    $statusFilter = $query['status'] ?? 'semua';
    if (!in_array($statusFilter, ['semua', 'dipinjam', 'dikembalikan', 'terlambat'], true)) {
        $statusFilter = 'semua';
    }

    $where = [];
    $params = [];

    if ($jenis === 'harian') {
        $where[] = 'p.tanggal_pinjam = :tanggal';
        $params['tanggal'] = $tanggal;
        $labelPeriode = 'Harian - ' . format_tanggal_id($tanggal);
        $slugFile = 'laporan_harian_' . $tanggal;
    } elseif ($jenis === 'bulanan') {
        $where[] = 'MONTH(p.tanggal_pinjam) = :bulan AND YEAR(p.tanggal_pinjam) = :tahun';
        $params['bulan'] = $bulan;
        $params['tahun'] = $tahun;
        $labelPeriode = 'Bulanan - ' . nama_bulan_id($bulan) . ' ' . $tahun;
        $slugFile = sprintf('laporan_bulanan_%04d_%02d', $tahun, $bulan);
    } else {
        $where[] = 'YEAR(p.tanggal_pinjam) = :tahun';
        $params['tahun'] = $tahun;
        $labelPeriode = 'Tahunan - Tahun ' . $tahun;
        $slugFile = 'laporan_tahunan_' . $tahun;
    }

    if ($statusFilter === 'dikembalikan') {
        $where[] = "p.status = 'dikembalikan'";
    } elseif ($statusFilter === 'dipinjam') {
        $where[] = "p.status = 'dipinjam' AND p.tanggal_jatuh_tempo >= CURDATE()";
    } elseif ($statusFilter === 'terlambat') {
        $where[] = "p.status = 'dipinjam' AND p.tanggal_jatuh_tempo < CURDATE()";
    }

    $sql = "
        SELECT
            p.id,
            p.kode_peminjaman,
            p.jumlah,
            p.tanggal_pinjam,
            p.tanggal_jatuh_tempo,
            p.tanggal_kembali,
            p.status,
            p.catatan,
            a.nama AS nama_anggota,
            a.email AS email_anggota,
            b.kode AS kode_buku,
            b.judul AS judul_buku,
            u.nama_lengkap AS nama_petugas
        FROM peminjaman p
        JOIN anggota a ON a.id = p.anggota_id
        JOIN buku b ON b.id = p.buku_id
        LEFT JOIN users u ON u.id = p.petugas_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.tanggal_pinjam DESC, p.id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $ringkasan = [
        'total_transaksi' => 0,
        'total_eksemplar' => 0,
        'dipinjam' => 0,
        'dikembalikan' => 0,
        'terlambat' => 0,
    ];
    $rekap = [];

    foreach ($rows as &$row) {
        $statusAktual = hitung_status_peminjaman($row);
        $row['status_aktual'] = $statusAktual;

        $ringkasan['total_transaksi']++;
        $ringkasan['total_eksemplar'] += (int) $row['jumlah'];
        $ringkasan[$statusAktual]++;

        if ($jenis === 'tahunan') {
            $bulanRow = (int) date('n', strtotime($row['tanggal_pinjam']));
            $key = sprintf('%02d', $bulanRow);
            $label = nama_bulan_id($bulanRow);
        } elseif ($jenis === 'bulanan') {
            $key = $row['tanggal_pinjam'];
            $label = format_tanggal_id($row['tanggal_pinjam']);
        } else {
            $key = $row['kode_buku'];
            $label = $row['kode_buku'] . ' - ' . $row['judul_buku'];
        }

        if (!isset($rekap[$key])) {
            $rekap[$key] = ['label' => $label, 'transaksi' => 0, 'eksemplar' => 0];
        }
        $rekap[$key]['transaksi']++;
        $rekap[$key]['eksemplar'] += (int) $row['jumlah'];
    }
    unset($row);

    ksort($rekap);

    return [
        'jenis' => $jenis,
        'tanggal' => $tanggal,
        'bulan' => $bulan,
        'tahun' => $tahun,
        'status_filter' => $statusFilter,
        'label_periode' => $labelPeriode,
        'slug_file' => $slugFile,
        'ringkasan' => $ringkasan,
        'rekap' => array_values($rekap),
        'transaksi' => $rows,
    ];
}
