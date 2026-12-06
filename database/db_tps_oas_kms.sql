-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 04:00 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_tps_oas_kms`
--

-- --------------------------------------------------------

--
-- Table structure for table `article_tag_map`
--

CREATE TABLE `article_tag_map` (
  `id_map` int(11) NOT NULL,
  `id_article` int(11) NOT NULL,
  `id_tag` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id_brand` int(11) NOT NULL,
  `nama_brand` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id_brand`, `nama_brand`) VALUES
(1, 'Logitech'),
(2, 'Asus'),
(3, 'PaperOne');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Elektronik & Komputer'),
(2, 'Perlengkapan Kantor');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id_department` int(11) NOT NULL,
  `kode_dept` varchar(20) NOT NULL,
  `nama_dept` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id_department`, `kode_dept`, `nama_dept`) VALUES
(1, 'DEPT-MGT', 'Manajemen & Operasional'),
(2, 'DEPT-TPS', 'Penjualan & Kasir (TPS)'),
(3, 'DEPT-OAS', 'Administrasi & Arsip (OAS)');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id_document` int(11) NOT NULL,
  `nomor_dokumen` varchar(100) NOT NULL,
  `judul_dokumen` varchar(200) NOT NULL,
  `jenis_dokumen` enum('Surat Masuk','Surat Keluar','Nota Dinas','Laporan TPS','SOP','Lainnya') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `id_uploader` int(11) NOT NULL,
  `id_department` int(11) DEFAULT NULL,
  `id_sale` int(11) DEFAULT NULL,
  `status_dokumen` enum('Draft','Menunggu Persetujuan','Disetujui','Diarsipkan') NOT NULL DEFAULT 'Draft',
  `tanggal_dokumen` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_dispositions`
--

CREATE TABLE `document_dispositions` (
  `id_disposition` int(11) NOT NULL,
  `id_document` int(11) NOT NULL,
  `dari_user` int(11) NOT NULL,
  `kepada_user` int(11) NOT NULL,
  `instruksi` text NOT NULL,
  `status_disposisi` enum('Terkirim','Dibaca','Ditindaklanjuti','Selesai') NOT NULL DEFAULT 'Terkirim',
  `waktu_kirim` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dss_criteria`
--

CREATE TABLE `dss_criteria` (
  `id_criteria` int(11) NOT NULL,
  `kode_kriteria` varchar(20) NOT NULL,
  `nama_kriteria` varchar(100) NOT NULL,
  `modul_sumber` enum('TPS','OAS','KMS','MIS') NOT NULL,
  `bobot` decimal(5,4) NOT NULL DEFAULT 0.2500,
  `tipe_atribut` enum('benefit','cost') NOT NULL DEFAULT 'benefit',
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dss_criteria`
--

INSERT INTO `dss_criteria` (`id_criteria`, `kode_kriteria`, `nama_kriteria`, `modul_sumber`, `bobot`, `tipe_atribut`, `deskripsi`) VALUES
(1, 'K1', 'Kecepatan Penjualan / Permintaan', 'TPS', 0.3500, 'benefit', 'Total kuantitas terjual pada transaksi TPS'),
(2, 'K2', 'Tekanan Stok Kritis', 'TPS', 0.3000, 'cost', 'Semakin rendah sisa stok, semakin tinggi urgensi restock'),
(3, 'K3', 'Margin Keuntungan Produk', 'MIS', 0.2000, 'benefit', 'Selisih harga jual terhadap harga beli'),
(4, 'K4', 'Kesiapan Panduan / SOP KMS', 'KMS', 0.1500, 'benefit', 'Ketersediaan artikel/SOP terkait produk di KMS');

-- --------------------------------------------------------

--
-- Table structure for table `dss_decisions`
--

CREATE TABLE `dss_decisions` (
  `id_decision` int(11) NOT NULL,
  `id_recommendation` int(11) DEFAULT NULL,
  `id_user` int(11) NOT NULL,
  `id_task_oas` int(11) DEFAULT NULL,
  `judul_keputusan` varchar(200) NOT NULL,
  `skenario_parameter` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skenario_parameter`)),
  `catatan_manajer` text DEFAULT NULL,
  `status_keputusan` enum('Dipertimbangkan','Disetujui','Dieksekusi','Ditolak') NOT NULL DEFAULT 'Disetujui',
  `diputuskan_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dss_recommendations`
--

