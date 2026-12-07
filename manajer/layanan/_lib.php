<?php
// manajer/layanan/_lib.php
function validate_layanan(array $v): array
{
    $err = [];
    if ($v['nama_layanan'] === '' || mb_strlen($v['nama_layanan']) > 25) $err[] = 'Nama layanan wajib diisi (maks. 25 karakter).';
    if (!is_numeric($v['tarif']) || (float)$v['tarif'] < 0)              $err[] = 'Tarif harus angka 0 atau lebih.';
    return $err;
}
