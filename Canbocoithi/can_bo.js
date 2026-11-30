// Giao diện cán bộ coi thi
// Đổi ô chọn ở các biểu mẫu lọc có lớp cb-auto thì gửi luôn, không cần bấm nút
document.querySelectorAll('form.cb-auto select').forEach(function (oChon) {
  oChon.addEventListener('change', function () {
    oChon.form.submit();
  });
});

// Ô tích chọn tất cả sinh viên trên trang
var oChonTatCa = document.getElementById('cb-all');
if (oChonTatCa) {
  oChonTatCa.addEventListener('change', function () {
    document.querySelectorAll('input.cb-row').forEach(function (oTich) {
      oTich.checked = oChonTatCa.checked;
    });
  });
}

// Hỏi xác nhận trước khi bấm nút nhạy cảm (hủy ca, loại sinh viên, xác nhận biên bản)
document.querySelectorAll('button[data-confirm]').forEach(function (nutBam) {
  nutBam.addEventListener('click', function (suKien) {
    if (!confirm(nutBam.dataset.confirm)) {
      suKien.preventDefault();
    }
  });
});

// Đồng hồ giờ máy chủ (màn Giám sát): chạy tiếp từ mốc máy chủ gửi về
var dongHoMayChu = document.getElementById('cb-clock');
if (dongHoMayChu) {
  var mocBatDau = Date.now();
  var giayMayChu = parseInt(dongHoMayChu.dataset.ts, 10);
  var lechMuiGio = parseInt(dongHoMayChu.dataset.off, 10);

  setInterval(function () {
    var thoiGian = new Date((giayMayChu + lechMuiGio) * 1000 + (Date.now() - mocBatDau));
    var themSoKhong = function (so) {
      return (so < 10 ? '0' : '') + so;
    };
    dongHoMayChu.textContent =
      themSoKhong(thoiGian.getUTCHours()) + ':' +
      themSoKhong(thoiGian.getUTCMinutes()) + ':' +
      themSoKhong(thoiGian.getUTCSeconds());
  }, 1000);
}

// Tự làm mới trang giám sát khi ca đang mở
var khungTuLamMoi = document.querySelector('[data-refresh]');
if (khungTuLamMoi) {
  setTimeout(function () {
    location.reload();
  }, parseInt(khungTuLamMoi.dataset.refresh, 10) * 1000);
}

// Nút in biên bản
document.querySelectorAll('[data-print]').forEach(function (nutIn) {
  nutIn.addEventListener('click', function () {
    window.print();
  });
});
