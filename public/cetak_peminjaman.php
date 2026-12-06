<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';
require __DIR__ . '/../config/peminjaman_helper.php';

wajib_login();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID peminjaman tidak valid.');
}

$data = ambil_detail_peminjaman($pdo, $id);
if (!$data) {
    http_response_code(404);
    exit('Transaksi peminjaman tidak ditemukan.');
}

$st = $data['status_aktual'];
render_header('Tanda Peminjaman ' . $data['kode_peminjaman'], 'peminjaman', ['hide_nav' => true]);
?>

<div class="page-head no-print" style="max-width:820px;margin:0 auto 18px">
  <div>
    <span class="sticker-tag sticker-tag-sage">TANDA PEMINJAMAN</span>
    <h1 class="page-title" style="font-size:1.5rem">Pratinjau Tanda Peminjaman</h1>
    <p class="page-subtitle">Cetak langsung lewat browser atau unduh sebagai file PDF.</p>
  </div>
  <div class="btn-group">
    <button type="button" class="btn btn-yellow" onclick="window.print()">Cetak / Print PDF</button>
    <a href="peminjaman_pdf.php?id=<?= (int) $data['id'] ?>" class="btn btn-cyan">Download PDF</a>
    <a href="peminjaman.php" class="btn btn-white">&larr; Kembali</a>
  </div>
</div>

<article class="receipt-sheet">
  <div class="receipt-header">
    <div style="display:flex;align-items:center;gap:12px">
      <span class="brand-mascot"><?= mascot_buku_svg(32) ?></span>
      <div>
        <h2 style="margin:0 0 4px;font-family:var(--font-display);font-size:1.45rem">TANDA BUKTI PEMINJAMAN BUKU</h2>
        <div>Perpustakaan Mini &mdash; Kartu Sirkulasi Resmi</div>
      </div>
    </div>
    <div class="receipt-code-box">
      <div style="font-size:0.72rem;text-transform:uppercase">Nomor Transaksi</div>
      <div style="font-size:1.1rem"><?= aman($data['kode_peminjaman']) ?></div>
      <div style="margin-top:6px">
        <span class="badge badge-<?= aman($st) ?>"><?= strtoupper(aman($st)) ?></span>
      </div>
    </div>
  </div>

  <div class="receipt-grid">
    <div class="receipt-panel">
      <h3>Data Peminjam</h3>
      <div><strong>Nama:</strong> <?= aman($data['nama_anggota']) ?></div>
      <div><strong>ID Kartu:</strong> <span class="mono">AGT-<?= str_pad((string) $data['anggota_id'], 4, '0', STR_PAD_LEFT) ?></span></div>
      <div><strong>Email:</strong> <?= aman($data['email_anggota']) ?></div>
    </div>

    <div class="receipt-panel">
      <h3>Waktu Sirkulasi</h3>
      <div><strong>Tanggal Pinjam:</strong> <?= format_tanggal_id($data['tanggal_pinjam']) ?></div>
      <div><strong>Batas Kembali:</strong> <?= format_tanggal_id($data['tanggal_jatuh_tempo']) ?></div>
      <div><strong>Tanggal Kembali:</strong> <?= $data['tanggal_kembali'] ? format_tanggal_id($data['tanggal_kembali']) : 'Belum dikembalikan' ?></div>
    </div>
  </div>

  <div class="table-wrap" style="box-shadow:none;margin-bottom:16px">
    <table>
      <thead>
        <tr>
          <th>Kode Buku</th>
          <th>Judul Buku</th>
          <th>Penulis</th>
          <th>Penerbit</th>
          <th>Jumlah</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="mono"><?= aman($data['kode_buku']) ?></td>
          <td><strong><?= aman($data['judul_buku']) ?></strong></td>
          <td><?= aman($data['penulis_buku']) ?></td>
          <td><?= aman($data['penerbit_buku']) ?></td>
          <td class="mono"><?= (int) $data['jumlah'] ?> eks</td>
        </tr>
      </tbody>
    </table>
  </div>

  <?php if ($data['catatan'] !== ''): ?>
    <div class="card card-muted" style="box-shadow:none;padding:12px 14px;margin-bottom:16px">
      <strong>Catatan:</strong> <?= aman($data['catatan']) ?>
    </div>
  <?php endif; ?>

  <p style="font-size:0.86rem;margin:0">
    <strong>Ketentuan:</strong> Harap menjaga kondisi buku dan mengembalikannya sebelum atau tepat pada tanggal batas kembali.
    Tanda bukti ini wajib dibawa saat pengembalian buku.
  </p>

  <div class="signature-grid">
    <div class="signature-box">
      <div><strong>Peminjam</strong></div>
      <div class="signature-space"></div>
      <div>( <?= aman($data['nama_anggota']) ?> )</div>
    </div>
    <div class="signature-box">
      <div><strong>Petugas Perpustakaan</strong></div>
      <div class="signature-space"></div>
      <div>( <?= aman($data['nama_petugas'] ?: 'Petugas') ?> )</div>
    </div>
  </div>
</article>

<?php render_footer(); ?>
