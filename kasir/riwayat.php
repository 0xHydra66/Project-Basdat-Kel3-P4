<?php
// kasir/riwayat.php : riwayat pembayaran (READ) + ubah metode + batalkan pembayaran
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');

$q = trim($_GET['q'] ?? ''); $metode = $_GET['metode'] ?? ''; $dari = trim($_GET['dari'] ?? ''); $sampai = trim($_GET['sampai'] ?? '');
$where = []; $par = [];
if ($q !== '')      { $where[] = "(COALESCE(plm.nama_pelanggan, plo.nama_pelanggan) ILIKE ? OR b.id_pembayaran ILIKE ?)"; array_push($par, "%$q%", "%$q%"); }
if (in_array($metode, ['Tunai', 'Transfer', 'Debit', 'QRIS'], true)) { $where[] = "b.metode_pembayaran = ?"; $par[] = $metode; }
if ($dari !== '')   { $where[] = "b.tgl_bayar >= ?"; $par[] = $dari; }
if ($sampai !== '') { $where[] = "b.tgl_bayar <= ?"; $par[] = $sampai; }

$st = db()->prepare("SELECT b.id_pembayaran, b.tgl_bayar, b.jumlah_bayar, b.metode_pembayaran, b.no_tagihan_medis, b.no_tagihan_obat,
        COALESCE(plm.nama_pelanggan, plo.nama_pelanggan) AS pelanggan, kasir.nama_pegawai AS kasir
    FROM pembayaran b
    LEFT JOIN tagihan_medis tm ON tm.no_tagihan_medis = b.no_tagihan_medis
    LEFT JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan
    LEFT JOIN pelanggan plm ON plm.id_pelanggan = k.id_pasien
    LEFT JOIN tagihan_obat t ON t.no_tagihan_obat = b.no_tagihan_obat
    LEFT JOIN pelanggan plo ON plo.id_pelanggan = t.id_pelanggan
    JOIN pegawai kasir ON kasir.id_pegawai = b.id_kasir"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY b.tgl_bayar DESC, b.id_pembayaran DESC LIMIT 300");
$st->execute($par);
$rows = $st->fetchAll();
$total = array_sum(array_column($rows, 'jumlah_bayar'));

$page_title = 'Riwayat Pembayaran';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
  <form method="get" class="toolbar" style="justify-content:flex-start;align-items:center">
    <input name="q" placeholder="Cari pelanggan / ID pembayaran" value="<?= e($q) ?>" style="width:230px">
    <select name="metode" style="width:140px"><option value="">Semua metode</option>
      <?php foreach (['Tunai', 'Transfer', 'Debit', 'QRIS'] as $m): ?><option <?= $metode === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select>
    <input type="date" name="dari" value="<?= e($dari) ?>" style="width:150px" title="Dari tanggal">
    <input type="date" name="sampai" value="<?= e($sampai) ?>" style="width:150px" title="Sampai tanggal">
    <button class="btn btn-outline">Filter</button>
    <a class="btn" href="pembayaran.php">+ Pembayaran Baru</a>
  </form>

  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th>No. Tagihan</th><th>Metode</th><th>Jumlah</th><th>Kasir</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id_pembayaran']) ?></td><td><?= tanggal($r['tgl_bayar']) ?></td><td><?= e($r['pelanggan']) ?></td>
        <td><?= $r['no_tagihan_medis'] ? '<span class="badge badge-ok">Medis</span>' : '<span class="badge badge-warn">Obat</span>' ?></td>
        <td><?= e($r['no_tagihan_medis'] ?: $r['no_tagihan_obat']) ?></td><td><?= e($r['metode_pembayaran']) ?></td>
        <td><?= rupiah($r['jumlah_bayar']) ?></td><td><?= e($r['kasir']) ?></td>
        <td>
          <a class="btn btn-sm btn-outline" href="pembayaran_edit.php?id=<?= e($r['id_pembayaran']) ?>">Ubah Metode</a>
          <form method="post" action="pembayaran_hapus.php" style="display:inline" data-confirm="Batalkan pembayaran <?= e($r['id_pembayaran']) ?>? Tagihan akan kembali Belum Lunas.">
            <input type="hidden" name="id" value="<?= e($r['id_pembayaran']) ?>">
            <button class="btn btn-sm btn-danger">Batalkan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">Belum ada pembayaran.</td></tr><?php endif; ?>
    <?php if ($rows): ?><tr><td colspan="6" style="text-align:right"><b>Total (<?= count($rows) ?> transaksi)</b></td><td colspan="3"><b><?= rupiah($total) ?></b></td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
