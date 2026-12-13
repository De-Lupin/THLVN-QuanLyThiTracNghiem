(function () {
    'use strict';

    var app = document.getElementById('exam-app');
    if (!app) { return; }

    var tongSoCau = parseInt(app.getAttribute('data-total') || '0', 10);
    var soGiayConLai = parseInt(app.getAttribute('data-remaining') || '0', 10);
    var maKyThi = app.getAttribute('data-exam-id') || '';
    var duongDanLuu = app.getAttribute('data-save-url') || '';
    var csrfToken = app.getAttribute('data-csrf') || '';
    var cauDangXem = 1;
    var thoiDiemKetThuc = Date.now() + soGiayConLai * 1000;
    var daNop = false;

    function hienCau(soCau) {
        if (soCau < 1 || soCau > tongSoCau) { return; }
        for (var i = 1; i <= tongSoCau; i++) {
            var el = document.getElementById('cau_' + i);
            if (el) { el.style.display = (i === soCau) ? 'block' : 'none'; }
        }
        cauDangXem = soCau;
        capNhatDanhSach();
    }

    function capNhatDanhSach() {
        var soCauDaTraLoi = 0;
        for (var i = 1; i <= tongSoCau; i++) {
            var khung = document.getElementById('cau_' + i);
            if (!khung) { continue; }
            var daChon = khung.querySelector('input[type=radio]:checked');
            var daDanhDau = khung.querySelector('.danh_dau_xem_lai').checked;
            var nut = document.getElementById('nut_cau_' + i);
            var tenLop = 'nut_cau';
            if (daChon) { tenLop += ' da_tra_loi'; soCauDaTraLoi++; }
            if (daDanhDau) { tenLop += ' danh_dau'; }
            if (i === cauDangXem) { tenLop += ' dang_xem'; }
            if (nut) { nut.className = tenLop; }
        }
        var demEl = document.getElementById('so_cau_da_tra_loi');
        if (demEl) { demEl.textContent = 'Đã trả lời ' + soCauDaTraLoi + '/' + tongSoCau + ' câu'; }
    }

    function luuCauTraLoi(soCau) {
        capNhatDanhSach();
        var khung = document.getElementById('cau_' + soCau);
        if (!khung) { return; }
        var daChon = khung.querySelector('input[type=radio]:checked');
        var duLieu = new FormData();
        duLieu.append('csrf', csrfToken);
        duLieu.append('ma_ky_thi', maKyThi);
        duLieu.append('ma_cau_hoi', khung.getAttribute('data-ma-cau-hoi'));
        duLieu.append('ma_dap_an', daChon ? daChon.value : '');
        duLieu.append('danh_dau_xem_lai', khung.querySelector('.danh_dau_xem_lai').checked ? '1' : '0');

        var phanTrangThai = document.getElementById('trang_thai_luu');
        fetch(duongDanLuu, { method: 'POST', body: duLieu, credentials: 'same-origin' })
            .then(function (phanHoi) { return phanHoi.json(); })
            .then(function (ketQua) {
                if (!phanTrangThai) { return; }
                phanTrangThai.style.color = ketQua.thanh_cong ? '#006000' : '#b00000';
                phanTrangThai.textContent = ketQua.thanh_cong
                    ? 'Đã lưu lúc ' + new Date().toLocaleTimeString('vi-VN')
                    : (ketQua.thong_bao || 'Không lưu được.');
            })
            .catch(function () {
                if (!phanTrangThai) { return; }
                phanTrangThai.style.color = '#b00000';
                phanTrangThai.textContent = 'Mất kết nối, chưa lưu được. Vui lòng kiểm tra mạng và chọn lại.';
            });
    }

    function dinhDangThoiGianConLai(giayCon) {
        var gio = Math.floor(giayCon / 3600);
        var phut = Math.floor((giayCon % 3600) / 60);
        var giay = giayCon % 60;
        var chuoi = (phut < 10 ? '0' : '') + phut + ':' + (giay < 10 ? '0' : '') + giay;
        return gio > 0 ? gio + ':' + chuoi : chuoi;
    }

    var formNop = document.getElementById('form_nop_bai');
    if (formNop) {
        formNop.addEventListener('submit', function (ev) {
            if (!daNop && !window.confirm('Bạn chắc chắn muốn nộp bài?')) {
                ev.preventDefault();
            }
        });
    }

    function chayDongHo() {
        var conLai = Math.max(0, Math.round((thoiDiemKetThuc - Date.now()) / 1000));
        var dongHoEl = document.getElementById('thoi_gian_con_lai');
        if (dongHoEl) { dongHoEl.textContent = dinhDangThoiGianConLai(conLai); }
        if (conLai <= 0 && !daNop) {
            daNop = true;
            clearInterval(dongHo);
            if (formNop) {
                var kieuInput = formNop.querySelector('input[name="nop_kieu"]');
                if (kieuInput) { kieuInput.value = 'het_gio'; }
                formNop.submit();
            }
        }
    }

    // Gắn sự kiện cho các nút điều hướng và đáp án (không dùng inline handler để tuân thủ CSP)
    app.querySelectorAll('[data-nav-delta]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            hienCau(cauDangXem + parseInt(btn.getAttribute('data-nav-delta'), 10));
        });
    });
    app.querySelectorAll('[data-jump-cau]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            hienCau(parseInt(btn.getAttribute('data-jump-cau'), 10));
        });
    });
    app.querySelectorAll('.khung_cau_hoi').forEach(function (khung) {
        var soCau = parseInt(khung.getAttribute('data-so-cau'), 10);
        khung.querySelectorAll('input[type=radio], .danh_dau_xem_lai').forEach(function (inp) {
            inp.addEventListener('change', function () { luuCauTraLoi(soCau); });
        });
    });

    // Gửi tín hiệu kết nối 20 giây/lần để cán bộ coi thi không thấy mình "mất kết nối" khi đang đọc đề
    setInterval(function () {
        if (daNop) { return; }
        var d = new FormData();
        d.append('csrf', csrfToken);
        d.append('ma_ky_thi', maKyThi);
        d.append('ping', '1');
        fetch(duongDanLuu, { method: 'POST', body: d, credentials: 'same-origin' }).catch(function () { });
    }, 20000);

    var dongHo = setInterval(chayDongHo, 1000);
    chayDongHo();
    if (tongSoCau > 0) { hienCau(1); }
})();
