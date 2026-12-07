<?php
// admin/pelanggan/_lib.php : validasi form pelanggan/pasien (dipakai create.php & edit.php)
const GOL_DARAH = ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

function validate_pelanggan(array $v, bool $sebagai_pasien): array
{
    $err = [];
    if ($v['nama_pelanggan'] === '' || mb_strlen($v['nama_pelanggan']) > 40) {
        $err[] = 'Nama wajib diisi (maksimal 40 karakter).';
    }
    if (!preg_match('/^[0-9+]{8,16}$/', $v['no_telepon'])) {
        $err[] = 'No. telepon harus 8-16 digit angka (boleh diawali +).';
    }
    if ($v['alamat'] === '' || mb_strlen($v['alamat']) > 100) {
        $err[] = 'Alamat wajib diisi (maksimal 100 karakter).';
    }
    if ($sebagai_pasien) {
        $d = DateTime::createFromFormat('Y-m-d', $v['tgl_lahir']);
        if (!$d || $d->format('Y-m-d') !== $v['tgl_lahir'] || $d > new DateTime('today')) {
            $err[] = 'Tanggal lahir tidak valid.';
        }
        if (!in_array($v['jenis_kelamin'], ['L', 'P'], true)) {
            $err[] = 'Pilih jenis kelamin.';
        }
        if ($v['golongan_darah'] !== '' && !in_array($v['golongan_darah'], GOL_DARAH, true)) {
            $err[] = 'Golongan darah tidak valid.';
        }
    }
    return $err;
}
