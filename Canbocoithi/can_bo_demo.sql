-- Dữ liệu mẫu để thử màn Ca thi và danh sách dự thi (chỉ dùng khi phát triển).
-- Import SAU can_bo.sql.
SET NAMES utf8mb4;
SET time_zone = '+07:00';
USE thitracnghiem;

INSERT IGNORE INTO du_thi (ky_thi_id, sinh_vien_id, lop_hoc_phan_id)
SELECT k.id, u.id, (SELECT l.id FROM lop_hoc_phan l WHERE l.hoc_phan_id = k.hoc_phan_id ORDER BY l.id LIMIT 1)
FROM ky_thi k JOIN users u ON u.vai_tro = 'sinh_vien'
WHERE k.trang_thai = 'da_duyet';

UPDATE du_thi d JOIN (SELECT id FROM users WHERE vai_tro = 'sinh_vien' ORDER BY id DESC LIMIT 2) x ON x.id = d.sinh_vien_id
SET d.du_dieu_kien = 0;

DELETE FROM luot_thi WHERE ca_thi_id IN (SELECT id FROM ca_thi WHERE phong = 'P99');
DELETE FROM ca_thi WHERE phong = 'P99';

INSERT INTO ca_thi (ky_thi_id, phong, ngay, gio_mo, gio_dong)
SELECT k.id, 'P99', CURDATE(), '00:00:00', '23:59:00' FROM ky_thi k WHERE k.ma = 'KT04';

UPDATE du_thi d
JOIN (SELECT d2.id, ROW_NUMBER() OVER (ORDER BY d2.sinh_vien_id) AS rn
      FROM du_thi d2 JOIN ky_thi k ON k.id = d2.ky_thi_id
      WHERE k.ma = 'KT04' AND d2.du_dieu_kien = 1) x ON x.id = d.id
SET d.ca_thi_id = (SELECT MAX(id) FROM ca_thi WHERE phong = 'P99'), d.trang_thai = 'da_duyet',
    d.nguoi_duyet_id = (SELECT id FROM users WHERE vai_tro = 'can_bo' LIMIT 1), d.duyet_luc = NOW()
WHERE x.rn <= 8;

INSERT INTO luot_thi (ky_thi_id, ca_thi_id, sinh_vien_id, bat_dau, nop_luc, nop_kieu, so_cau_da_luu, so_lan_vao_lai, ket_noi_cuoi, mat_ket_noi_phut, bi_khoa)
SELECT c.ky_thi_id, c.id, t.sinh_vien_id,
  CASE t.rn WHEN 1 THEN NOW() - INTERVAL 10 MINUTE WHEN 2 THEN NOW() - INTERVAL 12 MINUTE WHEN 3 THEN NOW() - INTERVAL 9 MINUTE WHEN 4 THEN NOW() - INTERVAL 25 MINUTE ELSE NOW() - INTERVAL 31 MINUTE END,
  CASE t.rn WHEN 4 THEN NOW() - INTERVAL 5 MINUTE WHEN 5 THEN NOW() - INTERVAL 1 MINUTE ELSE NULL END,
  CASE t.rn WHEN 4 THEN 'thu_cong' WHEN 5 THEN 'mat_ket_noi' ELSE NULL END,
  CASE t.rn WHEN 1 THEN 8 WHEN 2 THEN 5 WHEN 3 THEN 6 WHEN 4 THEN 20 ELSE 12 END,
  CASE t.rn WHEN 2 THEN 1 WHEN 3 THEN 3 ELSE 0 END,
  CASE t.rn WHEN 1 THEN NOW() WHEN 2 THEN NOW() - INTERVAL 6 MINUTE WHEN 3 THEN NOW() - INTERVAL 3 MINUTE WHEN 4 THEN NOW() - INTERVAL 5 MINUTE ELSE NOW() - INTERVAL 9 MINUTE END,
  CASE t.rn WHEN 2 THEN 6 WHEN 3 THEN 3 WHEN 5 THEN 8 ELSE 0 END,
  CASE t.rn WHEN 3 THEN 1 ELSE 0 END
FROM ca_thi c
JOIN (SELECT d.sinh_vien_id, ROW_NUMBER() OVER (ORDER BY d.sinh_vien_id) AS rn FROM du_thi d WHERE d.ca_thi_id = (SELECT MAX(id) FROM ca_thi WHERE phong = 'P99')) t ON t.rn <= 5
WHERE c.phong = 'P99';
