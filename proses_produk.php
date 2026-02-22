<?php
require_once 'config.php';

// Cek Login (Security)
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- 1. PROSES TAMBAH & EDIT ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode = $_POST['kode_produk'];
    $nama = $_POST['nama_produk'];
    $kategori = $_POST['category_id'];
    $satuan = $_POST['unit_id'];
    $hpp = $_POST['hpp'];
    $harga_jual = $_POST['harga_jual'];
    $min_stok = $_POST['min_stok'];
    $id = $_POST['id_produk'] ?? ''; // Jika ID terisi = Edit, Kosong = Tambah

    try {
        if ($id) {
            // --- LOGIC UPDATE ---
            $sql = "UPDATE products SET kode_produk=?, nama_produk=?, category_id=?, unit_id=?, hpp=?, harga_jual=?, min_stok=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$kode, $nama, $kategori, $satuan, $hpp, $harga_jual, $min_stok, $id]);
            setFlash('success', 'Data produk berhasil diperbarui!');
        } else {
            // --- LOGIC INSERT ---
            // Cek duplikat kode produk
            $check = $pdo->prepare("SELECT id FROM products WHERE kode_produk = ?");
            $check->execute([$kode]);
            if ($check->rowCount() > 0) {
                setFlash('error', 'Kode Produk sudah ada! Gunakan kode lain.');
                header("Location: produk.php");
                exit;
            }

            $stok_awal = $_POST['stok_awal'] ?? 0;
            $sql = "INSERT INTO products (kode_produk, nama_produk, category_id, unit_id, hpp, harga_jual, min_stok, stok) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$kode, $nama, $kategori, $satuan, $hpp, $harga_jual, $min_stok, $stok_awal]);
            setFlash('success', 'Produk baru berhasil ditambahkan!');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Terjadi Kesalahan: ' . $e->getMessage());
    }

    // Kembalikan ke halaman UI
    header("Location: produk.php");
    exit;
}

// --- 2. PROSES HAPUS ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'Produk berhasil dihapus selamanya!');
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menghapus! Data ini mungkin sedang digunakan di transaksi.');
    }
    header("Location: produk.php");
    exit;
}
?>