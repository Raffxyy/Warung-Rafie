<?php
// reset-kasir.php — Jalankan sekali di browser untuk membuat akun kasir default
// Akses: http://localhost:8000/reset-kasir.php
// HAPUS FILE INI SETELAH DIGUNAKAN

require_once 'config/database.php';

$email = 'kasir@warungrafie.com';
$password = password_hash('kasir123', PASSWORD_DEFAULT);
$nama = 'Kasir Warung';

// Check if kasir exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
$exists = $stmt->fetch();

if ($exists) {
    // Update role to kasir just in case
    $stmt = $pdo->prepare("UPDATE users SET role = 'kasir', password = ? WHERE email = ?");
    $stmt->execute([$password, $email]);
    echo "Akun kasir sudah ada. Password direset ke: kasir123<br>";
} else {
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, phone, alamat, role) VALUES (?, ?, ?, ?, ?, 'kasir')");
    $stmt->execute([$nama, $email, $password, '081234567891', 'Toko Warung Rafie']);
    echo "Akun kasir berhasil dibuat!<br>";
}

echo "<br><strong>Login Kasir:</strong><br>";
echo "Email: kasir@warungrafie.com<br>";
echo "Password: kasir123<br>";
echo "<br><a href='/login.php'>→ Ke halaman Login</a>";
echo "<br><br><em style='color:red'>⚠️ HAPUS FILE INI SETELAH DIGUNAKAN!</em>";
