<?php
// config/db.php : konfigurasi + koneksi database (PDO, PostgreSQL)

define('BASE_URL', '/klinik_alifa');  

$host     = "localhost";
$port     = "5432";
$dbname   = "klinik_alifa";
$user     = "postgres";
$password = "beruntung77";

function db(): PDO
{
    global $host, $port, $dbname, $user, $password;
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    if (!extension_loaded('pdo_pgsql')) {
        die('Ekstensi <b>pdo_pgsql</b> belum aktif. Buka C:\xampp\php\php.ini, hapus tanda ; pada '
          . '<code>extension=pdo_pgsql</code> dan <code>extension=pgsql</code>, lalu restart Apache.');
    }
    try {
        $pdo = new PDO(
            "pgsql:host=$host;port=$port;dbname=$dbname",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
    }
    return $pdo;
}
