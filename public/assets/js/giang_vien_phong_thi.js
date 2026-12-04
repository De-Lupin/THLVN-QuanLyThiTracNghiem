/* Giảng viên – Phòng thi và bảng điểm */
(function () {
    'use strict';

    var TEN_MUC = { nhan_biet: 'Nhận biết', thong_hieu: 'Thông hiểu', van_dung: 'Vận dụng' };
    var KHOA = Object.keys(TEN_MUC);

    /* Hỏi xác nhận cho nút có data-xac-nhan */
    document.querySelectorAll('[data-xac-nhan]').forEach(function (nut) {
        nut.addEventListener('click', function (ev) {
            if (!window.confirm(nut.getAttribute('data-xac-nhan'))) { ev.preventDefault(); }
        });
    });

    /* Ẩn các lựa chọn không khớp với giá trị đã chọn ở ô cha */
    function loc(oChon, thuocTinh, giaTri) {
        Array.prototype.forEach.call(oChon.options, function (o) {
            if (o.value === '') { return; }
            var khop = giaTri === '' || o.getAttribute(thuocTinh) === giaTri;
            o.hidden = !khop;
            o.disabled = !khop;
        });
        var dangChon = oChon.options[oChon.selectedIndex];
        if (dangChon && dangChon.disabled) { oChon.value = ''; }
    }

    /* ---------- Form tạo kỳ thi ---------- */
    var form = document.getElementById('form-ky-thi');
    if (form) {
        var oMon = form.elements['mon_hoc_id'];
        var oLop = form.elements['lop_hoc_phan_id'];
        var khaDung = null;
        var canhBao = document.getElementById('canh-bao-ma-tran');
        var cacDong = {};
        KHOA.forEach(function (k) { cacDong[k] = form.elements['so[' + k + ']']; });

        // Dựng sẵn từ dữ liệu máy chủ đã in ra (nếu có)
        var khoiTao = {};
        var coKhoiTao = oMon.value !== '';
        KHOA.forEach(function (k) {
            var o = document.getElementById('kd-' + k);
            var n = parseInt(o.textContent, 10);
            if (isNaN(n)) { coKhoiTao = false; } else { khoiTao[k] = n; }
        });
        if (coKhoiTao) { khaDung = khoiTao; }

        var yeuCau = function (k) {
            var n = parseInt(cacDong[k].value, 10);
            return isNaN(n) || n < 0 ? 0 : n;
        };

        var hienThi = function () {
            var tong = 0, tongKd = 0, thieu = [];
            KHOA.forEach(function (k) {
                var yc = yeuCau(k);
                tong += yc;
                var o = document.getElementById('kd-' + k);
                if (khaDung) {
                    o.textContent = khaDung[k];
                    tongKd += khaDung[k];
                    if (yc > khaDung[k]) {
                        thieu.push(TEN_MUC[k] + ': cần ' + yc + ', hiện có ' + khaDung[k] + ' (thiếu ' + (yc - khaDung[k]) + ')');
                    }
                } else {
                    o.textContent = '—';
                }
            });
            document.getElementById('tong-yeu-cau').textContent = tong;
            document.getElementById('tong-kha-dung').textContent = khaDung ? tongKd : '—';

            canhBao.className = 'gv-canh-bao-khung';
            if (!khaDung) {
                canhBao.textContent = 'Chọn môn học rồi bấm "Kiểm tra số câu".';
            } else if (tong === 0) {
                canhBao.textContent = 'Hãy nhập số câu yêu cầu cho từng mức độ.';
            } else if (thieu.length > 0) {
                canhBao.className = 'gv-canh-bao-khung gv-sai';
                canhBao.textContent = 'Thiếu câu, không thể lưu. ' + thieu.join('; ') + '.';
            } else {
                canhBao.className = 'gv-canh-bao-khung gv-ok';
                canhBao.textContent = 'Đủ câu theo ma trận (' + tong + ' câu).';
            }
        };

        var taiKhaDung = function () {
            if (oMon.value === '') { khaDung = null; hienThi(); return; }
            canhBao.className = 'gv-canh-bao-khung';
            canhBao.textContent = 'Đang kiểm tra...';
            fetch(form.getAttribute('data-url-so-cau'), { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) { khaDung = d.kha_dung || null; hienThi(); })
                .catch(function () {
                    khaDung = null;
                    hienThi();
                    canhBao.textContent = 'Không kiểm tra được, hãy thử lại.';
                });
        };

        oMon.addEventListener('change', function () { loc(oLop, 'data-mon', oMon.value); taiKhaDung(); });
        KHOA.forEach(function (k) { cacDong[k].addEventListener('input', hienThi); });
        document.getElementById('btn-kiem-tra-so-cau').addEventListener('click', taiKhaDung);
        loc(oLop, 'data-mon', oMon.value);
        hienThi();
    }

    /* ---------- Phần xem bảng điểm ---------- */
    var fBd = document.getElementById('form-bang-diem');
    if (fBd) {
        var oLopBd = fBd.elements['lop'];
        var oKyThi = fBd.elements['ky_thi'];
        oLopBd.addEventListener('change', function () { loc(oKyThi, 'data-lop', oLopBd.value); });
        loc(oKyThi, 'data-lop', oLopBd.value);
    }
})();
