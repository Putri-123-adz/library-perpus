CREATE DATABASE IF NOT EXISTS `digilib2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `digilib2`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

DROP TABLE IF EXISTS `log_aktivitas`;
DROP TABLE IF EXISTS `pinjam`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `pengguna`;

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','anggota') NOT NULL DEFAULT 'anggota',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `buku` (
  `id_buku` int(11) NOT NULL AUTO_INCREMENT,
  `isbn` varchar(20) DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `pengarang` varchar(100) NOT NULL,
  `penerbit` varchar(100) DEFAULT NULL,
  `tahun_terbit` year(4) DEFAULT NULL,
  `kategori` varchar(100) NOT NULL,
  `jumlah_total` int(11) NOT NULL DEFAULT 0,
  `jumlah_tersedia` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `file_pdf` varchar(300) DEFAULT NULL,
  `cover_buku` varchar(300) DEFAULT NULL,
  `cover` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_buku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pinjam` (
  `id_pinjam` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `status` enum('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
  PRIMARY KEY (`id_pinjam`),
  KEY `idx_pinjam_pengguna` (`id_pengguna`),
  KEY `idx_pinjam_buku` (`id_buku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_pengguna` int(11) NOT NULL,
  `aktifitas` varchar(255) NOT NULL,
  `ip_address` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `idx_log_pengguna` (`id_pengguna`),
  KEY `idx_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'admin', 'putriputri155698@gmail.com', 'admin', 'admin', 'aktif', '2026-06-09 21:21:25'),
(3, 'putri', 'paz@gmail.com', 'Yayang2001', 'anggota', 'aktif', '2026-06-09 16:25:23');

INSERT INTO `buku` (`id_buku`, `isbn`, `judul`, `pengarang`, `penerbit`, `tahun_terbit`, `kategori`, `jumlah_total`, `jumlah_tersedia`, `created_at`, `file_pdf`, `cover_buku`, `cover`) VALUES
(1, '978-623-7764-22-9', 'Buku Seri Pendidikan Karakter Ulang Tahun Keysha', 'Novita Iryanthie S.Pd', 'Cemerlang', '2023', 'Umum', 7, 7, '2026-06-16 13:09:48', '1776756413_jurnal.pdf', '1781590188_buku.webp', NULL);

INSERT INTO `log_aktivitas` (`id_log`, `id_pengguna`, `aktifitas`, `ip_address`, `created_at`) VALUES
(1, 1, 'Database awal digilib2 siap digunakan', '127.0.0.1', '2026-06-16 18:31:00');

ALTER TABLE `pengguna` AUTO_INCREMENT = 4;
ALTER TABLE `buku` AUTO_INCREMENT = 2;
ALTER TABLE `pinjam` AUTO_INCREMENT = 1;
ALTER TABLE `log_aktivitas` AUTO_INCREMENT = 2;
