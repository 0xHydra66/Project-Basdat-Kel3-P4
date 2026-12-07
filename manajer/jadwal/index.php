<?php
// manajer/jadwal/index.php : daftar jadwal praktik seluruh dokter
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');
$rows = db()->query("SELECT j.id_pegawai, TRIM(j.hari) AS hari, j.jam_mulai, j.jam_selesai, pg.nama_pegawai, tm.spesialisasi
    FROM jadwal_praktik j JOIN tenaga_medis tm ON tm.id_pegawai = j.id_pegawai JOIN pegawai pg ON pg.id_pegawai = j.id_pegawai
    ORDER BY pg.nama_pegawai,
      CASE TRIM(j.hari) WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END, j.jam_mulai")->fetchAll();
$page_title = 'Jadwal Praktik';
require __DIR__ . '/../../layout/header.php';
?>
<div class="card">
  <div class="toolbar"><span class="muted">Dokter hanya muncul di pendaftaran kunjungan pada hari praktiknya.</span><a class="btn" href="create.php">+ Tambah Jadwal</a></div>
  <div class="table-wrap"><table>
    <tr><th>Dokter</th><th>Spesialisasi</th><th>Hari</th><th>Jam</th><th>Aksi</th></tr>
    <?php foreach ($rows as $r): $m = substr($r['jam_mulai'], 0, 5); ?>
      <tr><td><?= e($r['nama_pegawai']) ?></td><td><?= e($r['spesialisasi'] ?: 'Umum') ?></td><td><?= e($r['hari']) ?></td>
        <td><?= $m ?> – <?= substr($r['jam_selesai'], 0, 5) ?></td>
        <td><a class="btn btn-sm btn-outline" href="edit.php?id=<?= e($r['id_pegawai']) ?>&hari=<?= urlencode($r['hari']) ?>&mulai=<?= $m ?>">Edit</a>
          <form method="post" action="delete.php" style="display:inline" data-confirm="Hapus jadwal <?= e($r['nama_pegawai']) ?> hari <?= e($r['hari']) ?>?">
            <input type="hidden" name="id" value="<?= e($r['id_pegawai']) ?>"><input type="hidden" name="hari" value="<?= e($r['hari']) ?>"><input type="hidden" name="mulai" value="<?= $m ?>">
            <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada jadwal.</td></tr><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
