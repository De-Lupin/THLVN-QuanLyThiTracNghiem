<?php
require_once __DIR__ . '/../../app/can_bo.php';
$can_bo_hien_tai = require_role('can_bo');
$trang_hien_tai = 'ca';
$tieu_de_trang = 'Ca thi và danh sách dự thi';

/** Tình trạng của sinh viên trong ca: [nhãn, màu]. */
function lay_tinh_trang_du_thi(array $dong): array {
    if ((int)$dong['dang_lam'] > 0) {
        return ['Đang làm bài', 'orange'];
    }
    if ((int)$dong['so_luot'] > 0) {
        return ['Đã nộp bài', 'green'];
    }
    if ($dong['trang_thai'] === 'da_duyet' && $dong['ca_thi_id']) {
        return ['Chưa vào thi', 'blue'];
    }
    return ['Chưa được vào', 'gray'];
}

/* ---------- Kiểm tra bảng du_thi trong CSDL ---------- */
try {
    db()->query('SELECT 1 FROM du_thi LIMIT 1');
    $co_bang_du_thi = true;
} catch (PDOException $ngoai_le) {
    $co_bang_du_thi = false;
}
if (!$co_bang_du_thi) {
    hien_thi_bao_thieu_csdl('du_thi');
}

/* ---------- Lấy kỳ thi đã sẵn sàng ---------- */
$danh_sach_ky_thi = fetch_all("SELECT id, ma, ten, hoc_phan_id, lop_hoc_phan_id, trang_thai FROM ky_thi WHERE trang_thai IN ('da_duyet','da_khoa') ORDER BY id DESC");
$ma_ky_thi = (int)get('ky');
$ky_thi_dang_chon = null;
foreach ($danh_sach_ky_thi as $ky_thi) {
    if ((int)$ky_thi['id'] === $ma_ky_thi) {
        $ky_thi_dang_chon = $ky_thi;
    }
}
if (!$ky_thi_dang_chon && $danh_sach_ky_thi) {
    $ky_thi_dang_chon = $danh_sach_ky_thi[0];
    $ma_ky_thi = (int)$ky_thi_dang_chon['id'];
}

$dang_tao_moi = get('moi') === '1';
$ma_ca_chon = (int)get('ca');

/* ---------- Dữ liệu hiển thị ---------- */
$danh_sach_ca_thi = [];
$thong_ke_ca = [];
$so_chua_xep_ca = 0;
$so_dang_lam_theo_ca = [];
$thong_ke_du_thi = ['da_duyet' => 0, 'chua_duyet' => 0, 'da_loai' => 0];
$danh_sach_lop_hp = [];

