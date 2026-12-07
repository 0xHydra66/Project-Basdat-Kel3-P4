<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('manajer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/manajer/jadwal/'); }
try {
    $st = db()->prepare("DELETE FROM jadwal_praktik WHERE id_pegawai = ? AND hari = ? AND jam_mulai = ?::time");
    $st->execute([trim($_POST['id'] ?? ''), trim($_POST['hari'] ?? ''), trim($_POST['mulai'] ?? '')]);
    flash_set($st->rowCount() ? 'success' : 'danger', $st->rowCount() ? 'Jadwal dihapus.' : 'Jadwal tidak ditemukan.');
} catch (PDOException $ex) { flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage()); }
redirect('/manajer/jadwal/');
