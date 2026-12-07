<?php
// admin/pelanggan/create.php : form tambah pelanggan (+ opsional daftar sebagai pasien)
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('admin');

$v = ['nama_pelanggan' => '', 'no_telepon' => '', 'alamat' => '', 'daftar_pasien' => '',
      'tgl_lahir' => '', 'jenis_kelamin' => '', 'golongan_darah' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $pasien = $v['daftar_pasien'] === '1';
    $errors = validate_pelanggan($v, $pasien);

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $id = generate_id('pelanggan', 'id_pelanggan', 'PL');
            $pdo->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_telepon, alamat) VALUES (?,?,?,?)")
                ->execute([$id, $v['nama_pelanggan'], $v['no_telepon'], $v['alamat']]);
            if ($pasien) {
                $pdo->prepare("INSERT INTO pasien (id_pelanggan, tgl_lahir, jenis_kelamin, golongan_darah, no_rm) VALUES (?,?,?,?,?)")
                    ->execute([$id, $v['tgl_lahir'], $v['jenis_kelamin'], $v['golongan_darah'] ?: null, generate_no_rm()]);
            }
            $pdo->commit();
            flash_set('success', "Pelanggan $id berhasil ditambahkan" . ($pasien ? ' sebagai pasien.' : '.'));
            redirect('/admin/pelanggan/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$is_pasien = false; $no_rm = '';
$page_title = 'Tambah Pelanggan';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