if ($ky_thi_dang_chon) {
    if ($ky_thi_dang_chon['trang_thai'] === 'da_duyet') {
        if (!empty($ky_thi_dang_chon['lop_hoc_phan_id'])) {
            q(
                "INSERT IGNORE INTO du_thi (ky_thi_id, sinh_vien_id, lop_hoc_phan_id, du_dieu_kien, trang_thai)
                 SELECT ?, ls.sinh_vien_id, ls.lop_hoc_phan_id, 1, 'chua_duyet'
                 FROM lop_sinh_vien ls WHERE ls.lop_hoc_phan_id = ?",
                [$ma_ky_thi, (int)$ky_thi_dang_chon['lop_hoc_phan_id']]
            );
        } elseif (!empty($ky_thi_dang_chon['hoc_phan_id'])) {
            q(
                "INSERT IGNORE INTO du_thi (ky_thi_id, sinh_vien_id, lop_hoc_phan_id, du_dieu_kien, trang_thai)
                 SELECT ?, ls.sinh_vien_id, ls.lop_hoc_phan_id, 1, 'chua_duyet'
                 FROM lop_sinh_vien ls
                 JOIN lop_hoc_phan lhp ON lhp.id = ls.lop_hoc_phan_id
                 WHERE lhp.hoc_phan_id = ?",
                [$ma_ky_thi, (int)$ky_thi_dang_chon['hoc_phan_id']]
            );
        }
    }
    $danh_sach_ca_thi = fetch_all('SELECT * FROM ca_thi WHERE ky_thi_id = ? ORDER BY ngay, gio_mo, id', [$ma_ky_thi]);
    $du_lieu_dem_ca = fetch_all(
        "SELECT ca_thi_id, COUNT(*) AS tong, SUM(trang_thai = 'da_duyet') AS duyet
         FROM du_thi WHERE ky_thi_id = ? AND ca_thi_id IS NOT NULL GROUP BY ca_thi_id",
        [$ma_ky_thi]
    );
    foreach ($du_lieu_dem_ca as $dong) {
        $thong_ke_ca[(int)$dong['ca_thi_id']] = $dong;
    }

    $so_chua_xep_ca = (int)fetch_val(
        "SELECT COUNT(*) FROM du_thi WHERE ky_thi_id = ? AND ca_thi_id IS NULL AND trang_thai <> 'da_loai'",
        [$ma_ky_thi]
    );

    $du_lieu_dang_lam = fetch_all(
        'SELECT ca_thi_id, COUNT(*) AS so_luong FROM luot_thi
         WHERE ky_thi_id = ? AND nop_luc IS NULL AND ca_thi_id IS NOT NULL GROUP BY ca_thi_id',
        [$ma_ky_thi]
    );
    foreach ($du_lieu_dang_lam as $dong) {
        $so_dang_lam_theo_ca[(int)$dong['ca_thi_id']] = (int)$dong['so_luong'];
    }

    $du_lieu_trang_thai = fetch_all(
        'SELECT trang_thai, COUNT(*) AS so_luong FROM du_thi WHERE ky_thi_id = ? GROUP BY trang_thai',
        [$ma_ky_thi]
    );
    foreach ($du_lieu_trang_thai as $dong) {
        $thong_ke_du_thi[$dong['trang_thai']] = (int)$dong['so_luong'];
    }

    $du_lieu_lop = fetch_all(
        'SELECT DISTINCT l.id, l.ten FROM du_thi d
         JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id
         WHERE d.ky_thi_id = ? ORDER BY l.ten',
        [$ma_ky_thi]
    );
    foreach ($du_lieu_lop as $dong) {
        $danh_sach_lop_hp[(string)$dong['id']] = $dong['ten'];
    }
}

$mang_so_thu_tu = [];
foreach ($danh_sach_ca_thi as $chi_so => $ca_thi) {
    $mang_so_thu_tu[(int)$ca_thi['id']] = $chi_so + 1;
}

$danh_sach_trang_thai_ca = ['chua_mo' => 'Chưa mở', 'dang_mo' => 'Đang mở', 'da_dong' => 'Đã đóng'];
$trang_thai_loc = get('tt');
if (!isset($danh_sach_trang_thai_ca[$trang_thai_loc])) {
    $trang_thai_loc = '';
}
$danh_sach_ca_hien_thi = $trang_thai_loc === ''
    ? $danh_sach_ca_thi
    : array_values(array_filter($danh_sach_ca_thi, fn($ca_thi) => lay_trang_thai_ca_thi($ca_thi)[0] === $trang_thai_loc));

$ca_dang_chon = null;
foreach ($danh_sach_ca_thi as $ca_thi) {
    if ((int)$ca_thi['id'] === $ma_ca_chon) {
        $ca_dang_chon = $ca_thi;
    }
}
if ($dang_tao_moi) {
    $ca_dang_chon = null;
}
$so_dang_lam_ca_chon = $ca_dang_chon
    ? (int)fetch_val('SELECT COUNT(*) FROM luot_thi WHERE ca_thi_id = ? AND nop_luc IS NULL', [(int)$ca_dang_chon['id']])
    : 0;
$so_cho_duyet_ca_chon = $ca_dang_chon
    ? (int)fetch_val("SELECT COUNT(*) FROM du_thi WHERE ky_thi_id = ? AND ca_thi_id = ? AND trang_thai = 'chua_duyet' AND du_dieu_kien = 1", [$ma_ky_thi, (int)$ca_dang_chon['id']])
    : 0;

// Danh sách sinh viên dự thi
$dieu_kien_loc = ['d.ky_thi_id = ?'];
$tham_so_loc = [$ma_ky_thi];

$tu_khoa_tim = get('q');
if ($tu_khoa_tim !== '') {
    $dieu_kien_loc[] = '(u.ma_dinh_danh LIKE ? OR u.ho_ten LIKE ?)';
    array_push($tham_so_loc, like($tu_khoa_tim), like($tu_khoa_tim));
}

$danh_sach_dieu_kien = ['1' => 'Đủ điều kiện', '0' => 'Không đủ điều kiện'];
$dieu_kien_du_thi = get('dk');
if (!isset($danh_sach_dieu_kien[$dieu_kien_du_thi])) {
    $dieu_kien_du_thi = '';
}
if ($dieu_kien_du_thi !== '') {
    $dieu_kien_loc[] = 'd.du_dieu_kien = ?';
    $tham_so_loc[] = (int)$dieu_kien_du_thi;
}

