<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Handle POST Request (Tambah & Edit)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipe = $_POST['tipe_atribut']; // 'kategori' atau 'satuan'
    $id = $_POST['id_atribut'] ?? '';
    $nama = $_POST['nama'];

    try {
        if ($tipe == 'kategori') {
            $kode = strtoupper($_POST['kode'] ?? substr($nama, 0, 3));
            if ($id) {
                $stmt = $pdo->prepare("UPDATE categories SET nama_kategori = ?, kode_kategori = ? WHERE id = ?");
                $stmt->execute([$nama, $kode, $id]);
                setFlash('success', 'Kategori berhasil diperbarui!');
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (nama_kategori, kode_kategori) VALUES (?, ?)");
                $stmt->execute([$nama, $kode]);
                setFlash('success', 'Kategori baru ditambahkan!');
            }
        } elseif ($tipe == 'satuan') {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE units SET nama_satuan = ? WHERE id = ?");
                $stmt->execute([$nama, $id]);
                setFlash('success', 'Satuan berhasil diperbarui!');
            } else {
                $stmt = $pdo->prepare("INSERT INTO units (nama_satuan) VALUES (?)");
                $stmt->execute([$nama]);
                setFlash('success', 'Satuan baru ditambahkan!');
            }
        }
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menyimpan: ' . $e->getMessage());
    }

    header("Location: kategori_satuan.php");
    exit;
}

// Handle GET Request (Hapus)
if (isset($_GET['hapus']) && isset($_GET['tipe'])) {
    $id = $_GET['hapus'];
    $tipe = $_GET['tipe'];

    try {
        if ($tipe == 'kategori') {
            // Cek apakah sedang dipakai produk
            $cek = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $cek->execute([$id]);
            if ($cek->fetchColumn() > 0) {
                setFlash('error', 'Gagal! Kategori ini sedang dipakai oleh produk.');
            } else {
                $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
                setFlash('success', 'Kategori dihapus.');
            }
        } elseif ($tipe == 'satuan') {
            $cek = $pdo->prepare("SELECT COUNT(*) FROM products WHERE unit_id = ?");
            $cek->execute([$id]);
            if ($cek->fetchColumn() > 0) {
                setFlash('error', 'Gagal! Satuan ini sedang dipakai oleh produk.');
            } else {
                $pdo->prepare("DELETE FROM units WHERE id = ?")->execute([$id]);
                setFlash('success', 'Satuan dihapus.');
            }
        }
    } catch (PDOException $e) {
        setFlash('error', 'Error: ' . $e->getMessage());
    }
    header("Location: kategori_satuan.php");
    exit;
}
?>