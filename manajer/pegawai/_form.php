<?php // manajer/pegawai/_form.php : form dinamis. Dari pemanggil: $v, $errors, $mode ('create'|'edit') ?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<form method="post" autocomplete="off">
  <div class="card">
    <h3>Data Umum Pegawai</h3>
    <div class="form-grid">
      <div><label>Nama Pegawai *</label><input name="nama_pegawai" maxlength="40" required value="<?= e($v['nama_pegawai']) ?>"></div>
      <div><label>No. Telepon *</label><input name="no_telepon" maxlength="16" required value="<?= e($v['no_telepon']) ?>"></div>
      <div><label>Status Kepegawaian *</label>
        <select name="status_kepegawaian" required>
          <option value="">-- Pilih --</option>
          <?php foreach (STATUS_PEGAWAI as $s): ?><option <?= $v['status_kepegawaian'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select></div>
      <div><label>Jabatan / Peran *</label>
        <?php if ($mode === 'edit'): ?>
          <input value="<?= e(ROLE_PEGAWAI[$v['role']]) ?>" disabled>
          <input type="hidden" name="role" id="role" value="<?= e($v['role']) ?>">
          <small class="muted">Peran tidak bisa diubah karena terkait riwayat transaksi.</small>
        <?php else: ?>
          <select name="role" id="role" required>
            <option value="">-- Pilih peran --</option>
            <?php foreach (ROLE_PEGAWAI as $k => $l): ?><option value="<?= $k ?>" <?= $v['role'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="card sub" data-role="admin"><h3>Data Staf Administrasi</h3>
    <label>Posisi Kerja *</label><input name="posisi_kerja" maxlength="30" value="<?= e($v['posisi_kerja']) ?>" placeholder="mis. Petugas Pendaftaran"></div>

  <div class="card sub" data-role="dokter"><h3>Data Tenaga Medis</h3>
    <div class="form-grid">
      <div><label>No. STR *</label><input name="no_str" maxlength="16" value="<?= e($v['no_str']) ?>"></div>
      <div><label>No. SIP *</label><input name="no_sip" maxlength="16" value="<?= e($v['no_sip']) ?>"></div>
      <div><label>Spesialisasi</label><input name="spesialisasi" maxlength="80" value="<?= e($v['spesialisasi']) ?>" placeholder="mis. Dokter Umum"></div>
    </div></div>

  <div class="card sub" data-role="apoteker"><h3>Data Apoteker</h3>
    <div class="form-grid">
      <div><label>No. STR *</label><input name="apt_no_str" maxlength="16" value="<?= e($v['apt_no_str']) ?>"></div>
      <div><label>No. SIPA *</label><input name="no_sipa" maxlength="16" value="<?= e($v['no_sipa']) ?>"></div>
    </div></div>

  <div class="card sub" data-role="kasir"><h3>Data Kasir</h3>
    <label>No. Mesin Kasir *</label><input type="number" name="no_mesin_kasir" min="1" value="<?= e($v['no_mesin_kasir']) ?>"></div>

  <button class="btn">Simpan</button>
  <a class="btn btn-outline" href="<?= BASE_URL ?>/manajer/pegawai/">Batal</a>
</form>

<script>
// Tampilkan hanya bagian form sesuai peran; sembunyikan yang lain (input disembunyikan dinonaktifkan)
const role = document.getElementById('role');
function tampil() {
  document.querySelectorAll('.sub').forEach(b => {
    const aktif = b.dataset.role === role.value;
    b.style.display = aktif ? 'block' : 'none';
    b.querySelectorAll('input').forEach(i => i.disabled = !aktif);
  });
}
role.addEventListener('change', tampil); tampil();
</script>
