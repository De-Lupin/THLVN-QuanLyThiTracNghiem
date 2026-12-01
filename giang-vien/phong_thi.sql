-- Bảng cho chức năng giảng viên – Thống kê câu hỏi và Phòng thi & bảng điểm.
-- Nếu schema.sql của nhóm đã có các bảng tương đương (lớp học phần, sinh viên, kỳ thi, bài làm)
-- thì chỉ cần đối chiếu tên bảng / tên cột; không cần chạy tệp này.
-- Cần chạy sau cau_hoi.sql (có mon_hoc, cau_hoi).

CREATE TABLE IF NOT EXISTS lop_hoc_phan (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ma_lop        VARCHAR(30)  NOT NULL,
    ten_lop       VARCHAR(150) NOT NULL,
    mon_hoc_id    INT UNSIGNED NOT NULL,
    giang_vien_id INT UNSIGNED NOT NULL,
    KEY idx_giang_vien (giang_vien_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sinh_vien (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ma_sinh_vien  VARCHAR(20)  NOT NULL,
    ho_ten        VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_ma_sinh_vien (ma_sinh_vien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lop_sinh_vien (
    lop_hoc_phan_id INT UNSIGNED NOT NULL,
    sinh_vien_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (lop_hoc_phan_id, sinh_vien_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ky_thi (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ten_ky_thi        VARCHAR(200) NOT NULL,
    mon_hoc_id        INT UNSIGNED NOT NULL,
    lop_hoc_phan_id   INT UNSIGNED NOT NULL,
    thoi_luong        INT UNSIGNED NOT NULL COMMENT 'phút',
    so_lan_thi        INT UNSIGNED NOT NULL DEFAULT 1,
    xao_tron_cau_hoi  TINYINT(1) NOT NULL DEFAULT 0,
    xao_tron_dap_an   TINYINT(1) NOT NULL DEFAULT 0,
    xem_dap_an        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'cho xem đáp án sau khi nộp',
    quan_trong        TINYINT(1) NOT NULL DEFAULT 0,
    so_nhan_biet      INT UNSIGNED NOT NULL DEFAULT 0,
    so_thong_hieu     INT UNSIGNED NOT NULL DEFAULT 0,
    so_van_dung       INT UNSIGNED NOT NULL DEFAULT 0,
    trang_thai        ENUM('nhap','cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'nhap',
    nguoi_tao_id      INT UNSIGNED NOT NULL,
    ngay_tao          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_sua          DATETIME NULL,
    KEY idx_nguoi_tao (nguoi_tao_id),
    KEY idx_lop (lop_hoc_phan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS de_thi_cau_hoi (
    ky_thi_id   INT UNSIGNED NOT NULL,
    cau_hoi_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (ky_thi_id, cau_hoi_id),
    KEY idx_cau_hoi (cau_hoi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bai_lam (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ky_thi_id     INT UNSIGNED NOT NULL,
    sinh_vien_id  INT UNSIGNED NOT NULL,
    lan_thi       INT UNSIGNED NOT NULL DEFAULT 1,
    diem          DECIMAL(4,2) NOT NULL DEFAULT 0 COMMENT 'thang 10',
    nop_luc       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ky_thi_sv (ky_thi_id, sinh_vien_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bai_lam_chi_tiet (
    bai_lam_id  INT UNSIGNED NOT NULL,
    cau_hoi_id  INT UNSIGNED NOT NULL,
    dung        TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (bai_lam_id, cau_hoi_id),
    KEY idx_cau_hoi (cau_hoi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
