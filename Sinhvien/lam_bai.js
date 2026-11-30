var tongSoCau = cauHinhLamBai.tongSoCau;
var cauDangXem = 1;
var thoiDiemKetThuc = Date.now() + cauHinhLamBai.soGiayConLai * 1000;

function hienCau(soCau) {
    if (soCau < 1 || soCau > tongSoCau) { return; }
    for (var i = 1; i <= tongSoCau; i++) {
        document.getElementById('cau_' + i).style.display = (i === soCau) ? 'block' : 'none';
    }
    cauDangXem = soCau;
    capNhatDanhSach();
}

function capNhatDanhSach() {
    var soCauDaTraLoi = 0;
    for (var i = 1; i <= tongSoCau; i++) {
        var khung = document.getElementById('cau_' + i);
        var daChon = khung.querySelector('input[type=radio]:checked');
        var daDanhDau = khung.querySelector('.danh_dau_xem_lai').checked;
        var nut = document.getElementById('nut_cau_' + i);
        var tenLop = 'nut_cau';
        if (daChon) { tenLop += ' da_tra_loi'; soCauDaTraLoi++; }
        if (daDanhDau) { tenLop += ' danh_dau'; }
        if (i === cauDangXem) { tenLop += ' dang_xem'; }
        nut.className = tenLop;
    }
    document.getElementById('so_cau_da_tra_loi').textContent = 'Đã trả lời ' + soCauDaTraLoi + '/' + tongSoCau + ' câu';
}

function luuCauTraLoi(soCau) {
    capNhatDanhSach();
    var khung = document.getElementById('cau_' + soCau);
    var daChon = khung.querySelector('input[type=radio]:checked');
    var duLieu = new FormData();
    duLieu.append('ma_ky_thi', cauHinhLamBai.maKyThi);
    duLieu.append('ma_cau_hoi', khung.getAttribute('data-ma-cau-hoi'));
    duLieu.append('lua_chon', daChon ? daChon.value : '');
    duLieu.append('danh_dau_xem_lai', khung.querySelector('.danh_dau_xem_lai').checked ? 1 : 0);

    var phanTrangThai = document.getElementById('trang_thai_luu');
    fetch(cauHinhLamBai.duongDanLuu, { method: 'POST', body: duLieu })
        .then(function (phanHoi) { return phanHoi.json(); })
        .then(function (ketQua) {
            phanTrangThai.style.color = ketQua.thanh_cong ? '#006000' : '#b00000';
            phanTrangThai.textContent = ketQua.thanh_cong ? 'Đã lưu lúc ' + new Date().toLocaleTimeString('vi-VN') : ketQua.thong_bao;
        })
        .catch(function () {
            phanTrangThai.style.color = '#b00000';
            phanTrangThai.textContent = 'Mất kết nối, chưa lưu được. Vui lòng kiểm tra mạng và chọn lại.';
        });
}

function dinhDangThoiGianConLai(tongSoGiay) {
    var gio = Math.floor(tongSoGiay / 3600);
    var phut = Math.floor((tongSoGiay % 3600) / 60);
    var giay = tongSoGiay % 60;
    var chuoi = (phut < 10 ? '0' : '') + phut + ':' + (giay < 10 ? '0' : '') + giay;
    return gio > 0 ? gio + ':' + chuoi : chuoi;
}

function chayDongHo() {
    var soGiayConLai = Math.max(0, Math.round((thoiDiemKetThuc - Date.now()) / 1000));
    document.getElementById('thoi_gian_con_lai').textContent = dinhDangThoiGianConLai(soGiayConLai);
    if (soGiayConLai <= 0) {
        clearInterval(dongHo);
        document.getElementById('form_nop_bai').onsubmit = null;
        document.getElementById('form_nop_bai').submit();
    }
}

var dongHo = setInterval(chayDongHo, 1000);
chayDongHo();
if (tongSoCau > 0) { hienCau(1); }
