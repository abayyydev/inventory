<?php
require_once 'config.php';

$username = 'admin';
$new_password = 'admin123';
$hash = password_hash($new_password, PASSWORD_DEFAULT);

try {
    // Cek apakah user admin ada
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);

    if ($stmt->rowCount() > 0) {
        // Update password
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $update->execute([$hash, $username]);
        echo "<h1>Berhasil!</h1>";
        echo "Password untuk user <b>$username</b> telah direset menjadi: <b>$new_password</b><br>";
        echo "<a href='index.php'>Kembali ke Halaman Login</a>";
    } else {
        echo "User admin tidak ditemukan. Pastikan Anda sudah import database.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>