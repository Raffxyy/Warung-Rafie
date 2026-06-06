<?php
// config/database.php
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$dbname = 'warung_rafie';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Sinkronkan timezone MySQL session ke WIB agar TIMESTAMP konsisten dengan PHP
    $pdo->exec("SET time_zone = '+07:00'");
    
    // Auto-run migrations (kolom/tabel baru ditambahkan secara aman)
    require_once __DIR__ . '/../includes/migrations.php';
    runMigrations($pdo);
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
