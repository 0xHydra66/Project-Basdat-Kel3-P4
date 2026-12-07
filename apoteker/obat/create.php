<?php
// apoteker/obat/create.php : tambah jenis obat baru
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('apoteker');

$v = ['nama_obat' => '', 'golongan_obat' => '', 'satuan' => '', 'harga_satuan' => '', 'stok' => '0', 'tgl_kedaluwarsa' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_obat($v, true);
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $id = generate_id('obat', 'id_obat', 'OB');
            $pdo->prepare("INSERT INTO obat (id_obat, nama_obat, golongan_obat, satuan, harga_satuan, stok, tgl_kedaluwarsa) VALUES (?,?,?,?,?,?,?)")
                ->execute([$id, $v['nama_obat'], $v['golongan_obat'], $v['satuan'], $v['harga_satuan'], (int)$v['stok'], $v['tgl_kedaluwarsa']]);
            $pdo->commit();
            flash_set('success', "Obat $id berhasil ditambahkan.");
            redirect('/apoteker/obat/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}
$page_title = 'Tambah Obat';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