$lop_hp_loc = get('lop');
if (!isset($danh_sach_lop_hp[$lop_hp_loc])) {
    $lop_hp_loc = '';
}
if ($lop_hp_loc !== '') {
    $dieu_kien_loc[] = 'd.lop_hoc_phan_id = ?';
    $tham_so_loc[] = (int)$lop_hp_loc;
}

$danh_sach_loc_duyet = [
    'chua_xep'   => 'Chưa xếp ca',
    'chua_duyet' => 'Chờ duyệt',
    'da_duyet'   => 'Đã duyệt',
    'da_loai'    => 'Đã loại',
];
$phe_duyet_loc = get('pd');
if (!isset($danh_sach_loc_duyet[$phe_duyet_loc])) {
    $phe_duyet_loc = '';
}
if ($phe_duyet_loc === 'chua_xep') {
    $dieu_kien_loc[] = "d.ca_thi_id IS NULL AND d.trang_thai <> 'da_loai'";
} elseif ($phe_duyet_loc !== '') {
    $dieu_kien_loc[] = 'd.trang_thai = ?';
    $tham_so_loc[] = $phe_duyet_loc;
}

$menh_de_where = implode(' AND ', $dieu_kien_loc);
$danh_sach_sinh_vien = [];
$phan_trang = paginate(0);

if ($ky_thi_dang_chon) {
    $tong_sinh_vien = (int)fetch_val("SELECT COUNT(*) FROM du_thi d JOIN users u ON u.id = d.sinh_vien_id WHERE $menh_de_where", $tham_so_loc);
    $phan_trang = paginate($tong_sinh_vien);
    $danh_sach_sinh_vien = fetch_all(
        "SELECT d.id, d.trang_thai, d.du_dieu_kien, d.ca_thi_id, u.ma_dinh_danh, u.ho_ten, l.ten AS lop_hp,
                (SELECT COUNT(*) FROM luot_thi lt WHERE lt.ky_thi_id = d.ky_thi_id AND lt.sinh_vien_id = d.sinh_vien_id AND lt.ca_thi_id = d.ca_thi_id) AS so_luot,
                (SELECT COUNT(*) FROM luot_thi lt WHERE lt.ky_thi_id = d.ky_thi_id AND lt.sinh_vien_id = d.sinh_vien_id AND lt.ca_thi_id = d.ca_thi_id AND lt.nop_luc IS NULL) AS dang_lam
         FROM du_thi d
         JOIN users u ON u.id = d.sinh_vien_id
         LEFT JOIN lop_hoc_phan l ON l.id = d.lop_hoc_phan_id
         WHERE $menh_de_where
         ORDER BY u.ma_dinh_danh
         LIMIT {$phan_trang['per']} OFFSET {$phan_trang['offset']}",
        $tham_so_loc
    );
}

$nhan_phe_duyet = [
    'chua_duyet' => ['Chờ duyệt', 'orange'],
    'da_duyet'   => ['Đã duyệt', 'green'],
    'da_loai'    => ['Đã loại', 'red'],
];
$chuoi_truy_van_cu = $_SERVER['QUERY_STRING'] ?? '';

$gia_tri_ngay = lay_du_lieu_cu('ngay', $ca_dang_chon['ngay'] ?? '');
$gia_tri_gio_mo = lay_du_lieu_cu('gio_mo', $ca_dang_chon ? substr($ca_dang_chon['gio_mo'], 0, 5) : '');
$gia_tri_gio_dong = lay_du_lieu_cu('gio_dong', $ca_dang_chon ? substr($ca_dang_chon['gio_dong'], 0, 5) : '');
$gia_tri_phong = lay_du_lieu_cu('phong', $ca_dang_chon['phong'] ?? '');
xoa_du_lieu_cu();

require ROOT . '/app/views/can_bo_top.php';
?>
<h1>Ca thi và danh sách dự thi</h1>

