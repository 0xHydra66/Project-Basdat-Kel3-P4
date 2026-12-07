<?php
// kasir/pembayaran.php : FORM TRANSAKSI PEMBAYARAN
// Pilih pelanggan -> tagihan aktifnya (medis & obat) tampil sebagai checkbox -> pilih metode & jumlah bayar.
// Tabel Pembayaran hanya boleh memuat SATU jenis tagihan per baris (chk_pembayaran_eksklusif),
// jadi tiap tagihan yang dicentang menjadi satu baris Pembayaran, semuanya dalam satu transaksi.
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');
$pdo = db();
$me  = current_user()['id'];
const METODE = ['Tunai', 'Transfer', 'Debit', 'QRIS'];

$pid = trim($_POST['pelanggan'] ?? $_GET['pelanggan'] ?? '');
$errors = [];

// ---------- simpan pembayaran ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pilih  = array_values(array_unique((array)($_POST['tagihan'] ?? [])));
    $metode = $_POST['metode'] ?? '';
    $uang   = $_POST['jumlah_bayar'] ?? '';
    if (!$pilih)                         $errors[] = 'Centang minimal satu tagihan.';
    if (!in_array($metode, METODE, true)) $errors[] = 'Pilih metode pembayaran.';
    if (!is_numeric($uang) || (float)$uang <= 0) $errors[] = 'Jumlah bayar harus lebih dari 0.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $rows = []; $total = 0;
            foreach ($pilih as $p) {
                [$jenis, $no] = array_pad(explode(':', $p, 2), 2, '');
                if ($jenis === 'M') {
                    $st = $pdo->prepare("SELECT tm.no_tagihan_medis AS no, tm.total_biaya, tm.status_pembayaran, tm.id_kunjungan
                        FROM tagihan_medis tm JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan
                        WHERE tm.no_tagihan_medis = ? AND k.id_pasien = ? FOR UPDATE OF tm");
                } elseif ($jenis === 'O') {
                    $st = $pdo->prepare("SELECT no_tagihan_obat AS no, total_biaya, status_pembayaran, NULL AS id_kunjungan
                        FROM tagihan_obat WHERE no_tagihan_obat = ? AND id_pelanggan = ? FOR UPDATE");
                } else { $errors[] = 'Data tagihan tidak valid.'; break; }
                $st->execute([$no, $pid]);
                $t = $st->fetch();
                if (!$t)                                          { $errors[] = "Tagihan $no tidak ditemukan untuk pelanggan ini."; continue; }
                if ($t['status_pembayaran'] !== 'Belum Lunas')    { $errors[] = "Tagihan $no sudah " . $t['status_pembayaran'] . '.'; continue; }
                $t['jenis'] = $jenis;
                $rows[] = $t;
                $total += (float)$t['total_biaya'];
            }
            if (!$errors) {
                if ($metode === 'Tunai' && (float)$uang < $total)             $errors[] = 'Uang tunai kurang dari total tagihan (' . rupiah($total) . ').';
                if ($metode !== 'Tunai' && abs((float)$uang - $total) > 0.5)  $errors[] = 'Untuk ' . $metode . ', jumlah bayar harus pas ' . rupiah($total) . '.';
            }
            if ($errors) {
                $pdo->rollBack();
            } else {
                $insB = $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, no_tagihan_medis, no_tagihan_obat, id_kasir, tgl_bayar, jumlah_bayar, metode_pembayaran)
                                       VALUES (?,?,?,?,CURRENT_DATE,?,?)");
                foreach ($rows as $t) {
                    if ((float)$t['total_biaya'] > 0) {   // CHECK jumlah_bayar > 0
                        $insB->execute([generate_id('pembayaran', 'id_pembayaran', 'BY'),
                            $t['jenis'] === 'M' ? $t['no'] : null, $t['jenis'] === 'O' ? $t['no'] : null, $me, $t['total_biaya'], $metode]);
                    }
                    if ($t['jenis'] === 'M') {
                        $pdo->prepare("UPDATE tagihan_medis SET status_pembayaran = 'Lunas' WHERE no_tagihan_medis = ?")->execute([$t['no']]);
                        $pdo->prepare("UPDATE kunjungan SET status_pembayaran = 'Lunas' WHERE id_kunjungan = ?")->execute([$t['id_kunjungan']]);
                    } else {
                        $pdo->prepare("UPDATE tagihan_obat SET status_pembayaran = 'Lunas' WHERE no_tagihan_obat = ?")->execute([$t['no']]);
                    }
                }
                $pdo->commit();
                $msg = count($rows) . ' tagihan lunas, total ' . rupiah($total) . ' (' . $metode . ').';
                if ($metode === 'Tunai' && (float)$uang > $total) $msg .= ' Kembalian: ' . rupiah((float)$uang - $total) . '.';
                flash_set('success', $msg);
                redirect('/kasir/riwayat.php');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

// ---------- data tampilan ----------
$daftar = $pdo->query("SELECT id, nama, SUM(n) AS n, SUM(total) AS total FROM (
        SELECT pl.id_pelanggan AS id, pl.nama_pelanggan AS nama, COUNT(*) AS n, SUM(tm.total_biaya) AS total
          FROM tagihan_medis tm JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan JOIN pelanggan pl ON pl.id_pelanggan = k.id_pasien
         WHERE tm.status_pembayaran = 'Belum Lunas' GROUP BY pl.id_pelanggan, pl.nama_pelanggan
        UNION ALL
        SELECT pl.id_pelanggan, pl.nama_pelanggan, COUNT(*), SUM(t.total_biaya)
          FROM tagihan_obat t JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
         WHERE t.status_pembayaran = 'Belum Lunas' GROUP BY pl.id_pelanggan, pl.nama_pelanggan
    ) x GROUP BY id, nama ORDER BY nama")->fetchAll();

$medis = $obat = []; $nama = '';
if ($pid !== '') {
    $st = $pdo->prepare("SELECT nama_pelanggan FROM pelanggan WHERE id_pelanggan = ?");
    $st->execute([$pid]);
    $nama = $st->fetchColumn();
    $st = $pdo->prepare("SELECT tm.no_tagihan_medis AS no, tm.tgl_tagihan AS tgl, tm.total_biaya, k.id_kunjungan, k.keluhan_awal
        FROM tagihan_medis tm JOIN kunjungan k ON k.id_kunjungan = tm.id_kunjungan
        WHERE k.id_pasien = ? AND tm.status_pembayaran = 'Belum Lunas' ORDER BY tm.tgl_tagihan");
    $st->execute([$pid]); $medis = $st->fetchAll();
    $st = $pdo->prepare("SELECT no_tagihan_obat AS no, tgl_penebusan AS tgl, total_biaya, id_resep
        FROM tagihan_obat WHERE id_pelanggan = ? AND status_pembayaran = 'Belum Lunas' ORDER BY tgl_penebusan");
    $st->execute([$pid]); $obat = $st->fetchAll();
}
$dipilih = $_SERVER['REQUEST_METHOD'] === 'POST' ? (array)($_POST['tagihan'] ?? []) : null;   // null = centang semua

$page_title = 'Form Pembayaran';
require __DIR__ . '/../layout/header.php';
?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card">
  <h3>1. Pilih Pelanggan</h3>
  <form method="get" class="toolbar" style="justify-content:flex-start">
    <select name="pelanggan" style="width:360px" required>
      <option value="">-- Pelanggan yang punya tagihan belum lunas --</option>
      <?php foreach ($daftar as $d): ?>
        <option value="<?= e($d['id']) ?>" <?= $pid === trim($d['id']) ? 'selected' : '' ?>><?= e($d['nama']) ?> — <?= (int)$d['n'] ?> tagihan (<?= rupiah($d['total']) ?>)</option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline">Tampilkan Tagihan</button>
  </form>
  <?php if (!$daftar): ?><p class="muted">Tidak ada tagihan yang menunggu pembayaran.</p><?php endif; ?>
</div>

<?php if ($pid !== '' && $nama !== false && ($medis || $obat)): ?>
<form method="post" autocomplete="off">
  <input type="hidden" name="pelanggan" value="<?= e($pid) ?>">
  <div class="card">
    <h3>2. Tagihan Aktif — <?= e($nama) ?></h3>
    <?php foreach ([['M', 'Tagihan Medis', $medis], ['O', 'Tagihan Obat', $obat]] as [$j, $judul, $list]): if (!$list) continue; ?>
      <p style="margin:10px 0 4px"><b><?= $judul ?></b></p>
      <?php foreach ($list as $t): $val = $j . ':' . trim($t['no']); ?>
        <label style="font-weight:400;border:1px solid var(--line);border-radius:9px;padding:10px 12px;margin-bottom:6px">
          <input type="checkbox" class="cbTagihan" name="tagihan[]" value="<?= e($val) ?>" data-total="<?= (float)$t['total_biaya'] ?>"
            <?= $dipilih === null || in_array($val, $dipilih, true) ? 'checked' : '' ?>>
          <b><?= e($t['no']) ?></b> · <?= tanggal($t['tgl']) ?> ·
          <?= $j === 'M' ? 'Kunjungan ' . e($t['id_kunjungan']) : ($t['id_resep'] ? 'Resep ' . e($t['id_resep']) : 'Tanpa resep') ?>
          <span style="float:right"><b><?= rupiah($t['total_biaya']) ?></b></span>
        </label>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <p style="margin:12px 0 0;font-size:17px"><b>Total dipilih: <span id="total">Rp 0</span></b></p>
  </div>

  <div class="card">
    <h3>3. Pembayaran</h3>
    <div class="form-grid">
      <div><label>Metode Pembayaran *</label>
        <select name="metode" id="metode" required>
          <option value="">-- Pilih --</option>
          <?php foreach (METODE as $m): ?><option <?= ($_POST['metode'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
        </select></div>
      <div><label>Jumlah Bayar (Rp) *</label><input type="number" name="jumlah_bayar" id="uang" min="1" step="any" required value="<?= e($_POST['jumlah_bayar'] ?? '') ?>">
        <small class="muted" id="kembali"></small></div>
    </div>
  </div>
  <button class="btn">Simpan Pembayaran</button>
  <a class="btn btn-outline" href="pembayaran.php">Batal</a>
</form>

<script>
const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
const uang = document.getElementById('uang'), metode = document.getElementById('metode');
function total() { let t = 0; document.querySelectorAll('.cbTagihan:checked').forEach(c => t += parseFloat(c.dataset.total)); return t; }
function update() {
  const t = total();
  document.getElementById('total').textContent = fmt(t);
  if (metode.value && metode.value !== 'Tunai') uang.value = t;                       // non-tunai: pas
  const k = (parseFloat(uang.value) || 0) - t;
  document.getElementById('kembali').textContent = metode.value === 'Tunai' ? (k >= 0 ? 'Kembalian: ' + fmt(k) : 'Kurang: ' + fmt(-k)) : '';
}
document.querySelectorAll('.cbTagihan').forEach(c => c.addEventListener('change', update));
metode.addEventListener('change', () => { if (metode.value === 'Tunai') uang.value = ''; update(); });
uang.addEventListener('input', update); update();
</script>
<?php elseif ($pid !== ''): ?>
  <div class="alert alert-warning">Pelanggan ini tidak punya tagihan yang belum lunas.</div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
