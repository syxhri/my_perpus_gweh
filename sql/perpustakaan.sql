CREATE DATABASE IF NOT EXISTS perpustakaan_web
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE perpustakaan_web;

CREATE TABLE IF NOT EXISTS buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  judul VARCHAR(150) NOT NULL,
  penulis VARCHAR(100) NOT NULL,
  penerbit VARCHAR(100) NOT NULL DEFAULT '-',
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS anggota (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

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
);

-- Data awal agar aplikasi langsung bisa diuji
INSERT IGNORE INTO buku (kode, judul, penulis, penerbit, stok) VALUES
  ('BK001', 'Pemrograman Web dengan PHP', 'Budi Santoso', 'Informatika', 5),
  ('BK002', 'Basis Data MySQL', 'Siti Aminah', 'Andi Offset', 3),
  ('BK003', 'Dasar-Dasar HTML dan CSS', 'Andi Pratama', 'Elex Media', 7);

INSERT IGNORE INTO anggota (nama, email) VALUES
  ('fals fadel', 'fadel@example.com'),
  ('Dedi Kurniawan', 'dedi@example.com');

-- Akun bawaan: admin / admin123 dan petugas / petugas123
INSERT IGNORE INTO users (username, nama_lengkap, password_hash, role) VALUES
  ('admin', 'Administrator Perpustakaan', '$2y$10$lCbU98q/llo/.Qm2jHu3PecLGTZiTy/thiy9guEroeKDv43.AYcxy', 'admin'),
  ('petugas', 'Petugas Sirkulasi', '$2y$10$ANuqKd3OG.aqAZTvPq415.oYrfZv/old3TbNnClvIjlq.XPkplfKm', 'petugas');
