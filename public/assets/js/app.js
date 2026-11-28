// Ẩn/hiện mật khẩu
document.querySelectorAll('[data-toggle-pw]').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = b.parentElement.querySelector('input');
    i.type = i.type === 'password' ? 'text' : 'password';
    b.textContent = i.type === 'password' ? 'Hiện' : 'Ẩn';
  });
});
// Hỏi xác nhận trước khi thực hiện thao tác nhạy cảm
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});
// Trang in báo cáo (xuất PDF bằng chức năng in của trình duyệt)
if (document.body.dataset.print === '1') { window.addEventListener('load', function () { window.print(); }); }
