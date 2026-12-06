<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/layout.php';

if (pengguna_saat_ini()) {
    header('Location: index.php', true, 303);
    exit;
}

$galat = '';
$username = '';
$info = (($_GET['status'] ?? '') === 'logout') ? 'Anda berhasil keluar dari sistem.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifikasi_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $galat = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, nama_lengkap, password_hash, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'nama_lengkap' => $user['nama_lengkap'],
                'role' => $user['role'],
            ];
            flash_set('sukses', 'Selamat datang, ' . $user['nama_lengkap'] . '.');
            header('Location: index.php', true, 303);
            exit;
        }
        $galat = 'Username atau password salah.';
    }
}
$cssVer = @filemtime(__DIR__ . '/assets/style.css') ?: 1;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Masuk Sistem — Perpustakaan Mini</title>
  <link rel="stylesheet" href="assets/style.css?v=<?= $cssVer ?>">
</head>
<body>
  <div class="login-wrap">
    <div class="login-box">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
        <span class="sticker-tag">AKSES PETUGAS</span>
        <span class="sticker-tag sticker-tag-sage">PERPUS MINI</span>
      </div>

      <div class="login-banner">
        <div class="brand-mascot" style="width:62px;height:62px;flex-shrink:0">
          <?= mascot_buku_svg(48) ?>
        </div>
        <div>
          <h1 class="page-title" style="font-size:1.65rem">Login Perpustakaan</h1>
          <p class="page-subtitle" style="margin-top:4px;font-size:0.88rem">Masuk untuk mengelola katalog, peminjaman, cetak tanda bukti, dan laporan PDF.</p>
        </div>
      </div>

      <?php if ($info): ?>
        <div class="alert alert-info" role="status"><span><?= aman($info) ?></span></div>
      <?php endif; ?>

      <?php if ($galat): ?>
        <div class="alert alert-error" role="alert"><span><strong>Gagal:</strong> <?= aman($galat) ?></span></div>
      <?php endif; ?>

      <form method="post" action="login.php">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="field-label" for="username">Username</label>
          <input id="username" type="text" name="username" value="<?= aman($username) ?>" maxlength="50" required autofocus autocomplete="username" placeholder="Masukkan username">
        </div>
        <div class="form-group">
          <label class="field-label" for="password">Password</label>
          <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
        </div>
        <button type="submit" class="btn btn-yellow" style="width:100%;padding:12px;font-size:1rem">Masuk ke Sistem &rarr;</button>
      </form>

      <div class="demo-creds">
        <strong>Akun Demo Bawaan:</strong><br>
        <span class="mono">admin</span> / <span class="mono">admin123</span> (Admin)<br>
        <span class="mono">petugas</span> / <span class="mono">petugas123</span> (Petugas)
      </div>
    </div>
  </div>
</body>
</html>
