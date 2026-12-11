<?php
declare(strict_types=1);

/**
 * Phòng thi và bảng điểm: tạo / sửa kỳ thi, gửi duyệt, xem điểm.
 * Được giang-vien.php gọi khi p = phong-thi.
 */

function gv_trang_phong_thi(): void
{
$mons    = gv_mon_phan_cong();
$mon_ids = array_map(static fn($m) => (int)$m['id'], $mons);
$lops    = gv_lop_phan_cong();

/* ---------- Kiểm tra số câu khả dụng (JavaScript gọi) ---------- */
if (($_GET['ajax'] ?? '') === 'so_cau') {
    header('Content-Type: application/json; charset=utf-8');
    $mon = (int)($_POST['mon_hoc_id'] ?? 0);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gv_csrf_ok() || !in_array($mon, $mon_ids, true)) {
        http_response_code(400);
        echo json_encode(['loi' => 'Yêu cầu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['kha_dung' => gv_so_cau_kha_dung($mon)], JSON_UNESCAPED_UNICODE);
    exit;
}

$loi    = [];
$v      = gv_ky_thi_mac_dinh();
$sua_id = 0;

/* ---------- Xử lý thao tác (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gv_csrf_ok()) {
        gv_flash('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
        gv_chuyen_huong('giang-vien.php?p=phong-thi');
    }
    $hd = (string)($_POST['action'] ?? '');

    if ($hd === 'luu' || $hd === 'gui_duyet') {
        $sua_id = (int)($_POST['id'] ?? 0);
        if ($sua_id > 0) {
            $cu = gv_lay_ky_thi($sua_id);
            if ($cu === null || !gv_ky_thi_sua_duoc($cu)) {
                gv_flash('loi', 'Không sửa được kỳ thi này (chỉ sửa bản nháp hoặc kỳ thi bị từ chối).');
                gv_chuyen_huong('giang-vien.php?p=phong-thi&ds=1');
            }
        }
        [$loi, $sach] = gv_kiem_tra_ky_thi($_POST, $mon_ids, $lops);
        $v = array_merge($v, $sach);
        if (!$loi) {
            try {
                $kid = gv_luu_ky_thi($sach, $sua_id > 0 ? $sua_id : null, $hd === 'gui_duyet' ? 'cho_duyet' : 'nhap');
                gv_ghi_nhat_ky($sua_id > 0 ? 'Sửa kỳ thi' : 'Tạo kỳ thi', 'Kỳ thi #' . $kid);
                if ($hd === 'gui_duyet') {
                    gv_ghi_nhat_ky('Gửi duyệt kỳ thi', 'Kỳ thi #' . $kid);
                    gv_flash('ok', 'Đã lưu kỳ thi. Đã gửi Trưởng khoa duyệt.');
                } else {
                    gv_flash('ok', 'Đã lưu kỳ thi (bản nháp). Bấm "Gửi Trưởng khoa duyệt" khi đã sẵn sàng.');
                }
                gv_chuyen_huong('giang-vien.php?p=phong-thi&ds=1');
            } catch (Throwable $t) {
                $loi['chung'] = 'Không lưu được kỳ thi, hãy thử lại.';
            }
        }
    } elseif ($hd === 'gui_duyet_id') {
        [$ok, $tb] = gv_gui_duyet_ky_thi((int)($_POST['id'] ?? 0));
        gv_flash($ok ? 'ok' : 'loi', $tb);
        if ($ok) {
            gv_ghi_nhat_ky('Gửi duyệt kỳ thi', 'Kỳ thi #' . (int)$_POST['id']);
        }
        gv_chuyen_huong('giang-vien.php?p=phong-thi&ds=1');
    } elseif ($hd === 'xoa_nhap') {
        $ok = gv_xoa_ky_thi((int)($_POST['id'] ?? 0));
        gv_flash($ok ? 'ok' : 'loi', $ok ? 'Đã xóa kỳ thi.' : 'Không xóa được kỳ thi này (chỉ xóa bản nháp hoặc kỳ thi bị từ chối).');
        if ($ok) {
            gv_ghi_nhat_ky('Xóa kỳ thi', 'Kỳ thi #' . (int)$_POST['id']);
        }
        gv_chuyen_huong('giang-vien.php?p=phong-thi&ds=1');
    } else {
        gv_flash('loi', 'Thao tác không hợp lệ.');
        gv_chuyen_huong('giang-vien.php?p=phong-thi');
    }
} else {
    $sua_get = (int)($_GET['sua'] ?? 0);
    if ($sua_get > 0) {
        $cu = gv_lay_ky_thi($sua_get);
        if ($cu === null || !gv_ky_thi_sua_duoc($cu)) {
            gv_flash('loi', 'Không mở được kỳ thi này để sửa (chỉ sửa bản nháp hoặc kỳ thi bị từ chối).');
            gv_chuyen_huong('giang-vien.php?p=phong-thi&ds=1');
        }
        $sua_id = $sua_get;
        $v = gv_ky_thi_thanh_form($cu);
    } else {
        $mon_goi_y = (int)($_GET['mon'] ?? 0);
        if (in_array($mon_goi_y, $mon_ids, true)) {
            $v['mon_hoc_id'] = $mon_goi_y;
        }
    }
}

$kha_dung = $v['mon_hoc_id'] > 0 && in_array((int)$v['mon_hoc_id'], $mon_ids, true) ? gv_so_cau_kha_dung((int)$v['mon_hoc_id']) : null;
$hien_ds  = ($_GET['ds'] ?? '') === '1';
$ds_ky_thi = $hien_ds ? gv_ds_ky_thi() : [];

/* ---------- Bảng điểm (GET) ---------- */
$lop_bd = (int)($_GET['lop'] ?? 0);
$kt_bd  = (int)($_GET['ky_thi'] ?? 0);
$bd = null;
$bd_loi = '';
if ($lop_bd > 0 || $kt_bd > 0) {
    $bd = ($lop_bd > 0 && $kt_bd > 0) ? gv_bang_diem($lop_bd, $kt_bd) : null;
    if ($bd === null) {
        $bd_loi = ($lop_bd > 0 && $kt_bd > 0)
            ? 'Không tìm thấy bảng điểm. Chỉ xem được kỳ thi đã duyệt của lớp bạn phụ trách.'
            : 'Hãy chọn đủ lớp học phần và kỳ thi.';
    }
}
$ds_kt_duyet = gv_ky_thi_da_duyet();

$gv_active  = 'phong-thi';
$gv_tieu_de = 'Phòng thi & bảng điểm';
$gv_mo_ta   = 'Thiết lập kỳ thi, ma trận đề và xem kết quả lớp học phần.';
require ROOT . '/app/views/giang_vien_top.php';
?>

<?php if ($hien_ds): ?>
<section class="gv-card" id="danh-sach-ky-thi">
    <div class="gv-card-dau">
        <h2>Danh sách kỳ thi <small>(<?= count($ds_ky_thi) ?>)</small></h2>
        <a class="gv-btn" href="giang-vien.php?p=phong-thi">Đóng danh sách</a>
    </div>
    <div class="gv-cuon">
    <table class="gv-bang">
        <thead>
            <tr><th>Kỳ thi</th><th>Mã vào phòng</th><th>Môn học</th><th>Lớp</th><th>Thời lượng</th><th>Lần thi</th><th>Số câu</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr>
        </thead>
        <tbody>
        <?php if (!$ds_ky_thi): ?>
            <tr><td colspan="10" class="gv-trong">Bạn chưa tạo kỳ thi nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($ds_ky_thi as $k): $sua_duoc = gv_ky_thi_sua_duoc($k); ?>
            <tr>
                <td><code><?= e($k['ma']) ?></code> <?= e($k['ten_ky_thi']) ?> <?= (int)$k['quan_trong'] ? '<span class="gv-nhan gv-nhan-an">Quan trọng</span>' : '' ?></td>
                <td><code><?= e($k['ma_vao_phong'] ?? '—') ?></code></td>
                <td><?= e($k['ten_mon']) ?></td>
                <td><?= e($k['ma_lop']) ?></td>
                <td><?= (int)$k['thoi_luong'] ?> phút</td>
                <td><?= (int)$k['so_lan_thi'] ?></td>
                <td><?= (int)$k['tong_cau'] ?></td>
                <td><span class="gv-nhan gv-nhan-<?= e($k['trang_thai']) ?>"><?= e(GV_TT_KY_THI[$k['trang_thai']] ?? $k['trang_thai']) ?></span></td>
                <td><?= e(date('d/m/Y', strtotime((string)$k['ngay_tao']))) ?></td>
                <td class="gv-nowrap">
                    <?php if ($sua_duoc): ?>
                        <a class="gv-btn gv-btn-nho" href="giang-vien.php?p=phong-thi&amp;sua=<?= (int)$k['id'] ?>">Sửa</a>
                        <form method="post" action="giang-vien.php?p=phong-thi" class="gv-form-dong">
                            <?= gv_csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <button type="submit" class="gv-btn gv-btn-nho" name="action" value="gui_duyet_id" data-xac-nhan="Gửi kỳ thi này cho Trưởng khoa duyệt? Sau khi gửi bạn không sửa được nữa.">Gửi duyệt</button>
                            <button type="submit" class="gv-btn gv-btn-nho gv-btn-nguy" name="action" value="xoa_nhap" data-xac-nhan="Xóa kỳ thi này?">Xóa</button>
                        </form>
                    <?php elseif ($k['trang_thai'] === 'da_duyet'): ?>
                        <a class="gv-btn gv-btn-nho" href="giang-vien.php?p=phong-thi&amp;lop=<?= (int)$k['lop_hoc_phan_id'] ?>&amp;ky_thi=<?= (int)$k['id'] ?>#bang-diem">Xem bảng điểm</a>
                    <?php else: ?>
                        <span class="gv-ghi-chu">Đang chờ duyệt</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php endif; ?>

<form method="post" action="giang-vien.php?p=phong-thi" id="form-ky-thi" novalidate data-url-so-cau="giang-vien.php?p=phong-thi&amp;ajax=so_cau">
    <?= gv_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$sua_id ?>">

    <?php if ($loi): ?>
        <div class="gv-thong-bao gv-thong-bao-loi" role="alert">
            <strong>Chưa lưu được:</strong>
            <ul><?php foreach ($loi as $nd): ?><li><?= e($nd) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="gv-luoi gv-luoi-deu">
        <section class="gv-card">
            <div class="gv-card-dau">
                <h2><?= $sua_id > 0 ? 'Sửa kỳ thi' : 'Tạo kỳ thi' ?></h2>
                <a class="gv-btn" href="giang-vien.php?p=phong-thi&amp;ds=1#danh-sach-ky-thi">Danh sách kỳ thi</a>
            </div>

            <div class="gv-hang gv-chia-doi">
                <label>Môn học
                    <select name="mon_hoc_id" required>
                        <option value="">Chọn môn học</option>
                        <?php foreach ($mons as $m): ?>
                            <option value="<?= (int)$m['id'] ?>" <?= (int)$v['mon_hoc_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['ten_mon']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Lớp học phần
                    <select name="lop_hoc_phan_id" required>
                        <option value="">Chọn lớp phụ trách</option>
                        <?php foreach ($lops as $l): ?>
                            <option value="<?= (int)$l['id'] ?>" data-mon="<?= (int)$l['mon_hoc_id'] ?>" <?= (int)$v['lop_hoc_phan_id'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['ma_lop'] . ' – ' . $l['ten_lop']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="gv-hang gv-chia-doi">
                <label>Thời lượng làm bài (phút)
                    <input type="number" name="thoi_luong" min="<?= GV_THOI_LUONG_MIN ?>" max="<?= GV_THOI_LUONG_MAX ?>" value="<?= e($v['thoi_luong']) ?>" placeholder="Nhập thời lượng">
                </label>
                <label>Số lần được thi
                    <input type="number" name="so_lan_thi" min="1" max="<?= GV_LAN_THI_MAX ?>" value="<?= e($v['so_lan_thi']) ?>" placeholder="Nhập số lần">
                </label>
            </div>

            <label class="gv-tich-dong"><input type="checkbox" name="xao_tron_cau_hoi" value="1" <?= $v['xao_tron_cau_hoi'] ? 'checked' : '' ?>> Xáo trộn câu hỏi</label>
            <label class="gv-tich-dong"><input type="checkbox" name="xao_tron_dap_an" value="1" <?= $v['xao_tron_dap_an'] ? 'checked' : '' ?>> Xáo trộn đáp án</label>
            <label class="gv-tich-dong"><input type="checkbox" name="xem_dap_an" value="1" <?= $v['xem_dap_an'] ? 'checked' : '' ?>> Cho xem đáp án sau khi nộp</label>
            <label class="gv-tich-dong"><input type="checkbox" name="quan_trong" value="1" <?= $v['quan_trong'] ? 'checked' : '' ?>> Đánh dấu kỳ thi quan trọng</label>

            <div class="gv-hang gv-thanh-nut">
                <a class="gv-btn" href="giang-vien.php?p=phong-thi">Hủy</a>
                <button type="submit" class="gv-btn gv-btn-chinh" name="action" value="luu">Lưu kỳ thi</button>
                <button type="submit" class="gv-btn" name="action" value="gui_duyet" data-xac-nhan="Lưu kỳ thi và gửi Trưởng khoa duyệt? Sau khi gửi bạn không sửa được nữa.">Gửi Trưởng khoa duyệt</button>
            </div>
        </section>

        <section class="gv-card">
            <h2>Ma trận theo mức độ</h2>
            <p class="gv-ghi-chu">Chỉ lấy câu đang dùng của học phần · Không chia chương</p>
            <table class="gv-bang gv-ma-tran">
                <thead><tr><th>Mức độ</th><th>Số câu yêu cầu</th><th>Câu khả dụng</th></tr></thead>
                <tbody>
                <?php foreach (GV_MUC_DO as $k => $ten): ?>
                    <tr>
                        <td><?= e($ten) ?></td>
                        <td><input type="number" class="gv-vua" name="so[<?= e($k) ?>]" min="0" max="<?= GV_SO_CAU_MAX ?>" value="<?= e($v['so'][$k]) ?>" aria-label="Số câu mức <?= e($ten) ?>"></td>
                        <td id="kd-<?= e($k) ?>"><?= $kha_dung === null ? '—' : (int)$kha_dung[$k] ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr>
                        <td><strong>Tổng số câu</strong></td>
                        <td id="tong-yeu-cau">—</td>
                        <td id="tong-kha-dung"><?= $kha_dung === null ? '—' : (int)array_sum($kha_dung) ?></td>
                    </tr>
                </tbody>
            </table>
            <div class="gv-hang gv-thanh-nut">
                <button type="button" class="gv-btn" id="btn-kiem-tra-so-cau">Kiểm tra số câu</button>
            </div>
            <div class="gv-canh-bao-khung" id="canh-bao-ma-tran" aria-live="polite">Chọn môn học rồi bấm "Kiểm tra số câu".</div>
            <p class="gv-ghi-chu">Thiếu câu: chặn lưu, không bù từ mức độ khác.</p>
        </section>
    </div>
</form>

<section class="gv-card" id="bang-diem">
    <h2>Xem bảng điểm lớp học phần</h2>
    <form method="get" action="giang-vien.php#bang-diem" id="form-bang-diem" class="gv-hang gv-loc-bd">
        <input type="hidden" name="p" value="phong-thi">
        <label>Lớp học phần
            <select name="lop">
                <option value="">Chọn lớp học phần</option>
                <?php foreach ($lops as $l): ?>
                    <option value="<?= (int)$l['id'] ?>" <?= $lop_bd === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['ma_lop'] . ' – ' . $l['ten_lop']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Kỳ thi
            <select name="ky_thi">
                <option value="">Chọn kỳ thi</option>
                <?php foreach ($ds_kt_duyet as $k): ?>
                    <option value="<?= (int)$k['id'] ?>" data-lop="<?= (int)$k['lop_hoc_phan_id'] ?>" <?= $kt_bd === (int)$k['id'] ? 'selected' : '' ?>>#<?= (int)$k['id'] ?> · <?= e($k['ten_ky_thi']) ?> · <?= e(date('d/m/Y', strtotime((string)$k['ngay_tao']))) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="gv-btn gv-btn-chinh">Xem bảng điểm</button>
    </form>
    <p class="gv-ghi-chu">Chỉ hiện các kỳ thi đã được Trưởng khoa duyệt.</p>

    <?php if ($bd_loi !== ''): ?>
        <div class="gv-canh-bao-khung gv-sai"><?= e($bd_loi) ?></div>
    <?php endif; ?>

    <div class="gv-chia-2">
        <div class="gv-cuon">
            <table class="gv-bang">
                <thead><tr><th>Mã sinh viên</th><th>Họ và tên</th><th>Điểm từng sinh viên</th></tr></thead>
                <tbody>
                <?php if ($bd === null): ?>
                    <tr><td colspan="3" class="gv-trong">Chọn lớp học phần và kỳ thi để xem điểm.</td></tr>
                <?php elseif (!$bd['ds']): ?>
                    <tr><td colspan="3" class="gv-trong">Lớp chưa có sinh viên.</td></tr>
                <?php else: foreach ($bd['ds'] as $r): ?>
                    <tr>
                        <td><?= e($r['ma_sinh_vien']) ?></td>
                        <td><?= e($r['ho_ten']) ?></td>
                        <td>
                            <?php if ($r['diem'] === null): ?>
                                <span class="gv-ghi-chu">Chưa thi</span>
                            <?php else: ?>
                                <strong><?= e(gv_dinh_dang_diem((float)$r['diem'])) ?></strong>
                                <?php if ((int)$r['so_lan'] > 1): ?><span class="gv-ghi-chu">(điểm cao nhất trong <?= (int)$r['so_lan'] ?> lần thi)</span><?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <p class="gv-ghi-chu">Kết quả được dùng để thống kê chất lượng câu hỏi.</p>
        </div>
        <aside class="gv-hop-tong-hop">
            <h3>Tổng hợp kết quả</h3>
            <dl>
                <div class="gv-dong-tk"><dt>Điểm trung bình</dt><dd><?= $bd ? e(gv_dinh_dang_diem($bd['trung_binh'])) : '—' ?></dd></div>
                <div class="gv-dong-tk"><dt>Điểm cao nhất</dt><dd><?= $bd ? e(gv_dinh_dang_diem($bd['cao_nhat'])) : '—' ?></dd></div>
                <div class="gv-dong-tk"><dt>Điểm thấp nhất</dt><dd><?= $bd ? e(gv_dinh_dang_diem($bd['thap_nhat'])) : '—' ?></dd></div>
                <div class="gv-dong-tk"><dt>Đã thi</dt><dd><?= $bd ? (int)$bd['da_thi'] . '/' . (int)$bd['tong_sv'] . ' sinh viên' : '—' ?></dd></div>
            </dl>
        </aside>
    </div>
</section>

<script src="<?= gv_e(url('assets/js/giang_vien_phong_thi.js')) ?>"></script>
<?php require ROOT . '/app/views/giang_vien_bottom.php'; ?>
<?php
}
