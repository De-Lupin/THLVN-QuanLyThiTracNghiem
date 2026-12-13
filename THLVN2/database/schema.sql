-- Cơ sở dữ liệu Hệ thống quản lý thi trắc nghiệm trực tuyến – ĐH Quy Nhơn
-- Import bằng phpMyAdmin hoặc mysql CLI. An toàn khi import lại nhiều lần (CREATE TABLE IF NOT EXISTS + INSERT IGNORE).

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `thitracnghiem` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `thitracnghiem`;

-- --------------------------------------------------------
-- 1. Các bảng danh mục & cấu hình
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `khoa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ten` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ten` (`ten`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hoc_ky` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ten` varchar(60) NOT NULL,
  `hien_tai` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `quyen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma` varchar(40) NOT NULL,
  `ten` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma` (`ma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `cai_dat` (
  `khoa` varchar(60) NOT NULL,
  `gia_tri` varchar(255) NOT NULL,
  PRIMARY KEY (`khoa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 2. Người dùng & phân quyền
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma_dinh_danh` varchar(30) NOT NULL,
  `mat_khau_hash` varchar(255) NOT NULL,
  `ho_ten` varchar(120) NOT NULL DEFAULT '',
  `email` varchar(150) DEFAULT NULL,
  `lop` varchar(40) DEFAULT NULL,
  `khoa_id` int(11) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `vai_tro` enum('sinh_vien','giang_vien','can_bo','truong_khoa','admin') NOT NULL DEFAULT 'sinh_vien',
  `trang_thai` enum('cho_xac_minh','hoat_dong','bi_khoa') NOT NULL DEFAULT 'hoat_dong',
  `cho_xac_minh` tinyint(1) NOT NULL DEFAULT 0,
  `phai_doi_mat_khau` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` datetime DEFAULT NULL,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma_dinh_danh` (`ma_dinh_danh`),
  UNIQUE KEY `email` (`email`),
  KEY `khoa_id` (`khoa_id`),
  KEY `vai_tro` (`vai_tro`),
  KEY `trang_thai` (`trang_thai`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`khoa_id`) REFERENCES `khoa` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hoc_phan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma` varchar(20) NOT NULL,
  `ten` varchar(150) NOT NULL,
  `khoa_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma` (`ma`),
  KEY `khoa_id` (`khoa_id`),
  CONSTRAINT `hoc_phan_ibfk_1` FOREIGN KEY (`khoa_id`) REFERENCES `khoa` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `lop_hoc_phan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma` varchar(30) NOT NULL,
  `ten` varchar(150) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL,
  `giang_vien_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma` (`ma`),
  KEY `hoc_phan_id` (`hoc_phan_id`),
  KEY `giang_vien_id` (`giang_vien_id`),
  CONSTRAINT `lop_hoc_phan_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lop_hoc_phan_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `lop_sinh_vien` (
  `lop_hoc_phan_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  PRIMARY KEY (`lop_hoc_phan_id`,`sinh_vien_id`),
  KEY `sinh_vien_id` (`sinh_vien_id`),
  CONSTRAINT `lop_sinh_vien_ibfk_1` FOREIGN KEY (`lop_hoc_phan_id`) REFERENCES `lop_hoc_phan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lop_sinh_vien_ibfk_2` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `phan_cong` (
  `user_id` int(11) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`hoc_phan_id`),
  KEY `hoc_phan_id` (`hoc_phan_id`),
  CONSTRAINT `phan_cong_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phan_cong_ibfk_2` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `nguoi_dung_quyen` (
  `user_id` int(11) NOT NULL,
  `quyen_id` int(11) NOT NULL,
  PRIMARY KEY (`user_id`,`quyen_id`),
  KEY `quyen_id` (`quyen_id`),
  CONSTRAINT `nguoi_dung_quyen_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nguoi_dung_quyen_ibfk_2` FOREIGN KEY (`quyen_id`) REFERENCES `quyen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 3. Ngân hàng câu hỏi & đáp án
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `cau_hoi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma` varchar(30) NOT NULL,
  `hoc_phan_id` int(11) NOT NULL,
  `giang_vien_id` int(11) DEFAULT NULL,
  `muc_do` enum('nhan_biet','thong_hieu','van_dung') NOT NULL,
  `noi_dung` text NOT NULL,
  `hinh_anh` varchar(120) DEFAULT NULL,
  `giai_thich` text DEFAULT NULL,
  `trang_thai` enum('dang_dung','da_an','da_xoa') NOT NULL DEFAULT 'dang_dung',
  `phien_ban` int(11) NOT NULL DEFAULT 1,
  `thay_the_cho` int(11) DEFAULT NULL,
  `so_lan_dung_trong_de` int(11) NOT NULL DEFAULT 0,
  `so_luot_tra_loi` int(11) NOT NULL DEFAULT 0,
  `so_luot_dung` int(11) NOT NULL DEFAULT 0,
  `sua_lan_cuoi` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma` (`ma`),
  KEY `hoc_phan_id` (`hoc_phan_id`),
  KEY `giang_vien_id` (`giang_vien_id`),
  KEY `idx_thay_the` (`thay_the_cho`),
  CONSTRAINT `cau_hoi_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cau_hoi_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `dap_an` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cau_hoi_id` int(11) NOT NULL,
  `thu_tu` tinyint(4) NOT NULL,
  `noi_dung` varchar(500) NOT NULL,
  `dung` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `cau_hoi_id` (`cau_hoi_id`),
  CONSTRAINT `dap_an_ibfk_1` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 4. Kỳ thi, ca thi, dự thi & làm bài
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ky_thi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ma` varchar(20) NOT NULL,
  `ten` varchar(180) NOT NULL,
  `hoc_phan_id` int(11) DEFAULT NULL,
  `lop_hoc_phan_id` int(11) DEFAULT NULL,
  `giang_vien_id` int(11) DEFAULT NULL,
  `hoc_ky_id` int(11) DEFAULT NULL,
  `nhom` enum('giua_ky','cuoi_ky','dinh_ky') NOT NULL DEFAULT 'dinh_ky',
  `loai` enum('thong_thuong','quan_trong') NOT NULL DEFAULT 'thong_thuong',
  `trang_thai` enum('nhap','cho_duyet','da_duyet','tu_choi','da_khoa') NOT NULL DEFAULT 'da_duyet',
  `thoi_luong` int(11) NOT NULL DEFAULT 45,
  `so_cau` int(11) NOT NULL DEFAULT 40,
  `so_lan_thi` int(11) NOT NULL DEFAULT 1,
  `xao_tron_cau_hoi` tinyint(1) NOT NULL DEFAULT 1,
  `xao_tron_dap_an` tinyint(1) NOT NULL DEFAULT 1,
  `xem_dap_an` tinyint(1) NOT NULL DEFAULT 0,
  `cong_bo_diem` tinyint(1) NOT NULL DEFAULT 1,
  `so_nhan_biet` int(11) NOT NULL DEFAULT 0,
  `so_thong_hieu` int(11) NOT NULL DEFAULT 0,
  `so_van_dung` int(11) NOT NULL DEFAULT 0,
  `ma_vao_phong` varchar(20) DEFAULT NULL,
  `sua_lan_cuoi` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ma` (`ma`),
  KEY `hoc_phan_id` (`hoc_phan_id`),
  KEY `lop_hoc_phan_id` (`lop_hoc_phan_id`),
  KEY `giang_vien_id` (`giang_vien_id`),
  KEY `hoc_ky_id` (`hoc_ky_id`),
  CONSTRAINT `ky_thi_ibfk_1` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ky_thi_ibfk_2` FOREIGN KEY (`giang_vien_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ky_thi_ibfk_3` FOREIGN KEY (`hoc_ky_id`) REFERENCES `hoc_ky` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ky_thi_ibfk_4` FOREIGN KEY (`lop_hoc_phan_id`) REFERENCES `lop_hoc_phan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ca_thi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ky_thi_id` int(11) NOT NULL,
  `phong` varchar(30) NOT NULL,
  `ngay` date NOT NULL,
  `gio_mo` time NOT NULL,
  `gio_dong` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ky_thi_id` (`ky_thi_id`),
  CONSTRAINT `ca_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `de_thi_cau_hoi` (
  `ky_thi_id` int(11) NOT NULL,
  `cau_hoi_id` int(11) NOT NULL,
  PRIMARY KEY (`ky_thi_id`,`cau_hoi_id`),
  KEY `cau_hoi_id` (`cau_hoi_id`),
  CONSTRAINT `de_thi_cau_hoi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `de_thi_cau_hoi_ibfk_2` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `du_thi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ky_thi_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  `lop_hoc_phan_id` int(11) DEFAULT NULL,
  `ca_thi_id` int(11) DEFAULT NULL,
  `du_dieu_kien` tinyint(1) NOT NULL DEFAULT 1,
  `trang_thai` enum('chua_duyet','da_duyet','da_loai') NOT NULL DEFAULT 'chua_duyet',
  `nguoi_duyet_id` int(11) DEFAULT NULL,
  `duyet_luc` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ky_sv` (`ky_thi_id`,`sinh_vien_id`),
  KEY `ca_thi_id` (`ca_thi_id`),
  KEY `sinh_vien_id` (`sinh_vien_id`),
  KEY `lop_hoc_phan_id` (`lop_hoc_phan_id`),
  KEY `nguoi_duyet_id` (`nguoi_duyet_id`),
  CONSTRAINT `du_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `du_thi_ibfk_2` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `du_thi_ibfk_3` FOREIGN KEY (`lop_hoc_phan_id`) REFERENCES `lop_hoc_phan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `du_thi_ibfk_4` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `du_thi_ibfk_5` FOREIGN KEY (`nguoi_duyet_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `luot_thi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ky_thi_id` int(11) NOT NULL,
  `ca_thi_id` int(11) DEFAULT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  `lan_thi` int(11) NOT NULL DEFAULT 1,
  `bat_dau` datetime NOT NULL,
  `nop_luc` datetime DEFAULT NULL,
  `so_cau_dung` int(11) DEFAULT NULL,
  `diem` decimal(4,2) DEFAULT NULL,
  `so_lan_vao_lai` int(11) NOT NULL DEFAULT 0,
  `so_cau_da_luu` int(11) NOT NULL DEFAULT 0,
  `ket_noi_cuoi` datetime DEFAULT NULL,
  `mat_ket_noi_phut` int(11) NOT NULL DEFAULT 0,
  `cong_them_phut` int(11) NOT NULL DEFAULT 0,
  `bi_khoa` tinyint(1) NOT NULL DEFAULT 0,
  `nop_kieu` enum('thu_cong','het_gio','mat_ket_noi') DEFAULT NULL,
  `mo_lai_so_lan` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ky_thi_id` (`ky_thi_id`),
  KEY `ca_thi_id` (`ca_thi_id`),
  KEY `sinh_vien_id` (`sinh_vien_id`),
  CONSTRAINT `luot_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `luot_thi_ibfk_2` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `luot_thi_ibfk_3` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bai_lam_chi_tiet` (
  `luot_thi_id` int(11) NOT NULL,
  `cau_hoi_id` int(11) NOT NULL,
  `dap_an_id` int(11) DEFAULT NULL,
  `dung` tinyint(1) NOT NULL DEFAULT 0,
  `danh_dau_xem_lai` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`luot_thi_id`,`cau_hoi_id`),
  KEY `cau_hoi_id` (`cau_hoi_id`),
  KEY `dap_an_id` (`dap_an_id`),
  CONSTRAINT `bai_lam_chi_tiet_ibfk_1` FOREIGN KEY (`luot_thi_id`) REFERENCES `luot_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bai_lam_chi_tiet_ibfk_2` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bai_lam_chi_tiet_ibfk_3` FOREIGN KEY (`dap_an_id`) REFERENCES `dap_an` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `su_co` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ca_thi_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) DEFAULT NULL,
  `loai` varchar(60) NOT NULL,
  `ly_do` varchar(255) DEFAULT NULL,
  `nguoi_xu_ly_id` int(11) DEFAULT NULL,
  `so_phut` int(11) DEFAULT NULL,
  `pham_vi` enum('mot_sv','ca_thi') NOT NULL DEFAULT 'mot_sv',
  `giang_vien_dong_y_id` int(11) DEFAULT NULL,
  `ket_qua` varchar(255) DEFAULT NULL,
  `thoi_diem` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ca_thi_id` (`ca_thi_id`),
  CONSTRAINT `su_co_ibfk_1` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bien_ban` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ca_thi_id` int(11) NOT NULL,
  `tong_ket` text DEFAULT NULL,
  `nguoi_lap_id` int(11) DEFAULT NULL,
  `so_duoc_duyet` int(11) DEFAULT NULL,
  `so_da_nop` int(11) DEFAULT NULL,
  `so_vang` int(11) DEFAULT NULL,
  `so_su_co` int(11) DEFAULT NULL,
  `xac_nhan_luc` datetime DEFAULT NULL,
  `nguoi_xac_nhan_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ca` (`ca_thi_id`),
  KEY `nguoi_lap_id` (`nguoi_lap_id`),
  KEY `nguoi_xac_nhan_id` (`nguoi_xac_nhan_id`),
  CONSTRAINT `bien_ban_ibfk_1` FOREIGN KEY (`ca_thi_id`) REFERENCES `ca_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bien_ban_ibfk_2` FOREIGN KEY (`nguoi_lap_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bien_ban_ibfk_3` FOREIGN KEY (`nguoi_xac_nhan_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 5. Thông báo, phản hồi, bảo mật & nhật ký
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `thong_bao` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tieu_de` varchar(200) NOT NULL,
  `noi_dung` text NOT NULL,
  `nguoi_gui_id` int(11) DEFAULT NULL,
  `hoc_phan_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `nguoi_gui_id` (`nguoi_gui_id`),
  KEY `hoc_phan_id` (`hoc_phan_id`),
  CONSTRAINT `thong_bao_ibfk_1` FOREIGN KEY (`nguoi_gui_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `thong_bao_ibfk_2` FOREIGN KEY (`hoc_phan_id`) REFERENCES `hoc_phan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `thong_bao_da_doc` (
  `thong_bao_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  `da_doc_luc` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`thong_bao_id`,`sinh_vien_id`),
  KEY `sinh_vien_id` (`sinh_vien_id`),
  CONSTRAINT `thong_bao_da_doc_ibfk_1` FOREIGN KEY (`thong_bao_id`) REFERENCES `thong_bao` (`id`) ON DELETE CASCADE,
  CONSTRAINT `thong_bao_da_doc_ibfk_2` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `phan_hoi_de_thi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ky_thi_id` int(11) NOT NULL,
  `sinh_vien_id` int(11) NOT NULL,
  `noi_dung` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ky_thi_id` (`ky_thi_id`),
  KEY `sinh_vien_id` (`sinh_vien_id`),
  CONSTRAINT `phan_hoi_de_thi_ibfk_1` FOREIGN KEY (`ky_thi_id`) REFERENCES `ky_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phan_hoi_de_thi_ibfk_2` FOREIGN KEY (`sinh_vien_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `dong_bo_lich_su` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `loai_du_lieu` varchar(120) NOT NULL,
  `so_ban_ghi` int(11) NOT NULL DEFAULT 0,
  `ket_qua` enum('thanh_cong','that_bai') NOT NULL,
  `chi_tiet` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `dong_bo_lich_su_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `email_verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `token_hash` (`token_hash`),
  CONSTRAINT `email_verifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `so_lan_thu` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `token_hash` (`token_hash`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `selector` char(24) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `selector` (`selector`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `nhat_ky` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `hanh_dong` varchar(80) NOT NULL,
  `doi_tuong` varchar(160) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  KEY `hanh_dong` (`hanh_dong`),
  CONSTRAINT `nhat_ky_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- 6. Dữ liệu danh mục & tài khoản Admin (dữ liệu demo: chạy database/seed_demo.php)
-- --------------------------------------------------------

INSERT IGNORE INTO `khoa` (`id`, `ten`) VALUES
(1, 'Khoa Công nghệ thông tin'),
(3, 'Khoa Ngoại ngữ'),
(2, 'Khoa Toán và Thống kê');

INSERT IGNORE INTO `hoc_ky` (`id`, `ten`, `hien_tai`) VALUES
(1, 'Học kỳ 1 – 2026-2027', 1),
(2, 'Học kỳ 2 – 2025-2026', 0);

INSERT IGNORE INTO `quyen` (`id`, `ma`, `ten`) VALUES
(1, 'quan_ly_ngan_hang', 'Quản lý ngân hàng câu hỏi'),
(2, 'tao_ky_thi', 'Tạo kỳ thi & ma trận đề'),
(3, 'duyet_cap_lai', 'Duyệt yêu cầu cấp lại quyền thi'),
(4, 'xem_bang_diem', 'Xem bảng điểm lớp học phần');

INSERT IGNORE INTO `users` (`id`, `ma_dinh_danh`, `mat_khau_hash`, `ho_ten`, `email`, `khoa_id`, `vai_tro`, `trang_thai`, `cho_xac_minh`, `phai_doi_mat_khau`, `email_verified_at`) VALUES
(1, 'AD0001', '$2y$10$kQ3vZ8mN1xYpL5tWd7uR2e4M2SHiSRfC3VxtkheG8a2b3M6UpN7Ti', 'Admin hệ thống', 'admin@qnu.edu.vn', 1, 'admin', 'hoat_dong', 0, 0, NOW());

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
