<?php
// Catatan: mengubah tarif TIDAK mengubah tagihan lama (subtotal_tarif sudah tersimpan per kunjungan).
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');
$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT nama_layanan, tarif FROM layanan_medis WHERE id_layanan = ?");
$st->execute([$id]);
$l = $st->fetch();
if (!$l) { flash_set('danger', 'Layanan tidak ditemukan.'); redirect('/manajer/layanan/'); }
$v = ['nama_layanan' => $l['nama_layanan'], 'tarif' => $l['tarif']]; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_layanan($v);
    if (!$errors) {
        db()->prepare("UPDATE layanan_medis SET nama_layanan = ?, tarif = ? WHERE id_layanan = ?")->execute([$v['nama_layanan'], $v['tarif'], $id]);
        flash_set('success', 'Layanan diperbarui (tagihan lama tidak berubah).');
        redirect('/manajer/layanan/');
    }
}
$page_title = 'Edit Layanan ' . $id;
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
