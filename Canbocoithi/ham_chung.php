<?php
/* Hàm và hằng số dùng chung cho khu vực Cán bộ coi thi (public/can-bo/*). */
$duong_dan_bootstrap = is_file(dirname(__DIR__, 2) . '/app/bootstrap.php')
    ? dirname(__DIR__, 2) . '/app/bootstrap.php'
    : dirname(__DIR__) . '/app/bootstrap.php';
require_once $duong_dan_bootstrap;

const THOI_GIAN_MAT_KET_NOI_GIAY = 60;   // quá ngần này giây không nhận được tín hiệu thì coi là mất kết nối
const SO_LAN_VAO_LAI_TOI_DA      = 3;    // vào lại quá số lần này thì tạm khóa trong ca thi
const SO_PHUT_GIA_HAN_TOI_DA     = 15;   // số phút cộng thêm tối đa cho một sinh viên khi chưa cần giảng viên đồng ý
const SO_PHUT_GIA_HAN_TRAN       = 60;   // trần cho một lần xử lý, kể cả khi giảng viên đã đồng ý
const THOI_GIAN_MO_LAI_PHUT      = 30;   // được mở lại bài trong ngần này phút sau giờ hết

const DANH_SACH_LOAI_XU_LY = [
    'tiep_tuc' => 'Cho tiếp tục bài đã lưu',
    'gia_han'  => 'Cộng thêm giờ',
    'mo_lai'   => 'Mở lại bài thi',
];

/** Chuyển trang nội bộ trong thư mục can-bo. */
function chuyen_trang_can_bo(string $duong_dan): void {
    header('Location: ' . $duong_dan);
    exit;
}

/** Lấy giá trị biểu mẫu cũ lưu tạm trong session khi nhập lỗi. */
function lay_du_lieu_cu(string $ten_truong, string $mac_dinh = '', string $khoa_session = 'du_lieu_cu_can_bo'): string {
    if (isset($_SESSION[$khoa_session][$ten_truong])) {
        return (string)$_SESSION[$khoa_session][$ten_truong];
    }
    return $mac_dinh;
}

/** Xóa dữ liệu biểu mẫu cũ sau khi đã hiển thị lại. */
function xoa_du_lieu_cu(string $khoa_session = 'du_lieu_cu_can_bo'): void {
    unset($_SESSION[$khoa_session]);
}

/** Tạo chuỗi dấu hỏi chấm (?, ?, ?) cho mệnh đề SQL IN. */
function tao_chuoi_hoi_cham(array $danh_sach_id): string {
    return implode(',', array_fill(0, count($danh_sach_id), '?'));
}

/** Trả về [mã, nhãn, màu] của ca thi theo giờ hiện tại của máy chủ. */
function lay_trang_thai_ca_thi(array $ca_thi): array {
    $bay_gio = time();
    if ($bay_gio < strtotime($ca_thi['ngay'] . ' ' . $ca_thi['gio_mo'])) {
        return ['chua_mo', 'Chưa mở', 'gray'];
    }
    if ($bay_gio <= strtotime($ca_thi['ngay'] . ' ' . $ca_thi['gio_dong'])) {
        return ['dang_mo', 'Đang mở', 'green'];
    }
    return ['da_dong', 'Đã đóng', 'red'];
}

/** Nhãn ngắn của ca thi trong ô chọn, kèm tên môn và lớp học phần (nếu có). */
function tao_nhan_ca_thi(array $ca_thi, int $so_thu_tu, string $ten_mon_lop = ''): string {
    $phan_dau = 'Ca thi ' . $so_thu_tu . ($ten_mon_lop !== '' ? ' · ' . $ten_mon_lop : '');
    return $phan_dau
        . ' · ' . date('d/m/Y', strtotime($ca_thi['ngay']))
        . ' ' . substr($ca_thi['gio_mo'], 0, 5)
        . '–' . substr($ca_thi['gio_dong'], 0, 5)
        . ' · ' . $ca_thi['phong'];
}

