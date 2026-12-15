<?php
// Xử lý đồng bộ dữ liệu từ tệp CSV (xuất từ hệ thống đào tạo của trường).
// Mỗi loại dữ liệu có danh sách cột bắt buộc. Mỗi dòng được xử lý riêng:
// hợp lệ -> trả về 'them' (thêm mới) hoặc 'capnhat' (cập nhật); lỗi -> ném RuntimeException kèm lý do.

const SYNC_TYPES = [
    'sinh_vien'     => ['Sinh viên',                        ['ma_dinh_danh', 'ho_ten', 'email', 'lop', 'khoa', 'so_dien_thoai']],
    'giang_vien'    => ['Giảng viên & cán bộ',              ['ma_dinh_danh', 'ho_ten', 'email', 'khoa', 'vai_tro']],
    'hoc_phan'      => ['Học phần',                         ['ma', 'ten', 'khoa']],
    'lop_hoc_phan'  => ['Lớp học phần',                     ['ma', 'ten', 'ma_hoc_phan', 'ma_giang_vien']],
    'lop_sinh_vien' => ['Danh sách sinh viên lớp học phần', ['ma_lop_hoc_phan', 'ma_sinh_vien']],
];

/** Đọc tệp CSV (UTF-8, có hoặc không có BOM; hỗ trợ cả dấu phẩy ',' và dấu chấm phẩy ';'). Trả về [các dòng, lỗi về cấu trúc tệp]. */
function dong_bo_doc_csv(string $duongDan, array $cotBatBuoc): array
{
    $f = @fopen($duongDan, 'r');
    if (!$f) return [[], 'Tệp rỗng hoặc không đọc được.'];

    // Bỏ BOM UTF-8 ngay từ đầu luồng (Excel "CSV UTF-8" thêm BOM)
    if (fread($f, 3) !== "\xEF\xBB\xBF") rewind($f);
    $viTriSauBom = ftell($f);

    // Tự nhận diện dấu phân cách ',' hoặc ';' (Excel tiếng Việt thường xuất CSV dùng ';')
    $dauPhanCach = ',';
    $dongMau = fgets($f);
    if ($dongMau === false) { fclose($f); return [[], 'Tệp rỗng hoặc không đọc được.']; }
    if (substr_count($dongMau, ';') > substr_count($dongMau, ',')) {
        $dauPhanCach = ';';
    }
    fseek($f, $viTriSauBom);

    $dongDau = fgetcsv($f, null, $dauPhanCach, '"', '');
    if (!$dongDau) { fclose($f); return [[], 'Tệp rỗng hoặc không đọc được.']; }

    $tenCot = array_map(fn($c) => mb_strtolower(trim((string)$c)), $dongDau);
    $thieu = array_diff($cotBatBuoc, $tenCot);
    if ($thieu) { fclose($f); return [[], 'Thiếu cột: ' . implode(', ', $thieu)]; }

    $cacDong = [];
    $soDong = 1;
    while (($r = fgetcsv($f, null, $dauPhanCach, '"', '')) !== false) {
        $soDong++;
        if (!array_filter($r, fn($o) => trim((string)$o) !== '')) continue;                       // bỏ dòng trống
        $dong = [];
        foreach ($tenCot as $i => $ten) $dong[$ten] = trim((string)($r[$i] ?? ''));
        $dong['_so_dong'] = $soDong;
        $cacDong[] = $dong;
    }
    fclose($f);
    return [$cacDong, null];
}

/** Tìm khoa theo tên; chưa có thì tạo mới (chỉ khi $apDung = true). */
function dong_bo_khoa(string $ten, bool $apDung): ?int
{
    if ($ten === '') return null;
    $id = fetch_val('SELECT id FROM khoa WHERE LOWER(ten) = LOWER(?)', [$ten]);
    if ($id) return (int)$id;
    if (!$apDung) return null;
    q('INSERT INTO khoa (ten) VALUES (?)', [$ten]);
    return (int)db()->lastInsertId();
}

/**
 * Xử lý toàn bộ một loại dữ liệu. $apDung = false: chỉ đếm để xem trước, KHÔNG ghi vào CSDL.
 * Trả về ['them' => số bản ghi thêm, 'capnhat' => số cập nhật, 'loi' => [[loại, dòng, mã, lý do], ...]].
 */