CREATE TABLE `dss_recommendations` (
  `id_recommendation` int(11) NOT NULL,
  `jenis_keputusan` enum('RESTOCK_PRODUK','PRIORITAS_TUGAS_OAS','PERBAIKAN_KMS') NOT NULL,
  `id_produk` int(11) DEFAULT NULL,
  `id_task` int(11) DEFAULT NULL,
  `id_article` int(11) DEFAULT NULL,
  `judul_alternatif` varchar(200) NOT NULL,
  `skor_saw` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `tingkat_prioritas` enum('Rendah','Sedang','Tinggi','Kritis') NOT NULL DEFAULT 'Sedang',
  `rekomendasi_tindakan` text NOT NULL,
  `dihitung_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `eis_executive_directives`
--

CREATE TABLE `eis_executive_directives` (
  `id_directive` int(11) NOT NULL,
  `kode_arahan` varchar(30) NOT NULL,
  `judul_arahan` varchar(180) NOT NULL,
  `isi_arahan` text NOT NULL,
  `perspektif_bsc` enum('KEUANGAN','PELANGGAN','PROSES_INTERNAL','PEMBELAJARAN_KMS') NOT NULL DEFAULT 'PROSES_INTERNAL',
  `prioritas` enum('Normal','Tinggi','Kritis') NOT NULL DEFAULT 'Tinggi',
  `target_selesai` datetime NOT NULL,
  `status_arahan` enum('Aktif','Dalam Proses','Tercapai','Dibatalkan') NOT NULL DEFAULT 'Aktif',
  `id_eksekutif` int(11) NOT NULL,
  `id_memo_oas` int(11) DEFAULT NULL,
  `id_task_oas` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `eis_strategic_targets`
--

CREATE TABLE `eis_strategic_targets` (
  `id_target` int(11) NOT NULL,
  `kode_kpi` varchar(30) NOT NULL,
  `nama_kpi` varchar(150) NOT NULL,
  `perspektif_bsc` enum('KEUANGAN','PELANGGAN','PROSES_INTERNAL','PEMBELAJARAN_KMS') NOT NULL,
  `nilai_target` decimal(15,2) NOT NULL,
  `ambang_waspada` decimal(15,2) NOT NULL,
  `satuan` varchar(20) NOT NULL DEFAULT '%',
  `periode` varchar(30) NOT NULL DEFAULT 'Bulanan',
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `eis_strategic_targets`
--

INSERT INTO `eis_strategic_targets` (`id_target`, `kode_kpi`, `nama_kpi`, `perspektif_bsc`, `nilai_target`, `ambang_waspada`, `satuan`, `periode`, `updated_by`, `updated_at`) VALUES
(1, 'BSC-FIN-01', 'Margin Laba Kotor Katalog (MIS)', 'KEUANGAN', 25.00, 18.00, '%', 'Bulanan', 1, '2026-12-07 03:56:49'),
(2, 'BSC-CUS-01', 'Ketersediaan Stok Aman Produk (TPS)', 'PELANGGAN', 90.00, 75.00, '%', 'Harian', 1, '2026-12-07 03:56:49'),
(3, 'BSC-INT-01', 'Rasio Penyelesaian Tugas & Arsip (OAS)', 'PROSES_INTERNAL', 85.00, 65.00, '%', 'Mingguan', 1, '2026-12-07 03:56:49'),
(4, 'BSC-LRN-01', 'Cakupan Dokumentasi SOP Produk (KMS)', 'PEMBELAJARAN_KMS', 80.00, 50.00, '%', 'Bulanan', 1, '2026-12-07 03:56:49');

-- --------------------------------------------------------

--
-- Table structure for table `es_consultations`
--

CREATE TABLE `es_consultations` (
  `id_consultation` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `mode_inferensi` enum('AUTO_SCAN','INTERACTIVE') NOT NULL DEFAULT 'AUTO_SCAN',
  `fakta_input_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`fakta_input_json`)),
  `hasil_diagnosis_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`hasil_diagnosis_json`)),
  `cf_tertinggi` decimal(4,3) NOT NULL DEFAULT 0.000,
  `status_tindak_lanjut` enum('Belum Dieksekusi','Dieksekusi') NOT NULL DEFAULT 'Belum Dieksekusi',
  `waktu_konsultasi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `es_consultations`
--