/** Kiểm tra CSDL đã có đủ bảng, cột của phần cán bộ chưa. Trả về tên bảng còn thiếu hoặc null. */
function kiem_tra_thieu_csdl(): ?string {
    $danh_sach_kiem_tra = [
        ['du_thi', 'id'],
        ['luot_thi', 'so_lan_vao_lai'],
        ['su_co', 'so_phut'],
        ['bien_ban', 'id'],
    ];
    foreach ($danh_sach_kiem_tra as [$ten_bang, $ten_cot]) {
        try {
            db()->query("SELECT $ten_cot FROM $ten_bang LIMIT 1");
        } catch (PDOException $ngoai_le) {
            return $ten_bang;
        }
    }
    return null;
}

/** Hiện thông báo thiếu bảng trong khung cán bộ rồi dừng. */
function hien_thi_bao_thieu_csdl(string $ten_bang): void {
    require __DIR__ . '/dau_trang.php';
    echo '<div class="alert alert-warn">Cơ sở dữ liệu chưa đủ bảng hoặc cột cho phần này (thiếu: <b>'
        . e($ten_bang)
        . '</b>). Hãy import tệp <b>public/can-bo/can_bo.sql</b> bằng phpMyAdmin (chọn cơ sở dữ liệu thitracnghiem, tab Import), rồi tải lại trang. Muốn có sẵn dữ liệu thử thì import thêm <b>public/can-bo/can_bo_demo.sql</b>.</div>';
    require __DIR__ . '/chan_trang.php';
    exit;
}

/**
 * Chọn kỳ thi và ca thi từ tham số ky, ca (GET hoặc POST).
 * Trả về [danh_sach_ky_thi, ky_thi_dang_chon, danh_sach_ca_thi, ca_thi_dang_chon, mang_so_thu_tu].
 */
function chon_ky_thi_va_ca_thi(): array {
    $danh_sach_ky_thi = fetch_all(
        "SELECT id, ma, ten, hoc_phan_id, giang_vien_id, thoi_luong, so_cau
         FROM ky_thi WHERE trang_thai IN ('da_duyet','da_khoa') ORDER BY id DESC"
    );
    $ma_ky_thi = (int)(is_post() ? post('ky') : get('ky'));
    $ky_thi_dang_chon = null;

    foreach ($danh_sach_ky_thi as $ky_thi) {
        if ((int)$ky_thi['id'] === $ma_ky_thi) {
            $ky_thi_dang_chon = $ky_thi;
        }
    }

    if (!$ky_thi_dang_chon && $danh_sach_ky_thi) {
        $danh_sach_id_ky = array_map(fn($ky_thi) => (int)$ky_thi['id'], $danh_sach_ky_thi);
        $ma_ky_mac_dinh = (int)$danh_sach_ky_thi[0]['id'];
        $tat_ca_ca_thi = fetch_all(
            'SELECT * FROM ca_thi WHERE ky_thi_id IN (' . tao_chuoi_hoi_cham($danh_sach_id_ky) . ')',
            $danh_sach_id_ky
        );
        foreach ($tat_ca_ca_thi as $ca_thi) {
            if (lay_trang_thai_ca_thi($ca_thi)[0] === 'dang_mo') {
                $ma_ky_mac_dinh = (int)$ca_thi['ky_thi_id'];
                break;
            }
        }
        foreach ($danh_sach_ky_thi as $ky_thi) {
            if ((int)$ky_thi['id'] === $ma_ky_mac_dinh) {
                $ky_thi_dang_chon = $ky_thi;
            }
        }
    }

    $danh_sach_ca_thi = $ky_thi_dang_chon
        ? fetch_all('SELECT * FROM ca_thi WHERE ky_thi_id = ? ORDER BY ngay, gio_mo, id', [(int)$ky_thi_dang_chon['id']])
        : [];

    $mang_so_thu_tu = [];
    foreach ($danh_sach_ca_thi as $chi_so => $ca_thi) {
        $mang_so_thu_tu[(int)$ca_thi['id']] = $chi_so + 1;
    }

    $ma_ca_thi = (int)(is_post() ? post('ca') : get('ca'));
    $ca_thi_dang_chon = null;
    foreach ($danh_sach_ca_thi as $ca_thi) {
        if ((int)$ca_thi['id'] === $ma_ca_thi) {
            $ca_thi_dang_chon = $ca_thi;
        }
    }

    if (!$ca_thi_dang_chon && $danh_sach_ca_thi) {
        foreach ($danh_sach_ca_thi as $ca_thi) {
            if (lay_trang_thai_ca_thi($ca_thi)[0] === 'dang_mo') {
                $ca_thi_dang_chon = $ca_thi;
                break;
            }
        }
        if (!$ca_thi_dang_chon) {
            foreach ($danh_sach_ca_thi as $ca_thi) {
                if (lay_trang_thai_ca_thi($ca_thi)[0] === 'chua_mo') {
                    $ca_thi_dang_chon = $ca_thi;
                    break;
                }
            }
        }
        if (!$ca_thi_dang_chon) {
            $ca_thi_dang_chon = end($danh_sach_ca_thi);
        }
    }

    return [$danh_sach_ky_thi, $ky_thi_dang_chon, $danh_sach_ca_thi, $ca_thi_dang_chon, $mang_so_thu_tu];
}