function dong_bo_xu_ly(string $loai, array $cacDong, bool $apDung): array
{
    $kq = ['them' => 0, 'capnhat' => 0, 'loi' => []];
    $daThay = [];
    $emailDaThay = [];

    foreach ($cacDong as $dong) {
        if ($loai === 'lop_sinh_vien') {
            $maLop = $dong['ma_lop_hoc_phan'] ?? '';
            $maSv  = $dong['ma_sinh_vien'] ?? '';
            $maHienThi = trim("$maLop - $maSv", ' -');
            $khoaTrung = $maLop . '|' . $maSv;
        } else {
            $maHienThi = $dong['ma_dinh_danh'] ?? $dong['ma'] ?? '';
            $khoaTrung = $maHienThi;
        }

        try {
            if ($loai === 'lop_sinh_vien') {
                if (($dong['ma_lop_hoc_phan'] ?? '') === '') throw new RuntimeException('Thiếu mã lớp học phần.');
                if (($dong['ma_sinh_vien'] ?? '') === '')    throw new RuntimeException('Thiếu mã sinh viên.');
            } else {
                if ($maHienThi === '')                       throw new RuntimeException('Thiếu mã.');
            }
            if (isset($daThay[$khoaTrung]))                  throw new RuntimeException('Bản ghi bị trùng trong tệp.');
            $daThay[$khoaTrung] = true;

            $ketQua = match ($loai) {                       // 'them' hoặc 'capnhat'
                'sinh_vien', 'giang_vien' => dong_bo_tai_khoan($dong, $loai, $apDung, $emailDaThay),
                'hoc_phan'                => dong_bo_hoc_phan($dong, $apDung),
                'lop_hoc_phan'            => dong_bo_lop_hoc_phan($dong, $apDung),
                'lop_sinh_vien'           => dong_bo_lop_sinh_vien($dong, $apDung),
            };
            $kq[$ketQua]++;
        } catch (RuntimeException $loi) {
            $kq['loi'][] = [SYNC_TYPES[$loai][0], $dong['_so_dong'], $maHienThi, $loi->getMessage()];
        } catch (PDOException $loi) {
            $kq['loi'][] = [SYNC_TYPES[$loai][0], $dong['_so_dong'], $maHienThi, 'Lỗi dữ liệu (trùng mã, email hoặc vượt độ dài cột).'];
        }
    }
    return $kq;
}

