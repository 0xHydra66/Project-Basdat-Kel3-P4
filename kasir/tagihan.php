<?php
// kasir/tagihan.php : daftar tagihan BELUM LUNAS, tagihan medis dan tagihan obat dipisah
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');

$q = trim($_GET['q'] ?? '');
$like = "%$q%";

$st = db()->prepare("SELECT tm.no_tagihan_medis AS no, tm.tgl_tagihan AS tgl, tm.total_biaya, k.id_kunjungan, k.id_pasien AS id_pelanggan,
        pl.nama_pelanggan, ps.no_rm
    FROM tagihan_medis tm
    JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan
    JOIN pasien ps ON ps.id_pelanggan = k.id_pasien
    JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
    WHERE tm.status_pembayaran = 'Belum Lunas' AND (pl.nama_pelanggan ILIKE ? OR ps.no_rm ILIKE ? OR tm.no_tagihan_medis ILIKE ?)
    ORDER BY tm.tgl_tagihan, tm.no_tagihan_medis");
$st->execute([$like, $like, $like]);
$medis = $st->fetchAll();

$st = db()->prepare("SELECT t.no_tagihan_obat AS no, t.tgl_penebusan AS tgl, t.total_biaya, t.id_resep, t.id_pelanggan, pl.nama_pelanggan
    FROM tagihan_obat t JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
    WHERE t.status_pembayaran = 'Belum Lunas' AND (pl.nama_pelanggan ILIKE ? OR t.no_tagihan_obat ILIKE ?)
    ORDER BY t.tgl_penebusan, t.no_tagihan_obat");
$st->execute([$like, $like]);
$obat = $st->fetchAll();

$sum = fn($rows) => array_sum(array_column($rows, 'total_biaya'));

$page_title = 'Daftar Tagihan';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
  <form method="get" class="toolbar" style="justify-content:flex-start">
    <input name="q" placeholder="Cari nama pelanggan / no. RM / no. tagihan" value="<?= e($q) ?>" style="width:320px">
    <button class="btn btn-outline">Cari</button>
  </form>

  <h3>Tagihan Medis Belum Lunas <span class="badge badge-warn"><?= count($medis) ?> · <?= rupiah($sum($medis)) ?></span></h3>
  <div class="table-wrap"><table>
    <tr><th>No. Tagihan</th><th>Tanggal</th><th>Pasien</th><th>Kunjungan</th><th>Total</th><th></th></tr>
    <?php foreach ($medis as $r): ?>
      <tr><td><?= e($r['no']) ?></td><td><?= tanggal($r['tgl']) ?></td>
          <td><?= e($r['nama_pelanggan']) ?><br><small class="muted">RM <?= e($r['no_rm']) ?></small></td>
          <td><?= e($r['id_kunjungan']) ?></td><td><?= rupiah($r['total_biaya']) ?></td>
          <td><a class="btn btn-sm" href="pembayaran.php?pelanggan=<?= e($r['id_pelanggan']) ?>">Bayar</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$medis): ?><tr><td colspan="6" class="empty">Tidak ada tagihan medis yang belum lunas.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="card">
  <h3>Tagihan Obat Belum Lunas <span class="badge badge-warn"><?= count($obat) ?> · <?= rupiah($sum($obat)) ?></span></h3>
  <div class="table-wrap"><table>
    <tr><th>No. Tagihan</th><th>Tanggal</th><th>Pelanggan</th><th>Sumber</th><th>Total</th><th></th></tr>
    <?php foreach ($obat as $r): ?>
      <tr><td><?= e($r['no']) ?></td><td><?= tanggal($r['tgl']) ?></td><td><?= e($r['nama_pelanggan']) ?></td>
          <td><?= $r['id_resep'] ? 'Resep ' . e($r['id_resep']) : 'Tanpa resep' ?></td><td><?= rupiah($r['total_biaya']) ?></td>
          <td><a class="btn btn-sm" href="pembayaran.php?pelanggan=<?= e($r['id_pelanggan']) ?>">Bayar</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$obat): ?><tr><td colspan="6" class="empty">Tidak ada tagihan obat yang belum lunas.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
