<?php
declare(strict_types=1);

/**
 * Thêm / sửa câu hỏi: form, tải hình, kiểm tra trùng.
 * Được giang-vien.php gọi khi p = form.
 */

function gv_trang_form(): void
{
$mons    = gv_mon_phan_cong();
$mon_ids = array_map(static fn($m) => (int)$m['id'], $mons);

$id = (int)($_GET['id'] ?? 0);
$cu = null;
if ($id > 0) {
    $cu = gv_lay_cau_hoi($id, $mon_ids);
    if ($cu === null) {
        gv_flash('loi', 'Không tìm thấy câu hỏi hoặc bạn không phụ trách môn này.');
        gv_chuyen_huong('giang-vien.php?p=ngan-hang');
    }
    if ($cu['trang_thai'] === 'da_xoa') {
        gv_flash('loi', 'Câu hỏi đã xóa, hãy bật lại trước khi sửa.');
        gv_chuyen_huong('giang-vien.php?p=ngan-hang&xem=' . $id);
    }
    if (gv_da_bi_thay_the($id)) {
        gv_flash('loi', 'Đây là phiên bản cũ của câu hỏi, không thể sửa.');
        gv_chuyen_huong('giang-vien.php?p=ngan-hang');
    }
}
$sua = $cu !== null;
$su_dung = $sua ? gv_su_dung([$id])[$id] : ['so_de' => 0, 'so_bai' => 0, 'so_dung' => 0];
$co_bai_lam = $su_dung['so_bai'] > 0;

/* ---------- Kiểm tra trùng / gần giống (gọi bằng JS) ---------- */
if (($_GET['ajax'] ?? '') === 'trung') {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gv_csrf_ok()) {
        http_response_code(400);
        echo json_encode(['loi' => 'Yêu cầu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $ds = gv_tim_gan_giong((int)($_POST['mon_hoc_id'] ?? 0), (string)($_POST['noi_dung'] ?? ''), $id, $mon_ids);
    echo json_encode(['ket_qua' => $ds], JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- Giá trị ban đầu ---------- */
$v = [
    'mon_hoc_id' => (int)($_GET['mon'] ?? 0),
    'muc_do'     => isset(GV_MUC_DO[(string)($_GET['muc_do'] ?? '')]) ? (string)$_GET['muc_do'] : '',
    'noi_dung'   => '',
    'dap_an'     => ['', '', '', ''],
    'dung'       => -1,
    'giai_thich' => '',
];
if ($sua) {
    $v['mon_hoc_id'] = (int)$cu['mon_hoc_id'];
    $v['muc_do']     = (string)$cu['muc_do'];
    $v['noi_dung']   = (string)$cu['noi_dung'];
    $v['giai_thich'] = (string)($cu['giai_thich'] ?? '');
    foreach (gv_dap_an($id) as $i => $da) {
        if ($i < 4) {
            $v['dap_an'][$i] = (string)$da['noi_dung'];
            if ((int)$da['la_dung'] === 1) {
                $v['dung'] = $i;
            }
        }
    }
}
$loi = [];

/* ---------- Lưu (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gv_csrf_ok()) {
        $loi['chung'] = 'Phiên làm việc không hợp lệ, hãy thử lại.';
    } else {
        [$loi, $sach] = gv_kiem_tra($_POST, $mon_ids);
        $v = array_merge($v, $sach);
        if ($co_bai_lam && empty($_POST['xac_nhan_sua'])) {
            $loi['xac_nhan'] = 'Câu hỏi đã có bài làm, hãy tích xác nhận trước khi lưu.';
        }
        $anh_moi = null;
        if (!$loi) {
            $loi_anh = null;
            $anh_moi = gv_nhan_anh($_FILES['hinh_anh'] ?? null, $loi_anh);
            if ($loi_anh !== null) {
                $loi['hinh_anh'] = $loi_anh;
            }
        }
        if (!$loi) {
            try {
                [$cid, $ban_moi] = gv_luu_cau_hoi($sach, $anh_moi, !empty($_POST['go_hinh']), $sua ? $id : null);
            } catch (Throwable $t) {
                if ($anh_moi !== null) {
                    gv_xoa_file_anh($anh_moi);
                }
                $loi['chung'] = 'Không lưu được câu hỏi, hãy thử lại.';
            }
            if (!$loi) {
                gv_ghi_nhat_ky($sua ? 'cau_hoi.sua' : 'cau_hoi.them', 'Câu hỏi #' . $cid);
                if ($sua) {
                    gv_flash('ok', $ban_moi
                        ? 'Đã lưu. Câu hỏi có bài làm nên hệ thống tạo phiên bản mới cho các đề sau; bài thi và kết quả cũ được giữ nguyên.'
                        : 'Đã lưu thay đổi câu hỏi.');
                } else {
                    gv_flash('ok', 'Đã thêm câu hỏi mới.');
                }
                if (!empty($_POST['tiep'])) {
                    gv_chuyen_huong('giang-vien.php?p=form&' . http_build_query(['mon' => $sach['mon_hoc_id'], 'muc_do' => $sach['muc_do']]));
                }
                gv_chuyen_huong('giang-vien.php?p=ngan-hang&xem=' . $cid);
            }
        }
    }
}

$gv_active  = 'ngan-hang';
$gv_tieu_de = 'Thêm / sửa câu hỏi';
$gv_mo_ta   = 'Soạn nội dung, chọn đáp án đúng và lưu câu hỏi.';
require ROOT . '/app/views/giang_vien_top.php';
?>

<form method="post" action="giang-vien.php?p=form<?= $sua ? '&amp;id=' . (int)$id : '' ?>" enctype="multipart/form-data" id="form-cau-hoi" novalidate
      data-url-trung="giang-vien.php?p=form&amp;ajax=trung<?= $sua ? '&id=' . (int)$id : '' ?>">
    <?= gv_csrf_field() ?>

    <div class="gv-hang gv-giua">
        <a href="giang-vien.php?p=ngan-hang" class="gv-btn">Quay lại danh sách</a>
        <div class="gv-tab">
            <?php if ($sua): ?>
                <a href="giang-vien.php?p=form">Thêm câu hỏi</a>
                <span class="gv-tab-chon">Sửa câu hỏi</span>
            <?php else: ?>
                <span class="gv-tab-chon">Thêm câu hỏi</span>
                <a href="giang-vien.php?p=ngan-hang&amp;chon=sua">Sửa câu hỏi</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($loi)): ?>
        <div class="gv-thong-bao gv-thong-bao-loi" role="alert">
            <strong>Chưa lưu được:</strong>
            <ul><?php foreach ($loi as $nd): ?><li><?= gv_e($nd) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="gv-luoi">
        <div class="gv-cot-trai">
            <section class="gv-card">
                <div class="gv-card-dau"><h2>Thông tin câu hỏi</h2><small>* Thông tin bắt buộc</small></div>

                <div class="gv-hang gv-chia-doi">
                    <label>Môn học *
                        <select name="mon_hoc_id" required>
                            <option value="">Chọn môn được phân công</option>
                            <?php foreach ($mons as $m): ?>
                                <option value="<?= (int)$m['id'] ?>" <?= $v['mon_hoc_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= gv_e($m['ten_mon']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Mức độ *
                        <select name="muc_do" required>
                            <option value="">Nhận biết / Thông hiểu / Vận dụng</option>
                            <?php foreach (GV_MUC_DO as $k => $ten): ?>
                                <option value="<?= gv_e($k) ?>" <?= $v['muc_do'] === $k ? 'selected' : '' ?>><?= gv_e($ten) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <label>Nội dung câu hỏi *
                    <textarea name="noi_dung" rows="5" maxlength="5000" required placeholder="Nhập nội dung câu hỏi..."><?= gv_e($v['noi_dung']) ?></textarea>
                </label>

                <fieldset class="gv-dap-an-form">
                    <legend>Các đáp án * <small>Chọn duy nhất một đáp án đúng</small></legend>
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <div class="gv-hang">
                            <input type="radio" name="dung" value="<?= $i ?>" <?= $v['dung'] === $i ? 'checked' : '' ?> aria-label="Đáp án <?= gv_e(chr(65 + $i)) ?> là đáp án đúng">
                            <input type="text" name="dap_an[]" value="<?= gv_e($v['dap_an'][$i]) ?>" maxlength="500" placeholder="Nhập nội dung đáp án <?= gv_e(chr(65 + $i)) ?>...">
                        </div>
                    <?php endfor; ?>
                </fieldset>

                <label>Giải thích đáp án (không bắt buộc)
                    <textarea name="giai_thich" rows="3" maxlength="2000" placeholder="Nhập phần giải thích..."><?= gv_e($v['giai_thich']) ?></textarea>
                </label>
            </section>
        </div>

        <aside class="gv-cot-phai">
            <section class="gv-card">
                <h2>Hình ảnh minh họa</h2>
                <p class="gv-ghi-chu">Không bắt buộc · JPG, PNG, WEBP · tối đa 2 MB</p>
                <div class="gv-khung gv-khung-anh" id="khung-anh">
                    <?php if ($sua && !empty($cu['hinh_anh'])): ?>
                        <img src="<?= gv_e(gv_url_anh($cu['hinh_anh'])) ?>" alt="Hình minh họa hiện tại" id="xem-anh">
                    <?php else: ?>
                        <img src="" alt="Hình minh họa" id="xem-anh" hidden>
                        <span id="chu-anh">Khu vực hình minh họa</span>
                    <?php endif; ?>
                </div>
                <input type="file" name="hinh_anh" id="tep-anh" accept="image/jpeg,image/png,image/webp" hidden>
                <input type="hidden" name="go_hinh" id="go-hinh" value="">
                <div class="gv-hang">
                    <button type="button" class="gv-btn" id="btn-tai-hinh">Tải hình lên</button>
                    <button type="button" class="gv-btn" id="btn-thay-hinh">Thay hình</button>
                    <button type="button" class="gv-btn" id="btn-go-hinh">Gỡ hình</button>
                </div>
            </section>

            <section class="gv-card">
                <h2>Kiểm tra dữ liệu</h2>
                <ul class="gv-kiem-tra">
                    <li id="kt-trong" class="gv-chua">Nội dung câu hỏi và đáp án không để trống</li>
                    <li id="kt-dung" class="gv-chua">Chỉ chọn một đáp án đúng</li>
                </ul>
                <button type="button" class="gv-btn" id="btn-kiem-tra-trung">Kiểm tra trùng / gần giống</button>
                <div id="ket-qua-trung" class="gv-ghi-chu" aria-live="polite"></div>
            </section>

            <?php if ($sua): ?>
            <section class="gv-card">
                <h2>Khi sửa câu hỏi đã có bài làm</h2>
                <ul class="gv-kiem-tra">
                    <li>Cảnh báo trước khi lưu thay đổi</li>
                    <li>Chỉ áp dụng cho đề tạo sau</li>
                    <li>Giữ nguyên bài thi và kết quả cũ</li>
                </ul>
                <?php if ($co_bai_lam): ?>
                    <label class="gv-tich">
                        <input type="checkbox" name="xac_nhan_sua" value="1" <?= !empty($_POST['xac_nhan_sua']) ? 'checked' : '' ?>>
                        Câu này đã có <?= (int)$su_dung['so_bai'] ?> lượt làm bài. Tôi hiểu thay đổi chỉ áp dụng cho đề tạo sau.
                    </label>
                <?php endif; ?>
                <p class="gv-ghi-chu">Thời gian sửa gần nhất:
                    <?= !empty($cu['ngay_sua']) ? gv_e(date('H:i d/m/Y', strtotime((string)$cu['ngay_sua']))) : 'Chưa sửa lần nào' ?></p>
            </section>
            <?php endif; ?>
        </aside>
    </div>

    <div class="gv-hang gv-thanh-nut">
        <a href="giang-vien.php?p=ngan-hang" class="gv-btn">Hủy</a>
        <?php if ($sua): ?>
            <button type="submit" class="gv-btn gv-btn-chinh">Lưu thay đổi</button>
        <?php else: ?>
            <button type="submit" class="gv-btn gv-btn-chinh">Lưu câu hỏi</button>
            <button type="submit" class="gv-btn gv-btn-chinh" name="tiep" value="1">Lưu và thêm tiếp</button>
        <?php endif; ?>
    </div>
</form>

<script src="<?= gv_e(url('assets/js/giang_vien_ngan_hang.js')) ?>"></script>
<?php require ROOT . '/app/views/giang_vien_bottom.php'; ?>
<?php
}
