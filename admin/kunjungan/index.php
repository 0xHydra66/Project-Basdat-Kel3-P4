<?php
// admin/kunjungan/index.php : data kunjungan (READ) + filter
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');

$q = trim($_GET['q'] ?? '');
$tgl = trim($_GET['tgl'] ?? '');
$status = $_GET['status'] ?? '';
$where = []; $par = [];
if ($q !== '')      { $where[] = "(pl.nama_pelanggan ILIKE ? OR ps.no_rm ILIKE ? OR k.id_kunjungan ILIKE ?)"; array_push($par, "%$q%", "%$q%", "%$q%"); }
if ($tgl !== '')    { $where[] = "k.tgl_kunjungan = ?"; $par[] = $tgl; }
if (in_array($status, ['Belum Lunas', 'Lunas'], true)) { $where[] = "k.status_pembayaran = ?"; $par[] = $status; }

$sql = "SELECT k.id_kunjungan, k.tgl_kunjungan, k.keluhan_awal, k.status_pembayaran, k.id_kunjungan_asal,
               pl.nama_pelanggan, ps.no_rm, pg.nama_pegawai AS dokter, tm.total_biaya,
               (SELECT COUNT(*) FROM rekam_medis r WHERE r.id_kunjungan = k.id_kunjungan) AS sudah_periksa
        FROM kunjungan k
        JOIN pasien ps ON ps.id_pelanggan = k.id_pasien
        JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
        JOIN pegawai pg ON pg.id_pegawai = k.id_tenaga_medis
        LEFT JOIN tagihan_medis tm ON tm.id_kunjungan = k.id_kunjungan"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY k.tgl_kunjungan DESC, k.id_kunjungan DESC LIMIT 200";
$st = db()->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll();

$page_title = 'Data Kunjungan';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
      <input name="q" placeholder="Cari pasien / no. RM / ID" value="<?= e($q) ?>" style="width:220px">
      <input type="date" name="tgl" value="<?= e($tgl) ?>" style="width:160px">
      <select name="status" style="width:150px">
        <option value="">Semua status</option>
        <?php foreach (['Belum Lunas', 'Lunas'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-outline">Filter</button>
    </form>
    <a class="btn" href="create.php">+ Daftar Kunjungan Baru</a>
  </div>

  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Jenis</th><th>Keluhan</th><th>Tagihan</th><th>Pemeriksaan</th><th>Pembayaran</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id_kunjungan']) ?></td>
        <td><?= tanggal($r['tgl_kunjungan']) ?></td>
        <td><?= e($r['nama_pelanggan']) ?><br><small class="muted">RM <?= e($r['no_rm']) ?></small></td>
        <td><?= e($r['dokter']) ?></td>
        <td><?= $r['id_kunjungan_asal'] ? 'Kontrol' : 'Baru' ?></td>
        <td style="white-space:normal;max-width:220px"><?= e($r['keluhan_awal']) ?></td>
        <td><?= rupiah($r['total_biaya']) ?></td>
        <td><?= $r['sudah_periksa'] ? '<span class="badge badge-ok">Selesai</span>' : '<span class="badge badge-warn">Menunggu</span>' ?></td>
        <td><span class="badge <?= $r['status_pembayaran'] === 'Lunas' ? 'badge-ok' : ($r['status_pembayaran'] === 'Batal' ? 'badge-bad' : 'badge-warn') ?>"><?= e($r['status_pembayaran']) ?></span></td>
        <td>
          <a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($r['id_kunjungan']) ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus kunjungan <?= e($r['id_kunjungan']) ?> beserta tagihannya?">
            <input type="hidden" name="id" value="<?= e($r['id_kunjungan']) ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10" class="empty">Tidak ada data.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
