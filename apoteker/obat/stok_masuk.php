<?php
// apoteker/obat/stok_masuk.php : tambah stok saat ada kiriman obat masuk
require_once __DIR__ . '/../../config/auth.php';
require_role('apoteker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/apoteker/obat/'); }
$id = trim($_POST['id'] ?? '');
$jml = $_POST['jumlah'] ?? '';
if (!preg_match('/^\d+$/', $jml) || (int)$jml < 1 || (int)$jml > 100000) {
    flash_set('danger', 'Jumlah stok masuk harus bilangan bulat antara 1 dan 100.000.');
} else {
    $st = db()->prepare("UPDATE obat SET stok = stok + ? WHERE id_obat = ?");   // atomik di database
    $st->execute([(int)$jml, $id]);
    flash_set($st->rowCount() ? 'success' : 'danger', $st->rowCount() ? "Stok $id bertambah $jml." : 'Obat tidak ditemukan.');
}
redirect('/apoteker/obat/');
