/* Giảng viên – Ngân hàng câu hỏi: danh sách và form thêm/sửa */
(function () {
    'use strict';

    /* ---------- Hỏi xác nhận cho nút có data-xac-nhan ---------- */
    document.querySelectorAll('[data-xac-nhan]').forEach(function (nut) {
        nut.addEventListener('click', function (ev) {
            if (!window.confirm(nut.getAttribute('data-xac-nhan'))) {
                ev.preventDefault();
            }
        });
    });

    /* ---------- Trang danh sách ---------- */
    var chonTatCa = document.getElementById('chon-tat-ca');
    if (chonTatCa) {
        chonTatCa.addEventListener('click', function () {
            var o = document.querySelectorAll('.chon-cau');
            var tatCaDangChon = Array.prototype.every.call(o, function (x) { return x.checked; });
            o.forEach(function (x) { x.checked = !tatCaDangChon; });
        });
    }

    var btnXacNhan = document.getElementById('btn-xac-nhan-xoa');
    if (btnXacNhan) {
        var oChu = document.getElementById('xac-nhan-text');
        var btnXoa = document.getElementById('btn-xoa-vinh-vien');
        btnXacNhan.addEventListener('click', function () {
            // Bước 1: mở ô nhập; Bước 2: gõ đúng chữ XÓA rồi mới bấm xóa vĩnh viễn
            oChu.disabled = false;
            oChu.focus();
        });
        oChu.addEventListener('input', function () {
            var t = oChu.value.trim().toUpperCase();
            btnXoa.disabled = !(t === 'XÓA' || t === 'XOA');
        });
        btnXoa.addEventListener('click', function (ev) {
            if (!window.confirm('Xóa vĩnh viễn các câu đã chọn? Không thể khôi phục.')) {
                ev.preventDefault();
            }
        });
    }

    /* ---------- Trang form thêm/sửa ---------- */
    var form = document.getElementById('form-cau-hoi');
    if (!form) { return; }

    var tepAnh = document.getElementById('tep-anh');
    var xemAnh = document.getElementById('xem-anh');
    var chuAnh = document.getElementById('chu-anh');
    var goHinh = document.getElementById('go-hinh');

    document.getElementById('btn-tai-hinh').addEventListener('click', function () { tepAnh.click(); });
    document.getElementById('btn-thay-hinh').addEventListener('click', function () { tepAnh.click(); });
    tepAnh.addEventListener('change', function () {
        var f = tepAnh.files && tepAnh.files[0];
        if (!f) { return; }
        goHinh.value = '';
        xemAnh.src = URL.createObjectURL(f);
        xemAnh.hidden = false;
        if (chuAnh) { chuAnh.hidden = true; }
    });
    document.getElementById('btn-go-hinh').addEventListener('click', function () {
        tepAnh.value = '';
        goHinh.value = '1';
        xemAnh.hidden = true;
        xemAnh.removeAttribute('src');
        if (chuAnh) { chuAnh.hidden = false; }
    });

    /* Kiểm tra dữ liệu ngay khi gõ */
    var ktTrong = document.getElementById('kt-trong');
    var ktDung = document.getElementById('kt-dung');
    function capNhat() {
        var noiDung = form.elements['noi_dung'].value.trim();
        var dapAn = Array.prototype.map.call(form.querySelectorAll('input[name="dap_an[]"]'), function (o) { return o.value.trim(); });
        var du = noiDung !== '' && dapAn.every(function (s) { return s !== ''; });
        var daChon = form.querySelector('input[name="dung"]:checked') !== null;
        ktTrong.className = du ? 'gv-ok' : 'gv-sai';
        ktDung.className = daChon ? 'gv-ok' : 'gv-sai';
    }
    form.addEventListener('input', capNhat);
    form.addEventListener('change', capNhat);
    capNhat();

    /* Kiểm tra trùng / gần giống */
    var ketQua = document.getElementById('ket-qua-trung');
    document.getElementById('btn-kiem-tra-trung').addEventListener('click', function () {
        ketQua.textContent = 'Đang kiểm tra...';
        fetch(form.getAttribute('data-url-trung'), { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                ketQua.textContent = '';
                if (d.loi) { ketQua.textContent = d.loi; return; }
                if (!d.ket_qua || d.ket_qua.length === 0) {
                    ketQua.textContent = 'Không thấy câu nào trùng hoặc gần giống trong cùng môn.';
                    return;
                }
                var ul = document.createElement('ul');
                d.ket_qua.forEach(function (c) {
                    var li = document.createElement('li');
                    li.textContent = c.ma_cau + ' (' + c.ty_le + '%): ' + c.noi_dung;
                    ul.appendChild(li);
                });
                ketQua.appendChild(document.createTextNode('Có thể trùng với:'));
                ketQua.appendChild(ul);
            })
            .catch(function () { ketQua.textContent = 'Không kiểm tra được, hãy thử lại.'; });
    });
})();
