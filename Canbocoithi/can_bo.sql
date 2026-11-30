-- Bảng cho phần Cán bộ coi thi. Import sau schema.sql: phpMyAdmin > chọn CSDL thitracnghiem > Import.
-- Chạy nhiều lần không sao (CREATE TABLE IF NOT EXISTS).
SET NAMES utf8mb4;
USE thitracnghiem;

CREATE TABLE IF NOT EXISTS du_thi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ky_thi_id INT NOT NULL,
  sinh_vien_id INT NOT NULL,
  lop_hoc_phan_id INT NULL,
  ca_thi_id INT NULL,
  du_dieu_kien TINYINT(1) NOT NULL DEFAULT 1,
  trang_thai ENUM('chua_duyet','da_duyet','da_loai') NOT NULL DEFAULT 'chua_duyet',
  nguoi_duyet_id INT NULL,
  duyet_luc DATETIME NULL,
  UNIQUE KEY uq_ky_sv (ky_thi_id, sinh_vien_id),
  INDEX (ca_thi_id),
  FOREIGN KEY (ky_thi_id) REFERENCES ky_thi(id) ON DELETE CASCADE,
  FOREIGN KEY (sinh_vien_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lop_hoc_phan_id) REFERENCES lop_hoc_phan(id) ON DELETE SET NULL,
  FOREIGN KEY (ca_thi_id) REFERENCES ca_thi(id) ON DELETE SET NULL,
  FOREIGN KEY (nguoi_duyet_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE luot_thi
  ADD COLUMN IF NOT EXISTS so_lan_vao_lai   INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS so_cau_da_luu    INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS ket_noi_cuoi     DATETIME NULL,
  ADD COLUMN IF NOT EXISTS mat_ket_noi_phut INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS cong_them_phut   INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS bi_khoa          TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS nop_kieu         ENUM('thu_cong','het_gio','mat_ket_noi') NULL,
  ADD COLUMN IF NOT EXISTS mo_lai_so_lan    INT NOT NULL DEFAULT 0;

ALTER TABLE su_co
  ADD COLUMN IF NOT EXISTS so_phut              INT NULL,
  ADD COLUMN IF NOT EXISTS pham_vi              ENUM('mot_sv','ca_thi') NOT NULL DEFAULT 'mot_sv',
  ADD COLUMN IF NOT EXISTS giang_vien_dong_y_id INT NULL,
  ADD COLUMN IF NOT EXISTS ket_qua              VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS bien_ban (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ca_thi_id INT NOT NULL,
  tong_ket TEXT NULL,
  nguoi_lap_id INT NULL,
  so_duoc_duyet INT NULL,
  so_da_nop INT NULL,
  so_vang INT NULL,
  so_su_co INT NULL,
  xac_nhan_luc DATETIME NULL,
  nguoi_xac_nhan_id INT NULL,
  UNIQUE KEY uq_ca (ca_thi_id),
  FOREIGN KEY (ca_thi_id) REFERENCES ca_thi(id) ON DELETE CASCADE,
  FOREIGN KEY (nguoi_lap_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (nguoi_xac_nhan_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
