<?php
// apoteker/obat/_lib.php : validasi form obat
const GOLONGAN = ['Bebas', 'Bebas Terbatas', 'Keras'];
const BATAS_STOK = 300;          // stok <= 300 dianggap menipis (sama dengan query Fase 3)

function validate_obat(array $v, bool $baru): array
{
    $err = [];
    if ($v['nama_obat'] === '' || mb_strlen($v['nama_obat']) > 50)  $err[] = 'Nama obat wajib diisi (maks. 50 karakter).';
    if (!in_array($v['golongan_obat'], GOLONGAN, true))             $err[] = 'Pilih golongan obat.';
    if ($v['satuan'] === '' || mb_strlen($v['satuan']) > 10)        $err[] = 'Satuan wajib diisi (maks. 10 karakter).';
    if (filter_var($v['harga_satuan'], FILTER_VALIDATE_FLOAT) === false || (float)$v['harga_satuan'] <= 0) $err[] = 'Harga satuan harus lebih dari 0.';
    if (!preg_match('/^\d+$/', $v['stok']))                         $err[] = 'Stok harus berupa bilangan bulat 0 atau lebih.';
    $d = DateTime::createFromFormat('Y-m-d', $v['tgl_kedaluwarsa']);
    if (!$d || $d->format('Y-m-d') !== $v['tgl_kedaluwarsa'])       $err[] = 'Tanggal kedaluwarsa tidak valid.';
    elseif ($baru && $d <= new DateTime('today'))                   $err[] = 'Obat baru harus punya tanggal kedaluwarsa di masa depan.';
    return $err;
}

// label status stok / kedaluwarsa untuk badge
function status_obat(array $o): array
{
    $today = strtotime('today');
    $exp   = strtotime($o['tgl_kedaluwarsa']);
    if ($exp <= $today)                      return ['Kedaluwarsa', 'badge-bad'];
    if ($exp <= strtotime('+90 days'))       return ['Segera kedaluwarsa', 'badge-warn'];
    if ((int)$o['stok'] <= BATAS_STOK)       return ['Stok menipis', 'badge-warn'];
    return ['Aman', 'badge-ok'];
}
