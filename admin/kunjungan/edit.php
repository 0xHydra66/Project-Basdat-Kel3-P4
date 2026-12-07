<?php
// admin/kunjungan/edit.php : ubah kunjungan. Layanan hanya bisa diubah kalau belum diperiksa & belum lunas.
require_once __DIR__ . '/_lib.php';
require_role('admin');

$id = trim($_GET['id'] ?? '');
$st = db()->prepare("SELECT k.*, pl.nama_pelanggan, ps.no_rm FROM kunjungan k
                     JOIN pasien ps ON ps.id_pelanggan = k.id_pasien
                     JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan WHERE k.id_kunjungan = ?");
$st->execute([$id]);
$k = $st->fetch();
if (!$k) { flash_set('danger', 'Kunjungan tidak ditemukan.'); redirect('/admin/kunjungan/'); }

$sudah_periksa = (int)scalar("SELECT COUNT(*) FROM rekam_medis WHERE id_kunjungan = ?", [$id]) > 0;
$lock_dokter   = $sudah_periksa;
$lock_layanan  = $sudah_periksa || $k['status_pembayaran'] !== 'Belum Lunas';

[$pasien, $dokter, $jadwal, $layanan, $riwayat] = data_pilihan();
$cur = db()->prepare("SELECT id_layanan FROM detail_layanan_kunjungan WHERE id_kunjungan = ?");
$cur->execute([$id]);
$layanan_lama = array_map('trim', $cur->fetchAll(PDO::FETCH_COLUMN));

$v = ['id_pasien' => trim($k['id_pasien']), 'id_tenaga_medis' => trim($k['id_tenaga_medis']), 'tgl_kunjungan' => $k['tgl_kunjungan'],
      'jenis' => $k['id_kunjungan_asal'] ? 'kontrol' : 'baru', 'id_kunjungan_asal' => trim((string)$k['id_kunjungan_asal']),
      'keluhan_awal' => $k['keluhan_awal'], 'layanan' => $layanan_lama];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_POST['id_pasien'] = $v['id_pasien'];                                   // pasien tidak boleh diganti
    if ($lock_dokter) $_POST['id_tenaga_medis'] = $v['id_tenaga_medis'];
    [$baru, $errors] = baca_dan_validasi($pasien, $dokter, $layanan, $riwayat, !$lock_layanan);
    if ($lock_layanan) $baru['layanan'] = $layanan_lama;
    $v = $baru;

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE kunjungan SET id_tenaga_medis=?, id_kunjungan_asal=?, tgl_kunjungan=?, keluhan_awal=? WHERE id_kunjungan=?")
                ->execute([$v['id_tenaga_medis'], $v['id_kunjungan_asal'] ?: null, $v['tgl_kunjungan'], $v['keluhan_awal'], $id]);
            if (!$lock_layanan) {
                $pdo->prepare("DELETE FROM detail_layanan_kunjungan WHERE id_kunjungan = ?")->execute([$id]);
                $ins = $pdo->prepare("INSERT INTO detail_layanan_kunjungan (id_kunjungan, id_layanan, subtotal_tarif) VALUES (?,?,?)");
                foreach ($layanan as $l) {
                    if (in_array(trim($l['id_layanan']), $v['layanan'], true)) $ins->execute([$id, trim($l['id_layanan']), $l['tarif']]);
                }
                $pdo->prepare("UPDATE tagihan_medis SET total_biaya = ? WHERE id_kunjungan = ?")
                    ->execute([hitung_total($layanan, $v['layanan']), $id]);
            }
            $pdo->commit();
            flash_set('success', 'Kunjungan berhasil diperbarui.');
            redirect('/admin/kunjungan/');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

$mode = 'edit'; $edit_id = $id; $pasien_nama = $k['nama_pelanggan'] . ' (RM ' . $k['no_rm'] . ')';
$page_title = 'Edit Kunjungan ' . $id;
require __DIR__ . '/../../layout/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../layout/footer.php';
