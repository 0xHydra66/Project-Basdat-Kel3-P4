<?php
// manajer/pegawai/create.php : tambah pegawai baru (Pegawai + subclass dalam satu transaksi)
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');

$v = kosong_pegawai(); $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_pegawai($v);
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $id = generate_id('pegawai', 'id_pegawai', 'PG');
            $pdo->prepare("INSERT INTO pegawai (id_pegawai, nama_pegawai, no_telepon, status_kepegawaian) VALUES (?,?,?,?)")
                ->execute([$id, $v['nama_pegawai'], $v['no_telepon'], $v['status_kepegawaian']]);
            simpan_subclass($pdo, $id, $v, true);
            $pdo->commit();
            flash_set('success', "Pegawai $id (" . ROLE_PEGAWAI[$v['role']] . ') ditambahkan dan langsung muncul di halaman login.');
            redirect('/manajer/pegawai/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = pesan_db($ex);
        }
    }
}
$mode = 'create'; $page_title = 'Tambah Pegawai';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