INSERT INTO `es_consultations` (`id_consultation`, `id_user`, `mode_inferensi`, `fakta_input_json`, `hasil_diagnosis_json`, `cf_tertinggi`, `status_tindak_lanjut`, `waktu_konsultasi`) VALUES
(1, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:42'),
(2, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:46'),
(3, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:47'),
(4, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:47'),
(5, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:47'),
(6, 1, 'AUTO_SCAN', '{\"tps\":{\"total_produk\":3,\"stok_kritis_count\":1,\"produk_kritis_nama\":[\"Laptop Asus Vivobook 14\"],\"total_transaksi\":0,\"total_omzet\":0},\"oas\":{\"open_tasks\":3,\"open_restock_tasks\":3,\"tugas_overdue\":3,\"dokumen_menunggu\":0},\"kms\":{\"artikel_published\":1,\"produk_tanpa_artikel\":3,\"feedback_belum_verifikasi\":0},\"mis\":{\"rata_rata_margin_persen\":20.47,\"rasio_penyelesaian_tugas\":0},\"dss\":{\"prioritas_kritis_count\":0,\"skor_saw_tertinggi\":0}}', '[{\"id_rule\":4,\"kode_rule\":\"R04\",\"nama_rule\":\"Bottleneck Administrasi & Keterlambatan Tugas OAS\",\"domain_modul\":\"OAS\",\"hipotesis\":\"Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.\",\"rekomendasi_aksi\":\"Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.\",\"aksi_otomatis_tipe\":\"CREATE_OAS_MEMO\",\"cf_pakar\":0.9,\"cf_hasil\":0.9,\"persentase_keyakinan\":90,\"jejak_penalaran\":[{\"fakta\":\"oas.tugas_overdue\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]},{\"id_rule\":2,\"kode_rule\":\"R02\",\"nama_rule\":\"Kesenjangan Pengetahuan Produk (Missing SOP di KMS)\",\"domain_modul\":\"KMS\",\"hipotesis\":\"Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.\",\"rekomendasi_aksi\":\"Terbitkan artikel panduan SOP\\/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.\",\"aksi_otomatis_tipe\":\"CREATE_KMS_DRAFT\",\"cf_pakar\":0.85,\"cf_hasil\":0.85,\"persentase_keyakinan\":85,\"jejak_penalaran\":[{\"fakta\":\"tps.total_produk\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"},{\"fakta\":\"kms.produk_tanpa_artikel\",\"nilai_aktual\":3,\"operator\":\">\",\"ambang_pakar\":0,\"status\":\"TERPENUHI\"}]}]', 0.900, 'Belum Dieksekusi', '2026-12-06 20:52:48');

-- --------------------------------------------------------

--
-- Table structure for table `es_rules`
--

CREATE TABLE `es_rules` (
  `id_rule` int(11) NOT NULL,
  `kode_rule` varchar(20) NOT NULL,
  `nama_rule` varchar(150) NOT NULL,
  `domain_modul` enum('TPS','OAS','KMS','MIS','DSS','TERPADU') NOT NULL DEFAULT 'TERPADU',
  `kondisi_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`kondisi_json`)),
  `hipotesis` varchar(255) NOT NULL,
  `rekomendasi_aksi` text NOT NULL,
  `aksi_otomatis_tipe` enum('CREATE_OAS_TASK','CREATE_OAS_MEMO','CREATE_KMS_DRAFT','LOG_ALERT') NOT NULL DEFAULT 'CREATE_OAS_TASK',
  `cf_pakar` decimal(3,2) NOT NULL DEFAULT 0.85,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `es_rules`
--

INSERT INTO `es_rules` (`id_rule`, `kode_rule`, `nama_rule`, `domain_modul`, `kondisi_json`, `hipotesis`, `rekomendasi_aksi`, `aksi_otomatis_tipe`, `cf_pakar`, `is_active`, `created_at`) VALUES
(1, 'R01', 'Risiko Kehabisan Stok Tanpa Tindak Lanjut Pengadaan', 'TPS', '[{\"fact\":\"tps.stok_kritis_count\",\"operator\":\">\",\"value\":0},{\"fact\":\"oas.open_restock_tasks\",\"operator\":\"==\",\"value\":0}]', 'Terdeteksi produk berstok kritis (<= 5 unit) yang belum memiliki tiket restock aktif di OAS.', 'Segera buat tugas restock prioritas tinggi di modul OAS dan kirim memo persetujuan pengadaan ke Manajer.', 'CREATE_OAS_TASK', 0.95, 1, '2026-12-07 03:29:44'),
(2, 'R02', 'Kesenjangan Pengetahuan Produk (Missing SOP di KMS)', 'KMS', '[{\"fact\":\"tps.total_produk\",\"operator\":\">\",\"value\":0},{\"fact\":\"kms.produk_tanpa_artikel\",\"operator\":\">\",\"value\":0}]', 'Terdapat produk aktif di katalog TPS yang belum memiliki dokumentasi SOP atau panduan teknis di KMS.', 'Terbitkan artikel panduan SOP/FAQ produk pada modul KMS untuk mencegah kesalahan pelayanan kasir.', 'CREATE_KMS_DRAFT', 0.85, 1, '2026-12-07 03:29:44'),
(3, 'R03', 'Anomali Margin Keuntungan Katalog (MIS)', 'MIS', '[{\"fact\":\"mis.rata_rata_margin_persen\",\"operator\":\"<\",\"value\":20}]', 'Rata-rata margin keuntungan katalog berada di bawah ambang sehat perusahaan (< 20%).', 'Evaluasi struktur harga jual produk atau negosiasi ulang harga beli pemasok melalui memo evaluasi MIS.', 'CREATE_OAS_MEMO', 0.88, 1, '2026-12-07 03:29:44'),
(4, 'R04', 'Bottleneck Administrasi & Keterlambatan Tugas OAS', 'OAS', '[{\"fact\":\"oas.tugas_overdue\",\"operator\":\">\",\"value\":0}]', 'Terdapat penugasan operasional OAS yang melewati tenggat waktu dan berpotensi menghambat alur kerja.', 'Lakukan eskalasi memo prioritas tinggi kepada pelaksana tugas dan jadwalkan evaluasi harian.', 'CREATE_OAS_MEMO', 0.90, 1, '2026-12-07 03:29:44'),
(5, 'R05', 'Validasi Solusi KMS Tertunda pada Item Prioritas DSS', 'DSS', '[{\"fact\":\"dss.prioritas_kritis_count\",\"operator\":\">\",\"value\":0},{\"fact\":\"kms.feedback_belum_verifikasi\",\"operator\":\">\",\"value\":0}]', 'Terdapat item berisiko kritis pada perhitungan DSS sekaligus solusi lapangan di KMS yang belum diverifikasi.', 'Manajer perlu memverifikasi solusi KMS terkait dan mengeksekusi rekomendasi prioritas tertinggi dari DSS.', 'CREATE_OAS_TASK', 0.87, 1, '2026-12-07 03:29:44'),
(6, 'R06', 'Krisis Operasional Lintas Modul Terpadu', 'TERPADU', '[{\"fact\":\"tps.stok_kritis_count\",\"operator\":\">\",\"value\":0},{\"fact\":\"oas.dokumen_menunggu\",\"operator\":\">\",\"value\":0},{\"fact\":\"kms.produk_tanpa_artikel\",\"operator\":\">\",\"value\":0}]', 'Terjadi hambatan simultan pada rantai pasok (TPS), persetujuan arsip (OAS), dan dokumentasi standar (KMS).', 'Aktifkan protokol pemulihan terpadu: selesaikan persetujuan dokumen OAS, restock produk kritis, dan lengkapi SOP KMS.', 'CREATE_OAS_MEMO', 0.96, 1, '2026-12-07 03:29:44');

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_articles`
--

CREATE TABLE `knowledge_articles` (
  `id_article` int(11) NOT NULL,
  `id_kms_category` int(11) NOT NULL,
  `id_author` int(11) NOT NULL,
  `id_produk` int(11) DEFAULT NULL,
  `id_document` int(11) DEFAULT NULL,
  `kode_artikel` varchar(30) NOT NULL,
  `judul_artikel` varchar(200) NOT NULL,
  `ringkasan` text DEFAULT NULL,
  `konten_pengetahuan` longtext NOT NULL,
  `tipe_pengetahuan` enum('Explicit','Tacit','SOP','FAQ') NOT NULL DEFAULT 'Explicit',
  `status_publikasi` enum('Draft','Review','Published','Archived') NOT NULL DEFAULT 'Draft',
  `jumlah_dilihat` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `knowledge_articles`
--

INSERT INTO `knowledge_articles` (`id_article`, `id_kms_category`, `id_author`, `id_produk`, `id_document`, `kode_artikel`, `judul_artikel`, `ringkasan`, `konten_pengetahuan`, `tipe_pengetahuan`, `status_publikasi`, `jumlah_dilihat`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL, 'KMS-2026-821', 'Cara menangani pelanggan cerewet', 'Tetap senyum dan hiraukan', 'Tetap senyum dan hiraukan', 'SOP', 'Published', 0, '2026-11-30 09:52:21', '2026-11-30 09:52:21');

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_categories`
--

CREATE TABLE `knowledge_categories` (
  `id_kms_category` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `knowledge_categories`
--

INSERT INTO `knowledge_categories` (`id_kms_category`, `nama_kategori`, `deskripsi`) VALUES
(1, 'SOP & Panduan Operasional', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_feedbacks`
--

CREATE TABLE `knowledge_feedbacks` (
  `id_feedback` int(11) NOT NULL,
  `id_article` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 5,
  `komentar` text NOT NULL,
  `is_verified_solution` tinyint(1) NOT NULL DEFAULT 0,
  `waktu_komentar` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_revisions`
--

CREATE TABLE `knowledge_revisions` (
  `id_revision` int(11) NOT NULL,
  `id_article` int(11) NOT NULL,
  `edited_by` int(11) NOT NULL,
  `nomor_versi` varchar(20) NOT NULL,
  `catatan_perubahan` text NOT NULL,
  `konten_sebelumnya` longtext NOT NULL,
  `waktu_revisi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `knowledge_tags`
--

CREATE TABLE `knowledge_tags` (
  `id_tag` int(11) NOT NULL,
  `nama_tag` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aksi` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu_log` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `memos`
--

CREATE TABLE `memos` (
  `id_memo` int(11) NOT NULL,
  `id_pengirim` int(11) NOT NULL,
  `subjek` varchar(150) NOT NULL,
  `isi_pesan` text NOT NULL,
  `prioritas` enum('Rendah','Normal','Tinggi') NOT NULL DEFAULT 'Normal',
  `waktu_kirim` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `memo_recipients`
--

CREATE TABLE `memo_recipients` (
  `id_recipient` int(11) NOT NULL,
  `id_memo` int(11) NOT NULL,
  `id_penerima` int(11) NOT NULL,
  `status_baca` enum('Belum Dibaca','Sudah Dibaca') NOT NULL DEFAULT 'Belum Dibaca',
  `waktu_baca` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id_payment` int(11) NOT NULL,
  `id_sale` int(11) NOT NULL,
  `metode_bayar` enum('Tunai','Kartu Debit','Kartu Kredit','Qris','Transfer Bank') NOT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `kembalian` decimal(12,2) NOT NULL DEFAULT 0.00,
  `waktu_bayar` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id_produk` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `id_brand` int(11) DEFAULT NULL,
  `kode_sku` varchar(50) NOT NULL,
  `nama_produk` varchar(255) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `deskripsi_produk` text DEFAULT NULL,
  `kata_kunci` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id_produk`, `id_kategori`, `id_brand`, `kode_sku`, `nama_produk`, `harga_beli`, `harga_jual`, `stok`, `deskripsi_produk`, `kata_kunci`) VALUES
(1, 1, 1, 'SKU-ELK-001', 'Mouse Wireless Logitech M331', 165000.00, 225000.00, 18, NULL, NULL),
(2, 1, 2, 'SKU-ELK-002', 'Laptop Asus Vivobook 14', 6800000.00, 7650000.00, 4, NULL, NULL),
(3, 2, 3, 'SKU-ATK-001', 'Kertas HVS A4 80gsm (1 Rim)', 42000.00, 55000.00, 35, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_role` int(11) NOT NULL,
  `nama_role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_role`, `nama_role`) VALUES
(1, 'Manajer / Admin'),
(2, 'Kasir / Staf TPS'),
(3, 'Staf OAS'),
(4, 'Pembeli / User');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id_sale` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `no_invoice` varchar(50) NOT NULL,
  `tanggal_transaksi` datetime NOT NULL DEFAULT current_timestamp(),
  `total_belanja` decimal(12,2) NOT NULL,
  `pajak` decimal(12,2) NOT NULL DEFAULT 0.00,
  `diskon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(12,2) NOT NULL,
  `status_transaksi` enum('Pending','Completed','Cancelled') NOT NULL DEFAULT 'Completed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id_item` int(11) NOT NULL,
  `id_sale` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `kuantitas` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `id_schedule` int(11) NOT NULL,
  `id_pembuat` int(11) NOT NULL,
  `judul_agenda` varchar(150) NOT NULL,
  `lokasi_atau_link` varchar(200) DEFAULT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime NOT NULL,
  `kategori_agenda` enum('Rapat Internal','Evaluasi Penjualan','Stock Opname','Lainnya') NOT NULL DEFAULT 'Rapat Internal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('5YLw0sOMwmBuqNvpuo3Kxz2G8yRHueYBFMFnrQPO', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJBZE1sVWtsNFFCNFFPWjZnQmd5c1lmckdpM3ZqZllIVTlxZDE3cWxQIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796590355),
('nmMcpN7AWnhPcHnZGRhqknbKVYckDYW5DYjf6M7Q', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJQblpjaGg0d1BNVHJXZk16b2dXSlpkZXpZR1N4V0Z5MkNGRGtFSFdKIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796033066),
('ugCAMAxVGtwg3Ki7d6dtXZNLcV9jblYtbKaRPJfm', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.149.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36', 'eyJfdG9rZW4iOiJmS2FFRnhpNFk4STg3ZVhZZk56S0kwZWdYaWdFUk9TNW5JS2s2QjZzIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1796590297);

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id_task` int(11) NOT NULL,
  `judul_task` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `ditugaskan_oleh` int(11) NOT NULL,
  `ditugaskan_kepada` int(11) NOT NULL,
  `id_produk` int(11) DEFAULT NULL,
  `tenggat_waktu` datetime NOT NULL,
  `status_task` enum('Baru','Dikerjakan','Selesai','Batal') NOT NULL DEFAULT 'Baru'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id_task`, `judul_task`, `deskripsi`, `ditugaskan_oleh`, `ditugaskan_kepada`, `id_produk`, `tenggat_waktu`, `status_task`) VALUES
(1, 'Restock', 'Restok', 1, 1, NULL, '2026-12-01 09:33:00', 'Baru'),
(2, 'Restock', 'Restok', 1, 2, NULL, '2026-12-01 09:51:00', 'Baru'),
(3, 'Restock Produk: Laptop Asus Vivobook 14', 'Stok produk SKU-ELK-002 tersisa 4 unit.', 1, 1, 2, '2026-12-02 10:04:00', 'Baru');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `id_role` int(11) NOT NULL,
  `id_department` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_aktif` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `id_role`, `id_department`, `username`, `password`, `nama_lengkap`, `email`, `no_telepon`, `alamat`, `status_aktif`) VALUES
(1, 1, 1, 'manajer', '$2y$12$ccq8i7ESE1IbnoZ3z/Wdl.RADXN8zsIG4TBTi0s0cF50q4X4LGQKa', 'Budi Santoso (Manajer)', 'manajer@simterpadu.local', NULL, NULL, 'Aktif'),
(2, 2, 2, 'kasir_tps', '$2y$12$nrPc7DTxI0dgZXm1Vh8BqOYD9tp5nxh.eYqun99e2kREpLx0dXhqS', 'Siti Aminah (Kasir TPS)', 'kasir@simterpadu.local', NULL, NULL, 'Aktif'),
(3, 3, 3, 'staf_oas', '$2y$12$uz5nbcEn9DK3qVjGwRJHDOPdMnSsGG.q.krm4WE0DQtm6YSvdBHDu', 'Andi Pratama (Staf OAS)', 'oas@simterpadu.local', NULL, NULL, 'Aktif'),
(4, 4, 2, 'pembeli', '$2y$12$L8NLfLYEKGe.8t31njAsw.VkorHM2ZkJPmz6dKHP5rQfL8nkjumnm', 'Rina Wijaya (Pelanggan)', 'pembeli@simterpadu.local', NULL, NULL, 'Aktif');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `article_tag_map`
--
ALTER TABLE `article_tag_map`
  ADD PRIMARY KEY (`id_map`),
  ADD KEY `fk_int_map_art` (`id_article`),
  ADD KEY `fk_int_map_tag` (`id_tag`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id_brand`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id_department`),
  ADD UNIQUE KEY `uk_kode_dept` (`kode_dept`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id_document`),
  ADD UNIQUE KEY `uk_no_dok` (`nomor_dokumen`),
  ADD KEY `fk_doc_up` (`id_uploader`),
  ADD KEY `fk_doc_dept` (`id_department`),
  ADD KEY `fk_doc_sale` (`id_sale`);

--
-- Indexes for table `document_dispositions`
--
ALTER TABLE `document_dispositions`
  ADD PRIMARY KEY (`id_disposition`),
  ADD KEY `fk_dd_doc` (`id_document`),
  ADD KEY `fk_dd_from` (`dari_user`),
  ADD KEY `fk_dd_to` (`kepada_user`);

--
-- Indexes for table `dss_criteria`
--
ALTER TABLE `dss_criteria`
  ADD PRIMARY KEY (`id_criteria`),
  ADD UNIQUE KEY `uk_kode_kriteria` (`kode_kriteria`);

--
-- Indexes for table `dss_decisions`
--
ALTER TABLE `dss_decisions`
  ADD PRIMARY KEY (`id_decision`),
  ADD KEY `fk_dss_dec_rec` (`id_recommendation`),
  ADD KEY `fk_dss_dec_user` (`id_user`),
  ADD KEY `fk_dss_dec_task` (`id_task_oas`);

--
-- Indexes for table `dss_recommendations`
--
ALTER TABLE `dss_recommendations`
  ADD PRIMARY KEY (`id_recommendation`),
  ADD KEY `fk_dss_rec_prod` (`id_produk`),
  ADD KEY `fk_dss_rec_task` (`id_task`),
  ADD KEY `fk_dss_rec_art` (`id_article`);

--
-- Indexes for table `eis_executive_directives`
--
ALTER TABLE `eis_executive_directives`
  ADD PRIMARY KEY (`id_directive`),
  ADD UNIQUE KEY `uk_kode_arahan` (`kode_arahan`),
  ADD KEY `fk_eis_dir_exec` (`id_eksekutif`);

--
-- Indexes for table `eis_strategic_targets`
--
ALTER TABLE `eis_strategic_targets`
  ADD PRIMARY KEY (`id_target`),
  ADD UNIQUE KEY `uk_eis_kode_kpi` (`kode_kpi`),
  ADD KEY `fk_eis_target_user` (`updated_by`);

--
-- Indexes for table `es_consultations`
--
ALTER TABLE `es_consultations`
  ADD PRIMARY KEY (`id_consultation`),
  ADD KEY `fk_es_cons_user` (`id_user`);

--
-- Indexes for table `es_rules`
--
ALTER TABLE `es_rules`
  ADD PRIMARY KEY (`id_rule`),
  ADD UNIQUE KEY `uk_kode_rule` (`kode_rule`);

--
-- Indexes for table `knowledge_articles`
--
ALTER TABLE `knowledge_articles`
  ADD PRIMARY KEY (`id_article`),
  ADD UNIQUE KEY `uk_int_kode_art` (`kode_artikel`),
  ADD KEY `fk_int_ka_cat` (`id_kms_category`),
  ADD KEY `fk_int_ka_auth` (`id_author`),
  ADD KEY `fk_int_ka_prod` (`id_produk`),
  ADD KEY `fk_int_ka_doc` (`id_document`);

--
-- Indexes for table `knowledge_categories`
--
ALTER TABLE `knowledge_categories`
  ADD PRIMARY KEY (`id_kms_category`);

--
-- Indexes for table `knowledge_feedbacks`
--
ALTER TABLE `knowledge_feedbacks`
  ADD PRIMARY KEY (`id_feedback`),
  ADD KEY `fk_int_fb_art` (`id_article`),
  ADD KEY `fk_int_fb_user` (`id_user`);

--
-- Indexes for table `knowledge_revisions`
--
ALTER TABLE `knowledge_revisions`
  ADD PRIMARY KEY (`id_revision`),
  ADD KEY `fk_int_rev_art` (`id_article`),
  ADD KEY `fk_int_rev_user` (`edited_by`);

--
-- Indexes for table `knowledge_tags`
--
ALTER TABLE `knowledge_tags`
  ADD PRIMARY KEY (`id_tag`),
  ADD UNIQUE KEY `uk_int_tag` (`nama_tag`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_user` (`id_user`);

--
-- Indexes for table `memos`
--
ALTER TABLE `memos`
  ADD PRIMARY KEY (`id_memo`),
  ADD KEY `fk_m_sender` (`id_pengirim`);

--
-- Indexes for table `memo_recipients`
--
ALTER TABLE `memo_recipients`
  ADD PRIMARY KEY (`id_recipient`),
  ADD KEY `fk_mr_memo` (`id_memo`),
  ADD KEY `fk_mr_user` (`id_penerima`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id_payment`),
  ADD KEY `fk_pay_sale` (`id_sale`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id_produk`),
  ADD UNIQUE KEY `uk_sku` (`kode_sku`),
  ADD KEY `fk_p_cat` (`id_kategori`),
  ADD KEY `fk_p_brand` (`id_brand`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id_sale`),
  ADD UNIQUE KEY `uk_inv` (`no_invoice`),
  ADD KEY `fk_s_user` (`id_user`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `fk_si_sale` (`id_sale`),
  ADD KEY `fk_si_prod` (`id_produk`);

--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id_schedule`),
  ADD KEY `fk_sch_user` (`id_pembuat`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id_task`),
  ADD KEY `fk_t_by` (`ditugaskan_oleh`),
  ADD KEY `fk_t_to` (`ditugaskan_kepada`),
  ADD KEY `fk_t_prod` (`id_produk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uk_username` (`username`),
  ADD KEY `fk_u_role` (`id_role`),
  ADD KEY `fk_u_dept` (`id_department`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `article_tag_map`
--
ALTER TABLE `article_tag_map`
  MODIFY `id_map` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id_brand` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id_department` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id_document` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `document_dispositions`
--
ALTER TABLE `document_dispositions`
  MODIFY `id_disposition` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dss_criteria`
--
ALTER TABLE `dss_criteria`
  MODIFY `id_criteria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `dss_decisions`
--
ALTER TABLE `dss_decisions`
  MODIFY `id_decision` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dss_recommendations`
--
ALTER TABLE `dss_recommendations`
  MODIFY `id_recommendation` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `eis_executive_directives`
--
ALTER TABLE `eis_executive_directives`
  MODIFY `id_directive` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `eis_strategic_targets`
--
ALTER TABLE `eis_strategic_targets`
  MODIFY `id_target` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `es_consultations`
--
ALTER TABLE `es_consultations`
  MODIFY `id_consultation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `es_rules`
--
ALTER TABLE `es_rules`
  MODIFY `id_rule` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `knowledge_articles`
--
ALTER TABLE `knowledge_articles`
  MODIFY `id_article` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `knowledge_categories`
--
ALTER TABLE `knowledge_categories`
  MODIFY `id_kms_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `knowledge_feedbacks`
--
ALTER TABLE `knowledge_feedbacks`
  MODIFY `id_feedback` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `knowledge_revisions`
--
ALTER TABLE `knowledge_revisions`
  MODIFY `id_revision` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `knowledge_tags`
--
ALTER TABLE `knowledge_tags`
  MODIFY `id_tag` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `memos`
--
ALTER TABLE `memos`
  MODIFY `id_memo` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `memo_recipients`
--
ALTER TABLE `memo_recipients`
  MODIFY `id_recipient` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id_payment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id_sale` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id_schedule` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id_task` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `article_tag_map`
--
ALTER TABLE `article_tag_map`
  ADD CONSTRAINT `fk_int_map_art` FOREIGN KEY (`id_article`) REFERENCES `knowledge_articles` (`id_article`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_int_map_tag` FOREIGN KEY (`id_tag`) REFERENCES `knowledge_tags` (`id_tag`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `fk_doc_dept` FOREIGN KEY (`id_department`) REFERENCES `departments` (`id_department`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_doc_sale` FOREIGN KEY (`id_sale`) REFERENCES `sales` (`id_sale`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_doc_up` FOREIGN KEY (`id_uploader`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `document_dispositions`
--
ALTER TABLE `document_dispositions`
  ADD CONSTRAINT `fk_dd_doc` FOREIGN KEY (`id_document`) REFERENCES `documents` (`id_document`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dd_from` FOREIGN KEY (`dari_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `fk_dd_to` FOREIGN KEY (`kepada_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `dss_decisions`
--
ALTER TABLE `dss_decisions`
  ADD CONSTRAINT `fk_dss_dec_rec` FOREIGN KEY (`id_recommendation`) REFERENCES `dss_recommendations` (`id_recommendation`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dss_dec_task` FOREIGN KEY (`id_task_oas`) REFERENCES `tasks` (`id_task`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dss_dec_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `dss_recommendations`
--
ALTER TABLE `dss_recommendations`
  ADD CONSTRAINT `fk_dss_rec_art` FOREIGN KEY (`id_article`) REFERENCES `knowledge_articles` (`id_article`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dss_rec_prod` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_dss_rec_task` FOREIGN KEY (`id_task`) REFERENCES `tasks` (`id_task`) ON DELETE SET NULL;

--
-- Constraints for table `eis_executive_directives`
--
ALTER TABLE `eis_executive_directives`
  ADD CONSTRAINT `fk_eis_dir_exec` FOREIGN KEY (`id_eksekutif`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `eis_strategic_targets`
--
ALTER TABLE `eis_strategic_targets`
  ADD CONSTRAINT `fk_eis_target_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `es_consultations`
--
ALTER TABLE `es_consultations`
  ADD CONSTRAINT `fk_es_cons_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `knowledge_articles`
--
ALTER TABLE `knowledge_articles`
  ADD CONSTRAINT `fk_int_ka_auth` FOREIGN KEY (`id_author`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `fk_int_ka_cat` FOREIGN KEY (`id_kms_category`) REFERENCES `knowledge_categories` (`id_kms_category`),
  ADD CONSTRAINT `fk_int_ka_doc` FOREIGN KEY (`id_document`) REFERENCES `documents` (`id_document`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_int_ka_prod` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`) ON DELETE SET NULL;

--
-- Constraints for table `knowledge_feedbacks`
--
ALTER TABLE `knowledge_feedbacks`
  ADD CONSTRAINT `fk_int_fb_art` FOREIGN KEY (`id_article`) REFERENCES `knowledge_articles` (`id_article`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_int_fb_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `knowledge_revisions`
--
ALTER TABLE `knowledge_revisions`
  ADD CONSTRAINT `fk_int_rev_art` FOREIGN KEY (`id_article`) REFERENCES `knowledge_articles` (`id_article`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_int_rev_user` FOREIGN KEY (`edited_by`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `memos`
--
ALTER TABLE `memos`
  ADD CONSTRAINT `fk_m_sender` FOREIGN KEY (`id_pengirim`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `memo_recipients`
--
ALTER TABLE `memo_recipients`
  ADD CONSTRAINT `fk_mr_memo` FOREIGN KEY (`id_memo`) REFERENCES `memos` (`id_memo`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mr_user` FOREIGN KEY (`id_penerima`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_pay_sale` FOREIGN KEY (`id_sale`) REFERENCES `sales` (`id_sale`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_p_brand` FOREIGN KEY (`id_brand`) REFERENCES `brands` (`id_brand`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_p_cat` FOREIGN KEY (`id_kategori`) REFERENCES `categories` (`id_kategori`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_s_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_si_prod` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`),
  ADD CONSTRAINT `fk_si_sale` FOREIGN KEY (`id_sale`) REFERENCES `sales` (`id_sale`) ON DELETE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `fk_sch_user` FOREIGN KEY (`id_pembuat`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_t_by` FOREIGN KEY (`ditugaskan_oleh`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `fk_t_prod` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_t_to` FOREIGN KEY (`ditugaskan_kepada`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_u_dept` FOREIGN KEY (`id_department`) REFERENCES `departments` (`id_department`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_u_role` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