/** Sinh viên / giảng viên / cán bộ. Tài khoản mới: mật khẩu mặc định = Tên + mã, phải đổi ở lần đăng nhập đầu. */
function dong_bo_tai_khoan(array $d, string $loai, bool $apDung, array &$emailDaThay): string
{
    $ma = $d['ma_dinh_danh'];
    $email = mb_strtolower($d['email']);
    $vaiTro = 'sinh_vien';

    if ($loai === 'sinh_vien') {
        if (!preg_match('/^\d{8,15}$/', $ma)) throw new RuntimeException('MSSV phải gồm 8–15 chữ số.');
    } else {
        $vaiTro = $d['vai_tro'];
        if (!in_array($vaiTro, ['giang_vien', 'can_bo', 'truong_khoa'], true)) throw new RuntimeException('vai_tro phải là giang_vien, can_bo hoặc truong_khoa.');
        if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $ma)) throw new RuntimeException('Mã cán bộ không hợp lệ.');
    }
    if ($d['ho_ten'] === '')                                   throw new RuntimeException('Thiếu họ tên.');
    if (mb_strlen($d['ho_ten']) > 120)                         throw new RuntimeException('Họ tên tối đa 120 ký tự.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))            throw new RuntimeException('Email không hợp lệ.');
    if (mb_strlen($email) > 150)                               throw new RuntimeException('Email tối đa 150 ký tự.');
    if (isset($emailDaThay[$email]))                           throw new RuntimeException('Email bị trùng với dòng khác trong tệp.');
    if (fetch_val('SELECT 1 FROM users WHERE email = ? AND ma_dinh_danh <> ?', [$email, $ma])) throw new RuntimeException('Email đã thuộc tài khoản khác.');

    $co = fetch_one('SELECT * FROM users WHERE ma_dinh_danh = ?', [$ma]);                    // tài khoản đã có?
    if ($co && $co['vai_tro'] === 'admin')                                   throw new RuntimeException('Không đồng bộ đè lên tài khoản Admin.');
    if ($co && $loai === 'sinh_vien' && $co['vai_tro'] !== 'sinh_vien')      throw new RuntimeException('Mã trùng với tài khoản không phải sinh viên.');
    if ($co && $loai === 'giang_vien' && $co['vai_tro'] === 'sinh_vien')     throw new RuntimeException('Mã trùng với tài khoản sinh viên đã có.');

    $khoaId = dong_bo_khoa($d['khoa'] ?? '', $apDung);
    $lop = ($d['lop'] ?? '') ?: null;
    if ($lop !== null && mb_strlen($lop) > 40)                               throw new RuntimeException('Tên lớp tối đa 40 ký tự.');
    $sdt = ($d['so_dien_thoai'] ?? '') ?: null;
    if ($sdt !== null && !preg_match('/^(0|\+84)\d{9,10}$/', $sdt))         throw new RuntimeException('Số điện thoại không hợp lệ.');

    $emailDaThay[$email] = true;

    if ($co) {   // Cập nhật thông tin (không đổi mật khẩu); ô để trống thì giữ nguyên giá trị cũ
        if ($apDung) {
            q('UPDATE users SET ho_ten = ?, email = ?, vai_tro = ?, khoa_id = COALESCE(?, khoa_id), lop = COALESCE(?, lop), so_dien_thoai = COALESCE(?, so_dien_thoai) WHERE id = ?',
              [$d['ho_ten'], $email, $loai === 'giang_vien' ? $vaiTro : $co['vai_tro'], $khoaId, $lop, $sdt, $co['id']]);
        }
        return 'capnhat';
    }
    if ($apDung) {
        q("INSERT INTO users (ma_dinh_danh, mat_khau_hash, ho_ten, email, lop, khoa_id, so_dien_thoai, vai_tro, trang_thai, phai_doi_mat_khau) VALUES (?,?,?,?,?,?,?,?,'hoat_dong',1)",
          [$ma, password_hash(mat_khau_mac_dinh($d['ho_ten'], $ma), PASSWORD_DEFAULT), $d['ho_ten'], $email, $lop, $khoaId, $sdt, $vaiTro]);
    }
    return 'them';
}

function dong_bo_hoc_phan(array $d, bool $apDung): string
{
    if ($d['ten'] === '') throw new RuntimeException('Thiếu tên học phần.');
    if (mb_strlen($d['ma']) > 20)   throw new RuntimeException('Mã học phần tối đa 20 ký tự.');
    if (mb_strlen($d['ten']) > 150) throw new RuntimeException('Tên học phần tối đa 150 ký tự.');
    $khoaId = dong_bo_khoa($d['khoa'], $apDung);
    $id = fetch_val('SELECT id FROM hoc_phan WHERE ma = ?', [$d['ma']]);
    if ($id) {
        if ($apDung) q('UPDATE hoc_phan SET ten = ?, khoa_id = COALESCE(?, khoa_id) WHERE id = ?', [$d['ten'], $khoaId, $id]);
        return 'capnhat';
    }
    if ($apDung) q('INSERT INTO hoc_phan (ma, ten, khoa_id) VALUES (?,?,?)', [$d['ma'], $d['ten'], $khoaId]);
    return 'them';
}

