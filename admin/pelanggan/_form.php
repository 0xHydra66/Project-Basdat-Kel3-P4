<?php
// admin/pelanggan/_form.php : isi form (dipakai create & edit)
// Variabel dari halaman pemanggil: $v (nilai), $errors, $is_pasien (sudah jadi pasien?), $no_rm
?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" autocomplete="off">
  <div class="card">
    <h3>Data Pelanggan</h3>
    <div class="form-grid">
      <div><label>Nama Lengkap *</label><input name="nama_pelanggan" maxlength="40" required value="<?= e($v['nama_pelanggan']) ?>"></div>
      <div><label>No. Telepon *</label><input name="no_telepon" maxlength="16" required value="<?= e($v['no_telepon']) ?>"></div>
      <div style="grid-column:1/-1"><label>Alamat *</label><input name="alamat" maxlength="100" required value="<?= e($v['alamat']) ?>"></div>
    </div>
  </div>

  <div class="card">
    <h3>Data Pasien</h3>
    <?php if ($is_pasien): ?>
      <p class="muted">Sudah terdaftar sebagai pasien · No. RM <b><?= e($no_rm) ?></b></p>
      <input type="hidden" name="daftar_pasien" value="1">
    <?php else: ?>
      <label style="font-weight:400"><input type="checkbox" name="daftar_pasien" id="cbPasien" value="1" <?= $v['daftar_pasien'] ? 'checked' : '' ?>>
        Daftarkan sebagai pasien</label>
      <p class="muted" style="margin:6px 0 0">Kosongkan jika hanya membeli obat tanpa berobat. Bisa diaktifkan lagi nanti lewat Edit.</p>
    <?php endif; ?>

    <div id="blokPasien" class="form-grid" style="margin-top:14px">
      <div><label>Tanggal Lahir *</label><input type="date" name="tgl_lahir" max="<?= date('Y-m-d') ?>" value="<?= e($v['tgl_lahir']) ?>"></div>
      <div><label>Jenis Kelamin *</label>
        <select name="jenis_kelamin">
          <option value="">-- Pilih --</option>
          <option value="L" <?= $v['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= $v['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
        </select></div>
      <div><label>Golongan Darah</label>
        <select name="golongan_darah">
          <option value="">-- Tidak diketahui --</option>
          <?php foreach (GOL_DARAH as $g): ?>
            <option <?= $v['golongan_darah'] === $g ? 'selected' : '' ?>><?= $g ?></option>
          <?php endforeach; ?>
        </select></div>
    </div>
  </div>

  <button class="btn">Simpan</button>
  <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/pelanggan/">Batal</a>
</form>

<script>
const cb = document.getElementById('cbPasien'), blok = document.getElementById('blokPasien');
function tampil() { blok.style.display = (!cb || cb.checked) ? 'grid' : 'none'; }
cb?.addEventListener('change', tampil); tampil();
</script>
