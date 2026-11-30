var soGiayConLai = cauHinhPhongCho.soGiayConLai;
var phanDongHo = document.getElementById('dong_ho');
var phanThongBao = document.getElementById('thong_bao_cho');

function dinhDangThoiGian(tongSoGiay) {
    var gio = Math.floor(tongSoGiay / 3600);
    var phut = Math.floor((tongSoGiay % 3600) / 60);
    var giay = tongSoGiay % 60;
    return [gio, phut, giay].map(function (so) { return (so < 10 ? '0' : '') + so; }).join(':');
}

function hienThi() {
    phanDongHo.textContent = dinhDangThoiGian(soGiayConLai);
    if (soGiayConLai > 0) {
        phanThongBao.textContent = 'Chưa đến giờ thi. Vui lòng chờ.';
    } else {
        phanThongBao.textContent = 'Đã đến giờ thi. Đang chờ giáo viên cho phép vào phòng thi...';
    }
}

function kiemTraTrangThai() {
    fetch(cauHinhPhongCho.duongDanKiemTra)
        .then(function (phanHoi) { return phanHoi.json(); })
        .then(function (ketQua) {
            if (ketQua.duoc_phep_vao) {
                window.location.href = cauHinhPhongCho.duongDanLamBai;
            } else {
                soGiayConLai = ketQua.so_giay_con_lai;
            }
        })
        .catch(function () { /* mất mạng: thử lại ở lần sau */ });
}

hienThi();
setInterval(function () {
    if (soGiayConLai > 0) { soGiayConLai--; }
    hienThi();
}, 1000);
setInterval(kiemTraTrangThai, 3000);
