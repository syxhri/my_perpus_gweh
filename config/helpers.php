<?php

function aman(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function mulai_sesi_aman(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function flash_set(string $tipe, string $pesan, array $extra = []): void
{
    mulai_sesi_aman();
    $_SESSION['flash'] = array_merge(['tipe' => $tipe, 'pesan' => $pesan], $extra);
}

function flash_get(): ?array
{
    mulai_sesi_aman();
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function nama_bulan_id(int $bulan): string
{
    $nama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return $nama[$bulan] ?? '-';
}

function format_tanggal_id(?string $tanggal): string
{
    if ($tanggal === null || $tanggal === '') {
        return '-';
    }
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = (int) date('j', $ts);
    $m = (int) date('n', $ts);
    $y = date('Y', $ts);
    return sprintf('%02d %s %s', $d, $bulan[$m] ?? '', $y);
}

function hitung_status_peminjaman(array $row): string
{
    if (($row['status'] ?? '') === 'dikembalikan') {
        return 'dikembalikan';
    }
    $jatuhTempo = $row['tanggal_jatuh_tempo'] ?? '';
    if ($jatuhTempo !== '' && $jatuhTempo < date('Y-m-d')) {
        return 'terlambat';
    }
    return 'dipinjam';
}
