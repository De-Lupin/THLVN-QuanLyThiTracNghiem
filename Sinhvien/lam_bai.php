<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }

$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if ($bai_lam && $bai_lam['gio_nop_bai']) { chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi); }

if (!$bai_lam) {
    // Chưa nhập đúng mã vào phòng thi thì phải quay lại bước nhập mã
    if (empty($_SESSION['gio_xac_nhan_vao_thi'][$ma_ky_thi])) { chuyen_trang('luu_y_quan_trong.php?ma_ky_thi=' . $ma_ky_thi); }
    if (!duoc_phep_vao_thi($ky_thi)) { chuyen_trang('trang_chu.php'); }
    // Chưa đếm ngược xong thì quay lại phòng chờ
    if (so_giay_con_lai_truoc_khi_lam_bai($ma_ky_thi) > 0) { chuyen_trang('phong_cho.php?ma_ky_thi=' . $ma_ky_thi); }
    $cau_lenh = $ket_noi->prepare("INSERT INTO bai_lam (ma_ky_thi, ma_sinh_vien, gio_bat_dau_lam) VALUES (?, ?, ?)");
    $cau_lenh->execute([$ma_ky_thi, $sinh_vien['ma'], date('Y-m-d H:i:s')]);
    $bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
}

$so_giay_con_lai = strtotime($bai_lam['gio_bat_dau_lam']) + $ky_thi['thoi_gian_phut'] * 60 - time();
if ($so_giay_con_lai <= 0) { chuyen_trang('nop_bai.php?ma_ky_thi=' . $ma_ky_thi); }

// Không lấy đáp án đúng để gửi xuống trình duyệt
$cau_lenh = $ket_noi->prepare("SELECT ma, noi_dung, lua_chon_a, lua_chon_b, lua_chon_c, lua_chon_d FROM cau_hoi WHERE ma_ky_thi = ? ORDER BY ma");
$cau_lenh->execute([$ma_ky_thi]);
$danh_sach_cau_hoi = $cau_lenh->fetchAll();
$tong_so_cau = count($danh_sach_cau_hoi);

$cau_lenh = $ket_noi->prepare("SELECT ma_cau_hoi, lua_chon, danh_dau_xem_lai FROM cau_tra_loi WHERE ma_bai_lam = ?");
$cau_lenh->execute([$bai_lam['ma']]);
$cau_tra_loi_da_luu = [];
foreach ($cau_lenh->fetchAll() as $dong) { $cau_tra_loi_da_luu[$dong['ma_cau_hoi']] = $dong; }

$tieu_de_trang = 'Làm bài thi';
require __DIR__ . '/chung/dau_trang.php';
?>
<table class="chia_doi"><tr>
<td><h2><?= lam_sach($ky_thi['ten_ky_thi']) ?></h2>
    <?= lam_sach($ky_thi['ten_lop_hoc_phan']) ?> - <?= $tong_so_cau ?> câu hỏi - <?= $ky_thi['thoi_gian_phut'] ?> phút</td>
<td style="text-align:right">Thời gian còn lại<br><span class="thoi_gian_con_lai" id="thoi_gian_con_lai">--:--</span></td>
</tr></table>
<p id="trang_thai_luu" style="color:#006000">Đáp án được lưu tự động khi bạn chọn.</p>

<div class="ben_trai_bai_thi">
<?php foreach ($danh_sach_cau_hoi as $thu_tu => $cau_hoi):
    $so_cau = $thu_tu + 1;
    $da_luu = $cau_tra_loi_da_luu[$cau_hoi['ma']] ?? null;
    $lua_chon_da_chon = $da_luu['lua_chon'] ?? '';
    $da_danh_dau = !empty($da_luu['danh_dau_xem_lai']);
?>
<div class="khung_cau_hoi" id="cau_<?= $so_cau ?>" data-ma-cau-hoi="<?= $cau_hoi['ma'] ?>" style="display:none">
    <b>Câu <?= $so_cau ?> / <?= $tong_so_cau ?></b>
    <span style="float:right"><label><input type="checkbox" class="danh_dau_xem_lai" <?= $da_danh_dau ? 'checked' : '' ?> onchange="luuCauTraLoi(<?= $so_cau ?>)"> Đánh dấu xem lại</label></span>
    <p><b><?= lam_sach($cau_hoi['noi_dung']) ?></b></p>
    <?php foreach (['A' => 'lua_chon_a', 'B' => 'lua_chon_b', 'C' => 'lua_chon_c', 'D' => 'lua_chon_d'] as $chu_cai => $cot): ?>
    <label class="lua_chon">
        <input type="radio" name="cau_<?= $so_cau ?>" value="<?= $chu_cai ?>" <?= $lua_chon_da_chon === $chu_cai ? 'checked' : '' ?> onchange="luuCauTraLoi(<?= $so_cau ?>)">
        <?= $chu_cai ?>. <?= lam_sach($cau_hoi[$cot]) ?>
    </label>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
<button type="button" class="nut" onclick="hienCau(cauDangXem - 1)">&larr; Câu trước</button>
<button type="button" class="nut nut_chinh" onclick="hienCau(cauDangXem + 1)">Câu tiếp theo &rarr;</button>
</div>

<div class="danh_sach_cau">
    <b>Danh sách câu hỏi</b><br>
    <span id="so_cau_da_tra_loi"></span><br><br>
    <?php for ($so_cau = 1; $so_cau <= $tong_so_cau; $so_cau++): ?>
        <button type="button" class="nut_cau" id="nut_cau_<?= $so_cau ?>" onclick="hienCau(<?= $so_cau ?>)"><?= $so_cau ?></button>
    <?php endfor; ?>
    <p style="font-size:12px">Xanh: đã trả lời. Cam: đánh dấu xem lại. Viền đen: đang xem. Trắng: chưa trả lời.</p>
    <form method="post" action="nop_bai.php?ma_ky_thi=<?= $ma_ky_thi ?>" id="form_nop_bai" onsubmit="return confirm('Bạn chắc chắn muốn nộp bài?');">
        <button class="nut nut_chinh" type="submit">Nộp bài thi</button>
    </form>
    <p style="font-size:12px">Hết giờ, hệ thống tự động nộp bài và chấm điểm các câu đã lưu.</p>
</div>
<div class="xoa_float"></div>

<script>
var cauHinhLamBai = {
    tongSoCau: <?= $tong_so_cau ?>,
    soGiayConLai: <?= $so_giay_con_lai ?>,
    maKyThi: <?= $ma_ky_thi ?>,
    duongDanLuu: '<?= DUONG_DAN_GOC ?>luu_cau_tra_loi.php'
};
</script>
<script src="<?= DUONG_DAN_GOC ?>tai_nguyen/lam_bai.js"></script>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
