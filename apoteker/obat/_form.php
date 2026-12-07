<?php // apoteker/obat/_form.php : isi form obat. Dari pemanggil: $v, $errors ?>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<form method="post" autocomplete="off">
  <div class="card">
    <h3>Data Obat</h3>
    <div class="form-grid">
      <div><label>Nama Obat *</label><input name="nama_obat" maxlength="50" required value="<?= e($v['nama_obat']) ?>"></div>
      <div><label>Golongan *</label>
        <select name="golongan_obat" required>
          <option value="">-- Pilih --</option>
          <?php foreach (GOLONGAN as $g): ?><option <?= $v['golongan_obat'] === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
        </select></div>
      <div><label>Satuan *</label><input name="satuan" maxlength="10" list="satuan" required value="<?= e($v['satuan']) ?>">
        <datalist id="satuan"><option>Tablet</option><option>Kapsul</option><option>Botol</option><option>Strip</option><option>Sirup</option><option>Tube</option></datalist></div>
      <div><label>Harga per Satuan (Rp) *</label><input type="number" name="harga_satuan" min="1" step="any" required value="<?= e($v['harga_satuan']) ?>"></div>
      <div><label>Stok *</label><input type="number" name="stok" min="0" step="1" required value="<?= e($v['stok']) ?>"></div>
      <div><label>Tanggal Kedaluwarsa *</label><input type="date" name="tgl_kedaluwarsa" required value="<?= e($v['tgl_kedaluwarsa']) ?>"></div>
    </div>
  </div>
  <button class="btn">Simpan</button>
  <a class="btn btn-outline" href="<?= BASE_URL ?>/apoteker/obat/">Batal</a>
</form>
