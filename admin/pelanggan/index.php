<?php
// admin/pelanggan/index.php : daftar pelanggan & pasien (READ) + cari
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');

$q      = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? '';
$where  = [];
$par    = [];
if ($q !== '') {
    $where[] = "(pl.nama_pelanggan ILIKE ? OR ps.no_rm ILIKE ? OR pl.no_telepon ILIKE ? OR pl.id_pelanggan ILIKE ?)";
    array_push($par, "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($filter === 'pasien')  { $where[] = 'ps.id_pelanggan IS NOT NULL'; }
if ($filter === 'bukan')   { $where[] = 'ps.id_pelanggan IS NULL'; }

$sql = "SELECT pl.id_pelanggan, pl.nama_pelanggan, pl.no_telepon, pl.alamat, ps.no_rm, ps.jenis_kelamin, ps.tgl_lahir
        FROM pelanggan pl LEFT JOIN pasien ps ON ps.id_pelanggan = pl.id_pelanggan"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY pl.id_pelanggan DESC LIMIT 200";
$st = db()->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll();

$page_title = 'Pelanggan & Pasien';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
      <input name="q" placeholder="Cari nama / no. RM / telepon" value="<?= e($q) ?>" style="width:260px">
      <select name="status" style="width:150px">
        <option value="">Semua</option>
        <option value="pasien" <?= $filter === 'pasien' ? 'selected' : '' ?>>Pasien</option>
        <option value="bukan"  <?= $filter === 'bukan' ? 'selected' : '' ?>>Bukan pasien</option>
      </select>
      <button class="btn btn-outline">Cari</button>
    </form>
    <a class="btn" href="create.php">+ Tambah Pelanggan</a>
  </div>

  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Nama</th><th>Telepon</th><th>Alamat</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['id_pelanggan']) ?></td>
        <td><?= e($r['nama_pelanggan']) ?></td>
        <td><?= e($r['no_telepon']) ?></td>
        <td><?= e($r['alamat']) ?></td>
        <td><?= $r['no_rm'] ? '<span class="badge badge-ok">Pasien · ' . e($r['no_rm']) . '</span>'
                            : '<span class="badge badge-warn">Pelanggan</span>' ?></td>
        <td>
          <?php if ($r['no_rm']): ?><a class="btn btn-sm btn-outline" href="../kunjungan/create.php?pasien=<?= e($r['id_pelanggan']) ?>">Kunjungan</a><?php endif; ?>
          <a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($r['id_pelanggan']) ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus <?= e($r['nama_pelanggan']) ?>? Data ini tidak bisa dikembalikan.">
            <input type="hidden" name="id" value="<?= e($r['id_pelanggan']) ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Tidak ada data.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
