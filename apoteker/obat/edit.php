<?php
// apoteker/obat/edit.php : ubah data obat (harga, stok, kedaluwarsa, dst.)
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('apoteker');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT * FROM obat WHERE id_obat = ?");
$st->execute([$id]);
$o = $st->fetch();
if (!$o) { flash_set('danger', 'Obat tidak ditemukan.'); redirect('/apoteker/obat/'); }

$v = ['nama_obat' => $o['nama_obat'], 'golongan_obat' => $o['golongan_obat'], 'satuan' => $o['satuan'],
      'harga_satuan' => $o['harga_satuan'], 'stok' => (string)$o['stok'], 'tgl_kedaluwarsa' => $o['tgl_kedaluwarsa']];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_obat($v, false);
    if (!$errors) {
        try {
            db()->prepare("UPDATE obat SET nama_obat=?, golongan_obat=?, satuan=?, harga_satuan=?, stok=?, tgl_kedaluwarsa=? WHERE id_obat=?")
                ->execute([$v['nama_obat'], $v['golongan_obat'], $v['satuan'], $v['harga_satuan'], (int)$v['stok'], $v['tgl_kedaluwarsa'], $id]);
            flash_set('success', 'Data obat berhasil diperbarui.');
            redirect('/apoteker/obat/');
        } catch (PDOException $ex) {
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}
$page_title = 'Edit Obat ' . $id;
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
