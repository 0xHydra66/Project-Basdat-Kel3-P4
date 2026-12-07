<?php
require_once __DIR__ . '/../config/auth.php';
require_role('manajer');
$page_title = 'Dashboard Manajer';
$kartu = [
  ['users', 'Total Pegawai',        scalar("SELECT COUNT(*) FROM pegawai"), ''],
  ['users', 'Total Pasien',        scalar("SELECT COUNT(*) FROM pasien"), ''],
  ['clipboard', 'Kunjungan Hari Ini',   scalar("SELECT COUNT(*) FROM kunjungan WHERE tgl_kunjungan = CURRENT_DATE"), ''],
  ['wallet', 'Total Pendapatan',     rupiah(scalar("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran")), ''],
  ['pill', 'Obat Stok Menipis (≤300)', scalar("SELECT COUNT(*) FROM obat WHERE stok <= 300"), 'warn'],
  ['clock', 'Kedaluwarsa ≤ 90 hari', scalar("SELECT COUNT(*) FROM obat WHERE tgl_kedaluwarsa <= CURRENT_DATE + 90"), 'danger'],
];
require __DIR__ . '/../layout/header.php';
?>
<div class="grid">
<?php foreach ($kartu as [$ikon, $label, $nilai, $kelas]): ?>
  <div class="stat <?= $kelas ?>"><div class="ico"><?= icon($ikon, 20) ?></div><div><b><?= e($nilai) ?></b><span><?= e($label) ?></span></div></div>
<?php endforeach; ?>
</div>
<div class="card"><h3>Selamat datang, <?= e($u['nama']) ?></h3>
<p class="muted">Gunakan menu di samping untuk mengelola pegawai, jadwal praktik, layanan medis, dan melihat laporan.</p></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
