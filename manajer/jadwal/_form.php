<?php // manajer/jadwal/_form.php. Dari pemanggil: $v, $errors, $dokter, $mode ?>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="card" autocomplete="off">
  <h3>Jadwal Praktik Dokter</h3>
  <div class="form-grid">
    <div><label>Dokter *</label>
      <select name="id_pegawai" required <?= $mode === 'edit' ? 'disabled' : '' ?>>
        <option value="">-- Pilih dokter --</option>
        <?php foreach ($dokter as $d): ?><option value="<?= e($d['id']) ?>" <?= trim($v['id_pegawai']) === trim($d['id']) ? 'selected' : '' ?>><?= e($d['nama']) ?> — <?= e($d['spesialisasi'] ?: 'Umum') ?></option><?php endforeach; ?>
      </select>
      <?php if ($mode === 'edit'): ?><input type="hidden" name="id_pegawai" value="<?= e($v['id_pegawai']) ?>"><?php endif; ?></div>
    <div><label>Hari *</label>
      <select name="hari" required><option value="">-- Pilih --</option>
        <?php foreach (HARI as $h): ?><option <?= $v['hari'] === $h ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?></select></div>
    <div><label>Jam Mulai *</label><input type="time" name="jam_mulai" required value="<?= e($v['jam_mulai']) ?>"></div>
    <div><label>Jam Selesai *</label><input type="time" name="jam_selesai" required value="<?= e($v['jam_selesai']) ?>"></div>
  </div><br>
  <button class="btn">Simpan</button> <a class="btn btn-outline" href="<?= BASE_URL ?>/manajer/jadwal/">Batal</a>
</form>
