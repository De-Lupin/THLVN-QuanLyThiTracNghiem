(function () {
    'use strict';

    var app = document.getElementById('waiting-app');
    if (!app) { return; }

    var soGiayConLai = parseInt(app.getAttribute('data-remaining') || '0', 10);
    var duongDanKiemTra = app.getAttribute('data-check-url') || '';
    var duongDanLamBai = app.getAttribute('data-exam-url') || '';
    var phanDongHo = document.getElementById('dong_ho');
    var phanThongBao = document.getElementById('thong_bao_cho');
    var phanLyDo = document.getElementById('ly_do_cho');

    function dinhDangThoiGian(tongSoGiay) {
        var gio = Math.floor(tongSoGiay / 3600);
        var phut = Math.floor((tongSoGiay % 3600) / 60);
        var giay = tongSoGiay % 60;
        return [gio, phut, giay].map(function (so) { return (so < 10 ? '0' : '') + so; }).join(':');
    }

    function hienThi() {
        if (phanDongHo) { phanDongHo.textContent = dinhDangThoiGian(soGiayConLai); }
        if (phanThongBao) {
            phanThongBao.textContent = soGiayConLai > 0
                ? 'Chưa đến giờ thi. Vui lòng chờ.'
                : 'Đã đến giờ thi. Đang chờ hệ thống mở phòng thi...';
        }
    }

    function kiemTraTrangThai() {
        fetch(duongDanKiemTra, { credentials: 'same-origin' })
            .then(function (phanHoi) { return phanHoi.json(); })
            .then(function (ketQua) {
                if (ketQua.duoc_phep_vao) {
                    window.location.href = duongDanLamBai;
                } else if (typeof ketQua.so_giay_con_lai === 'number') {
                    soGiayConLai = ketQua.so_giay_con_lai;
                }
                if (phanLyDo && !ketQua.duoc_phep_vao) { phanLyDo.textContent = ketQua.ly_do || ''; }
            })
            .catch(function () { /* mất mạng: thử lại ở lần sau */ });
    }

    hienThi();
    setInterval(function () {
        if (soGiayConLai > 0) { soGiayConLai--; }
        hienThi();
    }, 1000);
    setInterval(kiemTraTrangThai, 3000);
})();
