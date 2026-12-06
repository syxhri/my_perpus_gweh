<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

wajib_login();

$galatMap = [
    'kosong' => 'Nama dan email wajib diisi.',
    'email' => 'Format email tidak valid.',
    'duplikat' => 'Email sudah terdaftar.',
];
$galat = $galatMap[$_GET['galat'] ?? ''] ?? '';

render_header('Tambah Anggota', 'anggota');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag sticker-tag-blue">ANGGOTA BARU</span>
    <h1 class="page-title">Tambah Anggota</h1>
    <p class="page-subtitle">Daftarkan anggota baru agar dapat meminjam buku perpustakaan.</p>
  </div>
  <a href="anggota.php" class="btn btn-white">&larr; Kembali ke Daftar Anggota</a>
</div>

<?php if ($galat): ?>
  <div class="alert alert-error" role="alert"><span><strong>Gagal:</strong> <?= aman($galat) ?></span></div>
<?php endif; ?>

<section class="card card-cyan" style="max-width:560px">
  <form method="post" action="simpan_anggota.php">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="field-label" for="nama">Nama Lengkap</label>
      <input id="nama" type="text" name="nama" maxlength="100" required placeholder="Masukkan nama lengkap">
    </div>
    <div class="form-group">
      <label class="field-label" for="email">Alamat Email</label>
      <input id="email" type="email" name="email" maxlength="150" required placeholder="nama@contoh.com">
    </div>
    <div class="btn-group">
      <button type="submit" class="btn btn-yellow">Simpan Anggota</button>
      <a href="anggota.php" class="btn btn-white">Batal</a>
    </div>
  </form>
</section>

<?php render_footer(); ?>
