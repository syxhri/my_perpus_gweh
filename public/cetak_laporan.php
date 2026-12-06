<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';
require __DIR__ . '/../config/laporan_helper.php';

$user = wajib_login();
$laporan = ambil_data_laporan($pdo, $_GET);
$ringkasan = $laporan['ringkasan'];

$queryExport = http_build_query([
    'jenis' => $laporan['jenis'],
    'tanggal' => $laporan['tanggal'],
    'bulan' => $laporan['bulan'],
    'tahun' => $laporan['tahun'],
    'status' => $laporan['status_filter'],
]);

render_header('Cetak ' . $laporan['label_periode'], 'laporan', ['hide_nav' => true]);
?>

<div class="page-head no-print" style="max-width:1080px;margin:0 auto 18px">
  <div>
    <span class="sticker-tag">PRATINJAU CETAK</span>
    <h1 class="page-title" style="font-size:1.5rem">Pratinjau Cetak Laporan</h1>
    <p class="page-subtitle"><?= aman($laporan['label_periode']) ?></p>
  </div>
  <div class="btn-group">
    <button type="button" class="btn btn-yellow" onclick="window.print()">Cetak / Save PDF</button>
    <a href="laporan_pdf.php?<?= aman($queryExport) ?>" class="btn btn-cyan">Download File PDF</a>
    <a href="laporan.php?<?= aman($queryExport) ?>" class="btn btn-white">&larr; Kembali</a>
  </div>
</div>

<article class="receipt-sheet" style="max-width:1080px">
  <div class="receipt-header">
    <div style="display:flex;align-items:center;gap:12px">
      <span class="brand-mascot"><?= mascot_buku_svg(32) ?></span>
      <div>
        <h2 style="margin:0 0 4px;font-family:var(--font-display);font-size:1.45rem">LAPORAN SIRKULASI PERPUSTAKAAN</h2>
        <div>Periode: <strong><?= aman($laporan['label_periode']) ?></strong> &bull; Filter Status: <strong><?= strtoupper(aman($laporan['status_filter'])) ?></strong></div>
      </div>
    </div>
    <div class="receipt-code-box">
      <div style="font-size:0.72rem;text-transform:uppercase">Dicetak Oleh</div>
      <div><?= aman($user['nama_lengkap']) ?></div>
      <div style="font-size:0.78rem;margin-top:4px"><?= date('d/m/Y H:i') ?></div>
    </div>
  </div>

  <section class="stats-strip" style="box-shadow:none;margin-bottom:18px">
    <div class="stat-item">
      <div>
        <div class="stat-label">Total Transaksi</div>
        <div class="stat-value"><?= $ringkasan['total_transaksi'] ?></div>
      </div>
    </div>
    <div class="stat-item">
      <div>
        <div class="stat-label">Total Eksemplar</div>
        <div class="stat-value"><?= $ringkasan['total_eksemplar'] ?></div>
      </div>
    </div>
    <div class="stat-item">
      <div>
        <div class="stat-label">Dikembalikan</div>
        <div class="stat-value"><?= $ringkasan['dikembalikan'] ?></div>
      </div>
    </div>
    <div class="stat-item">
      <div>
        <div class="stat-label">Terlambat</div>
        <div class="stat-value"><?= $ringkasan['terlambat'] ?></div>
      </div>
    </div>
    <div class="stat-item">
      <div>
        <div class="stat-label">Sedang Dipinjam</div>
        <div class="stat-value"><?= $ringkasan['dipinjam'] ?></div>
      </div>
    </div>
  </section>

  <?php if ($laporan['rekap']): ?>
    <div class="table-wrap" style="box-shadow:none;margin-bottom:18px">
      <table>
        <thead>
          <tr>
            <th><?= $laporan['jenis'] === 'tahunan' ? 'Rekap Bulan' : ($laporan['jenis'] === 'bulanan' ? 'Rekap Tanggal' : 'Rekap Buku') ?></th>
            <th>Jumlah Transaksi</th>
            <th>Total Eksemplar</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($laporan['rekap'] as $rk): ?>
          <tr>
            <td><strong><?= aman($rk['label']) ?></strong></td>
            <td class="mono"><?= (int) $rk['transaksi'] ?></td>
            <td class="mono"><?= (int) $rk['eksemplar'] ?> eks</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <div class="table-wrap table-report" style="box-shadow:none">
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
          <td><?= aman($row['nama_anggota']) ?></td>
          <td>[<?= aman($row['kode_buku']) ?>] <?= aman($row['judul_buku']) ?></td>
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
            <strong>Tidak ada transaksi pada periode ini.</strong>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="signature-grid">
    <div></div>
    <div class="signature-box">
      <div>Mengetahui, Petugas Perpustakaan</div>
      <div class="signature-space"></div>
      <div>( <?= aman($user['nama_lengkap']) ?> )</div>
    </div>
  </div>
</article>

<?php render_footer(); ?>
