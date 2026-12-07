<?php
// admin/kunjungan/_form.php : isi form kunjungan (dipakai create & edit)
// Dari pemanggil: $mode ('create'|'edit'), $v, $errors, $pasien, $dokter, $jadwal, $layanan, $riwayat,
//                 $lock_layanan, $lock_dokter, $pasien_nama (mode edit), $edit_id (mode edit)
?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" autocomplete="off">
  <div class="card">
    <h3>Pasien & Dokter</h3>
    <div class="form-grid">
      <div>
        <label>Pasien *</label>
        <?php if ($mode === 'create'): ?>
          <input type="text" id="cariPasien" placeholder="Ketik nama atau no. RM..." style="margin-bottom:6px">
          <select name="id_pasien" id="selPasien" required></select>
        <?php else: ?>
          <input value="<?= e($pasien_nama) ?>" disabled>
          <input type="hidden" name="id_pasien" id="selPasien" value="<?= e($v['id_pasien']) ?>">
        <?php endif; ?>
      </div>
      <div>
        <label>Tanggal Kunjungan *</label>
        <input type="date" name="tgl_kunjungan" id="inTgl" required value="<?= e($v['tgl_kunjungan']) ?>">
      </div>
      <div>
        <label>Dokter *</label>
        <select name="id_tenaga_medis" id="selDokter" required <?= $lock_dokter ? 'disabled' : '' ?>></select>
        <?php if ($lock_dokter): ?>
          <input type="hidden" name="id_tenaga_medis" value="<?= e($v['id_tenaga_medis']) ?>">
          <small class="muted">Dokter dikunci karena rekam medis sudah dibuat.</small>
        <?php else: ?>
          <small class="muted" id="infoDokter"></small>
        <?php endif; ?>
      </div>
      <div>
        <label>Jenis Kunjungan *</label>
        <label style="font-weight:400"><input type="radio" name="jenis" value="baru" <?= $v['jenis'] === 'baru' ? 'checked' : '' ?>> Kunjungan baru</label>
        <label style="font-weight:400"><input type="radio" name="jenis" value="kontrol" <?= $v['jenis'] === 'kontrol' ? 'checked' : '' ?>> Kontrol lanjutan</label>
        <div id="blokAsal" style="margin-top:6px">
          <select name="id_kunjungan_asal" id="selAsal"></select>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <h3>Keluhan & Layanan Medis Awal</h3>
    <label>Keluhan Awal *</label>
    <textarea name="keluhan_awal" rows="3" required><?= e($v['keluhan_awal']) ?></textarea>

    <label style="margin-top:14px">Layanan Medis * <?= $lock_layanan ? '(dikunci: pemeriksaan sudah berjalan / tagihan lunas)' : '' ?></label>
    <?php foreach ($layanan as $l): ?>
      <label style="font-weight:400">
        <input type="checkbox" class="cbLayanan" name="layanan[]" value="<?= e($l['id_layanan']) ?>" data-tarif="<?= (float)$l['tarif'] ?>"
          <?= in_array(trim($l['id_layanan']), $v['layanan'], true) ? 'checked' : '' ?> <?= $lock_layanan ? 'disabled' : '' ?>>
        <?= e($l['nama_layanan']) ?> — <?= rupiah($l['tarif']) ?>
      </label>
    <?php endforeach; ?>
    <p style="margin:12px 0 0"><b>Total tagihan awal: <span id="totalTagihan">Rp 0</span></b></p>
  </div>

  <button class="btn"><?= $mode === 'create' ? 'Simpan Kunjungan & Buat Tagihan' : 'Simpan Perubahan' ?></button>
  <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/kunjungan/">Batal</a>
</form>

<script>
const PASIEN  = <?= json_encode($pasien, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const DOKTER  = <?= json_encode($dokter, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const JADWAL  = <?= json_encode($jadwal, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const RIWAYAT = <?= json_encode($riwayat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const PILIH = {pasien: <?= json_encode($v['id_pasien']) ?>, dokter: <?= json_encode($v['id_tenaga_medis']) ?>, asal: <?= json_encode($v['id_kunjungan_asal']) ?>};
const MODE = <?= json_encode($mode) ?>, LOCK_DOKTER = <?= json_encode($lock_dokter) ?>;
const HARI = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

const selPasien = document.getElementById('selPasien'), selDokter = document.getElementById('selDokter'),
      selAsal = document.getElementById('selAsal'), inTgl = document.getElementById('inTgl'),
      info = document.getElementById('infoDokter');

function opsi(sel, list, pilih, kosong) {
  sel.innerHTML = '';
  if (kosong) sel.add(new Option(kosong, ''));
  list.forEach(([val, teks]) => sel.add(new Option(teks, val, false, val === pilih)));
}

function renderPasien() {
  if (MODE !== 'create') return;
  const k = document.getElementById('cariPasien').value.toLowerCase();
  const list = PASIEN.filter(p => (p.nama + ' ' + p.no_rm).toLowerCase().includes(k))
                     .map(p => [p.id, p.nama + ' (RM ' + p.no_rm + ')']);
  opsi(selPasien, list, selPasien.value || PILIH.pasien, '-- Pilih pasien --');
  renderAsal();
}

function renderDokter() {
  if (LOCK_DOKTER) { opsi(selDokter, DOKTER.map(d => [d.id, d.nama + ' — ' + (d.spesialisasi || 'Umum')]), PILIH.dokter); return; }
  const hari = inTgl.value ? HARI[new Date(inTgl.value + 'T00:00:00').getDay()] : '';
  const list = DOKTER.filter(d => (JADWAL[d.id] || []).includes(hari) || (MODE === 'edit' && d.id === PILIH.dokter))
                     .map(d => [d.id, d.nama + ' — ' + (d.spesialisasi || 'Umum') + ((JADWAL[d.id] || []).length ? ' [' + JADWAL[d.id].join(', ') + ']' : '')]);
  opsi(selDokter, list, selDokter.value || PILIH.dokter, '-- Pilih dokter --');
  info.textContent = !hari ? 'Pilih tanggal kunjungan untuk melihat dokter yang praktik.' : (list.length ? 'Dokter yang praktik hari ' + hari + '.' : 'Tidak ada dokter yang praktik hari ' + hari + '.');
}

function renderAsal() {
  const kontrol = document.querySelector('input[name=jenis]:checked')?.value === 'kontrol';
  document.getElementById('blokAsal').style.display = kontrol ? 'block' : 'none';
  selAsal.disabled = !kontrol;
  const list = (RIWAYAT[selPasien.value] || []).filter(r => r.id !== <?= json_encode($edit_id ?? '') ?>)
                .map(r => [r.id, r.id + ' · ' + r.tgl + ' · ' + r.keluhan.slice(0, 30)]);
  opsi(selAsal, list, PILIH.asal, '-- Pilih kunjungan sebelumnya --');
}

function hitungTotal() {
  let t = 0;
  document.querySelectorAll('.cbLayanan:checked').forEach(c => t += parseFloat(c.dataset.tarif));
  document.getElementById('totalTagihan').textContent = 'Rp ' + t.toLocaleString('id-ID');
}

document.getElementById('cariPasien')?.addEventListener('input', renderPasien);
selPasien.addEventListener('change', () => { PILIH.asal = ''; renderAsal(); });
inTgl.addEventListener('change', renderDokter);
document.querySelectorAll('input[name=jenis]').forEach(r => r.addEventListener('change', renderAsal));
document.querySelectorAll('.cbLayanan').forEach(c => c.addEventListener('change', hitungTotal));

renderPasien(); renderDokter(); renderAsal(); hitungTotal();
</script>