/** Thanh chọn kỳ thi và ca thi dùng chung (biểu mẫu GET, tự gửi khi đổi). */
function tao_thanh_chon_ca_html(
    array $danh_sach_ky_thi,
    ?array $ky_thi_dang_chon,
    array $danh_sach_ca_thi,
    ?array $ca_thi_dang_chon,
    array $mang_so_thu_tu,
    string $noi_dung_them = '',
    array $tham_so_giu = []
): string {
    // Lấy danh sách lớp học phần của từng ca để hiển thị rõ môn & lớp
    $lop_theo_ca = [];
    if ($danh_sach_ca_thi) {
        $danh_sach_id_ca = array_map(fn($ca) => (int)$ca['id'], $danh_sach_ca_thi);
        try {
            $du_lieu_lop_ca = fetch_all(
                'SELECT DISTINCT d.ca_thi_id, l.ten
                 FROM du_thi d
                 JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id
                 WHERE d.ca_thi_id IN (' . tao_chuoi_hoi_cham($danh_sach_id_ca) . ')
                 ORDER BY l.ten',
                $danh_sach_id_ca
            );
            foreach ($du_lieu_lop_ca as $dong) {
                $lop_theo_ca[(int)$dong['ca_thi_id']][] = $dong['ten'];
            }
        } catch (PDOException $ngoai_le) {
            $lop_theo_ca = [];
        }
    }
    $ten_mon_ky = $ky_thi_dang_chon ? $ky_thi_dang_chon['ten'] : '';

    $html = '<form class="cb-filter cb-auto" method="get">';
    $html .= '<select name="ky" class="grow">';
    if (!$danh_sach_ky_thi) {
        $html .= '<option value="">Chưa có kỳ thi nào</option>';
    }
    foreach ($danh_sach_ky_thi as $ky_thi) {
        $da_chon = ($ky_thi_dang_chon && (int)$ky_thi_dang_chon['id'] === (int)$ky_thi['id']) ? ' selected' : '';
        $html .= '<option value="' . (int)$ky_thi['id'] . '"' . $da_chon . '>'
            . e($ky_thi['ma'] . ' – ' . $ky_thi['ten']) . '</option>';
    }
    $html .= '</select><select name="ca" class="grow">';
    if (!$danh_sach_ca_thi) {
        $html .= '<option value="">Kỳ thi này chưa có ca thi</option>';
    }
    foreach ($danh_sach_ca_thi as $ca_thi) {
        $id_ca = (int)$ca_thi['id'];
        $da_chon = ($ca_thi_dang_chon && (int)$ca_thi_dang_chon['id'] === $id_ca) ? ' selected' : '';
        $ds_lop = !empty($lop_theo_ca[$id_ca]) ? ' (' . implode(', ', $lop_theo_ca[$id_ca]) . ')' : '';
        $nhan_mon_lop = $ten_mon_ky !== '' ? $ten_mon_ky . $ds_lop : trim($ds_lop);
        $nhan = tao_nhan_ca_thi($ca_thi, $mang_so_thu_tu[$id_ca], $nhan_mon_lop) . ' · ' . lay_trang_thai_ca_thi($ca_thi)[1];
        $html .= '<option value="' . $id_ca . '"' . $da_chon . '>' . e($nhan) . '</option>';
    }
    $html .= '</select>';

    foreach ($tham_so_giu as $khoa => $gia_tri) {
        if ($gia_tri !== '') {
            $html .= '<input type="hidden" name="' . e($khoa) . '" value="' . e($gia_tri) . '">';
        }
    }
    return $html . $noi_dung_them . '<noscript><button class="btn btn-dark">Chọn</button></noscript></form>';
}

