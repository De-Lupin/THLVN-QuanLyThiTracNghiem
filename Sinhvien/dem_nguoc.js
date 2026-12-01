var thoiDiemKetThuc = Date.now() + cauHinhPhongCho.soGiayConLai * 1000;
var phanDongHo = document.getElementById('dong_ho');
var phanThongBao = document.getElementById('thong_bao_cho');

function chayDongHo() {
    var soGiayConLai = Math.max(0, Math.ceil((thoiDiemKetThuc - Date.now()) / 1000));
    phanDongHo.textContent = soGiayConLai + ' giây';
    if (soGiayConLai > 0) {
        phanThongBao.textContent = 'Bạn đã nhập đúng mã vào phòng thi. Hãy chuẩn bị làm bài.';
    } else {
        clearInterval(dongHo);
        phanThongBao.textContent = 'Đang vào phòng thi...';
        window.location.href = cauHinhPhongCho.duongDanLamBai;
    }
}

var dongHo = setInterval(chayDongHo, 500);
chayDongHo();
