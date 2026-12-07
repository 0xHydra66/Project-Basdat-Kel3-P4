<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');
$dokter = db()->query("SELECT tm.id_pegawai AS id, pg.nama_pegawai AS nama, tm.spesialisasi FROM tenaga_medis tm JOIN pegawai pg ON pg.id_pegawai = tm.id_pegawai ORDER BY pg.nama_pegawai")->fetchAll();
$v = ['id_pegawai' => '', 'hari' => '', 'jam_mulai' => '', 'jam_selesai' => '']; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $errors = validate_jadwal($v, null);
    if (!$errors) {
        try {
            db()->prepare("INSERT INTO jadwal_praktik (id_pegawai, hari, jam_mulai, jam_selesai) VALUES (?,?,?,?)")
                ->execute([$v['id_pegawai'], $v['hari'], $v['jam_mulai'], $v['jam_selesai']]);
            flash_set('success', 'Jadwal praktik ditambahkan.');
            redirect('/manajer/jadwal/');
        } catch (PDOException $ex) { $errors[] = $ex->getCode() === '23505' ? 'Jadwal dengan dokter, hari, dan jam mulai itu sudah ada.' : 'Gagal menyimpan: ' . $ex->getMessage(); }
    }
}
$mode = 'create'; $page_title = 'Tambah Jadwal Praktik';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
