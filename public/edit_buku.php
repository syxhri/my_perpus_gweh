<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

wajib_login();

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID tidak valid.');
}

$stmt = $pdo->prepare('SELECT id, kode, judul, penulis, penerbit, stok FROM buku WHERE id = :id');
$stmt->execute(['id' => $id]);
$buku = $stmt->fetch();
if (!$buku) {
    http_response_code(404);
    exit('Buku tidak ditemukan.');
}

$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifikasi_csrf();
    $kode = strtoupper(trim($_POST['kode'] ?? ''));
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);

    $buku = [
        'id' => $id,
        'kode' => $kode,
        'judul' => $judul,
        'penulis' => $penulis,
        'penerbit' => $penerbit,
        'stok' => $stok === false ? 0 : (int) $stok,
    ];

    if ($kode === '' || strlen($kode) > 20 || $judul === '' || strlen($judul) > 150 || $penulis === ''
        || strlen($penulis) > 100 || $penerbit === '' || strlen($penerbit) > 100 || $stok === false || $stok < 0) {
        $galat = 'Input tidak valid. Periksa kembali data buku.';
    } else {
        try {
            $up = $pdo->prepare('UPDATE buku SET kode=:kode, judul=:judul, penulis=:penulis, penerbit=:penerbit, stok=:stok WHERE id=:id');
            $up->execute([
                'kode' => $kode,
                'judul' => $judul,
                'penulis' => $penulis,
                'penerbit' => $penerbit,
                'stok' => $stok,
                'id' => $id,
            ]);
            flash_set('sukses', 'Data buku berhasil diperbarui.');
            header('Location: index.php', true, 303);
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $galat = 'Gagal menyimpan. Kode buku mungkin sudah digunakan.';
        }
    }
}

render_header('Edit Buku', 'katalog');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag sticker-tag-sage">EDIT DATA</span>
    <h1 class="page-title">Edit Data Buku</h1>
    <p class="page-subtitle">Perbarui informasi buku berkode <span class="mono"><?= aman($buku['kode']) ?></span>.</p>
  </div>
  <a href="index.php" class="btn btn-white">&larr; Kembali ke Katalog</a>
</div>

<?php if ($galat): ?>
  <div class="alert alert-error" role="alert"><span><strong>Gagal:</strong> <?= aman($galat) ?></span></div>
<?php endif; ?>

<section class="card card-cyan" style="max-width:620px">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $buku['id'] ?>">
    <div class="form-group">
      <label class="field-label" for="kode">Kode Buku</label>
      <input id="kode" type="text" name="kode" maxlength="20" required value="<?= aman($buku['kode']) ?>">
    </div>
    <div class="form-group">
      <label class="field-label" for="judul">Judul Buku</label>
      <input id="judul" type="text" name="judul" maxlength="150" required value="<?= aman($buku['judul']) ?>">
    </div>
    <div class="form-group">
      <label class="field-label" for="penulis">Penulis</label>
      <input id="penulis" type="text" name="penulis" maxlength="100" required value="<?= aman($buku['penulis']) ?>">
    </div>
    <div class="form-group">
      <label class="field-label" for="penerbit">Penerbit</label>
      <input id="penerbit" type="text" name="penerbit" maxlength="100" required value="<?= aman($buku['penerbit']) ?>">
    </div>
    <div class="form-group">
      <label class="field-label" for="stok">Stok</label>
      <input id="stok" type="number" name="stok" min="0" required value="<?= (int) $buku['stok'] ?>">
    </div>
    <div class="btn-group">
      <button type="submit" class="btn btn-yellow">Simpan Perubahan</button>
      <a href="index.php" class="btn btn-white">Batal</a>
    </div>
  </form>
</section>

<?php render_footer(); ?>
