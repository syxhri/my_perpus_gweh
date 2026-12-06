<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/laporan_helper.php';
require __DIR__ . '/../config/pdf.php';

$user = wajib_login();
$laporan = ambil_data_laporan($pdo, $_GET);
$ringkasan = $laporan['ringkasan'];

$pdf = new SimplePdf('L', 'A4'); // 297 x 210 mm
$margin = 12.0;
$usableW = $pdf->getPageWidth() - ($margin * 2); // 273 mm
$maxY = $pdf->getPageHeight() - 16.0;

// Header Banner
$pdf->brutalBox($margin, $margin, $usableW, 20, [159, 160, 255], 1.1, 0.6);
$pdf->setTextColor(17, 17, 17);
$pdf->setFont('Helvetica', 'B', 14);
$pdf->text($margin + 5, $margin + 9, 'LAPORAN PEMINJAMAN PERPUSTAKAAN');
$pdf->setFont('Helvetica', '', 9.5);
$pdf->text($margin + 5, $margin + 15.5, 'Periode: ' . $laporan['label_periode'] . '  |  Status: ' . strtoupper($laporan['status_filter']));

$pdf->setFont('Helvetica', '', 8.5);
$pdf->textAligned($margin, $margin + 8.5, $usableW - 5, 'Petugas: ' . $user['nama_lengkap'], 'R');
$pdf->textAligned($margin, $margin + 14.5, $usableW - 5, 'Dicetak: ' . date('d/m/Y H:i'), 'R');

// KPI Boxes
$y = $margin + 25;
$kpiItems = [
    ['TOTAL TRANSAKSI', (string) $ringkasan['total_transaksi'], [159, 160, 255]],
    ['TOTAL EKSEMPLAR', (string) $ringkasan['total_eksemplar'], [213, 232, 230]],
    ['DIKEMBALIKAN', (string) $ringkasan['dikembalikan'], [255, 243, 227]],
    ['SEDANG DIPINJAM', (string) $ringkasan['dipinjam'], [255, 255, 255]],
    ['TERLAMBAT', (string) $ringkasan['terlambat'], [255, 113, 113]],
];
$gap = 4.0;
$boxW = ($usableW - ($gap * 4)) / 5;
foreach ($kpiItems as $i => [$label, $val, $rgb]) {
    $bx = $margin + ($i * ($boxW + $gap));
    $pdf->brutalBox($bx, $y, $boxW, 15, $rgb, 0.9, 0.55);
    $pdf->setFont('Helvetica', 'B', 7.5);
    $pdf->text($bx + 3, $y + 5.5, $label);
    $pdf->setFont('Courier', 'B', 13);
    $pdf->text($bx + 3, $y + 12.2, $val);
}

$y += 21;

// Fungsi bantu menggambar header tabel transaksi saat halaman baru
$cols = [
    ['No', 10, 'C'],
    ['Kode Transaksi', 34, 'L'],
    ['Peminjam', 46, 'L'],
    ['Kode & Judul Buku', 85, 'L'],
    ['Qty', 12, 'C'],
    ['Tgl Pinjam', 24, 'L'],
    ['Jatuh Tempo', 24, 'L'],
    ['Tgl Kembali', 24, 'L'],
    ['Status', 14, 'C'],
];
// Sesuaikan total lebar agar persis $usableW (273 mm):
// 10+34+46+85+12+24+24+24+14 = 273

$drawTableHeader = function (float $yPos) use ($pdf, $margin, $usableW, $cols): float {
    $pdf->setFillColor(159, 160, 255);
    $pdf->setDrawColor(17, 17, 17);
    $pdf->setLineWidthMm(0.5);
    $pdf->rect($margin, $yPos, $usableW, 8, 'FD');

    $x = $margin;
    $pdf->setFont('Helvetica', 'B', 8);
    $pdf->setTextColor(17, 17, 17);
    foreach ($cols as $idx => [$title, $cw, $align]) {
        if ($idx > 0) {
            $pdf->line($x, $yPos, $x, $yPos + 8);
        }
        $pdf->textAligned($x + 1.5, $yPos + 5.3, $cw - 3, $title, $align);
        $x += $cw;
    }
    return $yPos + 8;
};

