<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

wajib_login();

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare(
    'SELECT id, kode, judul, penulis, penerbit, stok
     FROM buku
     WHERE judul LIKE :q_judul OR kode LIKE :q_kode OR penulis LIKE :q_penulis
     ORDER BY id DESC'
);
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt->execute([
    'q_judul' => $like,
    'q_kode' => $like,
    'q_penulis' => $like,
]);
$daftarBuku = $stmt->fetchAll();

$totalJudul = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totalStok = (int) $pdo->query('SELECT COALESCE(SUM(stok), 0) FROM buku')->fetchColumn();
$sedangDipinjam = (int) $pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE status = 'dipinjam'")->fetchColumn();
$totalAnggota = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();

render_header('Katalog Buku', 'katalog');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag sticker-tag-blue">KATALOG PERPUSTAKAAN</span>
    <h1 class="page-title">Katalog Buku</h1>
    <p class="page-subtitle">Kelola koleksi buku, pantau stok tersedia, dan catat peminjaman.</p>
  </div>
  <div class="btn-group">
    <a href="peminjaman.php" class="btn btn-cyan">+ Buat Peminjaman</a>
    <a href="laporan.php" class="btn btn-white">Laporan PDF</a>
  </div>
</div>

<section class="stats-strip">
  <div class="stat-item">
    <div>
      <div class="stat-label">Judul Buku</div>
      <div class="stat-value"><?= $totalJudul ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('buku', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Stok Tersedia</div>
      <div class="stat-value"><?= $totalStok ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('rak', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Sedang Dipinjam</div>
      <div class="stat-value"><?= $sedangDipinjam ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('pinjam', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Anggota Terdaftar</div>
      <div class="stat-value"><?= $totalAnggota ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('anggota', 22) ?></span>
  </div>
</section>

<div class="split-layout">
  <section class="card card-yellow">
    <h2 class="card-title">
      <span>Tambah Buku Baru</span>
      <span class="sticker-tag" style="margin:0;background:var(--surface)">BARU</span>
    </h2>
    <form method="post" action="simpan_buku.php">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="field-label" for="kode">Kode Buku</label>
        <input id="kode" type="text" name="kode" maxlength="20" required placeholder="Mis. BK004">
      </div>
      <div class="form-group">
        <label class="field-label" for="judul">Judul Buku</label>
        <input id="judul" type="text" name="judul" maxlength="150" required placeholder="Masukkan judul buku">
      </div>
      <div class="form-group">
        <label class="field-label" for="penulis">Penulis</label>
        <input id="penulis" type="text" name="penulis" maxlength="100" required placeholder="Masukkan nama penulis">
      </div>
      <div class="form-group">
        <label class="field-label" for="penerbit">Penerbit</label>
        <input id="penerbit" type="text" name="penerbit" maxlength="100" required placeholder="Masukkan nama penerbit">
      </div>
      <div class="form-group">
        <label class="field-label" for="stok">Jumlah Stok</label>
        <input id="stok" type="number" name="stok" min="0" value="1" required>
      </div>
      <button type="submit" class="btn btn-dark" style="width:100%">Simpan Buku</button>
    </form>
  </section>

  <section>
    <div class="table-wrap">
      <div class="inline-toolbar">
        <form class="filter-bar" method="get" action="index.php" style="margin-bottom:0">
          <div class="form-group">
            <label class="field-label" for="q">Cari Buku (Kode / Judul / Penulis)</label>
            <input id="q" type="search" name="q" value="<?= aman($q) ?>" placeholder="Ketik kata kunci pencarian...">
          </div>
          <button type="submit" class="btn btn-cyan">Cari</button>
          <?php if ($q !== ''): ?>
            <a href="index.php" class="btn btn-white">Reset</a>
          <?php endif; ?>
        </form>
      </div>
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Judul</th>
            <th>Penulis</th>
            <th>Penerbit</th>
            <th>Stok</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($daftarBuku as $buku): ?>
          <tr>
            <td class="mono"><?= aman($buku['kode']) ?></td>
            <td><strong><?= aman($buku['judul']) ?></strong></td>
            <td><?= aman($buku['penulis']) ?></td>
            <td><?= aman($buku['penerbit']) ?></td>
            <td>
              <?php if ((int) $buku['stok'] > 0): ?>
                <span class="badge badge-stok-ok"><?= (int) $buku['stok'] ?> eks</span>
              <?php else: ?>
                <span class="badge badge-stok-habis">Habis</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="btn-group">
                <?php if ((int) $buku['stok'] > 0): ?>
                  <a class="btn btn-yellow btn-sm" href="peminjaman.php?buku_id=<?= (int) $buku['id'] ?>">Pinjam</a>
                <?php endif; ?>
                <a class="btn btn-white btn-sm" href="edit_buku.php?id=<?= (int) $buku['id'] ?>">Edit</a>
                <form method="post" action="hapus_buku.php" style="margin:0"
                      onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $buku['id'] ?>">
                  <button type="submit" class="btn btn-coral btn-sm">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$daftarBuku): ?>
          <tr>
            <td colspan="6" class="empty-goofy">
              <div class="empty-face"><?= ikon_svg('kosong', 34) ?></div><br>
              <strong>Tidak ada buku yang ditemukan.</strong>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<?php render_footer(); ?>
