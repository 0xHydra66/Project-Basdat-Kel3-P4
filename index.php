<?php

require_once __DIR__ . '/config/auth.php';

if ($u = current_user()) {
    redirect(home_of($u['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'manajer') {
        login_manajer();
        redirect(home_of('manajer'));
    }
    $id = trim($_POST['id_pegawai'] ?? '');
    if ($id === '') {
        $error = 'Pilih nama pegawai dulu.';
    } elseif (login_pegawai($id)) {
        redirect(home_of(current_user()['role']));
    } else {
        $error = 'Pegawai tidak ditemukan atau belum punya peran.';
    }
}

$sql = "SELECT p.id_pegawai, p.nama_pegawai,
          CASE WHEN sa.id_pegawai IS NOT NULL THEN 'Staf Administrasi'
               WHEN tm.id_pegawai IS NOT NULL THEN 'Dokter'
               WHEN ap.id_pegawai IS NOT NULL THEN 'Apoteker'
               WHEN ks.id_pegawai IS NOT NULL THEN 'Kasir' END AS peran
        FROM pegawai p
        LEFT JOIN staf_administrasi sa ON sa.id_pegawai = p.id_pegawai
        LEFT JOIN tenaga_medis tm ON tm.id_pegawai = p.id_pegawai
        LEFT JOIN apoteker ap ON ap.id_pegawai = p.id_pegawai
        LEFT JOIN kasir ks ON ks.id_pegawai = p.id_pegawai
        ORDER BY peran, p.nama_pegawai";
$pegawai = db()->query($sql)->fetchAll();
$grup = [];
foreach ($pegawai as $p) {
    if ($p['peran']) {
        $grup[$p['peran']][] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | Klinik & Apotek Alifa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="logo"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></div>
    <h1>Klinik & Apotek Alifa</h1>
    <p class="muted">Sistem Pengelolaan Data Terintegrasi. Pilih akun untuk masuk.</p>

    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <input type="hidden" name="aksi" value="manajer">
      <button class="btn btn-primary btn-block">Masuk sebagai Manajer</button>
    </form>

    <div class="divider"><span>atau pilih pegawai</span></div>

    <form method="post">
      <select name="id_pegawai" required>
        <option value="">-- Pilih nama pegawai --</option>
        <?php foreach ($grup as $peran => $list): ?>
          <optgroup label="<?= e($peran) ?>">
            <?php foreach ($list as $p): ?>
              <option value="<?= e(trim($p['id_pegawai'])) ?>"><?= e($p['nama_pegawai']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline btn-block">Masuk</button>
    </form>
  </div>
</body>
</html>
