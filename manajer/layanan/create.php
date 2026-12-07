<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');
$v = ['nama_layanan' => '', 'tarif' => '']; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_layanan($v);
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $id = generate_id('layanan_medis', 'id_layanan', 'LY');
            $pdo->prepare("INSERT INTO layanan_medis (id_layanan, nama_layanan, tarif) VALUES (?,?,?)")->execute([$id, $v['nama_layanan'], $v['tarif']]);
            $pdo->commit();
            flash_set('success', "Layanan $id ditambahkan.");
            redirect('/manajer/layanan/');
        } catch (PDOException $ex) { $pdo->rollBack(); $errors[] = 'Gagal menyimpan: ' . $ex->getMessage(); }
    }
}
$page_title = 'Tambah Layanan Medis';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
