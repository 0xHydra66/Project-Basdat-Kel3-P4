<?php
// manajer/pegawai/_lib.php : konstanta + validasi form pegawai (superclass-subclass)
const STATUS_PEGAWAI = ['Tetap', 'Kontrak', 'Mitra', 'Paruh Waktu', 'Magang', 'Outsourcing'];
const ROLE_PEGAWAI   = ['admin' => 'Staf Administrasi', 'dokter' => 'Tenaga Medis / Dokter', 'apoteker' => 'Apoteker', 'kasir' => 'Kasir'];

function kosong_pegawai(): array
{
    return ['nama_pegawai' => '', 'no_telepon' => '', 'status_kepegawaian' => '', 'role' => '',
            'posisi_kerja' => '', 'no_str' => '', 'no_sip' => '', 'spesialisasi' => '',
            'apt_no_str' => '', 'no_sipa' => '', 'no_mesin_kasir' => ''];
}

function validate_pegawai(array $v): array
{
    $err = [];
    $nomor = fn($s) => (bool)preg_match('/^[A-Za-z0-9]{10,16}$/', $s);
    if ($v['nama_pegawai'] === '' || mb_strlen($v['nama_pegawai']) > 40) $err[] = 'Nama pegawai wajib diisi (maks. 40 karakter).';
    if (!preg_match('/^[0-9+]{8,16}$/', $v['no_telepon']))               $err[] = 'No. telepon harus 8-16 digit angka.';
    if (!in_array($v['status_kepegawaian'], STATUS_PEGAWAI, true))        $err[] = 'Pilih status kepegawaian.';
    if (!isset(ROLE_PEGAWAI[$v['role']]))                                 $err[] = 'Pilih jabatan / peran.';

    switch ($v['role']) {
        case 'admin':
            if ($v['posisi_kerja'] === '' || mb_strlen($v['posisi_kerja']) > 30) $err[] = 'Posisi kerja wajib diisi (maks. 30 karakter).';
            break;
        case 'dokter':
            if (!$nomor($v['no_str'])) $err[] = 'No. STR dokter harus 10-16 huruf/angka.';
            if (!$nomor($v['no_sip'])) $err[] = 'No. SIP dokter harus 10-16 huruf/angka.';
            if (mb_strlen($v['spesialisasi']) > 80) $err[] = 'Spesialisasi maksimal 80 karakter.';
            break;
        case 'apoteker':
            if (!$nomor($v['apt_no_str'])) $err[] = 'No. STR apoteker harus 10-16 huruf/angka.';
            if (!$nomor($v['no_sipa']))    $err[] = 'No. SIPA harus 10-16 huruf/angka.';
            break;
        case 'kasir':
            if (!preg_match('/^[1-9]\d{0,8}$/', $v['no_mesin_kasir'])) $err[] = 'No. mesin kasir harus bilangan bulat positif.';
            break;
    }
    return $err;
}

// Pesan ramah untuk pelanggaran UNIQUE
function pesan_db(PDOException $ex): string
{
    if ($ex->getCode() === '23505') return 'Gagal: No. STR / SIP / SIPA / mesin kasir sudah dipakai pegawai lain.';
    return 'Gagal menyimpan: ' . $ex->getMessage();
}

// Simpan data subclass sesuai role (insert atau update)
function simpan_subclass(PDO $pdo, string $id, array $v, bool $baru): void
{
    $kolom = [
        'admin'    => ['staf_administrasi', ['posisi_kerja' => $v['posisi_kerja']]],
        'dokter'   => ['tenaga_medis',      ['no_str' => $v['no_str'], 'no_sip' => $v['no_sip'], 'spesialisasi' => $v['spesialisasi'] ?: null]],
        'apoteker' => ['apoteker',          ['no_str' => $v['apt_no_str'], 'no_sipa' => $v['no_sipa']]],
        'kasir'    => ['kasir',             ['no_mesin_kasir' => (int)$v['no_mesin_kasir']]],
    ];
    [$tabel, $isi] = $kolom[$v['role']];
    if ($baru) {
        $cols = implode(',', array_merge(['id_pegawai'], array_keys($isi)));
        $ph   = implode(',', array_fill(0, count($isi) + 1, '?'));
        $pdo->prepare("INSERT INTO $tabel ($cols) VALUES ($ph)")->execute(array_merge([$id], array_values($isi)));
    } else {
        $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($isi)));
        $pdo->prepare("UPDATE $tabel SET $set WHERE id_pegawai = ?")->execute(array_merge(array_values($isi), [$id]));
    }
}