/* ---------- Trạng thái bài làm của sinh viên ---------- */

/** Trả về: chua_vao | dang_lam | bi_khoa | da_nop. */
function lay_trang_thai_luot_thi(array $dong): string {
    if (empty($dong['lt_id'])) {
        return 'chua_vao';
    }
    if (!empty($dong['nop_luc'])) {
        return 'da_nop';
    }
    return !empty($dong['bi_khoa']) ? 'bi_khoa' : 'dang_lam';
}

/** Đang làm bài mà quá THOI_GIAN_MAT_KET_NOI_GIAY giây chưa có tín hiệu từ máy sinh viên. */
function kiem_tra_mat_ket_noi(array $dong): bool {
    if (!in_array(lay_trang_thai_luot_thi($dong), ['dang_lam', 'bi_khoa'], true)) {
        return false;
    }
    return empty($dong['ket_noi_cuoi']) || (time() - strtotime($dong['ket_noi_cuoi'])) > THOI_GIAN_MAT_KET_NOI_GIAY;
}

/** Hạn nộp (giờ hết) = lúc bắt đầu + thời lượng + số phút đã cộng thêm. */
function tinh_han_nop_bai(array $dong, int $thoi_luong): int {
    return strtotime($dong['bat_dau']) + ($thoi_luong + (int)$dong['cong_them_phut']) * 60;
}

/** Trả về [nhãn, màu] hiển thị cho trạng thái thi. */
function lay_nhan_trang_thai_thi(array $dong): array {
    switch (lay_trang_thai_luot_thi($dong)) {
        case 'chua_vao':
            return ['Chưa vào thi', 'gray'];
        case 'bi_khoa':
            return ['Tạm khóa (vào lại quá ' . SO_LAN_VAO_LAI_TOI_DA . ' lần)', 'red'];
        case 'da_nop':
            return ($dong['nop_kieu'] ?? '') === 'mat_ket_noi'
                ? ['Nộp tự động khi mất kết nối', 'orange']
                : ['Đã nộp bài', 'green'];
        default:
            return ['Đang làm bài', 'blue'];
    }
}

/**
 * Sinh viên đã được duyệt vào một ca, kèm lượt thi mới nhất của sinh viên trong ca đó.
 * Mỗi dòng có thêm trang_thai_thi và dang_mat_ket_noi.
 */
function lay_danh_sach_phong_thi(int $ma_ca_thi): array {
    $danh_sach = fetch_all(
        "SELECT d.sinh_vien_id AS sv_id, u.ma_dinh_danh, u.ho_ten, l.ten AS lop_hp,
                lt.id AS lt_id, lt.bat_dau, lt.nop_luc, lt.nop_kieu, lt.so_cau_da_luu, lt.so_lan_vao_lai,
                lt.ket_noi_cuoi, lt.mat_ket_noi_phut, lt.cong_them_phut, lt.bi_khoa, lt.mo_lai_so_lan
         FROM du_thi d
         JOIN users u ON u.id = d.sinh_vien_id
         LEFT JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id
         LEFT JOIN luot_thi lt ON lt.id = (
             SELECT MAX(l2.id) FROM luot_thi l2
             WHERE l2.ky_thi_id = d.ky_thi_id AND l2.sinh_vien_id = d.sinh_vien_id AND l2.ca_thi_id = d.ca_thi_id
         )
         WHERE d.ca_thi_id = ? AND d.trang_thai = 'da_duyet'
         ORDER BY u.ma_dinh_danh",
        [$ma_ca_thi]
    );
    foreach ($danh_sach as &$dong) {
        $dong['trang_thai_thi'] = lay_trang_thai_luot_thi($dong);
        $dong['dang_mat_ket_noi'] = kiem_tra_mat_ket_noi($dong);
    }
    unset($dong);
    return $danh_sach;
}

