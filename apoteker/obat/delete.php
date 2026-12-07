<?php
// apoteker/obat/delete.php : hapus obat (hanya yang belum pernah dipakai di resep)
require_once __DIR__ . '/../../config/auth.php';
require_role('apoteker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/apoteker/obat/'); }
$id = trim($_POST['id'] ?? '');
// FK Detail_Resep_Obat memakai ON DELETE CASCADE, jadi tanpa pengecekan ini riwayat resep ikut hilang.
if ((int)scalar("SELECT COUNT(*) FROM detail_resep_obat WHERE id_obat = ?", [$id]) > 0) {
    flash_set('danger', 'Tidak bisa dihapus: obat ini sudah tercatat di resep. Set stok ke 0 saja kalau tidak dijual lagi.');
} else {
    try {
        db()->prepare("DELETE FROM obat WHERE id_obat = ?")->execute([$id]);
        flash_set('success', 'Obat berhasil dihapus.');
    } catch (PDOException $ex) {
        flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage());
    }
}
redirect('/apoteker/obat/');
