<?php
// dokter/antrean.php : antrean kunjungan milik dokter yang login + pencarian riwayat pasien
require_once __DIR__ . '/../config/auth.php';
require_role('dokter');
$me = current_user()['id'];

$tampil = $_GET['tampil'] ?? 'tanggal';
$tgl    = trim($_GET['tgl'] ?? '') ?: date('Y-m-d');
$where  = ["k.id_tenaga_medis = ?", "k.status_pembayaran <> 'Batal'"];
$par    = [$me];
if ($tampil === 'tanggal') { $where[] = "k.tgl_kunjungan = ?"; $par[] = $tgl; }
if ($tampil === 'belum')   { $where[] = "rm.id_kunjungan IS NULL"; }

$st = db()->prepare("SELECT k.id_kunjungan, k.tgl_kunjungan, k.keluhan_awal, k.id_kunjungan_asal, k.status_pembayaran,
        k.id_pasien, pl.nama_pelanggan, ps.no_rm, DATE_PART('year', AGE(ps.tgl_lahir))::int AS umur,
        rm.id_kunjungan AS id_rm, ro.status_proses
    FROM kunjungan k
    JOIN pasien ps ON ps.id_pelanggan = k.id_pasien
    JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
    LEFT JOIN rekam_medis rm ON rm.id_kunjungan = k.id_kunjungan
    LEFT JOIN resep_obat ro ON ro.id_kunjungan = rm.id_kunjungan
    WHERE " . implode(' AND ', $where) . " ORDER BY k.tgl_kunjungan, k.id_kunjungan");
$st->execute($par);
$rows = $st->fetchAll();

// Cari pasien untuk melihat riwayat
$q = trim($_GET['q'] ?? '');
$hasil = [];
if ($q !== '') {
    $s2 = db()->prepare("SELECT pl.id_pelanggan, pl.nama_pelanggan, ps.no_rm, ps.jenis_kelamin, ps.tgl_lahir
        FROM pasien ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
        WHERE pl.nama_pelanggan ILIKE ? OR ps.no_rm ILIKE ? ORDER BY pl.nama_pelanggan LIMIT 30");
    $s2->execute(["%$q%", "%$q%"]);
    $hasil = $s2->fetchAll();
}

$page_title = 'Antrean & Riwayat Pasien';
require __DIR__ . '/../layout/header.php';
?>
<div class="card">
  <h3>Antrean Pasien Saya</h3>
  <form method="get" class="toolbar" style="justify-content:flex-start">
    <select name="tampil" style="width:220px">
      <option value="tanggal" <?= $tampil === 'tanggal' ? 'selected' : '' ?>>Pada tanggal...</option>
      <option value="belum"   <?= $tampil === 'belum' ? 'selected' : '' ?>>Semua yang belum diperiksa</option>
      <option value="semua"   <?= $tampil === 'semua' ? 'selected' : '' ?>>Semua kunjungan</option>
    </select>
    <input type="date" name="tgl" value="<?= e($tgl) ?>" style="width:170px">
    <button class="btn btn-outline">Tampilkan</button>
  </form>

  <div class="table-wrap"><table>
    <tr><th>No</th><th>ID</th><th>Tanggal</th><th>Pasien</th><th>Keluhan</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($rows as $i => $r): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r['id_kunjungan']) ?></td>
        <td><?= tanggal($r['tgl_kunjungan']) ?></td>
        <td><?= e($r['nama_pelanggan']) ?><br><small class="muted">RM <?= e($r['no_rm']) ?> · <?= (int)$r['umur'] ?> th</small></td>
        <td style="white-space:normal;max-width:240px"><?= e($r['keluhan_awal']) ?></td>
        <td><?= $r['id_kunjungan_asal'] ? 'Kontrol' : 'Baru' ?></td>
        <td><?= $r['id_rm']
              ? '<span class="badge badge-ok">Sudah diperiksa</span>' . ($r['status_proses'] ? '<br><small class="muted">Resep: ' . e($r['status_proses']) . '</small>' : '')
              : '<span class="badge badge-warn">Menunggu</span>' ?></td>
        <td>
          <a class="btn btn-sm" href="pemeriksaan.php?id=<?= e($r['id_kunjungan']) ?>"><?= $r['id_rm'] ? 'Edit Rekam Medis' : 'Periksa' ?></a>
          <a class="btn btn-sm btn-outline" href="pasien.php?id=<?= e($r['id_pasien']) ?>">Riwayat</a>
          <?php if ($r['id_rm']): ?>
          <form method="post" action="hapus_rekam.php" style="display:inline" data-confirm="Hapus rekam medis kunjungan <?= e($r['id_kunjungan']) ?>? Resep yang belum diproses ikut terhapus.">
            <input type="hidden" name="id" value="<?= e($r['id_kunjungan']) ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty"><strong>Tidak ada pasien dalam antrean</strong>Pasien yang didaftarkan admin untuk dokter ini akan muncul di sini.</td></tr><?php endif; ?>
  </table></div>
</div>

<div class="card">
  <h3>Cari Riwayat Pasien</h3>
  <form method="get" class="toolbar" style="justify-content:flex-start">
    <input name="q" placeholder="Nama atau no. rekam medis" value="<?= e($q) ?>" style="width:280px">
    <button class="btn btn-outline">Cari</button>
  </form>
  <?php if ($q !== ''): ?>
  <div class="table-wrap"><table>
    <tr><th>Nama</th><th>No. RM</th><th>JK</th><th>Tgl Lahir</th><th></th></tr>
    <?php foreach ($hasil as $p): ?>
      <tr><td><?= e($p['nama_pelanggan']) ?></td><td><?= e($p['no_rm']) ?></td><td><?= e($p['jenis_kelamin']) ?></td>
          <td><?= tanggal($p['tgl_lahir']) ?></td>
          <td><a class="btn btn-sm btn-outline" href="pasien.php?id=<?= e($p['id_pelanggan']) ?>">Lihat Riwayat</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$hasil): ?><tr><td colspan="5" class="empty">Pasien tidak ditemukan.</td></tr><?php endif; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
