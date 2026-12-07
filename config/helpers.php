<?php
// config/helpers.php : fungsi bantu yang dipakai di banyak halaman
require_once __DIR__ . '/db.php';

// Aman menampilkan teks ke HTML
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tanggal($tgl): string
{
    return $tgl ? date('d-m-Y', strtotime($tgl)) : '-';
}

// Ambil satu nilai saja (untuk kartu statistik)
function scalar(string $sql, array $params = [])
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}

// Pesan notifikasi sekali tampil (flash)
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/*
 * Membuat ID otomatis sesuai pola data dummy: PREFIX + strip + tahun 2 digit + nomor 5 digit
 * Contoh: PL-2600006, KJ-2600006. Panggil di DALAM transaksi.
 */
function generate_id(string $table, string $kolom, string $prefix): string
{
    $awal = $prefix . '-' . date('y');            // contoh "PL-26"
    $st = db()->prepare("SELECT MAX($kolom) FROM $table WHERE $kolom LIKE ?");
    $st->execute([$awal . '%']);
    $max  = trim((string)$st->fetchColumn());
    $next = $max ? ((int)substr($max, strlen($awal)) + 1) : 1;
    return $awal . str_pad((string)$next, 5, '0', STR_PAD_LEFT);
}

// Nomor rekam medis: 8 digit, contoh 26000001
function generate_no_rm(): string
{
    $awal = date('y');
    $st = db()->prepare("SELECT MAX(no_rm) FROM pasien WHERE no_rm LIKE ?");
    $st->execute([$awal . '%']);
    $max  = trim((string)$st->fetchColumn());
    $next = $max ? ((int)substr($max, 2) + 1) : 1;
    return $awal . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
}