<form class="cb-filter cb-auto" method="get">
  <select name="ky" class="grow">
    <?php if (!$danh_sach_ky_thi): ?><option value="">Chưa có kỳ thi nào sẵn sàng</option><?php endif; ?>
    <?php foreach ($danh_sach_ky_thi as $ky_thi): ?>
      <option value="<?= (int)$ky_thi['id'] ?>"<?= (int)$ky_thi['id'] === $ma_ky_thi ? ' selected' : '' ?>><?= e($ky_thi['ma'] . ' – ' . $ky_thi['ten']) ?></option>
    <?php endforeach; ?>
  </select>
  <?= select_html('tt', $danh_sach_trang_thai_ca, $trang_thai_loc, 'Trạng thái: Tất cả') ?>
  <noscript><button class="btn btn-dark">Lọc</button></noscript>
  <?php if ($ky_thi_dang_chon): ?>
    <a class="btn btn-primary" href="<?= e('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi, 'moi' => 1])) ?>">Tạo ca thi</a>
  <?php endif; ?>
</form>

<?php if (!$ky_thi_dang_chon): ?>
  <div class="panel"><div class="empty">Chưa có kỳ thi nào đã duyệt. Kỳ thi cần được duyệt xong thì cán bộ mới tạo ca thi được.</div></div>
