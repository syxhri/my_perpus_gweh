<?php

/**
 * Memastikan tabel login (users) dan sirkulasi (peminjaman) tersedia
 * pada database perpustakaan_web yang sudah ada maupun baru.
 */
function ensure_schema(PDO $pdo): void
{
    static $sudahDicek = false;
    if ($sudahDicek) {
        return;
    }
    $sudahDicek = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            nama_lengkap VARCHAR(100) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS peminjaman (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode_peminjaman VARCHAR(30) NOT NULL UNIQUE,
            anggota_id INT NOT NULL,
            buku_id INT NOT NULL,
            petugas_id INT NULL,
            jumlah INT UNSIGNED NOT NULL DEFAULT 1,
            tanggal_pinjam DATE NOT NULL,
            tanggal_jatuh_tempo DATE NOT NULL,
            tanggal_kembali DATE NULL,
            status ENUM('dipinjam', 'dikembalikan') NOT NULL DEFAULT 'dipinjam',
            catatan VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_peminjaman_tanggal (tanggal_pinjam),
            INDEX idx_peminjaman_status (status),
            CONSTRAINT fk_peminjaman_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE RESTRICT,
            CONSTRAINT fk_peminjaman_buku FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE RESTRICT,
            CONSTRAINT fk_peminjaman_petugas FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $jumlahUser = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($jumlahUser === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, nama_lengkap, password_hash, role) VALUES (:username, :nama_lengkap, :password_hash, :role)'
        );
        $stmt->execute([
            'username' => 'admin',
            'nama_lengkap' => 'Administrator Perpustakaan',
            'password_hash' => password_hash('admin123', PASSWORD_BCRYPT),
            'role' => 'admin',
        ]);
        $stmt->execute([
            'username' => 'petugas',
            'nama_lengkap' => 'Petugas Sirkulasi',
            'password_hash' => password_hash('petugas123', PASSWORD_BCRYPT),
            'role' => 'petugas',
        ]);
    }
}
