<?php
// Kunci jadwal = (id_pegawai, hari, jam_mulai), dibawa lewat URL
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');
$id = trim($_GET['id'] ?? ''); $hari0 = trim($_GET['hari'] ?? ''); $mulai0 = trim($_GET['mulai'] ?? '');
$st = db()->prepare("SELECT jam_selesai FROM jadwal_praktik WHERE id_pegawai = ? AND hari = ? AND jam_mulai = ?::time");
$st->execute([$id, $hari0, $mulai0]);
$j = $st->fetch();
if (!$j) { flash_set('danger', 'Jadwal tidak ditemukan.'); redirect('/manajer/jadwal/'); }

$dokter = db()->query("SELECT tm.id_pegawai AS id, pg.nama_pegawai AS nama, tm.spesialisasi FROM tenaga_medis tm JOIN pegawai pg ON pg.id_pegawai = tm.id_pegawai ORDER BY pg.nama_pegawai")->fetchAll();
$v = ['id_pegawai' => $id, 'hari' => $hari0, 'jam_mulai' => $mulai0, 'jam_selesai' => substr($j['jam_selesai'], 0, 5)]; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $v['id_pegawai'] = $id;
    $errors = validate_jadwal($v, ['hari' => $hari0, 'mulai' => $mulai0]);
    if (!$errors) {
        try {
            db()->prepare("UPDATE jadwal_praktik SET hari = ?, jam_mulai = ?, jam_selesai = ? WHERE id_pegawai = ? AND hari = ? AND jam_mulai = ?::time")
                ->execute([$v['hari'], $v['jam_mulai'], $v['jam_selesai'], $id, $hari0, $mulai0]);
            flash_set('success', 'Jadwal diperbarui.');
            redirect('/manajer/jadwal/');
        } catch (PDOException $ex) { $errors[] = $ex->getCode() === '23505' ? 'Jadwal dengan hari dan jam mulai itu sudah ada.' : 'Gagal menyimpan: ' . $ex->getMessage(); }
    }
}
$mode = 'edit'; $page_title = 'Edit Jadwal Praktik';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
