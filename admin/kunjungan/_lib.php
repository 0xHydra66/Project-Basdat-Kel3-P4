<?php
// admin/kunjungan/_lib.php : ambil data pilihan & validasi form kunjungan
require_once __DIR__ . '/../../config/auth.php';

function data_pilihan(): array
{
    $pdo = db();
    $pasien = $pdo->query("SELECT ps.id_pelanggan AS id, pl.nama_pelanggan AS nama, ps.no_rm
                           FROM pasien ps JOIN pelanggan pl ON pl.id_pelanggan = ps.id_pelanggan
                           ORDER BY pl.nama_pelanggan")->fetchAll();
    $dokter = $pdo->query("SELECT tm.id_pegawai AS id, pg.nama_pegawai AS nama, tm.spesialisasi
                           FROM tenaga_medis tm JOIN pegawai pg ON pg.id_pegawai = tm.id_pegawai
                           ORDER BY pg.nama_pegawai")->fetchAll();
    $jadwal = [];
    foreach ($pdo->query("SELECT id_pegawai, hari FROM jadwal_praktik") as $r) {
        $jadwal[trim($r['id_pegawai'])][] = trim($r['hari']);   // hari CHAR(6) -> trim
    }
    $layanan = $pdo->query("SELECT id_layanan, nama_layanan, tarif FROM layanan_medis ORDER BY nama_layanan")->fetchAll();
    $riwayat = [];
    foreach ($pdo->query("SELECT id_kunjungan, id_pasien, tgl_kunjungan, keluhan_awal FROM kunjungan ORDER BY tgl_kunjungan DESC") as $r) {
        $riwayat[trim($r['id_pasien'])][] = ['id' => trim($r['id_kunjungan']), 'tgl' => $r['tgl_kunjungan'], 'keluhan' => $r['keluhan_awal']];
    }
    return [$pasien, $dokter, $jadwal, $layanan, $riwayat];
}

// Ambil isi form dari $_POST lalu validasi. Mengembalikan [nilai, daftar_error]
function baca_dan_validasi(array $pasien, array $dokter, array $layanan, array $riwayat, bool $cek_layanan): array
{
    $v = [
        'id_pasien'         => trim($_POST['id_pasien'] ?? ''),
        'id_tenaga_medis'   => trim($_POST['id_tenaga_medis'] ?? ''),
        'tgl_kunjungan'     => trim($_POST['tgl_kunjungan'] ?? ''),
        'jenis'             => ($_POST['jenis'] ?? 'baru') === 'kontrol' ? 'kontrol' : 'baru',
        'id_kunjungan_asal' => trim($_POST['id_kunjungan_asal'] ?? ''),
        'keluhan_awal'      => trim($_POST['keluhan_awal'] ?? ''),
        'layanan'           => array_map('trim', (array)($_POST['layanan'] ?? [])),
    ];
    $err = [];
    if (!in_array($v['id_pasien'], array_column($pasien, 'id'), true))           $err[] = 'Pilih pasien yang valid.';
    if (!in_array($v['id_tenaga_medis'], array_column($dokter, 'id'), true))     $err[] = 'Pilih dokter yang valid.';
    $d = DateTime::createFromFormat('Y-m-d', $v['tgl_kunjungan']);
    if (!$d || $d->format('Y-m-d') !== $v['tgl_kunjungan'])                       $err[] = 'Tanggal kunjungan tidak valid.';
    if ($v['keluhan_awal'] === '')                                               $err[] = 'Keluhan awal wajib diisi.';
    if ($v['jenis'] === 'kontrol') {
        $ids = array_column($riwayat[$v['id_pasien']] ?? [], 'id');
        if (!in_array($v['id_kunjungan_asal'], $ids, true)) $err[] = 'Pilih kunjungan sebelumnya untuk kontrol lanjutan.';
    } else {
        $v['id_kunjungan_asal'] = '';
    }
    if ($cek_layanan) {
        $valid = array_map('trim', array_column($layanan, 'id_layanan'));
        $v['layanan'] = array_values(array_unique(array_intersect($v['layanan'], $valid)));
        if (!$v['layanan']) $err[] = 'Pilih minimal satu layanan medis.';
    }
    return [$v, $err];
}

// Hitung total tarif dari daftar id layanan
function hitung_total(array $layanan, array $ids): float
{
    $t = 0;
    foreach ($layanan as $l) {
        if (in_array(trim($l['id_layanan']), $ids, true)) $t += (float)$l['tarif'];
    }
    return $t;
}
