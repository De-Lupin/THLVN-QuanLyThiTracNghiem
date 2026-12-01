-- Bảng cho chức năng giảng viên – Ngân hàng câu hỏi.
-- Nếu schema.sql của nhóm đã có các bảng này thì chỉ cần đối chiếu tên bảng / tên cột
-- (đã có sẵn: mon_hoc(id, ten_mon) và bảng người dùng).

CREATE TABLE IF NOT EXISTS phan_cong_mon (
    giang_vien_id INT UNSIGNED NOT NULL,
    mon_hoc_id    INT UNSIGNED NOT NULL,
    PRIMARY KEY (giang_vien_id, mon_hoc_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cau_hoi (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ma_cau        VARCHAR(20)  NOT NULL,
    mon_hoc_id    INT UNSIGNED NOT NULL,
    muc_do        ENUM('nhan_biet','thong_hieu','van_dung') NOT NULL,
    noi_dung      TEXT         NOT NULL,
    hinh_anh      VARCHAR(60)  NULL,
    giai_thich    TEXT         NULL,
    trang_thai    ENUM('hien','an','da_xoa') NOT NULL DEFAULT 'hien',
    phien_ban     INT UNSIGNED NOT NULL DEFAULT 1,
    thay_the_cho  INT UNSIGNED NULL COMMENT 'Mã bản cũ mà bản này thay thế (câu đã có bài làm)',
    nguoi_tao_id  INT UNSIGNED NOT NULL,
    ngay_tao      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_sua      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_mon_trang_thai (mon_hoc_id, trang_thai),
    KEY idx_ma_cau (ma_cau),
    KEY idx_thay_the (thay_the_cho)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dap_an (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    cau_hoi_id  INT UNSIGNED NOT NULL,
    noi_dung    VARCHAR(500) NOT NULL,
    la_dung     TINYINT(1)   NOT NULL DEFAULT 0,
    thu_tu      TINYINT UNSIGNED NOT NULL,
    KEY idx_cau_hoi (cau_hoi_id),
    CONSTRAINT fk_dap_an_cau_hoi FOREIGN KEY (cau_hoi_id) REFERENCES cau_hoi (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Các bảng của Phòng thi / làm bài (de_thi_cau_hoi, bai_lam_chi_tiet, ky_thi, bai_lam...) nằm trong phong_thi.sql.
-- Ngân hàng câu hỏi chỉ ĐỌC hai bảng de_thi_cau_hoi và bai_lam_chi_tiet để đếm lượt dùng và tỉ lệ làm đúng;
-- chưa có thì mã vẫn chạy (coi như 0).
