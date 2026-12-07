<?php
// config/auth.php : login tanpa password + deteksi role + proteksi halaman
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const ROLE_LABEL = [
    'manajer'  => 'Manajer',
    'admin'    => 'Staf Administrasi',
    'dokter'   => 'Dokter',
    'apoteker' => 'Apoteker',
    'kasir'    => 'Kasir',
];

// Role dideteksi dari tabel subclass Pegawai
function detect_role(string $id_pegawai): ?string
{
    $tabel = [
        'admin'    => 'staf_administrasi',
        'dokter'   => 'tenaga_medis',
        'apoteker' => 'apoteker',
        'kasir'    => 'kasir',
    ];
    foreach ($tabel as $role => $t) {
        $st = db()->prepare("SELECT 1 FROM $t WHERE id_pegawai = ?");
        $st->execute([$id_pegawai]);
        if ($st->fetchColumn()) {
            return $role;
        }
    }
    return null;
}

function login_manajer(): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => null, 'nama' => 'Manajer Klinik', 'role' => 'manajer'];
}

function login_pegawai(string $id_pegawai): bool
{
    $st = db()->prepare("SELECT id_pegawai, nama_pegawai FROM pegawai WHERE id_pegawai = ?");
    $st->execute([$id_pegawai]);
    $p = $st->fetch();
    if (!$p) {
        return false;
    }
    $role = detect_role($p['id_pegawai']);
    if (!$role) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'   => trim($p['id_pegawai']),   // dicatat di setiap transaksi
        'nama' => $p['nama_pegawai'],
        'role' => $role,
    ];
    return true;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function home_of(string $role): string
{
    return '/' . $role . '/index.php';
}

// Panggil di baris pertama setiap halaman: require_role('admin');
function require_role(string $role): void
{
    $u = current_user();
    if (!$u) {
        redirect('/index.php');
    }
    if ($u['role'] !== $role) {
        flash_set('danger', 'Kamu tidak punya akses ke halaman itu.');
        redirect(home_of($u['role']));
    }
}
