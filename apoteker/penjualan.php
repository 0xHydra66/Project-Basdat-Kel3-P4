<?php
// apoteker/penjualan.php : penjualan obat langsung TANPA resep -> potong stok + Tagihan_Obat (id_resep = NULL) + Detail_Penjualan_Obat
// Hanya obat Bebas & Bebas Terbatas (obat Keras wajib resep dokter).
require_once __DIR__ . '/../config/auth.php';
require_role('apoteker');
$pdo = db();

$pelanggan = $pdo->query("SELECT id_pelanggan AS id, nama_pelanggan AS nama, no_telepon FROM pelanggan ORDER BY nama_pelanggan")->fetchAll();
$obat = $pdo->query("SELECT id_obat, nama_obat, satuan, harga_satuan, stok FROM obat
    WHERE golongan_obat IN ('Bebas','Bebas Terbatas') AND stok > 0 AND tgl_kedaluwarsa > CURRENT_DATE ORDER BY nama_obat")->fetchAll();

$v = ['id_pelanggan' => '', 'rows' => []];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['id_pelanggan'] = trim($_POST['id_pelanggan'] ?? '');
    if (!in_array($v['id_pelanggan'], array_map('trim', array_column($pelanggan, 'id')), true)) $errors[] = 'Pilih pelanggan yang valid.';

    $dipakai = [];
    foreach ((array)($_POST['obat_id'] ?? []) as $i => $oid) {
        $oid = trim($oid);
        if ($oid === '') continue;
        $jml = $_POST['jumlah'][$i] ?? '';
        $v['rows'][] = ['obat' => $oid, 'jumlah' => $jml];
        if (!preg_match('/^\d+$/', (string)$jml) || (int)$jml < 1) $errors[] = "Jumlah untuk $oid harus bilangan bulat minimal 1.";
        if (in_array($oid, $dipakai, true)) $errors[] = "Obat $oid dipilih dua kali.";
        $dipakai[] = $oid;
    }
    if (!$v['rows']) $errors[] = 'Pilih minimal satu obat.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $ids = array_column($v['rows'], 'obat');
            sort($ids);                                              // urut tetap supaya tidak deadlock
            $st = $pdo->prepare("SELECT id_obat, nama_obat, golongan_obat, harga_satuan, stok, tgl_kedaluwarsa FROM obat WHERE id_obat = ? FOR UPDATE");
            $data = [];
            foreach ($ids as $oid) { $st->execute([$oid]); $data[$oid] = $st->fetch(); }

            $total = 0; $ringkas = [];
            foreach ($v['rows'] as $r) {
                $o = $data[$r['obat']] ?? null;
                $j = (int)$r['jumlah'];
                if (!$o)                                                       { $errors[] = "Obat {$r['obat']} tidak ditemukan."; continue; }
                if (trim($o['golongan_obat']) === 'Keras')                     $errors[] = $o['nama_obat'] . ' obat Keras: wajib dengan resep dokter.';
                if (strtotime($o['tgl_kedaluwarsa']) <= strtotime('today'))    $errors[] = $o['nama_obat'] . ' sudah kedaluwarsa.';
                if ($o['stok'] < $j)                                           $errors[] = $o['nama_obat'] . ': stok tinggal ' . $o['stok'] . '.';
                $total += $o['harga_satuan'] * $j;
                $ringkas[] = $o['nama_obat'] . ' x' . $j;
            }
            if ($errors) { $pdo->rollBack(); }
            else {
                $upd = $pdo->prepare("UPDATE obat SET stok = stok - ? WHERE id_obat = ?");
                foreach ($v['rows'] as $r) $upd->execute([(int)$r['jumlah'], $r['obat']]);
                $no = generate_id('tagihan_obat', 'no_tagihan_obat', 'TO');
                $pdo->prepare("INSERT INTO tagihan_obat (no_tagihan_obat, id_resep, id_pelanggan, tgl_penebusan, total_biaya) VALUES (?,NULL,?,CURRENT_DATE,?)")
                    ->execute([$no, $v['id_pelanggan'], $total]);
                // rincian obat disimpan agar ikut terhitung sebagai unit terjual di laporan manajer
                $det = $pdo->prepare("INSERT INTO detail_penjualan_obat (no_tagihan_obat, id_obat, jumlah, subtotal_harga) VALUES (?,?,?,?)");
                foreach ($v['rows'] as $r) $det->execute([$no, $r['obat'], (int)$r['jumlah'], $data[$r['obat']]['harga_satuan'] * (int)$r['jumlah']]);
                $pdo->commit();
                flash_set('success', "Penjualan tersimpan. Tagihan $no: " . implode(', ', $ringkas) . ' = ' . rupiah($total) . ' (siap dibayar di kasir).');
                redirect('/apoteker/penjualan.php');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$terakhir = $pdo->query("SELECT t.no_tagihan_obat, t.tgl_penebusan, pl.nama_pelanggan, t.total_biaya, t.status_pembayaran
    FROM tagihan_obat t JOIN pelanggan pl ON pl.id_pelanggan = t.id_pelanggan
    WHERE t.id_resep IS NULL ORDER BY t.no_tagihan_obat DESC LIMIT 10")->fetchAll();

$obatJs = array_map(fn($o) => ['id' => trim($o['id_obat']), 'harga' => (float)$o['harga_satuan'], 'stok' => (int)$o['stok'],
    'label' => $o['nama_obat'] . ' (stok ' . $o['stok'] . ' ' . $o['satuan'] . ', ' . rupiah($o['harga_satuan']) . ')'], $obat);
$pelJs = array_map(fn($p) => ['id' => trim($p['id']), 'label' => $p['nama'] . ' · ' . $p['no_telepon']], $pelanggan);

$page_title = 'Penjualan Obat Langsung';
require __DIR__ . '/../layout/header.php';
?>
<style>.resep-row{display:grid;grid-template-columns:3fr 100px 40px;gap:8px;margin-bottom:8px}</style>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" autocomplete="off">
  <div class="card">
    <h3>Penjualan Tanpa Resep</h3>
    <label>Pelanggan *</label>
    <input type="text" id="cariPel" placeholder="Ketik nama / telepon untuk menyaring..." style="margin-bottom:6px">
    <select name="id_pelanggan" id="selPel" required></select>
    <p class="muted" style="margin:6px 0 0">Pelanggan belum terdaftar? Minta Staf Administrasi mendaftarkannya dulu (tidak perlu jadi pasien).</p>

    <label style="margin-top:16px">Obat * <small class="muted">(hanya Bebas & Bebas Terbatas, stok tersedia)</small></label>
    <div id="daftarObat"></div>
    <button type="button" class="btn btn-sm btn-outline" id="tambahObat">+ Tambah obat</button>
    <p style="margin:14px 0 0"><b>Total: <span id="total">Rp 0</span></b></p>
  </div>
  <button class="btn">Simpan & Terbitkan Tagihan</button>
</form>

<div class="card" style="margin-top:20px">
  <h3>10 Penjualan Tanpa Resep Terakhir</h3>
  <div class="table-wrap"><table>
    <tr><th>No. Tagihan</th><th>Tanggal</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($terakhir as $t): ?>
      <tr><td><?= e($t['no_tagihan_obat']) ?></td><td><?= tanggal($t['tgl_penebusan']) ?></td><td><?= e($t['nama_pelanggan']) ?></td>
          <td><?= rupiah($t['total_biaya']) ?></td>
          <td><span class="badge <?= trim($t['status_pembayaran']) === 'Lunas' ? 'badge-ok' : 'badge-warn' ?>"><?= e($t['status_pembayaran']) ?></span></td></tr>
    <?php endforeach; ?>
    <?php if (!$terakhir): ?><tr><td colspan="5" class="empty">Belum ada penjualan.</td></tr><?php endif; ?>
  </table></div>
</div>

<script>
const OBAT = <?= json_encode($obatJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const PEL  = <?= json_encode($pelJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const ROWS = <?= json_encode($v['rows'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let pilihPel = <?= json_encode($v['id_pelanggan']) ?>;
const selPel = document.getElementById('selPel'), daftar = document.getElementById('daftarObat');

function renderPel() {
  const k = document.getElementById('cariPel').value.toLowerCase();
  const cur = selPel.value || pilihPel;
  selPel.innerHTML = ''; selPel.add(new Option('-- Pilih pelanggan --', ''));
  PEL.filter(p => p.label.toLowerCase().includes(k)).forEach(p => selPel.add(new Option(p.label, p.id, false, p.id === cur)));
}
document.getElementById('cariPel').addEventListener('input', renderPel); renderPel();

function hitung() {
  let t = 0;
  daftar.querySelectorAll('.resep-row').forEach(row => {
    const o = OBAT.find(x => x.id === row.querySelector('select').value);
    const j = parseInt(row.querySelector('input').value) || 0;
    if (o) t += o.harga * j;
  });
  document.getElementById('total').textContent = 'Rp ' + t.toLocaleString('id-ID');
}
function baris(r = {obat: '', jumlah: 1}) {
  const div = document.createElement('div'); div.className = 'resep-row';
  const sel = document.createElement('select'); sel.name = 'obat_id[]'; sel.add(new Option('-- Pilih obat --', ''));
  OBAT.forEach(o => sel.add(new Option(o.label, o.id, false, o.id === r.obat)));
  const jml = document.createElement('input'); Object.assign(jml, {type: 'number', name: 'jumlah[]', min: 1, value: r.jumlah});
  const del = document.createElement('button'); Object.assign(del, {type: 'button', className: 'btn btn-danger btn-sm', textContent: '✕'});
  del.onclick = () => { div.remove(); hitung(); };
  sel.onchange = jml.oninput = hitung;
  div.append(sel, jml, del); daftar.append(div); hitung();
}
document.getElementById('tambahObat').onclick = () => baris();
(ROWS.length ? ROWS : [undefined]).forEach(r => baris(r));
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
