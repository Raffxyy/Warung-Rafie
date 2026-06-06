<?php
require_once 'config/database.php';

$passwordBaru = 'admin123';
$hashed = password_hash($passwordBaru, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = 'admin@warungrafie.com'");
if ($stmt->execute([$hashed])) {
    echo "<h1>Password Admin Berhasil Di-reset!</h1>";
    echo "<p>Silakan login dengan:</p>";
    echo "<p>Email: <b>admin@warungrafie.com</b></p>";
    echo "<p>Password: <b>admin123</b></p>";
    echo "<br><a href='/login.php'>Kembali ke Login</a>";
} else {
    echo "Gagal mereset password.";
}
?>