// Rekapitulasi singkat jika ada
if ($laporan['rekap']) {
    $pdf->setFont('Helvetica', 'B', 9.5);
    $pdf->text($margin, $y + 4, 'RINGKASAN PERIODE');
    $y += 6.5;

    $pdf->setFillColor(213, 232, 230);
    $pdf->setDrawColor(17, 17, 17);
    $pdf->setLineWidthMm(0.45);
    $pdf->rect($margin, $y, 160, 7, 'FD');
    $pdf->setFont('Helvetica', 'B', 8);
    $pdf->text($margin + 2.5, $y + 4.8, 'Keterangan');
    $pdf->text($margin + 102.5, $y + 4.8, 'Transaksi');
    $pdf->text($margin + 132.5, $y + 4.8, 'Eksemplar');
    $y += 7;

    foreach ($laporan['rekap'] as $rk) {
        if ($y + 6.5 > $maxY) {
            $pdf->addPage();
            $y = $margin;
        }
        $pdf->setFillColor(255, 255, 255);
        $pdf->rect($margin, $y, 160, 6.5, 'FD');
        $pdf->setFont('Helvetica', '', 8);
        $pdf->text($margin + 2.5, $y + 4.5, $pdf->truncateToWidth($rk['label'], 95));
        $pdf->text($margin + 102.5, $y + 4.5, (int) $rk['transaksi'] . 'x');
        $pdf->text($margin + 132.5, $y + 4.5, (int) $rk['eksemplar'] . ' eks');
        $y += 6.5;
    }
    $y += 7;
}

if ($y + 18 > $maxY) {
    $pdf->addPage();
    $y = $margin;
}

$pdf->setFont('Helvetica', 'B', 9.5);
$pdf->text($margin, $y + 4, 'RINCIAN TRANSAKSI PEMINJAMAN');
$y += 6.5;
$y = $drawTableHeader($y);

if (!$laporan['transaksi']) {
    $pdf->setFillColor(255, 255, 255);
    $pdf->setDrawColor(17, 17, 17);
    $pdf->rect($margin, $y, $usableW, 10, 'FD');
    $pdf->setFont('Helvetica', '', 9);
    $pdf->textAligned($margin, $y + 6.5, $usableW, 'Tidak ada transaksi peminjaman pada periode ini.', 'C');
    $y += 12;
} else {
    foreach ($laporan['transaksi'] as $idx => $row) {
        $stLabel = match ($row['status_aktual']) {
            'dikembalikan' => 'KEMBALI',
            'terlambat' => 'TELAT',
            default => 'PINJAM',
        };
        $bukuText = '[' . $row['kode_buku'] . '] ' . $row['judul_buku'];

        $pdf->setFont('Helvetica', '', 8);
        $bukuLines = $pdf->wrapText($bukuText, 81);
        $peminjamLines = $pdf->wrapText($row['nama_anggota'], 42);
        $maxLines = max(count($bukuLines), count($peminjamLines), 1);
        $rowH = max(7.0, ($maxLines * 4.2) + 2.8);

        if ($y + $rowH > $maxY) {
            $pdf->addPage();
            $y = $drawTableHeader($margin);
        }

        $bg = ($idx % 2 === 1) ? [255, 243, 227] : [255, 255, 255];
        $pdf->setFillColor($bg[0], $bg[1], $bg[2]);
        $pdf->setDrawColor(17, 17, 17);
        $pdf->setLineWidthMm(0.35);
        $pdf->rect($margin, $y, $usableW, $rowH, 'FD');

        $cells = [
            (string) ($idx + 1),
            $row['kode_peminjaman'],
            $peminjamLines,
            $bukuLines,
            (string) (int) $row['jumlah'],
            format_tanggal_id($row['tanggal_pinjam']),
            format_tanggal_id($row['tanggal_jatuh_tempo']),
            format_tanggal_id($row['tanggal_kembali']),
            $stLabel,
        ];

        $x = $margin;
        foreach ($cols as $cIdx => [$title, $cw, $align]) {
            if ($cIdx > 0) {
                $pdf->line($x, $y, $x, $y + $rowH);
            }
            $val = $cells[$cIdx];
            if ($cIdx === 1 || $cIdx === 4) {
                $pdf->setFont('Courier', 'B', 7.8);
            } elseif ($cIdx === 8) {
                $pdf->setFont('Helvetica', 'B', 7.5);
            } else {
                $pdf->setFont('Helvetica', '', 8);
            }

            if (is_array($val)) {
                foreach ($val as $lIdx => $lineTxt) {
                    $pdf->text($x + 1.5, $y + 4.5 + ($lIdx * 4.2), $lineTxt);
                }
            } else {
                $pdf->textAligned($x + 1.5, $y + 4.8, $cw - 3, $val, $align);
            }
            $x += $cw;
        }
        $y += $rowH;
    }
}

$pdf->output($laporan['slug_file'] . '.pdf', true);
