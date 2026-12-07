<?php
// manajer/jadwal/_lib.php : validasi jadwal (termasuk cek bentrok jam di hari yang sama)
const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

function validate_jadwal(array $v, ?array $kunci_lama): array
{
    $err = [];
    $dokter = db()->prepare("SELECT 1 FROM tenaga_medis WHERE id_pegawai = ?");
    $dokter->execute([$v['id_pegawai']]);
    if (!$dokter->fetchColumn()) $err[] = 'Pilih dokter yang valid.';
    if (!in_array($v['hari'], HARI, true)) $err[] = 'Pilih hari praktik.';
    $t = fn($s) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s);
    if (!$t($v['jam_mulai']) || !$t($v['jam_selesai'])) $err[] = 'Jam mulai / selesai tidak valid.';
    elseif ($v['jam_selesai'] <= $v['jam_mulai'])        $err[] = 'Jam selesai harus lebih besar dari jam mulai.';
    if (!$err) {
        $sql = "SELECT 1 FROM jadwal_praktik WHERE id_pegawai = ? AND hari = ? AND jam_mulai < ?::time AND jam_selesai > ?::time";
        $par = [$v['id_pegawai'], $v['hari'], $v['jam_selesai'], $v['jam_mulai']];
        if ($kunci_lama) { $sql .= " AND NOT (hari = ? AND jam_mulai = ?::time)"; array_push($par, $kunci_lama['hari'], $kunci_lama['mulai']); }
        $st = db()->prepare($sql);
        $st->execute($par);
        if ($st->fetchColumn()) $err[] = 'Jadwal bentrok dengan jadwal lain dokter ini di hari yang sama.';
    }
    return $err;
}
