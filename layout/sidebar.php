<?php
// layout/sidebar.php : menu samping, isinya menyesuaikan role
$menu = [
  'manajer' => [
    ['dashboard', 'Dashboard',      '/manajer/index.php'],
    ['users',     'Data Pegawai',   '/manajer/pegawai/'],
    ['calendar',  'Jadwal Praktik', '/manajer/jadwal/'],
    ['activity',  'Layanan Medis',  '/manajer/layanan/'],
    ['chart',     'Laporan',        '/manajer/laporan.php'],
  ],
  'admin' => [
    ['dashboard', 'Dashboard',             '/admin/index.php'],
    ['users',     'Pelanggan & Pasien',    '/admin/pelanggan/'],
    ['user-plus', 'Daftar Kunjungan Baru', '/admin/kunjungan/create.php'],
    ['clipboard', 'Data Kunjungan',        '/admin/kunjungan/'],
  ],
  'dokter' => [
    ['dashboard',   'Dashboard',               '/dokter/index.php'],
    ['stethoscope', 'Antrean & Riwayat Pasien', '/dokter/antrean.php'],
  ],
  'apoteker' => [
    ['dashboard', 'Dashboard',          '/apoteker/index.php'],
    ['package',   'Stok Obat',          '/apoteker/obat/'],
    ['inbox',     'Antrean Resep',      '/apoteker/resep/'],
    ['cart',      'Penjualan Langsung', '/apoteker/penjualan.php'],
  ],
  'kasir' => [
    ['dashboard', 'Dashboard',           '/kasir/index.php'],
    ['receipt',   'Daftar Tagihan',      '/kasir/tagihan.php'],
    ['card',      'Form Pembayaran',     '/kasir/pembayaran.php'],
    ['history',   'Riwayat Pembayaran',  '/kasir/riwayat.php'],
  ],
];
$cur = $_SERVER['SCRIPT_NAME'];
?>
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <span class="logo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>
    <span class="brand-text"><b>Alifa</b><small>Klinik & Apotek</small></span>
  </div>
  <nav>
    <?php foreach ($menu[$u['role']] as [$ikon, $label, $href]):
        $full  = BASE_URL . $href;
        $aktif = (substr($href, -1) === '/') ? strpos($cur, $full) === 0 : $cur === $full;
    ?>
      <a href="<?= $full ?>" class="<?= $aktif ? 'active' : '' ?>"><?= icon($ikon) ?><span><?= e($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
</aside>
