<?php
// dokter/pemeriksaan.php : FORM PEMERIKSAAN TERPADU
// Satu form -> rekam medis + layanan tambahan (update tagihan medis) + resep obat (status Menunggu).
// Halaman yang sama dipakai untuk membuat (belum ada rekam medis) dan mengedit (sudah ada).
require_once __DIR__ . '/../config/auth.php';
require_role('dokter');
$pdo = db();
$me  = current_user()['id'];
$id  = trim($_GET['id'] ?? '');

// --- 1. Data kunjungan (harus milik dokter yang login) ---
$st = $pdo->prepare("SELECT k.id_kunjungan, k.id_pasien, k.tgl_kunjungan, k.keluhan_awal, k.status_pembayaran,
        pl.nama_pelanggan, ps.no_rm, ps.jenis_kelamin, ps.golongan_darah, DATE_PART('year', AGE(ps.tgl_lahir))::int AS umur,
        tm.no_tagihan_medis, tm.status_pembayaran AS status_tagihan
    FROM kunjungan k
    JOIN pasien ps ON ps.id_pelanggan = k.id_pasien
    JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
    LEFT JOIN tagihan_medis tm ON tm.id_kunjungan = k.id_kunjungan
    WHERE k.id_kunjungan = ? AND k.id_tenaga_medis = ?");
$st->execute([$id, $me]);
$k = $st->fetch();
if (!$k) { flash_set('danger', 'Kunjungan tidak ditemukan atau bukan pasien Anda.'); redirect('/dokter/antrean.php'); }
if (trim($k['status_pembayaran']) === 'Batal') { flash_set('danger', 'Kunjungan ini dibatalkan.'); redirect('/dokter/antrean.php'); }

// --- 2. Rekam medis & resep yang sudah ada (mode edit) ---
$st = $pdo->prepare("SELECT * FROM rekam_medis WHERE id_kunjungan = ?");
$st->execute([$id]);
$rm = $st->fetch();
$resep = null; $items = [];
if ($rm) {
    $st = $pdo->prepare("SELECT * FROM resep_obat WHERE id_kunjungan = ?");
    $st->execute([$id]);
    $resep = $st->fetch();
    if ($resep) {
        $st = $pdo->prepare("SELECT id_obat, jumlah, aturan_pakai FROM detail_resep_obat WHERE id_resep = ?");
        $st->execute([$resep['id_resep']]);
        $items = $st->fetchAll();
    }
}
$layanan = $pdo->query("SELECT id_layanan, nama_layanan, tarif FROM layanan_medis ORDER BY nama_layanan")->fetchAll();
$st = $pdo->prepare("SELECT id_layanan FROM detail_layanan_kunjungan WHERE id_kunjungan = ?");
$st->execute([$id]);
$layanan_lama = array_map('trim', $st->fetchAll(PDO::FETCH_COLUMN));

$obat = $pdo->query("SELECT id_obat, nama_obat, satuan, harga_satuan, stok FROM obat
                     WHERE stok > 0 AND tgl_kedaluwarsa > CURRENT_DATE ORDER BY nama_obat")->fetchAll();
$obatMap = [];
foreach ($obat as $o) { $obatMap[trim($o['id_obat'])] = $o; }

$lock_layanan = !$k['no_tagihan_medis'] || trim($k['status_tagihan']) !== 'Belum Lunas';
$lock_resep   = $resep && trim($resep['status_proses']) !== 'Menunggu';

// --- 3. Nilai awal form ---
$v = [
    'diagnosa' => $rm['diagnosa'] ?? '', 'tindakan' => $rm['tindakan_medis'] ?? '',
    'layanan'  => $layanan_lama, 'buat_resep' => $resep ? '1' : '',
    'rows'     => array_map(fn($i) => ['obat' => trim($i['id_obat']), 'jumlah' => $i['jumlah'], 'aturan' => $i['aturan_pakai']], $items),
];
$errors = [];

// --- 4. Simpan ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['diagnosa'] = trim($_POST['diagnosa'] ?? '');
    $v['tindakan'] = trim($_POST['tindakan'] ?? '');
    if ($v['diagnosa'] === '') $errors[] = 'Diagnosa wajib diisi.';
    if ($v['tindakan'] === '') $errors[] = 'Tindakan medis wajib diisi.';

    if (!$lock_layanan) {
        $valid = array_map('trim', array_column($layanan, 'id_layanan'));
        $v['layanan'] = array_values(array_intersect(array_map('trim', (array)($_POST['layanan'] ?? [])), $valid));
        if (!$v['layanan']) $errors[] = 'Minimal satu layanan medis harus dipilih.';
    }

    $buat = !$lock_resep && !empty($_POST['buat_resep']);
    $v['buat_resep'] = $lock_resep ? ($resep ? '1' : '') : ($buat ? '1' : '');
    if (!$lock_resep) {
        $v['rows'] = [];
        if ($buat) {
            $dipakai = [];
            foreach ((array)($_POST['obat_id'] ?? []) as $i => $oid) {
                $oid = trim($oid);
                if ($oid === '') continue;
                $row = ['obat' => $oid, 'jumlah' => (int)($_POST['jumlah'][$i] ?? 0), 'aturan' => trim($_POST['aturan'][$i] ?? '')];
                $v['rows'][] = $row;
                if (!isset($obatMap[$oid]))                    $errors[] = "Obat $oid tidak tersedia (stok habis / kedaluwarsa).";
                elseif ($row['jumlah'] < 1)                    $errors[] = $obatMap[$oid]['nama_obat'] . ': jumlah minimal 1.';
                elseif ($row['jumlah'] > $obatMap[$oid]['stok']) $errors[] = $obatMap[$oid]['nama_obat'] . ': jumlah melebihi stok (' . $obatMap[$oid]['stok'] . ').';
                if ($row['aturan'] === '' || mb_strlen($row['aturan']) > 50) $errors[] = "Aturan pakai $oid wajib diisi (maks. 50 karakter).";
                if (in_array($oid, $dipakai, true))            $errors[] = "Obat $oid dipilih dua kali.";
                $dipakai[] = $oid;
            }
            if (!$v['rows']) $errors[] = 'Resep dicentang, tapi belum ada obat yang dipilih.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("SELECT 1 FROM kunjungan WHERE id_kunjungan = ? FOR UPDATE")->execute([$id]);   // kunci baris kunjungan

            // a. Rekam medis
            if ($rm) {
                $pdo->prepare("UPDATE rekam_medis SET diagnosa = ?, tindakan_medis = ? WHERE id_kunjungan = ?")
                    ->execute([$v['diagnosa'], $v['tindakan'], $id]);
            } else {
                $pdo->prepare("INSERT INTO rekam_medis (id_kunjungan, id_tenaga_medis, diagnosa, tindakan_medis) VALUES (?,?,?,?)")
                    ->execute([$id, $me, $v['diagnosa'], $v['tindakan']]);
            }

            // b. Layanan (pasang ulang) + update total tagihan medis
            if (!$lock_layanan) {
                $pdo->prepare("DELETE FROM detail_layanan_kunjungan WHERE id_kunjungan = ?")->execute([$id]);
                $ins = $pdo->prepare("INSERT INTO detail_layanan_kunjungan (id_kunjungan, id_layanan, subtotal_tarif) VALUES (?,?,?)");
                $total = 0;
                foreach ($layanan as $l) {
                    if (in_array(trim($l['id_layanan']), $v['layanan'], true)) {
                        $ins->execute([$id, trim($l['id_layanan']), $l['tarif']]);
                        $total += (float)$l['tarif'];
                    }
                }
                $pdo->prepare("UPDATE tagihan_medis SET total_biaya = ? WHERE id_kunjungan = ?")->execute([$total, $id]);
            }

            // c. Resep obat
            if (!$lock_resep) {
                if ($buat) {
                    if ($resep) {
                        $id_ro = $resep['id_resep'];
                        $pdo->prepare("DELETE FROM detail_resep_obat WHERE id_resep = ?")->execute([$id_ro]);
                    } else {
                        $id_ro = generate_id('resep_obat', 'id_resep', 'RO');
                        // id_apoteker dikosongkan: baru diisi saat apoteker menyelesaikan resep
                        $pdo->prepare("INSERT INTO resep_obat (id_resep, id_kunjungan, id_apoteker, tgl_resep)
                                       VALUES (?,?,NULL,CURRENT_DATE)")->execute([$id_ro, $id]);
                    }
                    $ins = $pdo->prepare("INSERT INTO detail_resep_obat (id_resep, id_obat, jumlah, aturan_pakai, subtotal_harga) VALUES (?,?,?,?,?)");
                    foreach ($v['rows'] as $r) {
                        $ins->execute([$id_ro, $r['obat'], $r['jumlah'], $r['aturan'], $obatMap[$r['obat']]['harga_satuan'] * $r['jumlah']]);
                    }
                } elseif ($resep) {
                    $pdo->prepare("DELETE FROM resep_obat WHERE id_resep = ?")->execute([$resep['id_resep']]);   // resep dibatalkan
                }
            }
            $pdo->commit();
            flash_set('success', 'Pemeriksaan ' . $id . ' berhasil disimpan.' . ($buat ? ' Resep diteruskan ke apoteker.' : ''));
            redirect('/dokter/antrean.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$obatJs = array_map(fn($o) => ['id' => trim($o['id_obat']),
    'label' => $o['nama_obat'] . ' (stok ' . $o['stok'] . ' ' . $o['satuan'] . ', ' . rupiah($o['harga_satuan']) . ')'], $obat);

$page_title = ($rm ? 'Edit Rekam Medis ' : 'Pemeriksaan ') . $id;
require __DIR__ . '/../layout/header.php';
?>
<style>.resep-row{display:grid;grid-template-columns:2fr 90px 2fr 40px;gap:8px;margin-bottom:8px}@media(max-width:700px){.resep-row{grid-template-columns:1fr}}</style>

<div class="card">
  <h3><?= e($k['nama_pelanggan']) ?> <span class="badge badge-ok">RM <?= e($k['no_rm']) ?></span></h3>
  <p class="muted" style="margin:0 0 8px"><?= (int)$k['umur'] ?> th · <?= $k['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> · Gol. darah <?= e($k['golongan_darah'] ?: '-') ?> · Kunjungan <?= tanggal($k['tgl_kunjungan']) ?></p>
  <p style="margin:0"><b>Keluhan awal:</b> <?= e($k['keluhan_awal']) ?></p>
  <p style="margin:8px 0 0"><a href="pasien.php?id=<?= e($k['id_pasien']) ?>" target="_blank">Lihat riwayat rekam medis pasien ↗</a></p>
</div>

<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" autocomplete="off">
  <div class="card">
    <h3>Hasil Pemeriksaan</h3>
    <label>Diagnosa *</label>
    <textarea name="diagnosa" rows="3" required><?= e($v['diagnosa']) ?></textarea>
    <label style="margin-top:12px">Tindakan Medis *</label>
    <textarea name="tindakan" rows="3" required><?= e($v['tindakan']) ?></textarea>
  </div>

  <div class="card">
    <h3>Layanan Medis <?= $lock_layanan ? '<small class="muted">(dikunci: tagihan sudah lunas)</small>' : '' ?></h3>
    <p class="muted" style="margin-top:0">Centang layanan tambahan jika ada tindakan ekstra. Total tagihan medis ikut diperbarui.</p>
    <?php foreach ($layanan as $l): ?>
      <label style="font-weight:400"><input type="checkbox" class="cbLayanan" name="layanan[]" value="<?= e($l['id_layanan']) ?>" data-tarif="<?= (float)$l['tarif'] ?>"
        <?= in_array(trim($l['id_layanan']), $v['layanan'], true) ? 'checked' : '' ?> <?= $lock_layanan ? 'disabled' : '' ?>>
        <?= e($l['nama_layanan']) ?> — <?= rupiah($l['tarif']) ?></label>
    <?php endforeach; ?>
    <p style="margin:10px 0 0"><b>Total tagihan medis: <span id="total">Rp 0</span></b></p>
  </div>

  <div class="card">
    <h3>Resep Obat</h3>
    <?php if ($lock_resep): ?>
      <div class="alert alert-warning">Resep sudah <?= e($resep['status_proses']) ?> oleh apoteker, jadi tidak bisa diubah.</div>
      <?php foreach ($items as $it): ?><div>• <?= e($it['id_obat']) ?> ×<?= (int)$it['jumlah'] ?> — <?= e($it['aturan_pakai']) ?></div><?php endforeach; ?>
    <?php else: ?>
      <label style="font-weight:400"><input type="checkbox" name="buat_resep" id="cbResep" value="1" <?= $v['buat_resep'] ? 'checked' : '' ?>> Buat Resep Obat</label>
      <div id="blokResep" style="margin-top:12px">
        <div id="daftarObat"></div>
        <button type="button" class="btn btn-sm btn-outline" id="tambahObat">+ Tambah obat</button>
        <p class="muted" style="margin-bottom:0">Hanya obat dengan stok tersedia dan belum kedaluwarsa yang tampil. Menghapus semua centang resep akan membatalkan resep (jika belum diproses).</p>
      </div>
    <?php endif; ?>
  </div>

  <button class="btn">Simpan Rekam Medis</button>
  <a class="btn btn-outline" href="antrean.php">Batal</a>
</form>

<script>
const OBAT = <?= json_encode($obatJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const ROWS = <?= json_encode($v['rows'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

// total tagihan
function hitung() {
  let t = 0;
  document.querySelectorAll('.cbLayanan:checked').forEach(c => t += parseFloat(c.dataset.tarif));
  document.getElementById('total').textContent = 'Rp ' + t.toLocaleString('id-ID');
}
document.querySelectorAll('.cbLayanan').forEach(c => c.addEventListener('change', hitung)); hitung();

// baris obat dinamis
const daftar = document.getElementById('daftarObat'), cb = document.getElementById('cbResep');
function baris(r = {obat: '', jumlah: 1, aturan: ''}) {
  const div = document.createElement('div'); div.className = 'resep-row';
  const sel = document.createElement('select'); sel.name = 'obat_id[]';
  sel.add(new Option('-- Pilih obat --', ''));
  OBAT.forEach(o => sel.add(new Option(o.label, o.id, false, o.id === r.obat)));
  const jml = document.createElement('input'); Object.assign(jml, {type: 'number', name: 'jumlah[]', min: 1, value: r.jumlah, placeholder: 'Jml'});
  const atr = document.createElement('input'); Object.assign(atr, {name: 'aturan[]', maxLength: 50, value: r.aturan, placeholder: 'Aturan pakai, mis. 3x1 sesudah makan'});
  const del = document.createElement('button'); Object.assign(del, {type: 'button', className: 'btn btn-danger btn-sm', textContent: '✕'});
  del.onclick = () => div.remove();
  div.append(sel, jml, atr, del); daftar.append(div);
}
if (cb) {
  const tampil = () => { document.getElementById('blokResep').style.display = cb.checked ? 'block' : 'none'; if (cb.checked && !daftar.children.length) baris(); };
  ROWS.forEach(baris);
  cb.addEventListener('change', tampil);
  document.getElementById('tambahObat').onclick = () => baris();
  tampil();
}
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
