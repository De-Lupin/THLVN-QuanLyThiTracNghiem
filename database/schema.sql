-- Hệ thống quản lý thi trắc nghiệm trực tuyến – ĐH Quy Nhơn
-- Import: phpMyAdmin > Import, hoặc: mysql -u root < database/schema.sql
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS thitracnghiem CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE thitracnghiem;

CREATE TABLE khoa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma_dinh_danh VARCHAR(30) NOT NULL UNIQUE,          -- MSSV hoặc mã cán bộ / tên đăng nhập quản trị
  mat_khau_hash VARCHAR(255) NOT NULL,
  ho_ten VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(150) NULL UNIQUE,
  lop VARCHAR(40) NULL,
  khoa_id INT NULL,
  so_dien_thoai VARCHAR(20) NULL,
  vai_tro ENUM('sinh_vien','giang_vien','can_bo','truong_khoa','admin') NOT NULL DEFAULT 'sinh_vien',
  trang_thai ENUM('cho_xac_minh','hoat_dong','bi_khoa') NOT NULL DEFAULT 'cho_xac_minh',
  email_verified_at DATETIME NULL,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (khoa_id) REFERENCES khoa(id) ON DELETE SET NULL,
  INDEX (vai_tro), INDEX (trang_thai)
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (token_hash)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (token_hash)
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  selector CHAR(24) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE hoc_ky (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(60) NOT NULL,
  hien_tai TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE hoc_phan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) NOT NULL UNIQUE,
  ten VARCHAR(150) NOT NULL,
  khoa_id INT NULL,
  FOREIGN KEY (khoa_id) REFERENCES khoa(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lop_hoc_phan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(30) NOT NULL UNIQUE,
  ten VARCHAR(150) NOT NULL,
  hoc_phan_id INT NOT NULL,
  giang_vien_id INT NULL,
  FOREIGN KEY (hoc_phan_id) REFERENCES hoc_phan(id) ON DELETE CASCADE,
  FOREIGN KEY (giang_vien_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE phan_cong (                -- giảng viên được phân công học phần
  user_id INT NOT NULL,
  hoc_phan_id INT NOT NULL,
  PRIMARY KEY (user_id, hoc_phan_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (hoc_phan_id) REFERENCES hoc_phan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE quyen (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(40) NOT NULL UNIQUE,
  ten VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE nguoi_dung_quyen (
  user_id INT NOT NULL,
  quyen_id INT NOT NULL,
  PRIMARY KEY (user_id, quyen_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (quyen_id) REFERENCES quyen(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ky_thi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) NOT NULL UNIQUE,
  ten VARCHAR(180) NOT NULL,
  hoc_phan_id INT NULL,
  giang_vien_id INT NULL,
  hoc_ky_id INT NULL,
  nhom ENUM('giua_ky','cuoi_ky','dinh_ky') NOT NULL DEFAULT 'dinh_ky',
  loai ENUM('thong_thuong','quan_trong') NOT NULL DEFAULT 'thong_thuong',
  trang_thai ENUM('cho_duyet','da_duyet','da_khoa') NOT NULL DEFAULT 'da_duyet',
  thoi_luong INT NOT NULL DEFAULT 45,        -- phút
  so_cau INT NOT NULL DEFAULT 40,
  so_lan_thi INT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hoc_phan_id) REFERENCES hoc_phan(id) ON DELETE SET NULL,
  FOREIGN KEY (giang_vien_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (hoc_ky_id) REFERENCES hoc_ky(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ca_thi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ky_thi_id INT NOT NULL,
  phong VARCHAR(30) NOT NULL,
  ngay DATE NOT NULL,
  gio_mo TIME NOT NULL,
  gio_dong TIME NOT NULL,
  FOREIGN KEY (ky_thi_id) REFERENCES ky_thi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE luot_thi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ky_thi_id INT NOT NULL,
  ca_thi_id INT NULL,
  sinh_vien_id INT NOT NULL,
  bat_dau DATETIME NOT NULL,
  nop_luc DATETIME NULL,                    -- NULL = đang làm bài
  so_cau_dung INT NULL,
  diem DECIMAL(4,2) NULL,
  FOREIGN KEY (ky_thi_id) REFERENCES ky_thi(id) ON DELETE CASCADE,
  FOREIGN KEY (ca_thi_id) REFERENCES ca_thi(id) ON DELETE SET NULL,
  FOREIGN KEY (sinh_vien_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE su_co (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ca_thi_id INT NOT NULL,
  sinh_vien_id INT NULL,
  loai VARCHAR(60) NOT NULL,
  ly_do VARCHAR(255) NULL,
  nguoi_xu_ly_id INT NULL,
  thoi_diem DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ca_thi_id) REFERENCES ca_thi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cau_hoi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ma VARCHAR(20) NOT NULL UNIQUE,
  hoc_phan_id INT NOT NULL,
  giang_vien_id INT NULL,
  muc_do ENUM('nhan_biet','thong_hieu','van_dung') NOT NULL,
  noi_dung TEXT NOT NULL,
  giai_thich TEXT NULL,
  trang_thai ENUM('dang_dung','da_an') NOT NULL DEFAULT 'dang_dung',
  so_lan_dung_trong_de INT NOT NULL DEFAULT 0,
  so_luot_tra_loi INT NOT NULL DEFAULT 0,
  so_luot_dung INT NOT NULL DEFAULT 0,
  sua_lan_cuoi DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hoc_phan_id) REFERENCES hoc_phan(id) ON DELETE CASCADE,
  FOREIGN KEY (giang_vien_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE dap_an (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cau_hoi_id INT NOT NULL,
  thu_tu TINYINT NOT NULL,
  noi_dung VARCHAR(500) NOT NULL,
  dung TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (cau_hoi_id) REFERENCES cau_hoi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE thong_bao (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tieu_de VARCHAR(200) NOT NULL,
  noi_dung TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE nhat_ky (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  hanh_dong VARCHAR(80) NOT NULL,
  doi_tuong VARCHAR(160) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (created_at), INDEX (hanh_dong)
) ENGINE=InnoDB;

CREATE TABLE dong_bo_lich_su (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  loai_du_lieu VARCHAR(120) NOT NULL,
  so_ban_ghi INT NOT NULL DEFAULT 0,
  ket_qua ENUM('thanh_cong','that_bai') NOT NULL,
  chi_tiet VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cai_dat (
  khoa VARCHAR(60) PRIMARY KEY,
  gia_tri VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

INSERT INTO quyen (ma, ten) VALUES
 ('quan_ly_ngan_hang','Quản lý ngân hàng câu hỏi'),
 ('tao_ky_thi','Tạo kỳ thi & ma trận đề'),
 ('duyet_cap_lai','Duyệt yêu cầu cấp lại quyền thi'),
 ('xem_bang_diem','Xem bảng điểm lớp học phần');
INSERT INTO khoa (ten) VALUES ('Khoa Công nghệ thông tin'),('Khoa Toán và Thống kê'),('Khoa Ngoại ngữ');
INSERT INTO hoc_ky (ten, hien_tai) VALUES ('Học kỳ 1 – 2026-2027',1),('Học kỳ 2 – 2025-2026',0);
