<?php
// manajer/layanan/index.php : daftar tarif layanan medis
require_once __DIR__ . '/../../config/auth.php';
require_role('manajer');
$rows = db()->query("SELECT l.id_layanan, l.nama_layanan, l.tarif, COUNT(d.id_kunjungan) AS dipakai
    FROM layanan_medis l LEFT JOIN detail_layanan_kunjungan d ON d.id_layanan = l.id_layanan
    GROUP BY l.id_layanan, l.nama_layanan, l.tarif ORDER BY l.id_layanan")->fetchAll();
$page_title = 'Layanan Medis';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar"><span class="muted">Tarif dipakai saat pendaftaran kunjungan dan pemeriksaan.</span><a class="btn" href="create.php">+ Tambah Layanan</a></div>
  <div class="table-wrap"><table>
    <tr><th>ID</th><th>Nama Layanan</th><th>Tarif</th><th>Dipakai di Kunjungan</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['id_layanan']) ?></td><td><?= e($r['nama_layanan']) ?></td><td><?= rupiah($r['tarif']) ?></td><td><?= (int)$r['dipakai'] ?>×</td>
        <td><a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($r['id_layanan']) ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus layanan <?= e($r['nama_layanan']) ?>?">
            <input type="hidden" name="id" value="<?= e($r['id_layanan']) ?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada layanan.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
