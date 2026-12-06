<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

wajib_login();

$selectedBukuId = filter_var($_GET['buku_id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'dipinjam', 'dikembalikan', 'terlambat'], true)) {
    $statusFilter = 'semua';
}

$daftarAnggota = $pdo->query('SELECT id, nama, email FROM anggota ORDER BY nama ASC')->fetchAll();
$daftarBuku = $pdo->query('SELECT id, kode, judul, stok FROM buku ORDER BY judul ASC')->fetchAll();

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(p.kode_peminjaman LIKE :q1 OR a.nama LIKE :q2 OR b.judul LIKE :q3 OR b.kode LIKE :q4)';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
    $params['q4'] = $like;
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
        b.kode AS kode_buku,
        b.judul AS judul_buku,
        u.nama_lengkap AS nama_petugas
    FROM peminjaman p
    JOIN anggota a ON a.id = p.anggota_id
    JOIN buku b ON b.id = p.buku_id
    LEFT JOIN users u ON u.id = p.petugas_id
";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarPeminjaman = $stmt->fetchAll();

$today = date('Y-m-d');
$defaultTempo = date('Y-m-d', strtotime('+7 days'));

render_header('Sirkulasi Peminjaman', 'peminjaman');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag sticker-tag-sage">SIRKULASI BUKU</span>
    <h1 class="page-title">Peminjaman &amp; Pengembalian</h1>
    <p class="page-subtitle">Catat peminjaman baru, cetak tanda peminjaman, dan kelola pengembalian buku.</p>
  </div>
  <a href="laporan.php" class="btn btn-white">Lihat Laporan PDF</a>
</div>

<div class="split-layout">
  <section class="card card-cyan">
    <h2 class="card-title">
      <span>Formulir Peminjaman</span>
      <span class="sticker-tag" style="margin:0;background:var(--surface)">BARU</span>
    </h2>
    <form method="post" action="simpan_peminjaman.php">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="field-label" for="anggota_id">Anggota Peminjam</label>
        <select id="anggota_id" name="anggota_id" required>
          <option value="">-- Pilih Anggota --</option>
          <?php foreach ($daftarAnggota as $a): ?>
            <option value="<?= (int) $a['id'] ?>">
              <?= aman($a['nama']) ?> (<?= aman($a['email']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="field-label" for="buku_id">Buku yang Dipinjam</label>
        <select id="buku_id" name="buku_id" required>
          <option value="">-- Pilih Buku --</option>
          <?php foreach ($daftarBuku as $b): ?>
            <?php $habis = (int) $b['stok'] <= 0; ?>
            <option value="<?= (int) $b['id'] ?>"
                    <?= $selectedBukuId === (int) $b['id'] ? 'selected' : '' ?>
                    <?= $habis ? 'disabled' : '' ?>>
              [<?= aman($b['kode']) ?>] <?= aman($b['judul']) ?> (Stok: <?= (int) $b['stok'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="field-label" for="jumlah">Jumlah (Eks)</label>
          <input id="jumlah" type="number" name="jumlah" min="1" value="1" required>
        </div>
        <div class="form-group">
          <label class="field-label" for="tanggal_pinjam">Tanggal Pinjam</label>
          <input id="tanggal_pinjam" type="date" name="tanggal_pinjam" value="<?= aman($today) ?>" required>
        </div>
      </div>

      <div class="form-group">
        <label class="field-label" for="tanggal_jatuh_tempo">Batas Kembali (Jatuh Tempo)</label>
        <input id="tanggal_jatuh_tempo" type="date" name="tanggal_jatuh_tempo" value="<?= aman($defaultTempo) ?>" required>
        <div class="quick-chips">
          <button type="button" class="chip-btn" onclick="setDurasiPinjam(3)">+3 Hari</button>
          <button type="button" class="chip-btn" onclick="setDurasiPinjam(7)">+7 Hari</button>
          <button type="button" class="chip-btn" onclick="setDurasiPinjam(14)">+14 Hari</button>
        </div>
      </div>

      <div class="form-group">
        <label class="field-label" for="catatan">Catatan (Opsional)</label>
        <input id="catatan" type="text" name="catatan" maxlength="255" placeholder="Mis. Keperluan tugas">
      </div>

      <button type="submit" class="btn btn-yellow" style="width:100%">Simpan &amp; Buat Tanda Peminjaman</button>
    </form>
  </section>

  <section>
    <div class="table-wrap">
      <div class="inline-toolbar">
        <form class="filter-bar" method="get" action="peminjaman.php" style="margin-bottom:0">
          <div class="form-group">
            <label class="field-label" for="q">Cari Kode / Peminjam / Buku</label>
            <input id="q" type="search" name="q" value="<?= aman($q) ?>" placeholder="Kode PJM, nama, atau judul...">
          </div>
          <div class="form-group" style="max-width:190px">
            <label class="field-label" for="status">Status</label>
            <select id="status" name="status">
              <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
              <option value="dipinjam" <?= $statusFilter === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
              <option value="terlambat" <?= $statusFilter === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
              <option value="dikembalikan" <?= $statusFilter === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
            </select>
          </div>
          <button type="submit" class="btn btn-cyan">Filter</button>
          <?php if ($q !== '' || $statusFilter !== 'semua'): ?>
            <a href="peminjaman.php" class="btn btn-white">Reset</a>
          <?php endif; ?>
        </form>
      </div>
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Peminjam</th>
            <th>Buku</th>
            <th>Qty</th>
            <th>Pinjam / Tempo</th>
            <th>Status</th>
            <th>Aksi &amp; Cetak</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($daftarPeminjaman as $row): ?>
          <?php
            $st = hitung_status_peminjaman($row);
            $labelStatus = match ($st) {
                'dikembalikan' => 'Dikembalikan',
                'terlambat' => 'Terlambat',
                default => 'Dipinjam',
            };
          ?>
          <tr>
            <td class="mono"><?= aman($row['kode_peminjaman']) ?></td>
            <td><strong><?= aman($row['nama_anggota']) ?></strong></td>
            <td>
              <span class="mono"><?= aman($row['kode_buku']) ?></span><br>
              <?= aman($row['judul_buku']) ?>
            </td>
            <td class="mono"><?= (int) $row['jumlah'] ?></td>
            <td>
              <div><?= format_tanggal_id($row['tanggal_pinjam']) ?></div>
              <small>Tempo: <?= format_tanggal_id($row['tanggal_jatuh_tempo']) ?></small>
              <?php if ($row['tanggal_kembali']): ?>
                <br><small>Kembali: <?= format_tanggal_id($row['tanggal_kembali']) ?></small>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge badge-<?= aman($st) ?>"><?= aman($labelStatus) ?></span>
            </td>
            <td>
              <div class="btn-group">
                <a class="btn btn-yellow btn-sm" href="cetak_peminjaman.php?id=<?= (int) $row['id'] ?>" target="_blank">Cetak</a>
                <a class="btn btn-white btn-sm" href="peminjaman_pdf.php?id=<?= (int) $row['id'] ?>">PDF</a>
                <?php if ($row['status'] === 'dipinjam'): ?>
                  <form method="post" action="kembalikan_peminjaman.php" style="margin:0"
                        onsubmit="return confirm('Tandai buku sudah dikembalikan?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                    <button type="submit" class="btn btn-cyan btn-sm">Kembalikan</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$daftarPeminjaman): ?>
          <tr>
            <td colspan="7" class="empty-goofy">
              <div class="empty-face"><?= ikon_svg('kosong', 34) ?></div><br>
              <strong>Belum ada transaksi peminjaman.</strong>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<script>
function setDurasiPinjam(hari) {
  var tglPinjam = document.getElementById('tanggal_pinjam').value;
  var base = tglPinjam ? new Date(tglPinjam + 'T00:00:00') : new Date();
  base.setDate(base.getDate() + hari);
  var y = base.getFullYear();
  var m = String(base.getMonth() + 1).padStart(2, '0');
  var d = String(base.getDate()).padStart(2, '0');
  document.getElementById('tanggal_jatuh_tempo').value = y + '-' + m + '-' + d;
}
</script>

<?php render_footer(); ?>
