<?php
// logout.php : hapus session lalu kembali ke halaman pilih akun
require_once __DIR__ . '/config/auth.php';
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/index.php');
exit;