/** Lấy biên bản của ca thi (hoặc null nếu chưa có). */
function lay_bien_ban_ca_thi(int $ma_ca_thi): ?array {
    try {
        return fetch_one(
            'SELECT b.*, u.ho_ten AS nguoi_xn
             FROM bien_ban b
             LEFT JOIN users u ON u.id = b.nguoi_xac_nhan_id
             WHERE b.ca_thi_id = ?',
            [$ma_ca_thi]
        ) ?: null;
    } catch (PDOException $ngoai_le) {
        return null;
    }
}

/** Kiểm tra biên bản ca thi đã được xác nhận chốt chưa. */
function kiem_tra_bien_ban_da_xac_nhan(int $ma_ca_thi): bool {
    $bien_ban = lay_bien_ban_ca_thi($ma_ca_thi);
    return $bien_ban && !empty($bien_ban['xac_nhan_luc']);
}

/** Mẫu SQL LIKE để lọc nhật ký sự cố theo loại can thiệp. */
function lay_mau_tim_loai_su_co(string $ma_loai): string {
    $danh_sach_mau = [
        'tiep_tuc' => 'Cho tiếp tục%',
        'gia_han'  => 'Cộng thêm giờ%',
        'mo_lai'   => 'Mở lại bài%',
    ];
    return $danh_sach_mau[$ma_loai] ?? '%';
}

/** Lấy danh sách nhật ký sự cố của ca thi; $ap_dung_bo_loc = true thì lọc theo tham số GET. */
function lay_nhat_ky_su_co(int $ma_ca_thi, bool $ap_dung_bo_loc = false): array {
    $dieu_kien = ['s.ca_thi_id = ?'];
    $tham_so = [$ma_ca_thi];

    if ($ap_dung_bo_loc) {
        $loai_can_thiep = get('lc');
        if (isset(DANH_SACH_LOAI_XU_LY[$loai_can_thiep])) {
            $dieu_kien[] = 's.loai LIKE ?';
            $tham_so[] = lay_mau_tim_loai_su_co($loai_can_thiep);
        }
        $tu_khoa = trim(get('lq'));
        if ($tu_khoa !== '') {
            $dieu_kien[] = '(u.ho_ten LIKE ? OR u.ma_dinh_danh LIKE ? OR x.ho_ten LIKE ?)';
            array_push($tham_so, like($tu_khoa), like($tu_khoa), like($tu_khoa));
        }
        foreach (['tu' => '>=', 'den' => '<='] as $khoa_thoi_gian => $toan_tu) {
            $ngay_gio = DateTime::createFromFormat('Y-m-d\TH:i', get($khoa_thoi_gian));
            if ($ngay_gio && $ngay_gio->format('Y-m-d\TH:i') === get($khoa_thoi_gian)) {
                $dieu_kien[] = "s.thoi_diem $toan_tu ?";
                $tham_so[] = $ngay_gio->format('Y-m-d H:i:00');
            }
        }
    }

    return fetch_all(
        'SELECT s.*, u.ma_dinh_danh AS sv_ma, u.ho_ten AS sv_ten, x.ho_ten AS nx_ten
         FROM su_co s
         LEFT JOIN users u ON u.id = s.sinh_vien_id
         LEFT JOIN users x ON x.id = s.nguoi_xu_ly_id
         WHERE ' . implode(' AND ', $dieu_kien) . '
         ORDER BY s.thoi_diem, s.id',
        $tham_so
    );
}