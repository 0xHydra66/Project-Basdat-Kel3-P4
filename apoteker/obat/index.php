<?php
// apoteker/obat/index.php : daftar obat, stok, kedaluwarsa (READ) + tambah stok masuk cepat
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('apoteker');

$q = trim($_GET['q'] ?? '');
$f = $_GET['filter'] ?? '';
$where = []; $par = [];
if ($q !== '') { $where[] = "(nama_obat ILIKE ? OR id_obat ILIKE ?)"; array_push($par, "%$q%", "%$q%"); }
if ($f === 'menipis')     { $where[] = "stok <= " . BATAS_STOK; }
if ($f === 'kedaluwarsa') { $where[] = "tgl_kedaluwarsa <= CURRENT_DATE + 90"; }

$st = db()->prepare("SELECT * FROM obat" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY stok ASC, nama_obat");
$st->execute($par);
$rows = $st->fetchAll();

$page_title = 'Stok Obat';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar">
    <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
      <input name="q" placeholder="Cari nama / kode obat" value="<?= e($q) ?>" style="width:220px">
      <select name="filter" style="width:200px">
        <option value="">Semua obat</option>
        <option value="menipis" <?= $f === 'menipis' ? 'selected' : '' ?>>Stok menipis (≤ <?= BATAS_STOK ?>)</option>
        <option value="kedaluwarsa" <?= $f === 'kedaluwarsa' ? 'selected' : '' ?>>Kedaluwarsa ≤ 90 hari</option>
      </select>
      <button class="btn btn-outline">Filter</button>
    </form>
    <a class="btn" href="create.php">+ Tambah Obat Baru</a>
  </div>

  <div class="table-wrap"><table>
    <tr><th>Kode</th><th>Nama</th><th>Golongan</th><th>Satuan</th><th>Harga</th><th>Stok</th><th>Kedaluwarsa</th><th>Status</th><th>Stok Masuk</th><th>Aksi</th></tr>
    <?php foreach ($rows as $o): [$label, $kelas] = status_obat($o); ?>
      <tr>
        <td><?= e($o['id_obat']) ?></td><td><?= e($o['nama_obat']) ?></td><td><?= e($o['golongan_obat']) ?></td><td><?= e($o['satuan']) ?></td>
        <td><?= rupiah($o['harga_satuan']) ?></td><td><b><?= (int)$o['stok'] ?></b></td><td><?= tanggal($o['tgl_kedaluwarsa']) ?></td>
        <td><span class="badge <?= $kelas ?>"><?= $label ?></span></td>
        <td>
          <form method="post" action="stok_masuk.php" style="display:flex;gap:4px">
            <input type="hidden" name="id" value="<?= e($o['id_obat']) ?>">
            <input type="number" name="jumlah" min="1" placeholder="+ jml" required style="width:80px;padding:5px 8px">
            <button class="btn btn-sm btn-outline">Tambah</button>
          </form>
        </td>
        <td>
          <a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($o['id_obat']) ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus obat <?= e($o['nama_obat']) ?>?">
            <input type="hidden" name="id" value="<?= e($o['id_obat']) ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10" class="empty">Tidak ada data obat.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
