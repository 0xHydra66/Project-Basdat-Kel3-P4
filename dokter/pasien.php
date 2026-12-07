<?php

require_once __DIR__ . '/../config/auth.php';
require_role('dokter');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT pl.nama_pelanggan, pl.no_telepon, pl.alamat, ps.no_rm, ps.tgl_lahir, ps.jenis_kelamin, ps.golongan_darah,
                            DATE_PART('year', AGE(ps.tgl_lahir))::int AS umur
                     FROM pasien ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan WHERE ps.id_pelanggan = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { flash_set('danger', 'Pasien tidak ditemukan.'); redirect('/dokter/antrean.php'); }

$st = db()->prepare("SELECT k.id_kunjungan, k.tgl_kunjungan, k.keluhan_awal, pg.nama_pegawai AS dokter, rm.diagnosa, rm.tindakan_medis,
        (SELECT string_agg(o.nama_obat || ' x' || d.jumlah, ', ')
           FROM resep_obat r JOIN detail_resep_obat d ON d.id_resep = r.id_resep JOIN obat o ON o.id_obat = d.id_obat
          WHERE r.id_kunjungan = k.id_kunjungan) AS obat
    FROM kunjungan k
    JOIN pegawai pg ON pg.id_pegawai = k.id_tenaga_medis
    LEFT JOIN rekam_medis rm ON rm.id_kunjungan = k.id_kunjungan
    WHERE k.id_pasien = ? ORDER BY k.tgl_kunjungan DESC, k.id_kunjungan DESC");
$st->execute([$id]);
$riwayat = $st->fetchAll();

$page_title = 'Profil & Riwayat Pasien';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
  <h3><?= e($p['nama_pelanggan']) ?> <span class="badge badge-ok">RM <?= e($p['no_rm']) ?></span></h3>
  <div class="form-grid">
    <div><small class="muted">Umur / Tgl lahir</small><br><?= (int)$p['umur'] ?> th · <?= tanggal($p['tgl_lahir']) ?></div>
    <div><small class="muted">Jenis kelamin</small><br><?= $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
    <div><small class="muted">Golongan darah</small><br><?= e($p['golongan_darah'] ?: '-') ?></div>
    <div><small class="muted">Telepon</small><br><?= e($p['no_telepon']) ?></div>
    <div style="grid-column:1/-1"><small class="muted">Alamat</small><br><?= e($p['alamat']) ?></div>
  </div>
</div>

<div class="card">
  <h3>Riwayat Kunjungan & Rekam Medis</h3>
  <div class="table-wrap"><table>
    <tr><th>Tanggal</th><th>ID</th><th>Dokter</th><th>Keluhan</th><th>Diagnosa</th><th>Tindakan</th><th>Obat</th></tr>
    <?php foreach ($riwayat as $r): ?>
      <tr>
        <td><?= tanggal($r['tgl_kunjungan']) ?></td><td><?= e($r['id_kunjungan']) ?></td><td><?= e($r['dokter']) ?></td>
        <td style="white-space:normal"><?= e($r['keluhan_awal']) ?></td>
        <td style="white-space:normal"><?= $r['diagnosa'] ? e($r['diagnosa']) : '<span class="badge badge-warn">Belum diperiksa</span>' ?></td>
        <td style="white-space:normal"><?= e($r['tindakan_medis'] ?? '-') ?></td>
        <td style="white-space:normal"><?= e($r['obat'] ?? '-') ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><tr><td colspan="7" class="empty">Belum ada riwayat.</td></tr><?php endif; ?>
  </table></div>
  <a class="btn btn-outline" href="antrean.php">← Kembali ke antrean</a>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
