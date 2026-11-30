<?php
require_once __DIR__ . '/chung/ham_chung.php';
$sinh_vien = yeu_cau_dang_nhap('sinh_vien');
$ma_ky_thi = (int)($_GET['ma_ky_thi'] ?? $_POST['ma_ky_thi'] ?? 0);
$ky_thi = lay_ky_thi_cua_sinh_vien($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if (!$ky_thi) { chuyen_trang('trang_chu.php'); }

$bai_lam = lay_bai_lam($ket_noi, $ma_ky_thi, $sinh_vien['ma']);
if ($bai_lam && $bai_lam['gio_nop_bai']) { chuyen_trang('ket_qua.php?ma_ky_thi=' . $ma_ky_thi); }
if ($ky_thi['trang_thai'] === 'da_dong' && !$bai_lam) { chuyen_trang('trang_chu.php'); }

// Đang làm dở bài thì vào lại thẳng, không phải nhập mã lần nữa
if ($bai_lam) {
    $_SESSION['da_xac_nhan_vao_thi'][$ma_ky_thi] = true;
    chuyen_trang('lam_bai.php?ma_ky_thi=' . $ma_ky_thi);
}

$thong_bao_loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['da_doc_luu_y'])) {
    $so_lan_nhap_sai = $_SESSION['so_lan_nhap_ma_sai'][$ma_ky_thi] ?? 0;
    $thoi_diem_het_khoa = $_SESSION['khoa_nhap_ma_den'][$ma_ky_thi] ?? 0;
    $ma_da_nhap = strtoupper(trim($_POST['ma_vao_phong'] ?? ''));

    if (time() < $thoi_diem_het_khoa) {
        $thong_bao_loi = 'Bạn đã nhập sai nhiều lần. Vui lòng thử lại sau ' . ($thoi_diem_het_khoa - time()) . ' giây.';
    } elseif ($ky_thi['ma_vao_phong'] === '') {
        $thong_bao_loi = 'Kỳ thi này chưa có mã vào phòng thi. Vui lòng liên hệ người tổ chức kỳ thi.';
    } elseif (hash_equals(strtoupper($ky_thi['ma_vao_phong']), $ma_da_nhap)) {
        unset($_SESSION['so_lan_nhap_ma_sai'][$ma_ky_thi], $_SESSION['khoa_nhap_ma_den'][$ma_ky_thi]);
        $_SESSION['da_xac_nhan_vao_thi'][$ma_ky_thi] = true;
        chuyen_trang('phong_cho.php?ma_ky_thi=' . $ma_ky_thi);
    } else {
        $so_lan_nhap_sai++;
        if ($so_lan_nhap_sai >= 5) {            // sai 5 lần thì khóa 60 giây
            $_SESSION['khoa_nhap_ma_den'][$ma_ky_thi] = time() + 60;
            $so_lan_nhap_sai = 0;
        }
        $_SESSION['so_lan_nhap_ma_sai'][$ma_ky_thi] = $so_lan_nhap_sai;
        $thong_bao_loi = 'Mã vào phòng thi không đúng.';
    }
}

$tieu_de_trang = 'Lưu ý quan trọng';
require __DIR__ . '/chung/dau_trang.php';
?>
<h2>Lưu ý quan trọng trước khi thi</h2>
<p>Kỳ thi: <b><?= lam_sach($ky_thi['ten_ky_thi']) ?></b> (<?= ten_loai_ky_thi($ky_thi['loai_ky_thi']) ?> - <?= ten_don_vi_to_chuc($ky_thi['don_vi_to_chuc']) ?>)<br>
Thời gian làm bài: <b><?= $ky_thi['thoi_gian_phut'] ?> phút</b></p>

<fieldset>
<legend>Quy chế thi</legend>
<?php require __DIR__ . '/chung/danh_sach_quy_che.php'; ?>
</fieldset>

<?php if ($thong_bao_loi): ?><div class="thong_bao_loi"><?= lam_sach($thong_bao_loi) ?></div><?php endif; ?>
<form method="post">
<fieldset>
    <legend>Vào phòng chờ</legend>
    <input type="hidden" name="ma_ky_thi" value="<?= $ma_ky_thi ?>">
    Mã vào phòng thi (do giáo viên hoặc nhà trường cung cấp):<br>
    <input type="text" name="ma_vao_phong" maxlength="20" autocomplete="off" required style="width:200px; text-transform:uppercase;"><br>
    <label><input type="checkbox" name="da_doc_luu_y" required> Tôi đã đọc và đồng ý với các lưu ý trên.</label><br><br>
    <button class="nut nut_chinh" type="submit">Xác nhận và vào phòng chờ</button>
    <a href="trang_chu.php">Quay lại</a>
</fieldset>
</form>
<?php require __DIR__ . '/chung/chan_trang.php'; ?>
