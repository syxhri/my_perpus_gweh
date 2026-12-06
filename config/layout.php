<?php

require_once __DIR__ . '/auth.php';

function mascot_buku_svg(int $size = 34): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <rect x="8" y="10" width="44" height="46" rx="8" fill="#9FA0FF" stroke="#18181B" stroke-width="4"/>
      <rect x="14" y="16" width="42" height="40" rx="6" fill="#D5E8E6" stroke="#18181B" stroke-width="4"/>
      <circle cx="28" cy="31" r="5.5" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
      <circle cx="42" cy="31" r="5.5" fill="#FFFFFF" stroke="#18181B" stroke-width="3"/>
      <circle cx="29.5" cy="30" r="2.2" fill="#18181B"/>
      <circle cx="40.5" cy="32" r="2.2" fill="#18181B"/>
      <path d="M27 42C30 47 40 47 43 42" stroke="#18181B" stroke-width="3.5" stroke-linecap="round"/>
      <circle cx="21" cy="38" r="2.5" fill="#FF7171"/>
      <circle cx="49" cy="38" r="2.5" fill="#FF7171"/>
    </svg>';
}

function ikon_svg(string $nama, int $size = 24): string
{
    $paths = [
        'buku' => '
          <rect x="4" y="5" width="16" height="19" rx="3" fill="#FFF3E3" stroke="#18181B" stroke-width="2.3"/>
          <rect x="8" y="8" width="16" height="19" rx="3" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M12 13H20M12 17H18" stroke="#18181B" stroke-width="2.2" stroke-linecap="round"/>
        ',
        'rak' => '
          <rect x="4" y="5" width="20" height="18" rx="3" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M4 14H24" stroke="#18181B" stroke-width="2.3"/>
          <rect x="7" y="8" width="4" height="6" fill="#9FA0FF" stroke="#18181B" stroke-width="1.8"/>
          <rect x="12" y="7" width="4" height="7" fill="#FF7171" stroke="#18181B" stroke-width="1.8"/>
          <rect x="17" y="16" width="4" height="7" fill="#D5E8E6" stroke="#18181B" stroke-width="1.8"/>
        ',
        'pinjam' => '
          <rect x="4" y="7" width="13" height="15" rx="3" fill="#9FA0FF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M14 14H24M20 10L24 14L20 18" stroke="#18181B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
        ',
        'anggota' => '
          <circle cx="14" cy="14" r="10" fill="#FFF3E3" stroke="#18181B" stroke-width="2.3"/>
          <circle cx="11" cy="12" r="1.6" fill="#18181B"/>
          <circle cx="17" cy="12" r="1.6" fill="#18181B"/>
          <path d="M10 17C11.5 19.5 16.5 19.5 18 17" stroke="#18181B" stroke-width="2.3" stroke-linecap="round"/>
        ',
        'struk' => '
          <path d="M6 4H22V24L19 22L16 24L14 22L11 24L8 22L6 24V4Z" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3" stroke-linejoin="round"/>
          <path d="M10 10H18M10 14H18M10 18H15" stroke="#18181B" stroke-width="2.2" stroke-linecap="round"/>
        ',
        'centang' => '
          <circle cx="14" cy="14" r="10" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M9.5 14.5L12.8 17.8L19 10.5" stroke="#18181B" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        ',
        'alarm' => '
          <circle cx="14" cy="15" r="8.5" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M14 10.5V15L17 17" stroke="#18181B" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M6.5 7.5L9.5 5M21.5 7.5L18.5 5" stroke="#18181B" stroke-width="2.3" stroke-linecap="round"/>
        ',
        'tas' => '
          <rect x="6" y="9" width="16" height="14" rx="4" fill="#FFFFFF" stroke="#18181B" stroke-width="2.3"/>
          <path d="M10 9V7C10 5.3 11.3 4 13 4H15C16.7 4 18 5.3 18 7V9" stroke="#18181B" stroke-width="2.3"/>
          <path d="M6 15H22" stroke="#18181B" stroke-width="2.2"/>
          <circle cx="14" cy="15" r="1.8" fill="#FF7171" stroke="#18181B" stroke-width="1.5"/>
        ',
        'bintang' => '
          <path d="M14 3L16.8 10.2L24 11L18.5 16L20 23.5L14 19.5L8 23.5L9.5 16L4 11L11.2 10.2L14 3Z" fill="#9FA0FF" stroke="#18181B" stroke-width="2" stroke-linejoin="round"/>
        ',
        'kosong' => '
          <rect x="4" y="5" width="20" height="18" rx="4" fill="#FFF3E3" stroke="#18181B" stroke-width="2.2"/>
          <circle cx="10.5" cy="12.5" r="1.8" fill="#18181B"/>
          <circle cx="17.5" cy="12.5" r="1.8" fill="#18181B"/>
          <path d="M10 18.5C11.5 16.5 16.5 16.5 18 18.5" stroke="#18181B" stroke-width="2.2" stroke-linecap="round"/>
        ',
    ];

    $inner = $paths[$nama] ?? $paths['buku'];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' . $inner . '</svg>';
}