function dong_bo_lop_hoc_phan(array $d, bool $apDung): string
{
    if ($d['ten'] === '') throw new RuntimeException('Thiếu tên lớp.');
    if (mb_strlen($d['ma']) > 30)   throw new RuntimeException('Mã lớp học phần tối đa 30 ký tự.');
    if (mb_strlen($d['ten']) > 150) throw new RuntimeException('Tên lớp học phần tối đa 150 ký tự.');
    $hocPhanId = fetch_val('SELECT id FROM hoc_phan WHERE ma = ?', [$d['ma_hoc_phan']]);
    if (!$hocPhanId) throw new RuntimeException('Không tìm thấy học phần ' . $d['ma_hoc_phan'] . ' (hãy đồng bộ học phần trước).');

    $giangVienId = null;
    if ($d['ma_giang_vien'] !== '') {
        $giangVienId = fetch_val("SELECT id FROM users WHERE ma_dinh_danh = ? AND vai_tro IN ('giang_vien','truong_khoa')", [$d['ma_giang_vien']]);
        if (!$giangVienId) throw new RuntimeException('Không tìm thấy giảng viên ' . $d['ma_giang_vien'] . '.');
    }

    // Nếu tệp có thêm cột tùy chọn ds_sinh_vien (vd: 4751050010;4751050011), kiểm tra & gắn luôn vào lop_sinh_vien
    $dsSvIds = [];
    if (!empty($d['ds_sinh_vien'])) {
        $cacMaSv = array_unique(array_filter(array_map('trim', preg_split('/[;|\s]+/', $d['ds_sinh_vien']))));
        foreach ($cacMaSv as $maSv) {
            $svId = fetch_val("SELECT id FROM users WHERE ma_dinh_danh = ? AND vai_tro = 'sinh_vien'", [$maSv]);
            if (!$svId) throw new RuntimeException('Không tìm thấy sinh viên ' . $maSv . ' trong cột ds_sinh_vien.');
            $dsSvIds[] = (int)$svId;
        }
    }

    $id = fetch_val('SELECT id FROM lop_hoc_phan WHERE ma = ?', [$d['ma']]);
    if ($id) {
        if ($apDung) {
            q('UPDATE lop_hoc_phan SET ten = ?, hoc_phan_id = ?, giang_vien_id = ? WHERE id = ?', [$d['ten'], $hocPhanId, $giangVienId, $id]);
            foreach ($dsSvIds as $svId) {
                q('INSERT IGNORE INTO lop_sinh_vien (lop_hoc_phan_id, sinh_vien_id) VALUES (?,?)', [(int)$id, $svId]);
            }
        }
        return 'capnhat';
    }
    if ($apDung) {
        q('INSERT INTO lop_hoc_phan (ma, ten, hoc_phan_id, giang_vien_id) VALUES (?,?,?,?)', [$d['ma'], $d['ten'], $hocPhanId, $giangVienId]);
        $moiId = (int)db()->lastInsertId();
        foreach ($dsSvIds as $svId) {
            q('INSERT IGNORE INTO lop_sinh_vien (lop_hoc_phan_id, sinh_vien_id) VALUES (?,?)', [$moiId, $svId]);
        }
    }
    return 'them';
}

/** Đồng bộ danh sách sinh viên thuộc lớp học phần (bảng lop_sinh_vien). */
function dong_bo_lop_sinh_vien(array $d, bool $apDung): string
{
    $lopId = fetch_val('SELECT id FROM lop_hoc_phan WHERE ma = ?', [$d['ma_lop_hoc_phan']]);
    if (!$lopId) throw new RuntimeException('Không tìm thấy lớp học phần ' . $d['ma_lop_hoc_phan'] . ' (hãy đồng bộ lớp học phần trước).');

    $svId = fetch_val("SELECT id FROM users WHERE ma_dinh_danh = ? AND vai_tro = 'sinh_vien'", [$d['ma_sinh_vien']]);
    if (!$svId) throw new RuntimeException('Không tìm thấy sinh viên ' . $d['ma_sinh_vien'] . ' (hãy đồng bộ sinh viên trước).');

    $daTonTai = fetch_val('SELECT 1 FROM lop_sinh_vien WHERE lop_hoc_phan_id = ? AND sinh_vien_id = ?', [(int)$lopId, (int)$svId]);
    if ($daTonTai) {
        return 'capnhat';
    }
    if ($apDung) {
        q('INSERT INTO lop_sinh_vien (lop_hoc_phan_id, sinh_vien_id) VALUES (?,?)', [(int)$lopId, (int)$svId]);
    }
    return 'them';
}

/** Xóa các tệp CSV tạm. */
function dong_bo_don_dep(array $cacTep): void
{
    foreach ($cacTep as $t) if (is_string($t) && is_file($t)) @unlink($t);
}
