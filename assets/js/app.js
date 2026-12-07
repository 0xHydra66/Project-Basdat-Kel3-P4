// assets/js/app.js
// 1. Tombol menu (mobile)
document.getElementById('menuToggle')?.addEventListener('click', () => {
  document.getElementById('sidebar').classList.toggle('open');
});

// 2. Konfirmasi sebelum hapus: <a data-confirm="Yakin hapus?"> atau <form data-confirm="...">
document.addEventListener('click', (e) => {
  const el = e.target.closest('a[data-confirm], button[data-confirm]');
  if (el && !confirm(el.dataset.confirm)) e.preventDefault();
});
document.addEventListener('submit', (e) => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) e.preventDefault();
});

// 3. Notifikasi hilang otomatis
setTimeout(() => document.querySelectorAll('.alert').forEach(a => a.style.display = 'none'), 5000);
