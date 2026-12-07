<?php // manajer/layanan/_form.php. Dari pemanggil: $v, $errors ?>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="card" autocomplete="off">
  <h3>Layanan Medis</h3>
  <div class="form-grid">
    <div><label>Nama Layanan *</label><input name="nama_layanan" maxlength="25" required value="<?= e($v['nama_layanan']) ?>"></div>
    <div><label>Tarif (Rp) *</label><input type="number" name="tarif" min="0" step="any" required value="<?= e($v['tarif']) ?>"></div>
  </div><br>
  <button class="btn">Simpan</button> <a class="btn btn-outline" href="<?= BASE_URL ?>/manajer/layanan/">Batal</a>
</form>
