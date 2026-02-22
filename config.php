<?php
session_start();

// Konfigurasi Database
$host = 'localhost';
$dbname = 'db_inventory_ac';
$username = 'root';
$password = ''; // Sesuaikan dengan password database Anda

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}

// Base URL (Ganti sesuai nama folder Anda di htdocs)
define('BASE_URL', 'http://localhost/project-aziz/');

// Fungsi Helper Format Rupiah
function formatRupiah($angka)
{
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi Helper Flash Message untuk SweetAlert
function setFlash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}
?>