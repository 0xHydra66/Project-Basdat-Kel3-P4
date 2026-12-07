<?php
// apoteker/resep/proses.php : proses resep. "Selesaikan" = status Selesai + potong stok + terbitkan Tagihan_Obat (satu transaksi)
require_once __DIR__ . '/../../config/auth.php';
require_role('apoteker');
$pdo = db();
$me  = current_user()['id'];
$id  = trim($_GET['id'] ?? '');

function muat_resep(PDO $pdo, string $id): array
{
    $st = $pdo->prepare("SELECT ro.*, pl.nama_pelanggan, pg.nama_pegawai AS dokter, rm.diagnosa
        FROM resep_obat ro JOIN kunjungan k ON k.id_kunjungan = ro.id_kunjungan
        JOIN pelanggan pl ON pl.id_pelanggan = k.id_pasien
        JOIN rekam_medis rm ON rm.id_kunjungan = ro.id_kunjungan
        JOIN pegawai pg ON pg.id_pegawai = rm.id_tenaga_medis WHERE ro.id_resep = ?");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return [null, []];
    $st = $pdo->prepare("SELECT d.id_obat, d.jumlah, d.aturan_pakai, d.subtotal_harga, o.nama_obat, o.golongan_obat, o.satuan, o.stok, o.tgl_kedaluwarsa
        FROM detail_resep_obat d JOIN obat o ON o.id_obat = d.id_obat WHERE d.id_resep = ? ORDER BY o.nama_obat");
    $st->execute([$id]);
    return [$r, $st->fetchAll()];
}

[$r, $items] = muat_resep($pdo, $id);
if (!$r) { flash_set('danger', 'Resep tidak ditemukan.'); redirect('/apoteker/resep/'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT ro.status_proses, k.id_pasien AS id_pelanggan
            FROM resep_obat ro JOIN kunjungan k ON k.id_kunjungan = ro.id_kunjungan WHERE ro.id_resep = ? FOR UPDATE OF ro");
        $st->execute([$id]);
        $cur = $st->fetch();
        if (trim($cur['status_proses']) === 'Selesai') {
            $errors[] = 'Resep ini sudah selesai dan hanya bisa ditebus satu kali.';
        } elseif ($aksi === 'mulai') {
            $pdo->prepare("UPDATE resep_obat SET status_proses = 'Diproses', id_apoteker = ? WHERE id_resep = ?")->execute([$me, $id]);
            flash_set('success', 'Resep ditandai sedang diproses.');
        } elseif ($aksi === 'selesai') {
            // kunci baris obat, lalu cek stok & kedaluwarsa
            $st = $pdo->prepare("SELECT d.id_obat, d.jumlah, d.subtotal_harga, o.nama_obat, o.golongan_obat, o.stok, o.tgl_kedaluwarsa
                FROM detail_resep_obat d JOIN obat o ON o.id_obat = d.id_obat WHERE d.id_resep = ? ORDER BY d.id_obat FOR UPDATE OF o");
            $st->execute([$id]);
            $detail = $st->fetchAll();
            $total = 0; $perlu_verif = false;
            foreach ($detail as $d) {
                if (strtotime($d['tgl_kedaluwarsa']) <= strtotime('today')) $errors[] = $d['nama_obat'] . ' sudah kedaluwarsa.';
                if ($d['stok'] < $d['jumlah']) $errors[] = $d['nama_obat'] . ': stok ' . $d['stok'] . ', dibutuhkan ' . $d['jumlah'] . '.';
                if (in_array(trim($d['golongan_obat']), ['Keras', 'Bebas Terbatas'], true)) $perlu_verif = true;
                $total += (float)$d['subtotal_harga'];
            }
            if ($perlu_verif && empty($_POST['verifikasi'])) $errors[] = 'Resep memuat obat Keras/Bebas Terbatas: centang verifikasi apoteker dulu.';
            if (!$detail) $errors[] = 'Resep tidak punya item obat.';

            if (!$errors) {
                $upd = $pdo->prepare("UPDATE obat SET stok = stok - ? WHERE id_obat = ?");
                foreach ($detail as $d) $upd->execute([$d['jumlah'], $d['id_obat']]);
                $pdo->prepare("UPDATE resep_obat SET status_proses = 'Selesai', status_penebusan = 'Sudah Ditebus', id_apoteker = ? WHERE id_resep = ?")
                    ->execute([$me, $id]);
                $no = generate_id('tagihan_obat', 'no_tagihan_obat', 'TO');
                $pdo->prepare("INSERT INTO tagihan_obat (no_tagihan_obat, id_resep, id_pelanggan, tgl_penebusan, total_biaya) VALUES (?,?,?,CURRENT_DATE,?)")
                    ->execute([$no, $id, $cur['id_pelanggan'], $total]);
                flash_set('success', "Resep $id selesai. Stok dipotong dan tagihan obat $no (" . rupiah($total) . ") siap dibayar di kasir.");
            }
        }
        if ($errors) { $pdo->rollBack(); } else { $pdo->commit(); redirect('/apoteker/resep/'); }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = 'Gagal memproses: ' . $ex->getMessage();
    }
    [$r, $items] = muat_resep($pdo, $id);   // muat ulang setelah rollback
}

$selesai = trim($r['status_proses']) === 'Selesai';
$perlu_verif = false;
foreach ($items as $it) if (in_array(trim($it['golongan_obat']), ['Keras', 'Bebas Terbatas'], true)) $perlu_verif = true;

$page_title = 'Proses Resep ' . $id;
require __DIR__ . '/../../layout/header.php';
?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card">
  <h3>Resep <?= e($id) ?> · <span class="badge <?= $selesai ? 'badge-ok' : 'badge-warn' ?>"><?= e(trim($r['status_proses'])) ?></span></h3>
  <div class="form-grid">
    <div><small class="muted">Pasien</small><br><?= e($r['nama_pelanggan']) ?></div>
    <div><small class="muted">Dokter</small><br><?= e($r['dokter']) ?></div>
    <div><small class="muted">Tanggal resep</small><br><?= tanggal($r['tgl_resep']) ?></div>
    <div><small class="muted">Diagnosa</small><br><?= e($r['diagnosa']) ?></div>
  </div>
</div>

<div class="card">
  <h3>Item Obat</h3>
  <div class="table-wrap"><table>
    <tr><th>Obat</th><th>Golongan</th><th>Jumlah</th><th>Aturan Pakai</th><th>Subtotal</th><th>Stok Saat Ini</th><th>Kedaluwarsa</th><th>Cek</th></tr>
    <?php $total = 0; foreach ($items as $it):
        $total += $it['subtotal_harga'];
        $exp = strtotime($it['tgl_kedaluwarsa']) <= strtotime('today');
        $kurang = $it['stok'] < $it['jumlah']; ?>
      <tr>
        <td><?= e($it['nama_obat']) ?></td><td><?= e($it['golongan_obat']) ?></td><td><?= (int)$it['jumlah'] ?> <?= e($it['satuan']) ?></td>
        <td><?= e($it['aturan_pakai']) ?></td><td><?= rupiah($it['subtotal_harga']) ?></td><td><?= (int)$it['stok'] ?></td><td><?= tanggal($it['tgl_kedaluwarsa']) ?></td>
        <td><?= $selesai ? '-' : ($exp ? '<span class="badge badge-bad">Kedaluwarsa</span>' : ($kurang ? '<span class="badge badge-bad">Stok kurang</span>' : '<span class="badge badge-ok">OK</span>')) ?></td>
      </tr>
    <?php endforeach; ?>
    <tr><td colspan="4" style="text-align:right"><b>Total</b></td><td colspan="4"><b><?= rupiah($total) ?></b></td></tr>
  </table></div>
</div>

<?php if (!$selesai): ?>
<form method="post" class="card">
  <?php if ($perlu_verif): ?>
    <label style="font-weight:400"><input type="checkbox" name="verifikasi" value="1"> Saya (apoteker) sudah memverifikasi resep yang memuat obat Keras / Bebas Terbatas ini.</label><br>
  <?php endif; ?>
  <?php if (trim($r['status_proses']) === 'Menunggu'): ?>
    <button class="btn btn-outline" name="aksi" value="mulai">Tandai Sedang Diproses</button>
  <?php endif; ?>
  <button class="btn" name="aksi" value="selesai" data-confirm="Selesaikan resep? Stok akan dipotong dan tagihan obat diterbitkan.">Selesaikan & Terbitkan Tagihan</button>
  <a class="btn btn-outline" href="index.php">Kembali</a>
</form>
<?php else: ?>
  <a class="btn btn-outline" href="index.php">← Kembali ke antrean</a>
<?php endif; ?>
<?php require __DIR__ . '/../../layout/footer.php'; ?>
