<?php
// admin/pelanggan/edit.php : ubah data pelanggan; kalau belum pasien bisa ditambah data pasiennya
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('admin');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT pl.*, ps.tgl_lahir, ps.jenis_kelamin, ps.golongan_darah, ps.no_rm
                     FROM pelanggan pl LEFT JOIN pasien ps ON ps.id_pelanggan = pl.id_pelanggan
                     WHERE pl.id_pelanggan = ?");
$st->execute([$id]);
$data = $st->fetch();
if (!$data) {
    flash_set('danger', 'Pelanggan tidak ditemukan.');
    redirect('/admin/pelanggan/');
}

$is_pasien = $data['no_rm'] !== null;
$no_rm     = $data['no_rm'];
$v = [
    'nama_pelanggan' => $data['nama_pelanggan'], 'no_telepon' => $data['no_telepon'], 'alamat' => $data['alamat'],
    'daftar_pasien'  => $is_pasien ? '1' : '',
    'tgl_lahir' => $data['tgl_lahir'] ?? '', 'jenis_kelamin' => $data['jenis_kelamin'] ?? '',
    'golongan_darah' => $data['golongan_darah'] ?? '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $pasien = $v['daftar_pasien'] === '1';
    $errors = validate_pelanggan($v, $pasien);

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE pelanggan SET nama_pelanggan=?, no_telepon=?, alamat=? WHERE id_pelanggan=?")
                ->execute([$v['nama_pelanggan'], $v['no_telepon'], $v['alamat'], $id]);
            if ($is_pasien) {
                $pdo->prepare("UPDATE pasien SET tgl_lahir=?, jenis_kelamin=?, golongan_darah=? WHERE id_pelanggan=?")
                    ->execute([$v['tgl_lahir'], $v['jenis_kelamin'], $v['golongan_darah'] ?: null, $id]);
            } elseif ($pasien) {
                $pdo->prepare("INSERT INTO pasien (id_pelanggan, tgl_lahir, jenis_kelamin, golongan_darah, no_rm) VALUES (?,?,?,?,?)")
                    ->execute([$id, $v['tgl_lahir'], $v['jenis_kelamin'], $v['golongan_darah'] ?: null, generate_no_rm()]);
            }
            $pdo->commit();
            flash_set('success', 'Data pelanggan berhasil diperbarui.');
            redirect('/admin/pelanggan/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$page_title = 'Edit Pelanggan ' . $id;
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
