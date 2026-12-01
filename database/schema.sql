-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 11:10 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `thitracnghiem`
--

-- --------------------------------------------------------

--
-- Table structure for table `cai_dat`
--

CREATE TABLE `cai_dat` (
  `khoa` varchar(60) NOT NULL,
  `gia_tri` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cau_hoi`
--

CREATE TABLE `cau_hoi` (
  `id` int(11) NOT NULL,
  `ma` varchar(20) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL,
  `giang_vien_id` int(11) DEFAULT NULL,
  `muc_do` enum('nhan_biet','thong_hieu','van_dung') NOT NULL,
  `noi_dung` text NOT NULL,
  `giai_thich` text DEFAULT NULL,
  `trang_thai` enum('dang_dung','da_an') NOT NULL DEFAULT 'dang_dung',
  `so_lan_dung_trong_de` int(11) NOT NULL DEFAULT 0,
  `so_luot_tra_loi` int(11) NOT NULL DEFAULT 0,
  `so_luot_dung` int(11) NOT NULL DEFAULT 0,
  `sua_lan_cuoi` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cau_hoi`
--

INSERT INTO `cau_hoi` (`id`, `ma`, `hoc_phan_id`, `giang_vien_id`, `muc_do`, `noi_dung`, `giai_thich`, `trang_thai`, `so_lan_dung_trong_de`, `so_luot_tra_loi`, `so_luot_dung`, `sua_lan_cuoi`, `created_at`) VALUES
(1, 'CH001', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 1 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 1.', 'dang_dung', 1, 59, 44, NULL, '2026-11-28 15:33:27'),
(2, 'CH002', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 2 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 2.', 'dang_dung', 3, 31, 27, NULL, '2026-11-28 15:33:27'),
(3, 'CH003', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 3 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 3.', 'dang_dung', 0, 26, 23, NULL, '2026-11-28 15:33:27'),
(4, 'CH004', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 4 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 4.', 'dang_dung', 3, 28, 25, NULL, '2026-11-28 15:33:27'),
(5, 'CH005', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 5 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 5.', 'dang_dung', 2, 33, 18, '2026-11-18 15:33:27', '2026-11-28 15:33:27'),
(6, 'CH006', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 6 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 6.', 'dang_dung', 4, 54, 24, NULL, '2026-11-28 15:33:27'),
(7, 'CH007', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 7 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 7.', 'dang_dung', 1, 39, 30, NULL, '2026-11-28 15:33:27'),
(8, 'CH008', 1, 2, 'nhan_biet', 'Câu hỏi mẫu số 8 của học phần CSDL01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 8.', 'dang_dung', 3, 39, 34, NULL, '2026-11-28 15:33:27'),
(9, 'CH009', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 9 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 9.', 'dang_dung', 3, 60, 41, NULL, '2026-11-28 15:33:27'),
(10, 'CH010', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 10 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 10.', 'dang_dung', 2, 52, 28, '2026-11-22 15:33:27', '2026-11-28 15:33:27'),
(11, 'CH011', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 11 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 11.', 'dang_dung', 1, 41, 33, NULL, '2026-11-28 15:33:27'),
(12, 'CH012', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 12 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 12.', 'dang_dung', 0, 60, 45, NULL, '2026-11-28 15:33:27'),
(13, 'CH013', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 13 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 13.', 'dang_dung', 2, 13, 11, NULL, '2026-11-28 15:33:27'),
(14, 'CH014', 1, 2, 'thong_hieu', 'Câu hỏi mẫu số 14 của học phần CSDL01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 14.', 'dang_dung', 0, 36, 25, NULL, '2026-11-28 15:33:27'),
(15, 'CH015', 1, 2, 'van_dung', 'Câu hỏi mẫu số 15 của học phần CSDL01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 15.', 'dang_dung', 1, 26, 14, '2026-11-26 15:33:27', '2026-11-28 15:33:27'),
(16, 'CH016', 1, 2, 'van_dung', 'Câu hỏi mẫu số 16 của học phần CSDL01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 16.', 'dang_dung', 4, 12, 6, NULL, '2026-11-28 15:33:27'),
(17, 'CH017', 1, 2, 'van_dung', 'Câu hỏi mẫu số 17 của học phần CSDL01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 17.', 'da_an', 1, 45, 23, NULL, '2026-11-28 15:33:27'),
(18, 'CH018', 1, 2, 'van_dung', 'Câu hỏi mẫu số 18 của học phần CSDL01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 18.', 'dang_dung', 4, 38, 34, NULL, '2026-11-28 15:33:27'),
(19, 'CH019', 1, 2, 'van_dung', 'Câu hỏi mẫu số 19 của học phần CSDL01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 19.', 'dang_dung', 1, 33, 21, NULL, '2026-11-28 15:33:27'),
(20, 'CH020', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 20 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 20.', 'dang_dung', 0, 43, 32, '2026-11-21 15:33:27', '2026-11-28 15:33:27'),
(21, 'CH021', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 21 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 21.', 'dang_dung', 0, 28, 23, NULL, '2026-11-28 15:33:27'),
(22, 'CH022', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 22 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 22.', 'dang_dung', 0, 22, 11, NULL, '2026-11-28 15:33:27'),
(23, 'CH023', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 23 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 23.', 'dang_dung', 0, 24, 19, NULL, '2026-11-28 15:33:27'),
(24, 'CH024', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 24 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 24.', 'dang_dung', 2, 43, 37, NULL, '2026-11-28 15:33:27'),
(25, 'CH025', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 25 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 25.', 'dang_dung', 2, 52, 36, '2026-11-10 15:33:27', '2026-11-28 15:33:27'),
(26, 'CH026', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 26 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 26.', 'dang_dung', 3, 12, 7, NULL, '2026-11-28 15:33:27'),
(27, 'CH027', 2, 3, 'nhan_biet', 'Câu hỏi mẫu số 27 của học phần JAVA01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 27.', 'dang_dung', 2, 47, 11, NULL, '2026-11-28 15:33:27'),
(28, 'CH028', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 28 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 28.', 'dang_dung', 3, 42, 21, NULL, '2026-11-28 15:33:27'),
(29, 'CH029', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 29 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 29.', 'dang_dung', 4, 43, 30, NULL, '2026-11-28 15:33:27'),
(30, 'CH030', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 30 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 30.', 'dang_dung', 4, 37, 27, '2026-11-25 15:33:27', '2026-11-28 15:33:27'),
(31, 'CH031', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 31 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 31.', 'dang_dung', 3, 21, 18, NULL, '2026-11-28 15:33:27'),
(32, 'CH032', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 32 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 32.', 'dang_dung', 0, 30, 21, NULL, '2026-11-28 15:33:27'),
(33, 'CH033', 2, 3, 'thong_hieu', 'Câu hỏi mẫu số 33 của học phần JAVA01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 33.', 'dang_dung', 1, 15, 12, NULL, '2026-11-28 15:33:27'),
(34, 'CH034', 2, 3, 'van_dung', 'Câu hỏi mẫu số 34 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 34.', 'da_an', 2, 17, 11, NULL, '2026-11-28 15:33:27'),
(35, 'CH035', 2, 3, 'van_dung', 'Câu hỏi mẫu số 35 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 35.', 'dang_dung', 3, 31, 17, '2026-11-16 15:33:27', '2026-11-28 15:33:27'),
(36, 'CH036', 2, 3, 'van_dung', 'Câu hỏi mẫu số 36 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 36.', 'dang_dung', 4, 31, 13, NULL, '2026-11-28 15:33:27'),
(37, 'CH037', 2, 3, 'van_dung', 'Câu hỏi mẫu số 37 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 37.', 'dang_dung', 2, 25, 21, NULL, '2026-11-28 15:33:27'),
(38, 'CH038', 2, 3, 'van_dung', 'Câu hỏi mẫu số 38 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 38.', 'dang_dung', 1, 35, 14, NULL, '2026-11-28 15:33:27'),
(39, 'CH039', 2, 3, 'van_dung', 'Câu hỏi mẫu số 39 của học phần JAVA01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 39.', 'dang_dung', 2, 35, 26, NULL, '2026-11-28 15:33:27'),
(40, 'CH040', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 40 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 40.', 'dang_dung', 0, 29, 20, '2026-11-20 15:33:27', '2026-11-28 15:33:27'),
(41, 'CH041', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 41 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 41.', 'dang_dung', 4, 52, 40, NULL, '2026-11-28 15:33:27'),
(42, 'CH042', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 42 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 42.', 'dang_dung', 4, 39, 21, NULL, '2026-11-28 15:33:27'),
(43, 'CH043', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 43 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 43.', 'dang_dung', 0, 24, 13, NULL, '2026-11-28 15:33:27'),
(44, 'CH044', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 44 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 44.', 'dang_dung', 4, 28, 19, NULL, '2026-11-28 15:33:27'),
(45, 'CH045', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 45 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 45.', 'dang_dung', 0, 28, 4, '2026-11-24 15:33:27', '2026-11-28 15:33:27'),
(46, 'CH046', 3, 2, 'nhan_biet', 'Câu hỏi mẫu số 46 của học phần MMT01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 46.', 'dang_dung', 1, 52, 33, NULL, '2026-11-28 15:33:27'),
(47, 'CH047', 3, 2, 'thong_hieu', 'Câu hỏi mẫu số 47 của học phần MMT01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 47.', 'dang_dung', 4, 34, 23, NULL, '2026-11-28 15:33:27'),
(48, 'CH048', 3, 2, 'thong_hieu', 'Câu hỏi mẫu số 48 của học phần MMT01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 48.', 'dang_dung', 0, 45, 39, NULL, '2026-11-28 15:33:27'),
(49, 'CH049', 3, 2, 'thong_hieu', 'Câu hỏi mẫu số 49 của học phần MMT01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 49.', 'dang_dung', 3, 12, 10, NULL, '2026-11-28 15:33:27'),
(50, 'CH050', 3, 2, 'thong_hieu', 'Câu hỏi mẫu số 50 của học phần MMT01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 50.', 'dang_dung', 2, 36, 30, '2026-11-27 15:33:27', '2026-11-28 15:33:27'),
(51, 'CH051', 3, 2, 'thong_hieu', 'Câu hỏi mẫu số 51 của học phần MMT01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 51.', 'da_an', 2, 49, 42, NULL, '2026-11-28 15:33:27'),
(52, 'CH052', 3, 2, 'van_dung', 'Câu hỏi mẫu số 52 của học phần MMT01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 52.', 'dang_dung', 0, 25, 22, NULL, '2026-11-28 15:33:27'),
(53, 'CH053', 3, 2, 'van_dung', 'Câu hỏi mẫu số 53 của học phần MMT01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 53.', 'dang_dung', 2, 52, 41, NULL, '2026-11-28 15:33:27'),
(54, 'CH054', 3, 2, 'van_dung', 'Câu hỏi mẫu số 54 của học phần MMT01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 54.', 'dang_dung', 4, 24, 12, NULL, '2026-11-28 15:33:27'),
(55, 'CH055', 3, 2, 'van_dung', 'Câu hỏi mẫu số 55 của học phần MMT01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 55.', 'dang_dung', 2, 48, 19, '2026-11-08 15:33:27', '2026-11-28 15:33:27'),
(56, 'CH056', 3, 2, 'van_dung', 'Câu hỏi mẫu số 56 của học phần MMT01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 56.', 'dang_dung', 2, 32, 21, NULL, '2026-11-28 15:33:27'),
(57, 'CH057', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 57 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 57.', 'dang_dung', 0, 54, 32, NULL, '2026-11-28 15:33:27'),
(58, 'CH058', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 58 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 58.', 'dang_dung', 1, 48, 25, NULL, '2026-11-28 15:33:27'),
(59, 'CH059', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 59 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 59.', 'dang_dung', 0, 21, 9, NULL, '2026-11-28 15:33:27'),
(60, 'CH060', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 60 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 60.', 'dang_dung', 2, 46, 35, '2026-11-25 15:33:27', '2026-11-28 15:33:27'),
(61, 'CH061', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 61 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 61.', 'dang_dung', 0, 25, 21, NULL, '2026-11-28 15:33:27'),
(62, 'CH062', 4, 4, 'nhan_biet', 'Câu hỏi mẫu số 62 của học phần TRR01 (Nhận biết): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 62.', 'dang_dung', 2, 47, 34, NULL, '2026-11-28 15:33:27'),
(63, 'CH063', 4, 4, 'thong_hieu', 'Câu hỏi mẫu số 63 của học phần TRR01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 63.', 'dang_dung', 3, 39, 23, NULL, '2026-11-28 15:33:27'),
(64, 'CH064', 4, 4, 'thong_hieu', 'Câu hỏi mẫu số 64 của học phần TRR01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 64.', 'dang_dung', 1, 18, 15, NULL, '2026-11-28 15:33:27'),
(65, 'CH065', 4, 4, 'thong_hieu', 'Câu hỏi mẫu số 65 của học phần TRR01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 65.', 'dang_dung', 1, 16, 8, '2026-11-18 15:33:27', '2026-11-28 15:33:27'),
(66, 'CH066', 4, 4, 'thong_hieu', 'Câu hỏi mẫu số 66 của học phần TRR01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 66.', 'dang_dung', 2, 25, 16, NULL, '2026-11-28 15:33:27'),
(67, 'CH067', 4, 4, 'thong_hieu', 'Câu hỏi mẫu số 67 của học phần TRR01 (Thông hiểu): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 67.', 'dang_dung', 0, 21, 13, NULL, '2026-11-28 15:33:27'),
(68, 'CH068', 4, 4, 'van_dung', 'Câu hỏi mẫu số 68 của học phần TRR01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 68.', 'da_an', 3, 40, 21, NULL, '2026-11-28 15:33:27'),
(69, 'CH069', 4, 4, 'van_dung', 'Câu hỏi mẫu số 69 của học phần TRR01 (Vận dụng): đáp án nào sau đây đúng?', 'Giải thích mẫu cho câu 69.', 'dang_dung', 3, 18, 8, NULL, '2026-11-28 15:33:27');

-- --------------------------------------------------------

--
-- Table structure for table `ca_thi`
--

CREATE TABLE `ca_thi` (
  `id` int(11) NOT NULL,
  `ky_thi_id` int(11) NOT NULL,
  `phong` varchar(30) NOT NULL,
  `ngay` date NOT NULL,
  `gio_mo` time NOT NULL,
  `gio_dong` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ca_thi`
--

INSERT INTO `ca_thi` (`id`, `ky_thi_id`, `phong`, `ngay`, `gio_mo`, `gio_dong`) VALUES
(1, 1, 'P01', '2026-09-29', '07:30:00', '09:00:00'),
(2, 2, 'P01', '2026-12-01', '07:30:00', '09:00:00'),
(3, 2, 'P02', '2026-12-01', '09:30:00', '11:00:00'),
(4, 4, 'P03', '2026-11-28', '14:33:00', '17:33:00'),
(5, 4, 'P03', '2026-11-21', '13:30:00', '15:00:00'),
(6, 5, 'P01', '2026-12-03', '13:30:00', '15:00:00'),
(7, 6, 'P02', '2026-12-06', '07:30:00', '09:00:00'),
(8, 7, 'P01', '2026-12-10', '07:30:00', '09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `dap_an`
--

CREATE TABLE `dap_an` (
  `id` int(11) NOT NULL,
  `cau_hoi_id` int(11) NOT NULL,
  `thu_tu` tinyint(4) NOT NULL,
  `noi_dung` varchar(500) NOT NULL,
  `dung` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dap_an`
--

INSERT INTO `dap_an` (`id`, `cau_hoi_id`, `thu_tu`, `noi_dung`, `dung`) VALUES
(1, 1, 1, 'Phương án 1 của câu 1', 0),
(2, 1, 2, 'Phương án 2 của câu 1', 0),
(3, 1, 3, 'Phương án 3 của câu 1', 0),
(4, 1, 4, 'Phương án 4 của câu 1', 1),
(5, 2, 1, 'Phương án 1 của câu 2', 1),
(6, 2, 2, 'Phương án 2 của câu 2', 0),
(7, 2, 3, 'Phương án 3 của câu 2', 0),
(8, 2, 4, 'Phương án 4 của câu 2', 0),
(9, 3, 1, 'Phương án 1 của câu 3', 1),
(10, 3, 2, 'Phương án 2 của câu 3', 0),
(11, 3, 3, 'Phương án 3 của câu 3', 0),
(12, 3, 4, 'Phương án 4 của câu 3', 0),
(13, 4, 1, 'Phương án 1 của câu 4', 1),
(14, 4, 2, 'Phương án 2 của câu 4', 0),
(15, 4, 3, 'Phương án 3 của câu 4', 0),
(16, 4, 4, 'Phương án 4 của câu 4', 0),
(17, 5, 1, 'Phương án 1 của câu 5', 1),
(18, 5, 2, 'Phương án 2 của câu 5', 0),
(19, 5, 3, 'Phương án 3 của câu 5', 0),
(20, 5, 4, 'Phương án 4 của câu 5', 0),
(21, 6, 1, 'Phương án 1 của câu 6', 0),
(22, 6, 2, 'Phương án 2 của câu 6', 0),
(23, 6, 3, 'Phương án 3 của câu 6', 0),
(24, 6, 4, 'Phương án 4 của câu 6', 1),
(25, 7, 1, 'Phương án 1 của câu 7', 0),
(26, 7, 2, 'Phương án 2 của câu 7', 0),
(27, 7, 3, 'Phương án 3 của câu 7', 1),
(28, 7, 4, 'Phương án 4 của câu 7', 0),
(29, 8, 1, 'Phương án 1 của câu 8', 0),
(30, 8, 2, 'Phương án 2 của câu 8', 0),
(31, 8, 3, 'Phương án 3 của câu 8', 1),
(32, 8, 4, 'Phương án 4 của câu 8', 0),
(33, 9, 1, 'Phương án 1 của câu 9', 0),
(34, 9, 2, 'Phương án 2 của câu 9', 0),
(35, 9, 3, 'Phương án 3 của câu 9', 0),
(36, 9, 4, 'Phương án 4 của câu 9', 1),
(37, 10, 1, 'Phương án 1 của câu 10', 0),
(38, 10, 2, 'Phương án 2 của câu 10', 1),
(39, 10, 3, 'Phương án 3 của câu 10', 0),
(40, 10, 4, 'Phương án 4 của câu 10', 0),
(41, 11, 1, 'Phương án 1 của câu 11', 0),
(42, 11, 2, 'Phương án 2 của câu 11', 0),
(43, 11, 3, 'Phương án 3 của câu 11', 0),
(44, 11, 4, 'Phương án 4 của câu 11', 1),
(45, 12, 1, 'Phương án 1 của câu 12', 0),
(46, 12, 2, 'Phương án 2 của câu 12', 1),
(47, 12, 3, 'Phương án 3 của câu 12', 0),
(48, 12, 4, 'Phương án 4 của câu 12', 0),
(49, 13, 1, 'Phương án 1 của câu 13', 0),
(50, 13, 2, 'Phương án 2 của câu 13', 1),
(51, 13, 3, 'Phương án 3 của câu 13', 0),
(52, 13, 4, 'Phương án 4 của câu 13', 0),
(53, 14, 1, 'Phương án 1 của câu 14', 0),
(54, 14, 2, 'Phương án 2 của câu 14', 0),
(55, 14, 3, 'Phương án 3 của câu 14', 1),
(56, 14, 4, 'Phương án 4 của câu 14', 0),
(57, 15, 1, 'Phương án 1 của câu 15', 0),
(58, 15, 2, 'Phương án 2 của câu 15', 0),
(59, 15, 3, 'Phương án 3 của câu 15', 1),
(60, 15, 4, 'Phương án 4 của câu 15', 0),
(61, 16, 1, 'Phương án 1 của câu 16', 0),
(62, 16, 2, 'Phương án 2 của câu 16', 0),
(63, 16, 3, 'Phương án 3 của câu 16', 0),
(64, 16, 4, 'Phương án 4 của câu 16', 1),
(65, 17, 1, 'Phương án 1 của câu 17', 0),
(66, 17, 2, 'Phương án 2 của câu 17', 1),
(67, 17, 3, 'Phương án 3 của câu 17', 0),
(68, 17, 4, 'Phương án 4 của câu 17', 0),
(69, 18, 1, 'Phương án 1 của câu 18', 0),
(70, 18, 2, 'Phương án 2 của câu 18', 1),
(71, 18, 3, 'Phương án 3 của câu 18', 0),
(72, 18, 4, 'Phương án 4 của câu 18', 0),
(73, 19, 1, 'Phương án 1 của câu 19', 0),
(74, 19, 2, 'Phương án 2 của câu 19', 0),
(75, 19, 3, 'Phương án 3 của câu 19', 0),
(76, 19, 4, 'Phương án 4 của câu 19', 1),
(77, 20, 1, 'Phương án 1 của câu 20', 1),
(78, 20, 2, 'Phương án 2 của câu 20', 0),
(79, 20, 3, 'Phương án 3 của câu 20', 0),
(80, 20, 4, 'Phương án 4 của câu 20', 0),
(81, 21, 1, 'Phương án 1 của câu 21', 1),
(82, 21, 2, 'Phương án 2 của câu 21', 0),
(83, 21, 3, 'Phương án 3 của câu 21', 0),
(84, 21, 4, 'Phương án 4 của câu 21', 0),
(85, 22, 1, 'Phương án 1 của câu 22', 0),
(86, 22, 2, 'Phương án 2 của câu 22', 0),
(87, 22, 3, 'Phương án 3 của câu 22', 0),
(88, 22, 4, 'Phương án 4 của câu 22', 1),
(89, 23, 1, 'Phương án 1 của câu 23', 0),
(90, 23, 2, 'Phương án 2 của câu 23', 0),
(91, 23, 3, 'Phương án 3 của câu 23', 1),
(92, 23, 4, 'Phương án 4 của câu 23', 0),
(93, 24, 1, 'Phương án 1 của câu 24', 0),
(94, 24, 2, 'Phương án 2 của câu 24', 0),
(95, 24, 3, 'Phương án 3 của câu 24', 1),
(96, 24, 4, 'Phương án 4 của câu 24', 0),
(97, 25, 1, 'Phương án 1 của câu 25', 0),
(98, 25, 2, 'Phương án 2 của câu 25', 0),
(99, 25, 3, 'Phương án 3 của câu 25', 1),
(100, 25, 4, 'Phương án 4 của câu 25', 0),
(101, 26, 1, 'Phương án 1 của câu 26', 0),
(102, 26, 2, 'Phương án 2 của câu 26', 0),
(103, 26, 3, 'Phương án 3 của câu 26', 1),
(104, 26, 4, 'Phương án 4 của câu 26', 0),
(105, 27, 1, 'Phương án 1 của câu 27', 0),
(106, 27, 2, 'Phương án 2 của câu 27', 1),
(107, 27, 3, 'Phương án 3 của câu 27', 0),
(108, 27, 4, 'Phương án 4 của câu 27', 0),
(109, 28, 1, 'Phương án 1 của câu 28', 0),
(110, 28, 2, 'Phương án 2 của câu 28', 0),
(111, 28, 3, 'Phương án 3 của câu 28', 1),
(112, 28, 4, 'Phương án 4 của câu 28', 0),
(113, 29, 1, 'Phương án 1 của câu 29', 0),
(114, 29, 2, 'Phương án 2 của câu 29', 0),
(115, 29, 3, 'Phương án 3 của câu 29', 1),
(116, 29, 4, 'Phương án 4 của câu 29', 0),
(117, 30, 1, 'Phương án 1 của câu 30', 0),
(118, 30, 2, 'Phương án 2 của câu 30', 0),
(119, 30, 3, 'Phương án 3 của câu 30', 1),
(120, 30, 4, 'Phương án 4 của câu 30', 0),
(121, 31, 1, 'Phương án 1 của câu 31', 0),
(122, 31, 2, 'Phương án 2 của câu 31', 0),
(123, 31, 3, 'Phương án 3 của câu 31', 1),
(124, 31, 4, 'Phương án 4 của câu 31', 0),
(125, 32, 1, 'Phương án 1 của câu 32', 1),
(126, 32, 2, 'Phương án 2 của câu 32', 0),
(127, 32, 3, 'Phương án 3 của câu 32', 0),
(128, 32, 4, 'Phương án 4 của câu 32', 0),
(129, 33, 1, 'Phương án 1 của câu 33', 0),
(130, 33, 2, 'Phương án 2 của câu 33', 1),
(131, 33, 3, 'Phương án 3 của câu 33', 0),
(132, 33, 4, 'Phương án 4 của câu 33', 0),
(133, 34, 1, 'Phương án 1 của câu 34', 0),
(134, 34, 2, 'Phương án 2 của câu 34', 0),
(135, 34, 3, 'Phương án 3 của câu 34', 1),
(136, 34, 4, 'Phương án 4 của câu 34', 0),
(137, 35, 1, 'Phương án 1 của câu 35', 1),
(138, 35, 2, 'Phương án 2 của câu 35', 0),
(139, 35, 3, 'Phương án 3 của câu 35', 0),
(140, 35, 4, 'Phương án 4 của câu 35', 0),
(141, 36, 1, 'Phương án 1 của câu 36', 0),
(142, 36, 2, 'Phương án 2 của câu 36', 0),
(143, 36, 3, 'Phương án 3 của câu 36', 1),
(144, 36, 4, 'Phương án 4 của câu 36', 0),
(145, 37, 1, 'Phương án 1 của câu 37', 0),
(146, 37, 2, 'Phương án 2 của câu 37', 0),
(147, 37, 3, 'Phương án 3 của câu 37', 0),
(148, 37, 4, 'Phương án 4 của câu 37', 1),
(149, 38, 1, 'Phương án 1 của câu 38', 0),
(150, 38, 2, 'Phương án 2 của câu 38', 0),
(151, 38, 3, 'Phương án 3 của câu 38', 1),
(152, 38, 4, 'Phương án 4 của câu 38', 0),
(153, 39, 1, 'Phương án 1 của câu 39', 0),
(154, 39, 2, 'Phương án 2 của câu 39', 0),
(155, 39, 3, 'Phương án 3 của câu 39', 1),
(156, 39, 4, 'Phương án 4 của câu 39', 0),
(157, 40, 1, 'Phương án 1 của câu 40', 0),
(158, 40, 2, 'Phương án 2 của câu 40', 0),
(159, 40, 3, 'Phương án 3 của câu 40', 1),
(160, 40, 4, 'Phương án 4 của câu 40', 0),
(161, 41, 1, 'Phương án 1 của câu 41', 0),
(162, 41, 2, 'Phương án 2 của câu 41', 0),
(163, 41, 3, 'Phương án 3 của câu 41', 0),
(164, 41, 4, 'Phương án 4 của câu 41', 1),
(165, 42, 1, 'Phương án 1 của câu 42', 0),
(166, 42, 2, 'Phương án 2 của câu 42', 1),
(167, 42, 3, 'Phương án 3 của câu 42', 0),
(168, 42, 4, 'Phương án 4 của câu 42', 0),
(169, 43, 1, 'Phương án 1 của câu 43', 0),
(170, 43, 2, 'Phương án 2 của câu 43', 0),
(171, 43, 3, 'Phương án 3 của câu 43', 0),
(172, 43, 4, 'Phương án 4 của câu 43', 1),
(173, 44, 1, 'Phương án 1 của câu 44', 0),
(174, 44, 2, 'Phương án 2 của câu 44', 0),
(175, 44, 3, 'Phương án 3 của câu 44', 0),
(176, 44, 4, 'Phương án 4 của câu 44', 1),
(177, 45, 1, 'Phương án 1 của câu 45', 0),
(178, 45, 2, 'Phương án 2 của câu 45', 1),
(179, 45, 3, 'Phương án 3 của câu 45', 0),
(180, 45, 4, 'Phương án 4 của câu 45', 0),
(181, 46, 1, 'Phương án 1 của câu 46', 0),
(182, 46, 2, 'Phương án 2 của câu 46', 0),
(183, 46, 3, 'Phương án 3 của câu 46', 1),
(184, 46, 4, 'Phương án 4 của câu 46', 0),
(185, 47, 1, 'Phương án 1 của câu 47', 1),
(186, 47, 2, 'Phương án 2 của câu 47', 0),
(187, 47, 3, 'Phương án 3 của câu 47', 0),
(188, 47, 4, 'Phương án 4 của câu 47', 0),
(189, 48, 1, 'Phương án 1 của câu 48', 0),
(190, 48, 2, 'Phương án 2 của câu 48', 0),
(191, 48, 3, 'Phương án 3 của câu 48', 0),
(192, 48, 4, 'Phương án 4 của câu 48', 1),
(193, 49, 1, 'Phương án 1 của câu 49', 0),
(194, 49, 2, 'Phương án 2 của câu 49', 0),
(195, 49, 3, 'Phương án 3 của câu 49', 1),
(196, 49, 4, 'Phương án 4 của câu 49', 0),
(197, 50, 1, 'Phương án 1 của câu 50', 0),
(198, 50, 2, 'Phương án 2 của câu 50', 1),
(199, 50, 3, 'Phương án 3 của câu 50', 0),
(200, 50, 4, 'Phương án 4 của câu 50', 0),
(201, 51, 1, 'Phương án 1 của câu 51', 0),
(202, 51, 2, 'Phương án 2 của câu 51', 1),
(203, 51, 3, 'Phương án 3 của câu 51', 0),
(204, 51, 4, 'Phương án 4 của câu 51', 0),
(205, 52, 1, 'Phương án 1 của câu 52', 0),
(206, 52, 2, 'Phương án 2 của câu 52', 0),
(207, 52, 3, 'Phương án 3 của câu 52', 1),
(208, 52, 4, 'Phương án 4 của câu 52', 0),
(209, 53, 1, 'Phương án 1 của câu 53', 0),
(210, 53, 2, 'Phương án 2 của câu 53', 0),
(211, 53, 3, 'Phương án 3 của câu 53', 0),
(212, 53, 4, 'Phương án 4 của câu 53', 1),
(213, 54, 1, 'Phương án 1 của câu 54', 0),
(214, 54, 2, 'Phương án 2 của câu 54', 1),
(215, 54, 3, 'Phương án 3 của câu 54', 0),
(216, 54, 4, 'Phương án 4 của câu 54', 0),
(217, 55, 1, 'Phương án 1 của câu 55', 0),
(218, 55, 2, 'Phương án 2 của câu 55', 1),
(219, 55, 3, 'Phương án 3 của câu 55', 0),
(220, 55, 4, 'Phương án 4 của câu 55', 0),
(221, 56, 1, 'Phương án 1 của câu 56', 1),
(222, 56, 2, 'Phương án 2 của câu 56', 0),
(223, 56, 3, 'Phương án 3 của câu 56', 0),
(224, 56, 4, 'Phương án 4 của câu 56', 0),
(225, 57, 1, 'Phương án 1 của câu 57', 1),
(226, 57, 2, 'Phương án 2 của câu 57', 0),
(227, 57, 3, 'Phương án 3 của câu 57', 0),
(228, 57, 4, 'Phương án 4 của câu 57', 0),
(229, 58, 1, 'Phương án 1 của câu 58', 0),
(230, 58, 2, 'Phương án 2 của câu 58', 1),
(231, 58, 3, 'Phương án 3 của câu 58', 0),
(232, 58, 4, 'Phương án 4 của câu 58', 0),
(233, 59, 1, 'Phương án 1 của câu 59', 1),
(234, 59, 2, 'Phương án 2 của câu 59', 0),
(235, 59, 3, 'Phương án 3 của câu 59', 0),
(236, 59, 4, 'Phương án 4 của câu 59', 0),
(237, 60, 1, 'Phương án 1 của câu 60', 0),
(238, 60, 2, 'Phương án 2 của câu 60', 1),
(239, 60, 3, 'Phương án 3 của câu 60', 0),
(240, 60, 4, 'Phương án 4 của câu 60', 0),
(241, 61, 1, 'Phương án 1 của câu 61', 0),
(242, 61, 2, 'Phương án 2 của câu 61', 1),
(243, 61, 3, 'Phương án 3 của câu 61', 0),
(244, 61, 4, 'Phương án 4 của câu 61', 0),
(245, 62, 1, 'Phương án 1 của câu 62', 0),
(246, 62, 2, 'Phương án 2 của câu 62', 0),
(247, 62, 3, 'Phương án 3 của câu 62', 1),
(248, 62, 4, 'Phương án 4 của câu 62', 0),
(249, 63, 1, 'Phương án 1 của câu 63', 0),
(250, 63, 2, 'Phương án 2 của câu 63', 0),
(251, 63, 3, 'Phương án 3 của câu 63', 0),
(252, 63, 4, 'Phương án 4 của câu 63', 1),
(253, 64, 1, 'Phương án 1 của câu 64', 0),
(254, 64, 2, 'Phương án 2 của câu 64', 1),
(255, 64, 3, 'Phương án 3 của câu 64', 0),
(256, 64, 4, 'Phương án 4 của câu 64', 0),
(257, 65, 1, 'Phương án 1 của câu 65', 0),
(258, 65, 2, 'Phương án 2 của câu 65', 1),
(259, 65, 3, 'Phương án 3 của câu 65', 0),
(260, 65, 4, 'Phương án 4 của câu 65', 0),
(261, 66, 1, 'Phương án 1 của câu 66', 0),
(262, 66, 2, 'Phương án 2 của câu 66', 0),
(263, 66, 3, 'Phương án 3 của câu 66', 0),
(264, 66, 4, 'Phương án 4 của câu 66', 1),
(265, 67, 1, 'Phương án 1 của câu 67', 0),
(266, 67, 2, 'Phương án 2 của câu 67', 0),
(267, 67, 3, 'Phương án 3 của câu 67', 0),
(268, 67, 4, 'Phương án 4 của câu 67', 1),
(269, 68, 1, 'Phương án 1 của câu 68', 1),
(270, 68, 2, 'Phương án 2 của câu 68', 0),
(271, 68, 3, 'Phương án 3 của câu 68', 0),
(272, 68, 4, 'Phương án 4 của câu 68', 0),
(273, 69, 1, 'Phương án 1 của câu 69', 0),
(274, 69, 2, 'Phương án 2 của câu 69', 0),
(275, 69, 3, 'Phương án 3 của câu 69', 1),
(276, 69, 4, 'Phương án 4 của câu 69', 0);

-- --------------------------------------------------------

--
-- Table structure for table `dong_bo_lich_su`
--

CREATE TABLE `dong_bo_lich_su` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `loai_du_lieu` varchar(120) NOT NULL,
  `so_ban_ghi` int(11) NOT NULL DEFAULT 0,
  `ket_qua` enum('thanh_cong','that_bai') NOT NULL,
  `chi_tiet` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dong_bo_lich_su`
--

INSERT INTO `dong_bo_lich_su` (`id`, `user_id`, `loai_du_lieu`, `so_ban_ghi`, `ket_qua`, `chi_tiet`, `created_at`) VALUES
(1, 1, 'Sinh viên, Giảng viên & cán bộ', 158, 'thanh_cong', NULL, '2026-11-28 15:33:27');

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hoc_ky`
--

CREATE TABLE `hoc_ky` (
  `id` int(11) NOT NULL,
  `ten` varchar(60) NOT NULL,
  `hien_tai` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hoc_ky`
--

INSERT INTO `hoc_ky` (`id`, `ten`, `hien_tai`) VALUES
(1, 'Học kỳ 1 – 2026-2027', 1),
(2, 'Học kỳ 2 – 2025-2026', 0);

-- --------------------------------------------------------

--
-- Table structure for table `hoc_phan`
--

CREATE TABLE `hoc_phan` (
  `id` int(11) NOT NULL,
  `ma` varchar(20) NOT NULL,
  `ten` varchar(150) NOT NULL,
  `khoa_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hoc_phan`
--

INSERT INTO `hoc_phan` (`id`, `ma`, `ten`, `khoa_id`) VALUES
(1, 'CSDL01', 'Cơ sở dữ liệu', 1),
(2, 'JAVA01', 'Lập trình Java', 1),
(3, 'MMT01', 'Mạng máy tính', 1),
(4, 'TRR01', 'Toán rời rạc', 2);

-- --------------------------------------------------------

--
-- Table structure for table `khoa`
--

CREATE TABLE `khoa` (
  `id` int(11) NOT NULL,
  `ten` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `khoa`
--

INSERT INTO `khoa` (`id`, `ten`) VALUES
(1, 'Khoa Công nghệ thông tin'),
(3, 'Khoa Ngoại ngữ'),
(2, 'Khoa Toán và Thống kê');

-- --------------------------------------------------------

--
-- Table structure for table `ky_thi`
--

CREATE TABLE `ky_thi` (
  `id` int(11) NOT NULL,
  `ma` varchar(20) NOT NULL,
  `ten` varchar(180) NOT NULL,
  `hoc_phan_id` int(11) DEFAULT NULL,
  `giang_vien_id` int(11) DEFAULT NULL,
  `hoc_ky_id` int(11) DEFAULT NULL,
  `nhom` enum('giua_ky','cuoi_ky','dinh_ky') NOT NULL DEFAULT 'dinh_ky',
  `loai` enum('thong_thuong','quan_trong') NOT NULL DEFAULT 'thong_thuong',
  `trang_thai` enum('cho_duyet','da_duyet','da_khoa') NOT NULL DEFAULT 'da_duyet',
  `thoi_luong` int(11) NOT NULL DEFAULT 45,
  `so_cau` int(11) NOT NULL DEFAULT 40,
  `so_lan_thi` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ky_thi`
--

INSERT INTO `ky_thi` (`id`, `ma`, `ten`, `hoc_phan_id`, `giang_vien_id`, `hoc_ky_id`, `nhom`, `loai`, `trang_thai`, `thoi_luong`, `so_cau`, `so_lan_thi`, `created_at`) VALUES
(1, 'KT00', 'Cơ sở dữ liệu – Giữa kỳ (HK trước)', 1, 2, 2, 'giua_ky', 'quan_trong', 'da_duyet', 45, 40, 1, '2026-11-28 15:33:27'),
(2, 'KT01', 'Cơ sở dữ liệu – Giữa kỳ', 1, 2, 1, 'giua_ky', 'quan_trong', 'da_duyet', 45, 40, 1, '2026-11-28 15:33:27'),
(3, 'KT02', 'Cơ sở dữ liệu – Cuối kỳ', 1, 2, 1, 'cuoi_ky', 'quan_trong', 'cho_duyet', 60, 50, 1, '2026-11-28 15:33:27'),
(4, 'KT03', 'Lập trình Java – Kiểm tra', 2, 3, 1, 'dinh_ky', 'thong_thuong', 'da_duyet', 30, 25, 1, '2026-11-28 15:33:27'),
(5, 'KT04', 'Mạng máy tính – Module 2', 3, 2, 1, 'dinh_ky', 'thong_thuong', 'da_duyet', 30, 20, 1, '2026-11-28 15:33:27'),
(6, 'KT05', 'Toán rời rạc – Giữa kỳ', 4, 4, 1, 'giua_ky', 'quan_trong', 'da_khoa', 45, 40, 1, '2026-11-28 15:33:27'),
(7, 'KT06', 'Lập trình Java – Cuối kỳ', 2, 3, 1, 'cuoi_ky', 'thong_thuong', 'da_duyet', 60, 50, 1, '2026-11-28 15:33:27');

-- --------------------------------------------------------

--
-- Table structure for table `lop_hoc_phan`
--

CREATE TABLE `lop_hoc_phan` (
  `id` int(11) NOT NULL,
  `ma` varchar(30) NOT NULL,
  `ten` varchar(150) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL,
  `giang_vien_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lop_hoc_phan`
--

INSERT INTO `lop_hoc_phan` (`id`, `ma`, `ten`, `hoc_phan_id`, `giang_vien_id`) VALUES
(1, 'CSDL01-01', 'CSDL-01', 1, 2),
(2, 'JAVA01-01', 'JAVA-01', 2, 3);

-- --------------------------------------------------------

--
-- Table structure for table `luot_thi`
--

CREATE TABLE `luot_thi` (
  `id` int(11) NOT NULL,
  `ky_thi_id` int(11) NOT NULL,
  `ca_thi_id` int(11) DEFAULT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  `bat_dau` datetime NOT NULL,
  `nop_luc` datetime DEFAULT NULL,
  `so_cau_dung` int(11) DEFAULT NULL,
  `diem` decimal(4,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `luot_thi`
--

INSERT INTO `luot_thi` (`id`, `ky_thi_id`, `ca_thi_id`, `sinh_vien_id`, `bat_dau`, `nop_luc`, `so_cau_dung`, `diem`) VALUES
(1, 1, 1, 7, '2026-09-29 08:00:00', '2026-09-29 08:00:00', 39, 9.75),
(2, 1, 1, 8, '2026-09-30 08:00:00', '2026-09-30 08:00:00', 16, 4.00),
(3, 1, 1, 9, '2026-09-30 08:00:00', '2026-09-30 08:00:00', 25, 6.25),
(4, 1, 1, 10, '2026-10-01 08:00:00', '2026-10-01 08:00:00', 30, 7.50),
(5, 1, 1, 11, '2026-10-01 08:00:00', '2026-10-01 08:00:00', 29, 7.25),
(6, 1, 1, 12, '2026-09-30 08:00:00', '2026-09-30 08:00:00', 12, 3.00),
(7, 1, 1, 13, '2026-09-29 08:00:00', '2026-09-29 08:00:00', 35, 8.75),
(8, 1, 1, 14, '2026-09-30 08:00:00', '2026-09-30 08:00:00', 30, 7.50),
(9, 1, 1, 15, '2026-10-01 08:00:00', '2026-10-01 08:00:00', 33, 8.25),
(10, 1, 1, 16, '2026-10-01 08:00:00', '2026-10-01 08:00:00', 13, 3.25),
(11, 1, 1, 17, '2026-09-30 08:00:00', '2026-09-30 08:00:00', 17, 4.25),
(12, 1, 1, 18, '2026-10-01 08:00:00', '2026-10-01 08:00:00', 35, 8.75),
(13, 4, 5, 7, '2026-11-21 13:45:00', '2026-11-21 14:10:00', 9, 3.60),
(14, 4, 5, 8, '2026-11-21 13:46:00', '2026-11-21 14:11:00', 11, 4.40),
(15, 4, 5, 9, '2026-11-21 13:47:00', '2026-11-21 14:12:00', 11, 4.40),
(16, 4, 5, 10, '2026-11-21 13:48:00', '2026-11-21 14:13:00', 25, 10.00),
(17, 4, 5, 11, '2026-11-21 13:49:00', '2026-11-21 14:14:00', 13, 5.20),
(18, 4, 5, 12, '2026-11-21 13:50:00', '2026-11-21 14:15:00', 12, 4.80),
(19, 4, 5, 13, '2026-11-21 13:51:00', '2026-11-21 14:16:00', 17, 6.80),
(20, 4, 5, 14, '2026-11-21 13:52:00', '2026-11-21 14:17:00', 19, 7.60),
(21, 4, 5, 15, '2026-11-21 13:53:00', '2026-11-21 14:18:00', 20, 8.00),
(22, 4, 5, 16, '2026-11-21 13:54:00', '2026-11-21 14:19:00', 17, 6.80),
(23, 4, 4, 7, '2026-11-28 15:33:27', NULL, NULL, NULL),
(24, 4, 4, 8, '2026-11-28 15:33:27', NULL, NULL, NULL),
(25, 4, 4, 9, '2026-11-28 15:33:27', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `nguoi_dung_quyen`
--

CREATE TABLE `nguoi_dung_quyen` (
  `user_id` int(11) NOT NULL,
  `quyen_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nguoi_dung_quyen`
--

INSERT INTO `nguoi_dung_quyen` (`user_id`, `quyen_id`) VALUES
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(3, 1),
(3, 2),
(3, 3),
(3, 4),
(4, 1),
(4, 2),
(4, 3),
(4, 4);

-- --------------------------------------------------------

--
-- Table structure for table `nhat_ky`
--

CREATE TABLE `nhat_ky` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `hanh_dong` varchar(80) NOT NULL,
  `doi_tuong` varchar(160) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nhat_ky`
--

INSERT INTO `nhat_ky` (`id`, `user_id`, `hanh_dong`, `doi_tuong`, `ip`, `created_at`) VALUES
(1, 1, 'Khởi tạo dữ liệu mẫu', 'seed_demo.php', '', '2026-11-28 15:33:27'),
(2, 1, 'Đăng nhập', 'AD0001', '::1', '2026-11-28 15:36:04'),
(3, 1, 'Đăng xuất', '', '::1', '2026-11-30 14:03:08'),
(4, 1, 'Đăng nhập', 'AD0001', '::1', '2026-11-30 15:37:16'),
(5, 1, 'Đăng xuất', '', '::1', '2026-11-30 15:43:46'),
(6, 20, 'Đăng ký tài khoản', '4751050022', '::1', '2026-11-30 15:44:52'),
(7, 1, 'Đăng nhập', 'AD0001', '::1', '2026-12-01 16:13:26'),
(8, 1, 'Đổi mật khẩu', '', '::1', '2026-12-01 17:03:16');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `phan_cong`
--

CREATE TABLE `phan_cong` (
  `user_id` int(11) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `phan_cong`
--

INSERT INTO `phan_cong` (`user_id`, `hoc_phan_id`) VALUES
(2, 1),
(2, 3),
(3, 2),
(4, 4);

-- --------------------------------------------------------

--
-- Table structure for table `quyen`
--

CREATE TABLE `quyen` (
  `id` int(11) NOT NULL,
  `ma` varchar(40) NOT NULL,
  `ten` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quyen`
--

INSERT INTO `quyen` (`id`, `ma`, `ten`) VALUES
(1, 'quan_ly_ngan_hang', 'Quản lý ngân hàng câu hỏi'),
(2, 'tao_ky_thi', 'Tạo kỳ thi & ma trận đề'),
(3, 'duyet_cap_lai', 'Duyệt yêu cầu cấp lại quyền thi'),
(4, 'xem_bang_diem', 'Xem bảng điểm lớp học phần');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `selector` char(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `su_co`
--

CREATE TABLE `su_co` (
  `id` int(11) NOT NULL,
  `ca_thi_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) DEFAULT NULL,
  `loai` varchar(60) NOT NULL,
  `ly_do` varchar(255) DEFAULT NULL,
  `nguoi_xu_ly_id` int(11) DEFAULT NULL,
  `thoi_diem` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `su_co`
--

INSERT INTO `su_co` (`id`, `ca_thi_id`, `sinh_vien_id`, `loai`, `ly_do`, `nguoi_xu_ly_id`, `thoi_diem`) VALUES
(1, 4, 8, 'Cho tiếp tục bài đã lưu', 'Mất kết nối mạng', 5, '2026-11-28 15:33:27'),
(2, 5, 11, 'Cộng thêm giờ (5 phút)', 'Lỗi thiết bị', 5, '2026-11-25 15:33:27');

-- --------------------------------------------------------

--
-- Table structure for table `thong_bao`
--

CREATE TABLE `thong_bao` (
  `id` int(11) NOT NULL,
  `tieu_de` varchar(200) NOT NULL,
  `noi_dung` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `thong_bao`
--

INSERT INTO `thong_bao` (`id`, `tieu_de`, `noi_dung`, `created_at`) VALUES
(1, 'Hướng dẫn quy chế phòng thi trực tuyến học kỳ 1', 'Thí sinh đọc kỹ quy chế thi trực tuyến trước khi vào phòng thi.\nKhông chuyển tab hoặc mở ứng dụng khác trong lúc làm bài.', '2026-11-28 15:33:27'),
(2, 'Quy định nộp lệ phí thi lại', 'Sinh viên thi lại nộp lệ phí tại Phòng Kế hoạch – Tài chính trước ngày thi ít nhất 3 ngày.', '2026-11-27 15:33:27'),
(3, 'Thông báo hoãn ca thi CA02 ngày 28/10', 'Ca thi CA02 được dời sang buổi chiều cùng ngày. Thời gian cụ thể xem tại trang Lịch thi.', '2026-11-26 15:33:27'),
(4, 'Cập nhật lịch thi cuối kỳ', 'Lịch thi cuối kỳ học kỳ 1 đã được cập nhật trên hệ thống.', '2026-11-25 15:33:27'),
(5, 'Bảo trì hệ thống cuối tuần', 'Hệ thống tạm ngưng từ 22h thứ Bảy đến 6h Chủ nhật để bảo trì.', '2026-11-24 15:33:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `ma_dinh_danh` varchar(30) NOT NULL,
  `mat_khau_hash` varchar(255) NOT NULL,
  `ho_ten` varchar(120) NOT NULL DEFAULT '',
  `email` varchar(150) DEFAULT NULL,
  `lop` varchar(40) DEFAULT NULL,
  `khoa_id` int(11) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `vai_tro` enum('sinh_vien','giang_vien','can_bo','truong_khoa','admin') NOT NULL DEFAULT 'sinh_vien',
  `trang_thai` enum('cho_xac_minh','hoat_dong','bi_khoa') NOT NULL DEFAULT 'cho_xac_minh',
  `cho_xac_minh` tinyint(1) NOT NULL DEFAULT 0,
  `phai_doi_mat_khau` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` datetime DEFAULT NULL,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `ma_dinh_danh`, `mat_khau_hash`, `ho_ten`, `email`, `lop`, `khoa_id`, `so_dien_thoai`, `vai_tro`, `trang_thai`, `cho_xac_minh`, `phai_doi_mat_khau`, `email_verified_at`, `failed_attempts`, `locked_until`, `last_login`, `created_at`) VALUES
(1, 'AD0001', '$2y$10$gBxUX.W2Y.4tQ6s92MAn5.BgcpHDwA6Bt605FiMpa037GCRH0Lycy', 'Admin hệ thống', 'admin@qnu.edu.vn', NULL, 1, '0988637542', 'admin', 'hoat_dong', 0, 0, '2026-11-28 15:33:26', 0, NULL, '2026-12-01 16:13:26', '2026-11-28 15:33:26'),
(2, 'GV0012', '$2y$10$JHu/HgrmN6rxWKT.GAtjhuKZoaT0dfJae3M7lgFrW0ieMW7YWGJfS', 'Trần Văn An', 'an.tv@qnu.edu.vn', NULL, 1, '0911126067', 'giang_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(3, 'GV0013', '$2y$10$4XBU6K14FPpOM6hOx/TiAObXBvUtsj.f/AHfprRuXUYDa1mnvTjqW', 'Lê Hoàng Nam', 'nam.lh@qnu.edu.vn', NULL, 1, '0943286876', 'giang_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(4, 'GV0020', '$2y$10$81sI5tfKT4fX8n1mgbDEvu6MG/GWMX7jhbnkex8iwT6g8zUfSE6we', 'Vũ Quang Huy', 'huy.vq@qnu.edu.vn', NULL, 2, '0977846414', 'giang_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(5, 'CB0005', '$2y$10$i1SA080GBANZ7YGsi4LsqOz9UrLD1m0KWQT7AFnoQpbqyV0eQNG4.', 'Lê Thu Hà', 'ha.lt@qnu.edu.vn', NULL, 1, '0993890026', 'can_bo', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(6, 'TK0001', '$2y$10$EaEOEIDz2m48hn8SltnqdO6UU.SC4a0fsecGPjjoivAK0/ZjVtoc2', 'Nguyễn Minh Tâm', 'tam.nm@qnu.edu.vn', NULL, 1, '0928747335', 'truong_khoa', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(7, '4751050010', '$2y$10$/1BgvzfNkCbluDlOCYMj.eaXCVmehUjfurVjR6.16OqLtTlzHaYKu', 'Nguyễn Thị Bảo', 'sv10@student.qnu.edu.vn', 'CNTT47B', 1, '0961218620', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(8, '4751050011', '$2y$10$93twvMHFnBD7t6KNgyHCaOoObRu41fVrtEHlqLYikyclAFHTftT4e', 'Trần Quốc Cương', 'sv11@student.qnu.edu.vn', 'CNTT47B', 1, '0953451924', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(9, '4751050012', '$2y$10$36SaM.cXCYNHu0sR9CThHOsqZXvJr5O8N5QaZQ7o5OOg7B5s18KxG', 'Lê Gia Lực', 'sv12@student.qnu.edu.vn', 'CNTT47B', 1, '0950094950', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(10, '4751050013', '$2y$10$f7HHtpHZ1UNfCYxeew3eH.mG6qAg0sXfmAhy9pR7pVzFvbo89vllK', 'Phạm Minh Phát', 'sv13@student.qnu.edu.vn', 'CNTT47B', 1, '0934837113', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(11, '4751050014', '$2y$10$o3E5k71QsavUauPw9MdtZOXFRIT/1Uktrk5n4Jmz57OTx3jkZkENm', 'Võ Ngọc Vinh', 'sv14@student.qnu.edu.vn', 'CNTT47B', 1, '0949991378', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(12, '4751050015', '$2y$10$3bfXRAJFnRcr19OZO5UHNuXKPAwIRpR8686Qs8rGcxSzkmrqnEPZO', 'Hoàng Văn Hà', 'sv15@student.qnu.edu.vn', 'CNTT47B', 1, '0979389014', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(13, '4751050016', '$2y$10$On3kDbK/oCGxtkRqWD4QF.wZ7SDlxUyzvt8WIRi572JeKb7qTQHC.', 'Nguyễn Thị Linh', 'sv16@student.qnu.edu.vn', 'CNTT47B', 1, '0979467210', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:26', 0, NULL, NULL, '2026-11-28 15:33:26'),
(14, '4751050017', '$2y$10$6LonIeUV3Z/FDC.UTReam.QTT95cDa/3/BTXd7MmAV8n8y1dtmhVy', 'Trần Quốc Khánh', 'sv17@student.qnu.edu.vn', 'CNTT47B', 1, '0992458954', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:27', 0, NULL, NULL, '2026-11-28 15:33:27'),
(15, '4751050018', '$2y$10$3s3L9j0lyZqRr5u5y91Q8u13lFVdzcTOeUXhurn9kmV8.tefRk9W2', 'Lê Gia Nam', 'sv18@student.qnu.edu.vn', 'CNTT47B', 1, '0940198231', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:27', 0, NULL, NULL, '2026-11-28 15:33:27'),
(16, '4751050019', '$2y$10$Kiw..oqbVN7yjPdvmw6O4OtFXU7xOcQgnMu.i.5QLpkx6m9xR1VNm', 'Phạm Minh Trang', 'sv19@student.qnu.edu.vn', 'CNTT47B', 1, '0993267572', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:27', 0, NULL, NULL, '2026-11-28 15:33:27'),
(17, '4751050020', '$2y$10$xuH9DWp0y2h8PdGxB3RAkuo/SD68ZsE8rGsIHc.uIjOyi8MpuSaXO', 'Võ Ngọc Tuấn', 'sv20@student.qnu.edu.vn', 'CNTT47B', 1, '0971769315', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:27', 0, NULL, NULL, '2026-11-28 15:33:27'),
(18, '4751050021', '$2y$10$h0succhCHns9Yy5t/bFB0OR3ua9tKxZ4rxbgpz2d54ieAYalNl8mS', 'Hoàng Văn Yến', 'sv21@student.qnu.edu.vn', 'CNTT47B', 1, '0983608295', 'sinh_vien', 'hoat_dong', 0, 1, '2026-11-28 15:33:27', 0, NULL, NULL, '2026-11-28 15:33:27'),
(19, '4751059999', '$2y$10$NStZBGAe4apAZ0GDQ0t9CuYB9yibJP.IS3X0H72gb2w3lb6gGhVf2', '', NULL, NULL, NULL, NULL, 'sinh_vien', 'cho_xac_minh', 0, 1, NULL, 0, NULL, NULL, '2026-11-28 15:33:27'),
(20, '4751050022', '$2y$10$o/2YekHB5baDB5fng.xYFujPTwqBr0svuy96x./.jlLwXuqz9UrSq', '', NULL, NULL, NULL, NULL, 'sinh_vien', 'cho_xac_minh', 0, 1, NULL, 0, NULL, NULL, '2026-11-30 15:44:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cai_dat`
--
ALTER TABLE `cai_dat`
  ADD PRIMARY KEY (`khoa`);

--
-- Indexes for table `cau_hoi`
--
ALTER TABLE `cau_hoi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma` (`ma`),
  ADD KEY `hoc_phan_id` (`hoc_phan_id`),
  ADD KEY `giang_vien_id` (`giang_vien_id`);

--
-- Indexes for table `ca_thi`
--
ALTER TABLE `ca_thi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ky_thi_id` (`ky_thi_id`);

--
-- Indexes for table `dap_an`
--
ALTER TABLE `dap_an`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cau_hoi_id` (`cau_hoi_id`);

--
-- Indexes for table `dong_bo_lich_su`
--
ALTER TABLE `dong_bo_lich_su`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `token_hash` (`token_hash`);

--
-- Indexes for table `hoc_ky`
--
ALTER TABLE `hoc_ky`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hoc_phan`
--
ALTER TABLE `hoc_phan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma` (`ma`),
  ADD KEY `khoa_id` (`khoa_id`);

--
-- Indexes for table `khoa`
--
ALTER TABLE `khoa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ten` (`ten`);

--
-- Indexes for table `ky_thi`
--
ALTER TABLE `ky_thi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma` (`ma`),
  ADD KEY `hoc_phan_id` (`hoc_phan_id`),
  ADD KEY `giang_vien_id` (`giang_vien_id`),
  ADD KEY `hoc_ky_id` (`hoc_ky_id`);

--
-- Indexes for table `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma` (`ma`),
  ADD KEY `hoc_phan_id` (`hoc_phan_id`),
  ADD KEY `giang_vien_id` (`giang_vien_id`);

--
-- Indexes for table `luot_thi`
--
ALTER TABLE `luot_thi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ky_thi_id` (`ky_thi_id`),
  ADD KEY `ca_thi_id` (`ca_thi_id`),
  ADD KEY `sinh_vien_id` (`sinh_vien_id`);

--
-- Indexes for table `nguoi_dung_quyen`
--
ALTER TABLE `nguoi_dung_quyen`
  ADD PRIMARY KEY (`user_id`,`quyen_id`),
  ADD KEY `quyen_id` (`quyen_id`);

--
-- Indexes for table `nhat_ky`
--
ALTER TABLE `nhat_ky`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `hanh_dong` (`hanh_dong`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `token_hash` (`token_hash`);

--
-- Indexes for table `phan_cong`
--
ALTER TABLE `phan_cong`
  ADD PRIMARY KEY (`user_id`,`hoc_phan_id`),
  ADD KEY `hoc_phan_id` (`hoc_phan_id`);

--
-- Indexes for table `quyen`
--
ALTER TABLE `quyen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma` (`ma`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `selector` (`selector`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `su_co`
--
ALTER TABLE `su_co`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ca_thi_id` (`ca_thi_id`);

--
-- Indexes for table `thong_bao`
--
ALTER TABLE `thong_bao`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ma_dinh_danh` (`ma_dinh_danh`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `khoa_id` (`khoa_id`),
  ADD KEY `vai_tro` (`vai_tro`),
  ADD KEY `trang_thai` (`trang_thai`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cau_hoi`
--
ALTER TABLE `cau_hoi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `ca_thi`
--
ALTER TABLE `ca_thi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `dap_an`
--
ALTER TABLE `dap_an`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=277;

--
-- AUTO_INCREMENT for table `dong_bo_lich_su`
--
ALTER TABLE `dong_bo_lich_su`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hoc_ky`
--
ALTER TABLE `hoc_ky`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `hoc_phan`
--
ALTER TABLE `hoc_phan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `khoa`
--
ALTER TABLE `khoa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ky_thi`
--
ALTER TABLE `ky_thi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `luot_thi`
--
ALTER TABLE `luot_thi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `nhat_ky`
--
ALTER TABLE `nhat_ky`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quyen`
--
ALTER TABLE `quyen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `su_co`
--
ALTER TABLE `su_co`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `thong_bao`
--
ALTER TABLE `thong_bao`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cau_hoi`
--
ALTER TABLE `cau_hoi`
  ADD CONSTRAINT `cau_hoi_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cau_hoi_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ca_thi`
--
ALTER TABLE `ca_thi`
  ADD CONSTRAINT `ca_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dap_an`
--
ALTER TABLE `dap_an`
  ADD CONSTRAINT `dap_an_ibfk_1` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dong_bo_lich_su`
--
ALTER TABLE `dong_bo_lich_su`
  ADD CONSTRAINT `dong_bo_lich_su_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD CONSTRAINT `email_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hoc_phan`
--
ALTER TABLE `hoc_phan`
  ADD CONSTRAINT `hoc_phan_ibfk_1` FOREIGN KEY (`khoa_id`) REFERENCES `khoa` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ky_thi`
--
ALTER TABLE `ky_thi`
  ADD CONSTRAINT `ky_thi_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ky_thi_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ky_thi_ibfk_3` FOREIGN KEY (`hoc_ky_id`) REFERENCES `hoc_ky` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lop_hoc_phan`
--
ALTER TABLE `lop_hoc_phan`
  ADD CONSTRAINT `lop_hoc_phan_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lop_hoc_phan_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `luot_thi`
--
ALTER TABLE `luot_thi`
  ADD CONSTRAINT `luot_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `luot_thi_ibfk_2` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `luot_thi_ibfk_3` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `nguoi_dung_quyen`
--
ALTER TABLE `nguoi_dung_quyen`
  ADD CONSTRAINT `nguoi_dung_quyen_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `nguoi_dung_quyen_ibfk_2` FOREIGN KEY (`quyen_id`) REFERENCES `quyen` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `nhat_ky`
--
ALTER TABLE `nhat_ky`
  ADD CONSTRAINT `nhat_ky_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `phan_cong`
--
ALTER TABLE `phan_cong`
  ADD CONSTRAINT `phan_cong_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `phan_cong_ibfk_2` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `su_co`
--
ALTER TABLE `su_co`
  ADD CONSTRAINT `su_co_ibfk_1` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`khoa_id`) REFERENCES `khoa` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
