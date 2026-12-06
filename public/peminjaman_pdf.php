<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/peminjaman_helper.php';
require __DIR__ . '/../config/pdf.php';

wajib_login();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID peminjaman tidak valid.');
}

$data = ambil_detail_peminjaman($pdo, $id);
if (!$data) {
    http_response_code(404);
    exit('Transaksi peminjaman tidak ditemukan.');
}

$pdf = new SimplePdf('L', 'A5'); // 210 x 148 mm
$m = 12.0;
$w = $pdf->getPageWidth() - ($m * 2);

// Bingkai luar Neobrutalism sesuai palet
$pdf->brutalBox($m, $m, $w, $pdf->getPageHeight() - ($m * 2), [255, 243, 227], 1.3, 0.7);

// Header periwinkle
$pdf->brutalBox($m + 5, $m + 5, $w - 10, 22, [159, 160, 255], 1.0, 0.55);
$pdf->setTextColor(17, 17, 17);
$pdf->setFont('Helvetica', 'B', 14);
$pdf->text($m + 9, $m + 14, 'TANDA BUKTI PEMINJAMAN BUKU');
$pdf->setFont('Helvetica', '', 9);
$pdf->text($m + 9, $m + 20, 'PERPUSTAKAAN MINI // KARTU SIRKULASI RESMI');

// Kotak Kode Transaksi & Status
$pdf->brutalBox($m + $w - 66, $m + 7.5, 57, 17, [255, 255, 255], 0.8, 0.5);
$pdf->setFont('Courier', 'B', 9.5);
$pdf->text($m + $w - 63, $m + 14, $data['kode_peminjaman']);
$st = strtoupper($data['status_aktual']);
$badgeColor = match ($data['status_aktual']) {
    'dikembalikan' => [213, 232, 230],
    'terlambat' => [255, 113, 113],
    default => [159, 160, 255],
};
$pdf->brutalBox($m + $w - 63, $m + 16.5, 34, 6, $badgeColor, 0.0, 0.4);
$pdf->setFont('Helvetica', 'B', 7.5);
$pdf->textAligned($m + $w - 63, $m + 20.8, 34, $st, 'C');

// Panel Peminjam & Waktu
$yInfo = $m + 32;
$halfW = ($w - 14) / 2;
$pdf->brutalBox($m + 5, $yInfo, $halfW, 27, [255, 255, 255], 1.0, 0.5);
$pdf->brutalBox($m + 9 + $halfW, $yInfo, $halfW, 27, [255, 255, 255], 1.0, 0.5);

$pdf->setFont('Helvetica', 'B', 8.5);
$pdf->text($m + 8, $yInfo + 6, 'DATA PEMINJAM');
$pdf->setFont('Helvetica', '', 8.5);
$pdf->text($m + 8, $yInfo + 12, 'Nama  : ' . $pdf->truncateToWidth($data['nama_anggota'], $halfW - 18));
$pdf->text($m + 8, $yInfo + 17.5, 'ID    : AGT-' . str_pad((string) $data['anggota_id'], 4, '0', STR_PAD_LEFT));
$pdf->text($m + 8, $yInfo + 23, 'Email : ' . $pdf->truncateToWidth($data['email_anggota'], $halfW - 18));

$xRight = $m + 12 + $halfW;
$pdf->setFont('Helvetica', 'B', 8.5);
$pdf->text($xRight, $yInfo + 6, 'WAKTU SIRKULASI');
$pdf->setFont('Helvetica', '', 8.5);
$pdf->text($xRight, $yInfo + 12, 'Tgl Pinjam   : ' . format_tanggal_id($data['tanggal_pinjam']));
$pdf->text($xRight, $yInfo + 17.5, 'Batas Kembali: ' . format_tanggal_id($data['tanggal_jatuh_tempo']));
$tglKembali = $data['tanggal_kembali'] ? format_tanggal_id($data['tanggal_kembali']) : 'Belum dikembalikan';
$pdf->text($xRight, $yInfo + 23, 'Tgl Kembali  : ' . $tglKembali);

// Tabel Detail Buku
$yTable = $yInfo + 32;
$pdf->brutalBox($m + 5, $yTable, $w - 10, 8, [213, 232, 230], 0.0, 0.5);
$pdf->setFont('Helvetica', 'B', 8.5);
$pdf->text($m + 8, $yTable + 5.5, 'KODE');
$pdf->text($m + 32, $yTable + 5.5, 'JUDUL BUKU');
$pdf->text($m + 114, $yTable + 5.5, 'PENULIS');
$pdf->text($m + 158, $yTable + 5.5, 'JUMLAH');

$pdf->brutalBox($m + 5, $yTable + 8, $w - 10, 12, [255, 255, 255], 1.0, 0.5);
$pdf->setFont('Courier', 'B', 8.5);
$pdf->text($m + 8, $yTable + 15.5, $data['kode_buku']);
$pdf->setFont('Helvetica', 'B', 8.5);
$pdf->text($m + 32, $yTable + 15.5, $pdf->truncateToWidth($data['judul_buku'], 78));
$pdf->setFont('Helvetica', '', 8.5);
$pdf->text($m + 114, $yTable + 15.5, $pdf->truncateToWidth($data['penulis_buku'], 40));
$pdf->setFont('Courier', 'B', 8.5);
$pdf->text($m + 158, $yTable + 15.5, (int) $data['jumlah'] . ' eks');

if ($data['catatan'] !== '') {
    $pdf->setFont('Helvetica', '', 8);
    $pdf->text($m + 5, $yTable + 25.5, 'Catatan: ' . $pdf->truncateToWidth($data['catatan'], $w - 14));
}

// Tanda tangan
$ySig = $pdf->getPageHeight() - $m - 26;
$pdf->setDrawColor(17, 17, 17);
$pdf->setLineWidthMm(0.3);
$pdf->line($m + 5, $ySig - 4, $m + $w - 5, $ySig - 4);

$pdf->setFont('Helvetica', 'B', 8.5);
$pdf->textAligned($m + 10, $ySig + 2, 60, 'Peminjam', 'C');
$pdf->textAligned($m + $w - 70, $ySig + 2, 60, 'Petugas Perpustakaan', 'C');

$pdf->setFont('Helvetica', '', 8.5);
$pdf->textAligned($m + 10, $ySig + 19, 60, '( ' . $pdf->truncateToWidth($data['nama_anggota'], 54) . ' )', 'C');
$pdf->textAligned($m + $w - 70, $ySig + 19, 60, '( ' . $pdf->truncateToWidth($data['nama_petugas'] ?: 'Petugas', 54) . ' )', 'C');

$pdf->output('Tanda_Peminjaman_' . $data['kode_peminjaman'] . '.pdf', true);
