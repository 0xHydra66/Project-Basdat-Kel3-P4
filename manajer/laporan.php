<?php
// manajer/laporan.php : MONITORING & LAPORAN (query & report) dari satu database terpusat
// Filter periode (kosong = semua waktu). Pendapatan memakai tgl_bayar, kunjungan memakai tgl_kunjungan.
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../apoteker/obat/_lib.php';     // status_obat() & BATAS_STOK
require_role('manajer');

$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$d1 = $dari ?: '1900-01-01';
$d2 = $sampai ?: '2999-12-31';

function qa(string $sql, array $p = []): array { $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll(); }

// ---- Transaksi: overview pendapatan ----
$ring = qa("SELECT COUNT(*) AS n, COALESCE(SUM(jumlah_bayar),0) AS total,
        COALESCE(SUM(CASE WHEN no_tagihan_medis IS NOT NULL THEN jumlah_bayar END),0) AS medis,
        COALESCE(SUM(CASE WHEN no_tagihan_obat IS NOT NULL THEN jumlah_bayar END),0) AS obat
    FROM pembayaran WHERE tgl_bayar BETWEEN ? AND ?", [$d1, $d2])[0];

$utang_m = scalar("SELECT COALESCE(SUM(total_biaya),0) FROM tagihan_medis WHERE status_pembayaran = 'Belum Lunas'");
$utang_o = scalar("SELECT COALESCE(SUM(total_biaya),0) FROM tagihan_obat WHERE status_pembayaran = 'Belum Lunas'");

// ---- Transaksi: riwayat (hanya baca) ----
$riwayat = qa("SELECT b.id_pembayaran, b.tgl_bayar, b.jumlah_bayar, b.metode_pembayaran, b.no_tagihan_medis, b.no_tagihan_obat,
        COALESCE(plm.nama_pelanggan, plo.nama_pelanggan) AS pelanggan, kasir.nama_pegawai AS kasir
    FROM pembayaran b
    LEFT JOIN tagihan_medis tm ON tm.no_tagihan_medis = b.no_tagihan_medis
    LEFT JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan
    LEFT JOIN pelanggan plm ON plm.id_pelanggan = k.id_pasien
    LEFT JOIN tagihan_obat t ON t.no_tagihan_obat = b.no_tagihan_obat
    LEFT JOIN pelanggan plo ON plo.id_pelanggan = t.id_pelanggan
    JOIN pegawai kasir ON kasir.id_pegawai = b.id_kasir
    WHERE b.tgl_bayar BETWEEN ? AND ?
    ORDER BY b.tgl_bayar DESC, b.id_pembayaran DESC", [$d1, $d2]);

// ---- Kunjungan pasien ----
$kunj = qa("SELECT COUNT(*) AS n, COUNT(DISTINCT id_pasien) AS pasien
    FROM kunjungan WHERE tgl_kunjungan BETWEEN ? AND ?", [$d1, $d2])[0];

$demografi = qa("SELECT ps.jenis_kelamin, COUNT(DISTINCT ps.id_pelanggan) AS pasien, COUNT(k.id_kunjungan) AS kunjungan
    FROM pasien ps LEFT JOIN kunjungan k ON k.id_pasien = ps.id_pelanggan AND k.tgl_kunjungan BETWEEN ? AND ?
    GROUP BY ps.jenis_kelamin ORDER BY kunjungan DESC", [$d1, $d2]);

// ---- Obat: stok & unit terjual (resep Selesai + penjualan tanpa resep) ----
$obat = qa("SELECT o.id_obat, o.nama_obat, o.golongan_obat, o.satuan, o.stok, o.tgl_kedaluwarsa, COALESCE(t.jml, 0) AS terjual, COALESCE(t.nilai, 0) AS nilai
    FROM obat o LEFT JOIN (
        SELECT x.id_obat, SUM(x.jml) AS jml, SUM(x.nilai) AS nilai FROM (
            SELECT d.id_obat, d.jumlah AS jml, d.subtotal_harga AS nilai
            FROM detail_resep_obat d JOIN resep_obat r ON r.id_resep = d.id_resep
            WHERE r.status_proses = 'Selesai' AND r.tgl_resep BETWEEN ? AND ?
            UNION ALL
            SELECT dp.id_obat, dp.jumlah, dp.subtotal_harga
            FROM detail_penjualan_obat dp JOIN tagihan_obat t2 ON t2.no_tagihan_obat = dp.no_tagihan_obat
            WHERE t2.tgl_penebusan BETWEEN ? AND ?
        ) x GROUP BY x.id_obat) t ON t.id_obat = o.id_obat
    ORDER BY o.stok ASC, o.nama_obat", [$d1, $d2, $d1, $d2]);

$page_title = 'Monitoring & Laporan';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
  <form method="get" class="toolbar" style="justify-content:flex-start;align-items:center">
    <b>Periode:</b>
    <input type="date" name="dari" value="<?= e($dari) ?>" style="width:160px">
    <span>s/d</span>
    <input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:160px">
    <button class="btn btn-outline">Terapkan</button>
    <a class="btn btn-outline" href="laporan.php">Semua waktu</a>
    <button type="button" class="btn" onclick="window.print()">Cetak</button>
  </form>
  <small class="muted">Periode: <?= $dari ? tanggal($dari) : 'awal' ?> – <?= $sampai ? tanggal($sampai) : 'sekarang' ?></small>
</div>

<h3 style="margin:8px 0 12px">Transaksi</h3>
<div class="grid">
  <div class="stat"><div class="ico"><?= icon('wallet', 20) ?></div><div><b><?= rupiah($ring['total']) ?></b><span>Total pendapatan (<?= (int)$ring['n'] ?> transaksi)</span></div></div>
  <div class="stat"><div class="ico"><?= icon('stethoscope', 20) ?></div><div><b><?= rupiah($ring['medis']) ?></b><span>Pendapatan dari klinik</span></div></div>
  <div class="stat"><div class="ico"><?= icon('pill', 20) ?></div><div><b><?= rupiah($ring['obat']) ?></b><span>Pendapatan dari apotek</span></div></div>
  <div class="stat warn"><div class="ico"><?= icon('clock', 20) ?></div><div><b><?= rupiah($utang_m + $utang_o) ?></b><span>Nominal belum lunas (saat ini)</span></div></div>
</div>

<div class="card">
  <h3>Riwayat Transaksi</h3>
  <div class="table-wrap"><table>
    <tr><th>ID Pembayaran</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th>No. Tagihan</th><th>Kasir</th><th>Metode</th><th>Jumlah</th></tr>
    <?php foreach ($riwayat as $r): $medis = !empty($r['no_tagihan_medis']); ?>
      <tr><td><?= e($r['id_pembayaran']) ?></td><td><?= tanggal($r['tgl_bayar']) ?></td><td><?= e($r['pelanggan']) ?></td>
        <td><?= $medis ? 'Layanan medis' : 'Obat' ?></td><td><?= e($medis ? $r['no_tagihan_medis'] : $r['no_tagihan_obat']) ?></td>
        <td><?= e($r['kasir']) ?></td><td><?= e($r['metode_pembayaran']) ?></td><td><b><?= rupiah($r['jumlah_bayar']) ?></b></td></tr>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><tr><td colspan="8" class="empty">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?>
  </table></div>
</div>

<h3 style="margin:8px 0 12px">Kunjungan Pasien</h3>
<div class="grid">
  <div class="stat"><div class="ico"><?= icon('clipboard', 20) ?></div><div><b><?= (int)$kunj['n'] ?></b><span>Total kunjungan</span></div></div>
  <div class="stat"><div class="ico"><?= icon('users', 20) ?></div><div><b><?= (int)$kunj['pasien'] ?></b><span>Total pasien</span></div></div>
</div>

<div class="card">
  <h3>Demografi Pasien</h3>
  <div class="table-wrap"><table>
    <tr><th>Jenis Kelamin</th><th>Jumlah Pasien</th><th>Total Kunjungan</th></tr>
    <?php foreach ($demografi as $d): ?>
      <tr><td><?= trim($d['jenis_kelamin']) === 'L' ? 'Laki-laki' : 'Perempuan' ?></td><td><?= (int)$d['pasien'] ?></td><td><?= (int)$d['kunjungan'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>

<h3 style="margin:8px 0 12px">Obat</h3>
<div class="card">
  <h3>Stok & Kedaluwarsa Obat</h3>
  <div class="table-wrap"><table>
    <tr><th>Kode</th><th>Obat</th><th>Golongan</th><th>Stok</th><th>Kedaluwarsa</th><th>Status</th><th>Terjual (unit)</th><th>Nilai</th></tr>
    <?php foreach ($obat as $o): [$label, $kelas] = status_obat($o); ?>
      <tr><td><?= e($o['id_obat']) ?></td><td><?= e($o['nama_obat']) ?></td><td><?= e($o['golongan_obat']) ?></td>
        <td><b><?= (int)$o['stok'] ?></b> <?= e($o['satuan']) ?></td><td><?= tanggal($o['tgl_kedaluwarsa']) ?></td>
        <td><span class="badge <?= $kelas ?>"><?= $label ?></span></td><td><?= (int)$o['terjual'] ?></td><td><?= rupiah($o['nilai']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$obat): ?><tr><td colspan="8" class="empty">Belum ada data obat.</td></tr><?php endif; ?>
  </table></div>
  <small class="muted">"Terjual" = obat dari resep berstatus Selesai + penjualan tanpa resep (dalam unit).</small>
</div>
<style>@media print{.sidebar,.topbar,.toolbar,.footer{display:none!important}.main{margin:0}}</style>
<?php require __DIR__ . '/../layout/footer.php'; ?>
