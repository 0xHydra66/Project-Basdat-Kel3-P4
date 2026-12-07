<?php
// manajer/pegawai/edit.php : ubah data pegawai + data subclass-nya (peran tidak bisa diganti)
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_lib.php';
require_role('manajer');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT * FROM pegawai WHERE id_pegawai = ?");
$st->execute([$id]);
$p = $st->fetch();
$role = $p ? detect_role($id) : null;
if (!$p || !$role) { flash_set('danger', 'Pegawai tidak ditemukan.'); redirect('/manajer/pegawai/'); }

$v = kosong_pegawai();
$v['nama_pegawai'] = $p['nama_pegawai']; $v['no_telepon'] = $p['no_telepon']; $v['status_kepegawaian'] = $p['status_kepegawaian']; $v['role'] = $role;
$tabel = ['admin' => 'staf_administrasi', 'dokter' => 'tenaga_medis', 'apoteker' => 'apoteker', 'kasir' => 'kasir'][$role];
$st = db()->prepare("SELECT * FROM $tabel WHERE id_pegawai = ?");
$st->execute([$id]);
$s = $st->fetch();
$v['posisi_kerja'] = $s['posisi_kerja'] ?? ''; $v['spesialisasi'] = $s['spesialisasi'] ?? '';
$v['no_sip'] = $s['no_sip'] ?? ''; $v['no_sipa'] = $s['no_sipa'] ?? ''; $v['no_mesin_kasir'] = (string)($s['no_mesin_kasir'] ?? '');
if ($role === 'dokter')   $v['no_str'] = trim($s['no_str']);
if ($role === 'apoteker') $v['apt_no_str'] = trim($s['no_str']);
$v['no_sip'] = trim($v['no_sip']); $v['no_sipa'] = trim($v['no_sipa']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $v['role'] = $role;                                   // peran dikunci
    $errors = validate_pegawai($v);
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE pegawai SET nama_pegawai = ?, no_telepon = ?, status_kepegawaian = ? WHERE id_pegawai = ?")
                ->execute([$v['nama_pegawai'], $v['no_telepon'], $v['status_kepegawaian'], $id]);
            simpan_subclass($pdo, $id, $v, false);
            $pdo->commit();
            flash_set('success', 'Data pegawai berhasil diperbarui.');
            redirect('/manajer/pegawai/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = pesan_db($ex);
        }
    }
}
$mode = 'edit'; $page_title = 'Edit Pegawai ' . $id;
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
