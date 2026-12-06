<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';
require __DIR__ . '/../config/laporan_helper.php';

wajib_login();

$laporan = ambil_data_laporan($pdo, $_GET);
$jenis = $laporan['jenis'];
$ringkasan = $laporan['ringkasan'];

$queryExport = http_build_query([
    'jenis' => $laporan['jenis'],
    'tanggal' => $laporan['tanggal'],
    'bulan' => $laporan['bulan'],
    'tahun' => $laporan['tahun'],
    'status' => $laporan['status_filter'],
]);

$tahunSekarang = (int) date('Y');

render_header('Laporan PDF', 'laporan');
?>

<div class="page-head">
  <div>
    <span class="sticker-tag">LAPORAN SIRKULASI</span>
    <h1 class="page-title">Laporan Peminjaman</h1>
    <p class="page-subtitle">Periode aktif: <strong><?= aman($laporan['label_periode']) ?></strong></p>
  </div>
  <div class="btn-group">
    <a href="cetak_laporan.php?<?= aman($queryExport) ?>" target="_blank" class="btn btn-white">Cetak / Print PDF</a>
    <a href="laporan_pdf.php?<?= aman($queryExport) ?>" class="btn btn-yellow">Download File PDF</a>
  </div>
</div>

<div class="tabs">
  <a class="tab-btn <?= $jenis === 'harian' ? 'active' : '' ?>" href="laporan.php?jenis=harian&amp;tanggal=<?= aman($laporan['tanggal']) ?>&amp;status=<?= aman($laporan['status_filter']) ?>">Laporan Harian</a>
  <a class="tab-btn <?= $jenis === 'bulanan' ? 'active' : '' ?>" href="laporan.php?jenis=bulanan&amp;bulan=<?= (int) $laporan['bulan'] ?>&amp;tahun=<?= (int) $laporan['tahun'] ?>&amp;status=<?= aman($laporan['status_filter']) ?>">Laporan Bulanan</a>
  <a class="tab-btn <?= $jenis === 'tahunan' ? 'active' : '' ?>" href="laporan.php?jenis=tahunan&amp;tahun=<?= (int) $laporan['tahun'] ?>&amp;status=<?= aman($laporan['status_filter']) ?>">Laporan Tahunan</a>
</div>

<section class="card" style="margin-bottom:20px">
  <form class="filter-bar" method="get" action="laporan.php" style="margin-bottom:0">
    <input type="hidden" name="jenis" value="<?= aman($jenis) ?>">

    <?php if ($jenis === 'harian'): ?>
      <div class="form-group">
        <label class="field-label" for="tanggal">Pilih Tanggal</label>
        <input id="tanggal" type="date" name="tanggal" value="<?= aman($laporan['tanggal']) ?>" required>
      </div>
    <?php elseif ($jenis === 'bulanan'): ?>
      <div class="form-group">
        <label class="field-label" for="bulan">Bulan</label>
        <select id="bulan" name="bulan">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $laporan['bulan'] === $m ? 'selected' : '' ?>><?= aman(nama_bulan_id($m)) ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="field-label" for="tahun">Tahun</label>
        <select id="tahun" name="tahun">
          <?php for ($y = $tahunSekarang + 1; $y >= $tahunSekarang - 6; $y--): ?>
            <option value="<?= $y ?>" <?= $laporan['tahun'] === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    <?php else: ?>
      <div class="form-group">
        <label class="field-label" for="tahun">Pilih Tahun</label>
        <select id="tahun" name="tahun">
          <?php for ($y = $tahunSekarang + 1; $y >= $tahunSekarang - 8; $y--): ?>
            <option value="<?= $y ?>" <?= $laporan['tahun'] === $y ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    <?php endif; ?>

    <div class="form-group">
      <label class="field-label" for="status">Filter Status</label>
      <select id="status" name="status">
        <option value="semua" <?= $laporan['status_filter'] === 'semua' ? 'selected' : '' ?>>Semua Status</option>
        <option value="dipinjam" <?= $laporan['status_filter'] === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
        <option value="terlambat" <?= $laporan['status_filter'] === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
        <option value="dikembalikan" <?= $laporan['status_filter'] === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
      </select>
    </div>

    <button type="submit" class="btn btn-dark">Tampilkan</button>
  </form>
</section>

<section class="stats-strip">
  <div class="stat-item">
    <div>
      <div class="stat-label">Total Transaksi</div>
      <div class="stat-value"><?= $ringkasan['total_transaksi'] ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('struk', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Total Eksemplar</div>
      <div class="stat-value"><?= $ringkasan['total_eksemplar'] ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('buku', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Dikembalikan</div>
      <div class="stat-value"><?= $ringkasan['dikembalikan'] ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('centang', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Terlambat</div>
      <div class="stat-value"><?= $ringkasan['terlambat'] ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('alarm', 22) ?></span>
  </div>
  <div class="stat-item">
    <div>
      <div class="stat-label">Sedang Dipinjam</div>
      <div class="stat-value"><?= $ringkasan['dipinjam'] ?></div>
    </div>
    <span class="stat-icon"><?= ikon_svg('tas', 22) ?></span>
  </div>
</section>

<?php if ($laporan['rekap']): ?>
  <section class="table-wrap">
    <div class="inline-toolbar">
      <strong>
        <?= $jenis === 'tahunan' ? 'Rekapitulasi Per Bulan' : ($jenis === 'bulanan' ? 'Rekapitulasi Per Tanggal' : 'Rekapitulasi Buku Dipinjam') ?>
      </strong>
    </div>
    <table>
      <thead>
        <tr>
          <th><?= $jenis === 'tahunan' ? 'Bulan' : ($jenis === 'bulanan' ? 'Tanggal' : 'Buku') ?></th>
          <th>Jumlah Transaksi</th>
          <th>Total Eksemplar</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($laporan['rekap'] as $rk): ?>
        <tr>
          <td><strong><?= aman($rk['label']) ?></strong></td>
          <td class="mono"><?= (int) $rk['transaksi'] ?> transaksi</td>
          <td class="mono"><?= (int) $rk['eksemplar'] ?> eks</td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>

<section>
  <h2 class="card-title" style="margin-bottom:12px">Rincian Transaksi Peminjaman</h2>
  <div class="table-wrap table-report">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Kode</th>
          <th>Peminjam</th>
          <th>Buku</th>
          <th>Qty</th>
          <th>Tgl Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Tgl Kembali</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($laporan['transaksi'] as $idx => $row): ?>
        <?php $st = $row['status_aktual']; ?>
        <tr>
          <td class="mono"><?= $idx + 1 ?></td>
          <td class="mono"><?= aman($row['kode_peminjaman']) ?></td>
          <td><strong><?= aman($row['nama_anggota']) ?></strong></td>
          <td><span class="mono"><?= aman($row['kode_buku']) ?></span> &mdash; <?= aman($row['judul_buku']) ?></td>
          <td class="mono"><?= (int) $row['jumlah'] ?></td>
          <td><?= format_tanggal_id($row['tanggal_pinjam']) ?></td>
          <td><?= format_tanggal_id($row['tanggal_jatuh_tempo']) ?></td>
          <td><?= format_tanggal_id($row['tanggal_kembali']) ?></td>
          <td><span class="badge badge-<?= aman($st) ?>"><?= strtoupper(aman($st)) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$laporan['transaksi']): ?>
        <tr>
          <td colspan="9" class="empty-goofy">
            <div class="empty-face"><?= ikon_svg('kosong', 34) ?></div><br>
            <strong>Belum ada transaksi peminjaman pada periode ini.</strong>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php render_footer(); ?>
