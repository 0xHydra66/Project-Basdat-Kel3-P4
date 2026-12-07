<?php
// apoteker/resep/index.php : antrean resep dari dokter
require_once __DIR__ . '/../../config/auth.php';
require_role('apoteker');

$f = $_GET['status'] ?? 'aktif';
$where = $f === 'selesai' ? "ro.status_proses = 'Selesai'" : ($f === 'semua' ? 'TRUE' : "ro.status_proses IN ('Menunggu','Diproses')");

$rows = db()->query("SELECT ro.id_resep, ro.tgl_resep, ro.status_proses, ro.status_penebusan,
        pl.nama_pelanggan, pg.nama_pegawai AS dokter,
        (SELECT string_agg(o.nama_obat || ' x' || d.jumlah, ', ') FROM detail_resep_obat d JOIN obat o ON o.id_obat = d.id_obat WHERE d.id_resep = ro.id_resep) AS obat,
        (SELECT COALESCE(SUM(subtotal_harga),0) FROM detail_resep_obat d WHERE d.id_resep = ro.id_resep) AS total
    FROM resep_obat ro
    JOIN kunjungan k ON k.id_kunjungan = ro.id_kunjungan
    JOIN pelanggan pl ON pl.id_pelanggan = k.id_pasien
    JOIN rekam_medis rm ON rm.id_kunjungan = ro.id_kunjungan
    JOIN pegawai pg ON pg.id_pegawai = rm.id_tenaga_medis
    WHERE $where ORDER BY ro.tgl_resep, ro.id_resep")->fetchAll();

$page_title = 'Antrean Resep';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <form method="get" class="toolbar" style="justify-content:flex-start">
    <select name="status" style="width:220px">
      <option value="aktif" <?= $f === 'aktif' ? 'selected' : '' ?>>Menunggu & Diproses</option>
      <option value="selesai" <?= $f === 'selesai' ? 'selected' : '' ?>>Selesai</option>
      <option value="semua" <?= $f === 'semua' ? 'selected' : '' ?>>Semua</option>
    </select>
    <button class="btn btn-outline">Tampilkan</button>
  </form>
  <div class="table-wrap"><table>
    <tr><th>No. Resep</th><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Obat</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): $s = trim($r['status_proses']); ?>
      <tr>
        <td><?= e($r['id_resep']) ?></td><td><?= tanggal($r['tgl_resep']) ?></td><td><?= e($r['nama_pelanggan']) ?></td><td><?= e($r['dokter']) ?></td>
        <td style="white-space:normal;max-width:260px"><?= e($r['obat']) ?></td><td><?= rupiah($r['total']) ?></td>
        <td><span class="badge <?= $s === 'Selesai' ? 'badge-ok' : ($s === 'Diproses' ? 'badge-warn' : 'badge-bad') ?>"><?= e($s) ?></span></td>
        <td><a class="btn btn-sm <?= $s === 'Selesai' ? 'btn-outline' : '' ?>" href="proses.php?id=<?= e($r['id_resep']) ?>"><?= $s === 'Selesai' ? 'Lihat' : 'Proses' ?></a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada resep.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
