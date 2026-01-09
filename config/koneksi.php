
<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "ppdb_mts_nurul_huda"; // Sesuaikan dengan nama database Anda

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Tambahkan ini agar array asosiatif menjadi default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// FIX: Cek status sesi sebelum memulai (Mencegah error "Ignoring session_start")
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>