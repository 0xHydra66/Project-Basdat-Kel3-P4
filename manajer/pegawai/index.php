<?php
// manajer/pegawai/index.php : daftar seluruh pegawai (semua subclass) + cari
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');

$q = trim($_GET['q'] ?? ''); $fr = $_GET['role'] ?? '';
$where = []; $par = [];
if ($q !== '') { $where[] = "(nama_pegawai ILIKE ? OR id_pegawai ILIKE ?)"; array_push($par, "%$q%", "%$q%"); }
if (isset(ROLE_PEGAWAI[$fr])) { $where[] = "role = ?"; $par[] = $fr; }

$st = db()->prepare("SELECT * FROM (
    SELECT p.id_pegawai, p.nama_pegawai, p.no_telepon, p.status_kepegawaian,
      CASE WHEN sa.id_pegawai IS NOT NULL THEN 'admin' WHEN tm.id_pegawai IS NOT NULL THEN 'dokter'
           WHEN ap.id_pegawai IS NOT NULL THEN 'apoteker' WHEN ks.id_pegawai IS NOT NULL THEN 'kasir' END AS role,
      COALESCE(sa.posisi_kerja, tm.spesialisasi, '') AS detail1,
      COALESCE('STR ' || tm.no_str, 'STR ' || ap.no_str, 'Mesin #' || ks.no_mesin_kasir, '') AS detail2
    FROM pegawai p
    LEFT JOIN staf_administrasi sa ON sa.id_pegawai = p.id_pegawai
    LEFT JOIN tenaga_medis tm ON tm.id_pegawai = p.id_pegawai
    LEFT JOIN apoteker ap ON ap.id_pegawai = p.id_pegawai
    LEFT JOIN kasir ks ON ks.id_pegawai = p.id_pegawai) x"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY id_pegawai");
$st->execute($par);
$rows = $st->fetchAll();

$page_title = 'Data Pegawai';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
      <input name="q" placeholder="Cari nama / ID pegawai" value="<?= e($q) ?>" style="width:230px">
      <select name="role" style="width:190px"><option value="">Semua peran</option>
        <?php foreach (ROLE_PEGAWAI as $k => $l): ?><option value="<?= $k ?>" <?= $fr === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <button class="btn btn-outline">Cari</button>
    </form>
    <a class="btn" href="create.php">+ Tambah Pegawai</a>
  </div>
  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Nama</th><th>Peran</th><th>Detail</th><th>Telepon</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id_pegawai']) ?></td><td><?= e($r['nama_pegawai']) ?></td>
        <td><span class="badge badge-ok"><?= e(ROLE_PEGAWAI[$r['role']] ?? '-') ?></span></td>
        <td><?= e(trim($r['detail1'] . ' ' . ($r['detail2'] ? '· ' . $r['detail2'] : ''))) ?></td>
        <td><?= e($r['no_telepon']) ?></td><td><?= e($r['status_kepegawaian']) ?></td>
        <td>
          <a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($r['id_pegawai']) ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus pegawai <?= e($r['nama_pegawai']) ?>?">
            <input type="hidden" name="id" value="<?= e($r['id_pegawai']) ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
