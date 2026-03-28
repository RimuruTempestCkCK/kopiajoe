-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Mar 2026 pada 17.12
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kopiajoe`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `qty` int(11) DEFAULT 0,
  `harga_beli` decimal(15,2) DEFAULT 0.00,
  `harga_jual` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `nama_barang`, `qty`, `harga_beli`, `harga_jual`) VALUES
(1, 'Coklat Susu', 4867, 8000.00, 12000.00),
(2, 'Kopi Susu Butter', 4994, 8000.00, 12000.00),
(3, 'Matcha', 4998, 8000.00, 12000.00),
(4, 'Kopi Susu Strong', 4999, 8000.00, 12000.00),
(10, 'hehe', 778, 8.00, 9.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `outlets`
--

CREATE TABLE `outlets` (
  `id_outlet` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_outlet` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `last_location_update` date DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `outlets`
--

INSERT INTO `outlets` (`id_outlet`, `user_id`, `nama_outlet`, `alamat`, `last_location_update`, `latitude`, `longitude`, `created_at`) VALUES
(14, 15, 'Outlet 1', 'kos andre', '2026-01-04', -0.952819, 100.469767, '2025-12-13 16:42:17'),
(15, 16, 'Outlet 2', 'Simpang Haru', NULL, -0.936798, 100.391983, '2025-12-13 16:42:24'),
(16, 17, 'Outlet 3', 'Depan RS Hermina', NULL, -0.917213, 100.360571, '2025-12-13 16:42:39'),
(17, 18, 'Outlet 4', 'UNidha', '2025-12-23', 1.117389, 104.018739, '2025-12-13 16:42:45'),
(18, 19, 'Outlet 5', 'NULL', NULL, NULL, NULL, '2025-12-13 16:42:57'),
(19, 20, 'Outlet 6', 'NULL', NULL, NULL, NULL, '2025-12-13 16:43:03'),
(20, 21, 'Outlet 7', 'NULL', NULL, NULL, NULL, '2025-12-13 16:43:13'),
(21, 22, 'Outlet 8', 'NULL', NULL, NULL, NULL, '2025-12-13 16:43:18'),
(22, 23, 'Outlet 9', 'NULL', NULL, NULL, NULL, '2025-12-13 16:43:22'),
(23, 24, 'Outlet 10', 'NULL', NULL, NULL, NULL, '2025-12-13 16:43:36'),
(24, 28, 'Outlet 11', NULL, NULL, NULL, NULL, '2025-12-16 00:25:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengantaran_stok`
--

CREATE TABLE `pengantaran_stok` (
  `id_pengantaran` int(11) NOT NULL,
  `id_outlet` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah_kirim` int(11) NOT NULL,
  `status` enum('menunggu','dikirim','diterima','ditolak') DEFAULT 'menunggu',
  `catatan_admin` text DEFAULT NULL,
  `tanggal_kirim` datetime DEFAULT NULL,
  `tanggal_terima` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengantaran_stok`
--

INSERT INTO `pengantaran_stok` (`id_pengantaran`, `id_outlet`, `id_barang`, `jumlah_kirim`, `status`, `catatan_admin`, `tanggal_kirim`, `tanggal_terima`, `created_at`) VALUES
(1, 14, 2, 40, 'diterima', NULL, '2025-12-21 23:29:20', '2025-12-21 23:39:16', '2025-12-21 15:51:32'),
(2, 14, 2, 40, 'diterima', NULL, '2025-12-21 23:37:20', '2025-12-21 23:37:55', '2025-12-21 15:55:08'),
(3, 14, 2, 40, 'diterima', NULL, '2025-12-21 23:11:05', '2025-12-21 23:37:53', '2025-12-21 16:03:22'),
(4, 14, 2, 40, 'diterima', NULL, '2025-12-21 23:37:19', '2025-12-21 23:37:50', '2025-12-21 16:14:55'),
(5, 14, 3, 40, 'diterima', NULL, '2025-12-21 23:37:18', '2025-12-21 23:37:58', '2025-12-21 16:25:44'),
(6, 16, 1, 40, 'diterima', NULL, '2025-12-22 00:46:07', '2025-12-22 00:46:36', '2025-12-21 17:45:38'),
(7, 16, 1, 17, 'diterima', NULL, '2025-12-22 00:54:29', '2025-12-22 00:54:58', '2025-12-21 17:54:14'),
(8, 16, 1, 1, 'diterima', NULL, NULL, '2025-12-22 01:00:27', '2025-12-21 17:59:27'),
(9, 16, 1, 1, 'diterima', NULL, '2025-12-22 01:01:07', '2025-12-22 01:01:26', '2025-12-21 18:00:52'),
(10, 16, 1, 2, 'diterima', NULL, '2025-12-22 01:28:05', '2025-12-22 01:28:21', '2025-12-21 18:27:47'),
(11, 14, 1, 4, 'diterima', NULL, '2026-01-04 05:41:58', '2026-01-04 06:21:59', '2026-01-03 22:21:36'),
(12, 14, 2, 15, 'diterima', NULL, '2026-01-04 05:42:04', '2026-01-04 06:23:46', '2026-01-03 22:33:23'),
(13, 14, 4, 20, 'ditolak', 'kau sudah lelah, cepat pulang.', NULL, NULL, '2026-01-03 22:45:15');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok`
--

CREATE TABLE `stok` (
  `id_stok` int(11) NOT NULL,
  `id_outlet` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `qty` int(11) DEFAULT 0,
  `min_qty` int(11) DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stok`
--

INSERT INTO `stok` (`id_stok`, `id_outlet`, `id_barang`, `qty`, `min_qty`) VALUES
(21, 14, 1, 44, 20),
(22, 15, 1, 50, 20),
(23, 14, 4, 25, 20),
(24, 17, 1, 3, 20),
(25, 17, 2, 3, 20),
(26, 16, 1, 23, 20),
(27, 14, 2, 163, 20),
(28, 14, 3, 42, 20);

-- --------------------------------------------------------

--
-- Struktur dari tabel `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `outlet_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transactions`
--

INSERT INTO `transactions` (`id`, `outlet_id`, `item_name`, `quantity`, `amount`, `created_at`) VALUES
(45, 14, 'Coklat Susu', 2, 24000.00, '2025-12-13 15:46:08'),
(46, 14, 'Coklat Susu', 3, 36000.00, '2025-12-14 16:02:06'),
(47, 14, 'Coklat Susu', 4, 48000.00, '2025-12-15 13:17:56'),
(50, 14, 'Coklat Susu', 2, 24000.00, '2025-12-17 08:03:04'),
(51, 14, 'Coklat Susu', 23, 276000.00, '2025-12-21 20:06:15');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(50) NOT NULL,
  `role` enum('penjaga','admin','petugas','headadmin') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(2, '', 'admin01', 'admin01', 'admin', '2025-12-06 13:31:17'),
(3, 'Andre', 'petugas1', 'petugas1', 'petugas', '2025-12-06 13:31:17'),
(4, '', 'head01', 'head01', 'headadmin', '2025-12-06 13:31:17'),
(9, '', 'admin02', 'admin02', 'admin', '2025-12-09 22:14:46'),
(10, '', 'petugas02', 'petugas02', 'petugas', '2025-12-09 22:14:46'),
(11, '', 'head02', 'head02', 'headadmin', '2025-12-09 22:14:46'),
(15, 'Orang Pertama', 'pertama', 'pertama', 'penjaga', '2025-12-13 16:37:20'),
(16, 'Orang Kedua', 'kedua', 'kedua', 'penjaga', '2025-12-13 16:37:38'),
(17, 'Orang Ketiga', 'ketiga', 'ketiga', 'penjaga', '2025-12-13 16:38:01'),
(18, 'Orang Keempat', 'keempat', 'keempat', 'penjaga', '2025-12-13 16:38:20'),
(19, 'Orang Kelima', 'kelima', 'kelima', 'penjaga', '2025-12-13 16:38:32'),
(20, 'Orang Keenam', 'keenam', 'keenam', 'penjaga', '2025-12-13 16:38:42'),
(21, 'Orang Ketujuh', 'ketujuh', 'ketujuh', 'penjaga', '2025-12-13 16:38:58'),
(22, 'Orang Kedelapan', 'kedelapan', 'kedelapan', 'penjaga', '2025-12-13 16:39:39'),
(23, 'Orang Kesembilan', 'kesembilan', 'kesembilan', 'penjaga', '2025-12-13 16:39:58'),
(24, 'Orang Kesepuluh', 'kesepuluh', 'kesepuluh', 'penjaga', '2025-12-13 16:40:44'),
(27, 'uwiwhsjwads', 'uwu2', 'uwue', 'penjaga', '2025-12-16 00:19:02'),
(28, 'asdas', 'asdsa', 'asds', 'penjaga', '2025-12-16 00:23:12');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `nama_barang` (`nama_barang`);

--
-- Indeks untuk tabel `outlets`
--
ALTER TABLE `outlets`
  ADD PRIMARY KEY (`id_outlet`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `pengantaran_stok`
--
ALTER TABLE `pengantaran_stok`
  ADD PRIMARY KEY (`id_pengantaran`),
  ADD KEY `id_outlet` (`id_outlet`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `stok`
--
ALTER TABLE `stok`
  ADD PRIMARY KEY (`id_stok`),
  ADD UNIQUE KEY `stok_unique` (`id_outlet`,`id_barang`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indeks untuk tabel `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `outlets`
--
ALTER TABLE `outlets`
  MODIFY `id_outlet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT untuk tabel `pengantaran_stok`
--
ALTER TABLE `pengantaran_stok`
  MODIFY `id_pengantaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `stok`
--
ALTER TABLE `stok`
  MODIFY `id_stok` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT untuk tabel `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `outlets`
--
ALTER TABLE `outlets`
  ADD CONSTRAINT `outlets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengantaran_stok`
--
ALTER TABLE `pengantaran_stok`
  ADD CONSTRAINT `pengantaran_stok_ibfk_1` FOREIGN KEY (`id_outlet`) REFERENCES `outlets` (`id_outlet`),
  ADD CONSTRAINT `pengantaran_stok_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`);

--
-- Ketidakleluasaan untuk tabel `stok`
--
ALTER TABLE `stok`
  ADD CONSTRAINT `stok_ibfk_1` FOREIGN KEY (`id_outlet`) REFERENCES `outlets` (`id_outlet`) ON DELETE CASCADE,
  ADD CONSTRAINT `stok_ibfk_2` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
