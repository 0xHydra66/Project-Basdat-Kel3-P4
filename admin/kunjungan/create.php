<?php
// admin/kunjungan/create.php : daftar kunjungan baru -> otomatis buat Kunjungan + Detail Layanan + Tagihan Medis awal
require_once __DIR__ . '/_lib.php';
require_role('admin');

[$pasien, $dokter, $jadwal, $layanan, $riwayat] = data_pilihan();
$v = ['id_pasien' => trim($_GET['pasien'] ?? ''), 'id_tenaga_medis' => '', 'tgl_kunjungan' => date('Y-m-d'),
      'jenis' => 'baru', 'id_kunjungan_asal' => '', 'keluhan_awal' => '', 'layanan' => []];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$v, $errors] = baca_dan_validasi($pasien, $dokter, $layanan, $riwayat, true);
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $id_kj = generate_id('kunjungan', 'id_kunjungan', 'KJ');
            $pdo->prepare("INSERT INTO kunjungan (id_kunjungan, id_pasien, id_staf_admin, id_tenaga_medis, id_kunjungan_asal, tgl_kunjungan, keluhan_awal)
                           VALUES (?,?,?,?,?,?,?)")
                ->execute([$id_kj, $v['id_pasien'], current_user()['id'], $v['id_tenaga_medis'],
                           $v['id_kunjungan_asal'] ?: null, $v['tgl_kunjungan'], $v['keluhan_awal']]);

            $ins = $pdo->prepare("INSERT INTO detail_layanan_kunjungan (id_kunjungan, id_layanan, subtotal_tarif) VALUES (?,?,?)");
            foreach ($layanan as $l) {
                if (in_array(trim($l['id_layanan']), $v['layanan'], true)) $ins->execute([$id_kj, trim($l['id_layanan']), $l['tarif']]);
            }
            $id_tm = generate_id('tagihan_medis', 'no_tagihan_medis', 'TM');
            $pdo->prepare("INSERT INTO tagihan_medis (no_tagihan_medis, id_kunjungan, tgl_tagihan, total_biaya) VALUES (?,?,CURRENT_DATE,?)")
                ->execute([$id_tm, $id_kj, hitung_total($layanan, $v['layanan'])]);
            $pdo->commit();
            flash_set('success', "Kunjungan $id_kj tersimpan dan tagihan medis $id_tm otomatis dibuat.");
            redirect('/admin/kunjungan/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$mode = 'create'; $lock_layanan = false; $lock_dokter = false;
$page_title = 'Daftar Kunjungan Baru';
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