function render_header(string $judul, string $aktif = '', array $opsi = []): void
{
    $user = pengguna_saat_ini();
    $flash = flash_get();
    $hideNav = $opsi['hide_nav'] ?? false;
    $cssVer = @filemtime(__DIR__ . '/../public/assets/style.css') ?: 1;
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= aman($judul) ?> — Perpustakaan Mini</title>
  <link rel="stylesheet" href="assets/style.css?v=<?= $cssVer ?>">
</head>
<body>
<?php if (!$hideNav && $user): ?>
  <header class="topbar no-print">
    <div class="topbar-inner">
      <a href="index.php" class="brand">
        <span class="brand-mascot"><?= mascot_buku_svg(32) ?></span>
        <span class="brand-text-wrap">
          <span>PERPUS MINI</span>
          <span class="brand-sub">KATALOG &amp; SIRKULASI</span>
        </span>
      </a>
      <nav class="nav-links" aria-label="Navigasi utama">
        <a class="nav-link <?= $aktif === 'katalog' ? 'active' : '' ?>" href="index.php">Katalog Buku</a>
        <a class="nav-link <?= $aktif === 'anggota' ? 'active' : '' ?>" href="anggota.php">Anggota</a>
        <a class="nav-link <?= $aktif === 'peminjaman' ? 'active' : '' ?>" href="peminjaman.php">Peminjaman</a>
        <a class="nav-link <?= $aktif === 'laporan' ? 'active' : '' ?>" href="laporan.php">Laporan PDF</a>
      </nav>
      <div class="user-area">
        <span class="user-pill">
          <span class="inline-svg"><?= ikon_svg('anggota', 18) ?></span>
          <?= aman($user['nama_lengkap']) ?>
          <span class="role-tag"><?= aman($user['role']) ?></span>
        </span>
        <form method="post" action="logout.php" style="margin:0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-coral btn-sm">Keluar</button>
        </form>
      </div>
    </div>
  </header>
<?php endif; ?>
<main class="container">
<?php if ($flash): ?>
  <?php
    $alertClass = match ($flash['tipe'] ?? 'info') {
        'sukses', 'success' => 'alert-success',
        'galat', 'error' => 'alert-error',
        default => 'alert-info',
    };
    $alertPrefix = match ($flash['tipe'] ?? 'info') {
        'sukses', 'success' => 'Berhasil: ',
        'galat', 'error' => 'Gagal: ',
        default => 'Info: ',
    };
  ?>
  <div class="alert <?= $alertClass ?> no-print" role="status">
    <span><strong><?= $alertPrefix ?></strong><?= aman($flash['pesan'] ?? '') ?></span>
    <?php if (!empty($flash['cetak_id'])): ?>
      <span class="btn-group">
        <a class="btn btn-white btn-sm" href="cetak_peminjaman.php?id=<?= (int) $flash['cetak_id'] ?>" target="_blank">Cetak Tanda Peminjaman</a>
        <a class="btn btn-yellow btn-sm" href="peminjaman_pdf.php?id=<?= (int) $flash['cetak_id'] ?>">Download PDF</a>
      </span>
    <?php endif; ?>
  </div>
<?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
  <footer class="footer-note no-print">
    <span class="footer-brand">
      <span class="inline-svg"><?= ikon_svg('buku', 18) ?></span>
      <strong>PERPUSTAKAAN MINI</strong>
    </span>
    <span>Katalog, Anggota, Tanda Peminjaman &amp; Laporan PDF Harian/Bulanan/Tahunan</span>
  </footer>
</main>
</body>
</html>
    <?php
}
