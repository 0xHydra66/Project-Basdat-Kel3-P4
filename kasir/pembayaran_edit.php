<?php
// kasir/pembayaran_edit.php : ubah metode pembayaran (salah pilih metode). Nominal tidak diubah.
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT id_pembayaran, no_tagihan_medis, no_tagihan_obat, jumlah_bayar, tgl_bayar, metode_pembayaran FROM pembayaran WHERE id_pembayaran = ?");
$st->execute([$id]);
$b = $st->fetch();
if (!$b) { flash_set('danger', 'Pembayaran tidak ditemukan.'); redirect('/kasir/riwayat.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $m = $_POST['metode'] ?? '';
    if (!in_array($m, ['Tunai', 'Transfer', 'Debit', 'QRIS'], true)) { $errors[] = 'Pilih metode yang valid.'; }
    else {
        db()->prepare("UPDATE pembayaran SET metode_pembayaran = ? WHERE id_pembayaran = ?")->execute([$m, $id]);
        flash_set('success', 'Metode pembayaran diperbarui.');
        redirect('/kasir/riwayat.php');
    }
}
$page_title = 'Ubah Metode ' . $id;
require __DIR__ . '/../layout/header.php';
?>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="card">
  <p>Pembayaran <b><?= e($b['id_pembayaran']) ?></b> · <?= tanggal($b['tgl_bayar']) ?> · tagihan <?= e($b['no_tagihan_medis'] ?: $b['no_tagihan_obat']) ?> · <b><?= rupiah($b['jumlah_bayar']) ?></b></p>
  <label>Metode Pembayaran</label>
  <select name="metode" style="max-width:260px">
    <?php foreach (['Tunai', 'Transfer', 'Debit', 'QRIS'] as $m): ?><option <?= trim($b['metode_pembayaran']) === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
  </select><br><br>
  <button class="btn">Simpan</button> <a class="btn btn-outline" href="riwayat.php">Batal</a>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
