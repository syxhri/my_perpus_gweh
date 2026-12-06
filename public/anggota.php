<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

wajib_login();

$q = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.nama,
        a.email,
        a.created_at,
        COALESCE(SUM(CASE WHEN p.status = 'dipinjam' THEN p.jumlah ELSE 0 END), 0) AS pinjaman_aktif,
        COUNT(p.id) AS total_transaksi
    FROM anggota a
    LEFT JOIN peminjaman p ON p.anggota_id = a.id
    WHERE a.nama LIKE :q_nama OR a.email LIKE :q_email
    GROUP BY a.id, a.nama, a.email, a.created_at
    ORDER BY a.id DESC
");
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt->execute(['q_nama' => $like, 'q_email' => $like]);
$anggota = $stmt->fetchAll();

render_header('Daftar Anggota', 'anggota');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag sticker-tag-sage">KEANGGOTAAN</span>
    <h1 class="page-title">Daftar Anggota</h1>
    <p class="page-subtitle">Data anggota perpustakaan beserta status peminjaman aktif.</p>
  </div>
  <a href="tambah_anggota.php" class="btn btn-yellow">+ Tambah Anggota</a>
</div>

<div class="table-wrap">
  <div class="inline-toolbar">
    <form class="filter-bar" method="get" action="anggota.php" style="margin-bottom:0">
      <div class="form-group">
        <label class="field-label" for="q">Cari Nama atau Email</label>
        <input id="q" type="search" name="q" value="<?= aman($q) ?>" placeholder="Cari nama atau email anggota...">
      </div>
      <button type="submit" class="btn btn-cyan">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="anggota.php" class="btn btn-white">Reset</a>
      <?php endif; ?>
    </form>
  </div>
  <table>
    <thead>
      <tr>
        <th>ID Anggota</th>
        <th>Nama Lengkap</th>
        <th>Email</th>
        <th>Pinjaman Aktif</th>
        <th>Total Riwayat</th>
        <th>Terdaftar</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($anggota as $item): ?>
      <?php $inisial = strtoupper(substr(trim($item['nama']), 0, 1) ?: '?'); ?>
      <tr>
        <td class="mono">AGT-<?= str_pad((string) $item['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td>
          <span class="avatar-doodle"><?= aman($inisial) ?></span>
          <strong><?= aman($item['nama']) ?></strong>
        </td>
        <td><?= aman($item['email']) ?></td>
        <td>
          <?php if ((int) $item['pinjaman_aktif'] > 0): ?>
            <span class="badge badge-dipinjam"><?= (int) $item['pinjaman_aktif'] ?> buku</span>
          <?php else: ?>
            <span class="badge badge-dikembalikan">0 aktif</span>
          <?php endif; ?>
        </td>
        <td class="mono"><?= (int) $item['total_transaksi'] ?>x</td>
        <td><?= format_tanggal_id($item['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$anggota): ?>
      <tr>
        <td colspan="6" class="empty-goofy">
          <div class="empty-face"><?= ikon_svg('kosong', 34) ?></div><br>
          <strong>Belum ada anggota yang ditemukan.</strong>
        </td>
      </tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php render_footer(); ?>