<?php else: ?>
<div class="cb-cols">
  <div>
    <div class="panel">
      <h3>Danh sách ca thi</h3>
      <?php if ($danh_sach_ca_hien_thi): ?>
        <?php foreach ($danh_sach_ca_hien_thi as $ca_thi):
          [$ma_trang_thai, $nhan_trang_thai, $mau_trang_thai] = lay_trang_thai_ca_thi($ca_thi);
          $dem = $thong_ke_ca[(int)$ca_thi['id']] ?? null;
          $link_ca = 'ca_thi.php?' . http_build_query(array_filter(['ky' => $ma_ky_thi, 'tt' => $trang_thai_loc, 'ca' => $ca_thi['id']]));
        ?>
          <a class="cb-ca<?= $ca_dang_chon && (int)$ca_dang_chon['id'] === (int)$ca_thi['id'] ? ' on' : '' ?>" href="<?= e($link_ca) ?>">
            <span class="cb-ca-h"><b>Ca thi <?= (int)$mang_so_thu_tu[(int)$ca_thi['id']] ?></b><?= badge($nhan_trang_thai, $mau_trang_thai) ?></span>
            <span class="muted small"><?= e(date('d/m/Y', strtotime($ca_thi['ngay']))) ?> · <?= e(substr($ca_thi['gio_mo'], 0, 5)) ?> – <?= e(substr($ca_thi['gio_dong'], 0, 5)) ?> · Phòng <?= e($ca_thi['phong']) ?></span>
            <span class="muted small"><?= $dem ? (int)$dem['tong'] . ' sinh viên, ' . (int)$dem['duyet'] . ' đã duyệt' : 'Chưa xếp sinh viên' ?></span>
            <?php if (!empty($so_dang_lam_theo_ca[(int)$ca_thi['id']])): ?>
              <span class="cb-lock">Đang có <?= (int)$so_dang_lam_theo_ca[(int)$ca_thi['id']] ?> sinh viên làm bài · Sửa / Hủy: đã khóa</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty"><?= $danh_sach_ca_thi ? 'Không có ca thi nào ở trạng thái này.' : 'Kỳ thi này chưa có ca thi. Bấm "Tạo ca thi" để thêm.' ?></div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h3><?= $dang_tao_moi ? 'Tạo ca thi mới' : 'Thông tin ca thi' ?></h3>
      <?php if ($dang_tao_moi || $ca_dang_chon): ?>
      <form method="post" action="xu_ly_ca_thi.php">
        <?= csrf_field() ?>
        <input type="hidden" name="ky" value="<?= (int)$ma_ky_thi ?>">
        <input type="hidden" name="back" value="<?= e($chuoi_truy_van_cu) ?>">
        <?php if ($ca_dang_chon): ?><input type="hidden" name="id" value="<?= (int)$ca_dang_chon['id'] ?>"><?php endif; ?>
        <label>Ngày thi<input type="date" name="ngay" required value="<?= e($gia_tri_ngay) ?>"></label>
        <div class="row2">
          <label>Giờ mở<input type="time" name="gio_mo" required value="<?= e($gia_tri_gio_mo) ?>"></label>
          <label>Giờ đóng<input type="time" name="gio_dong" required value="<?= e($gia_tri_gio_dong) ?>"></label>
        </div>
        <label>Phòng thi<input type="text" name="phong" maxlength="30" required value="<?= e($gia_tri_phong) ?>"></label>
        <div class="cb-note"><?= $so_dang_lam_ca_chon > 0 ? 'Ca thi đang có ' . $so_dang_lam_ca_chon . ' sinh viên làm bài, không thể sửa hoặc hủy.' : 'Không sửa / hủy ca khi có sinh viên đang làm bài.' ?></div>
        <div class="cb-btns">
          <?php if ($dang_tao_moi): ?>
            <button class="btn btn-primary" name="act" value="tao_ca">Lưu ca thi</button>
            <a class="btn" href="<?= e('ca_thi.php?' . http_build_query(['ky' => $ma_ky_thi])) ?>">Bỏ qua</a>
          <?php else: ?>
            <button class="btn" name="act" value="sua_ca"<?= $so_dang_lam_ca_chon > 0 ? ' disabled' : '' ?>>Sửa ca thi</button>
            <button class="btn" name="act" value="huy_ca" formnovalidate data-confirm="Hủy ca thi này? Sinh viên đã xếp vào ca sẽ quay về trạng thái chưa xếp ca."<?= $so_dang_lam_ca_chon > 0 ? ' disabled' : '' ?>>Hủy ca thi</button>
          <?php endif; ?>
        </div>
      </form>

      <?php if ($ca_dang_chon && $so_cho_duyet_ca_chon > 0 && lay_trang_thai_ca_thi($ca_dang_chon)[0] !== 'da_dong'): ?>
        <form method="post" action="duyet_thi_sinh.php" style="margin-top: 10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="ky" value="<?= (int)$ma_ky_thi ?>">
          <input type="hidden" name="ca_duyet" value="<?= (int)$ca_dang_chon['id'] ?>">
          <input type="hidden" name="back" value="<?= e($chuoi_truy_van_cu) ?>">
          <button class="btn btn-primary" style="width: 100%;" name="act" value="duyet_ca" data-confirm="Duyệt toàn bộ <?= $so_cho_duyet_ca_chon ?> sinh viên đủ điều kiện trong ca thi này?">
            Duyệt nhanh cả ca (<?= $so_cho_duyet_ca_chon ?> SV)
          </button>
        </form>
      <?php endif; ?>
      <?php else: ?>
        <div class="empty">Chọn một ca thi ở trên để xem hoặc sửa, hoặc bấm "Tạo ca thi".</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h3>Danh sách sinh viên dự thi</h3>
    <div class="cb-stat">
      <?= badge('Đã duyệt: ' . $thong_ke_du_thi['da_duyet'], 'green') ?>
      <?= badge('Chờ duyệt: ' . $thong_ke_du_thi['chua_duyet'], 'orange') ?>
      <?php if ($thong_ke_du_thi['da_loai']): ?><?= badge('Đã loại: ' . $thong_ke_du_thi['da_loai'], 'red') ?><?php endif; ?>
    </div>

    <form class="cb-filter" method="get">
      <input type="hidden" name="ky" value="<?= (int)$ma_ky_thi ?>">
      <?php if ($trang_thai_loc !== ''): ?><input type="hidden" name="tt" value="<?= e($trang_thai_loc) ?>"><?php endif; ?>
      <?php if ($ca_dang_chon): ?><input type="hidden" name="ca" value="<?= (int)$ca_dang_chon['id'] ?>"><?php endif; ?>
      <input type="text" name="q" class="grow" placeholder="Tìm theo tên hoặc MSSV" value="<?= e($tu_khoa_tim) ?>">
      <?php if ($danh_sach_lop_hp): ?>
        <?= select_html('lop', $danh_sach_lop_hp, $lop_hp_loc, 'Lớp HP: Tất cả') ?>
      <?php endif; ?>
      <?= select_html('pd', $danh_sach_loc_duyet, $phe_duyet_loc, 'Trạng thái: Tất cả') ?>
      <?= select_html('dk', $danh_sach_dieu_kien, $dieu_kien_du_thi, 'Điều kiện: Tất cả') ?>
      <button class="btn btn-dark">Lọc</button>
    </form>

    <form method="post" action="duyet_thi_sinh.php">
      <?= csrf_field() ?>
      <input type="hidden" name="ky" value="<?= (int)$ma_ky_thi ?>">
      <input type="hidden" name="back" value="<?= e($chuoi_truy_van_cu) ?>">
      <div class="cb-filter">
        <select name="ca_xep" class="grow">
          <option value="">Chọn ca thi để xếp sinh viên</option>
          <?php foreach ($danh_sach_ca_thi as $ca_thi): if (lay_trang_thai_ca_thi($ca_thi)[0] === 'da_dong') continue; ?>
            <option value="<?= (int)$ca_thi['id'] ?>">Ca thi <?= (int)$mang_so_thu_tu[(int)$ca_thi['id']] ?> · <?= e(date('d/m/Y', strtotime($ca_thi['ngay']))) ?> <?= e(substr($ca_thi['gio_mo'], 0, 5)) ?> · <?= e($ca_thi['phong']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn" name="act" value="xep">Xếp vào ca</button>
        <button class="btn btn-primary" name="act" value="duyet">Duyệt đã chọn</button>
        <button class="btn" name="act" value="loai" data-confirm="Loại các sinh viên đã chọn khỏi danh sách dự thi?">Loại khỏi danh sách</button>
      </div>
      <?php if ($so_chua_xep_ca > 0): ?><div class="muted small">Còn <?= $so_chua_xep_ca ?> sinh viên chưa được xếp vào ca nào.</div><?php endif; ?>

      <div class="tbl-wrap">
      <?php if ($danh_sach_sinh_vien): ?>
      <table class="tbl"><thead><tr>
        <th><input type="checkbox" id="cb-all" title="Chọn tất cả trên trang này"></th>
        <th>MSSV</th><th>Họ tên</th><th>Lớp học phần</th><th>Ca thi</th><th>Phê duyệt</th><th>Tình trạng</th><th class="act">Thao tác</th>
      </tr></thead><tbody>
      <?php foreach ($danh_sach_sinh_vien as $dong): [$nhan_duyet, $mau_duyet] = $nhan_phe_duyet[$dong['trang_thai']]; ?>
        <tr>
          <td><input type="checkbox" class="cb-row" name="sv[]" value="<?= (int)$dong['id'] ?>"<?= (int)$dong['so_luot'] > 0 ? ' disabled' : '' ?>></td>
          <td><?= e($dong['ma_dinh_danh']) ?></td>
          <td><?= e($dong['ho_ten']) ?><?= (int)$dong['du_dieu_kien'] ? '' : '<br>' . badge('Không đủ điều kiện', 'orange') ?></td>
          <td><?= e($dong['lop_hp']) ?></td>
          <td><?= $dong['ca_thi_id'] && isset($mang_so_thu_tu[(int)$dong['ca_thi_id']]) ? 'Ca thi ' . (int)$mang_so_thu_tu[(int)$dong['ca_thi_id']] : '<span class="muted">Chưa xếp</span>' ?></td>
          <td><?= badge($nhan_duyet, $mau_duyet) ?></td>
          <td><?php [$nhan_tt, $mau_tt] = lay_tinh_trang_du_thi($dong); echo badge($nhan_tt, $mau_tt); ?></td>
          <td class="act">
            <?php if ((int)$dong['so_luot'] > 0): ?>
              <span class="muted small">Loại khỏi ca: đã khóa</span>
            <?php elseif ($dong['trang_thai'] === 'chua_duyet'): ?>
              <?php if ((int)$dong['du_dieu_kien'] && $dong['ca_thi_id']): ?>
                <button class="link-btn" name="act" value="duyet:<?= (int)$dong['id'] ?>">Duyệt</button>
              <?php endif; ?>
              <button class="link-btn danger" name="act" value="loai:<?= (int)$dong['id'] ?>" data-confirm="Loại sinh viên này khỏi danh sách dự thi?">Loại</button>
            <?php elseif ($dong['trang_thai'] === 'da_duyet'): ?>
              <button class="link-btn danger" name="act" value="loai:<?= (int)$dong['id'] ?>" data-confirm="Loại sinh viên này khỏi ca thi?">Loại khỏi ca</button>
            <?php else: ?>
              <button class="link-btn" name="act" value="khoi_phuc:<?= (int)$dong['id'] ?>">Khôi phục</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table>
      <?php else: ?>
        <div class="empty">Không có sinh viên nào phù hợp.</div>
      <?php endif; ?>
      </div>
      <div class="bar"><span class="muted small"><?= e(pager_info($phan_trang, 'sinh viên')) ?></span><?= pager_html($phan_trang) ?></div>
      <div class="cb-note">Chỉ sinh viên đã được duyệt, đúng ca được gán và trong thời gian mở ca mới được vào thi.</div>
    </form>
  </div>
</div>
<?php endif; ?>
<?php require ROOT . '/app/views/can_bo_bottom.php'; ?>