<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- PROSES TAMBAH & EDIT STOK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $id_transaksi = $_POST['id_transaksi'] ?? ''; // Hidden input ID
    $product_id = $_POST['product_id'];
    $tanggal = $_POST['tanggal'];
    $qty = $_POST['qty'];
    $harga_beli = $_POST['harga_beli'];
    $supplier = $_POST['supplier'];
    $keterangan = $_POST['keterangan'];
    $user_id = $_SESSION['user_id'];
    $total_harga = $qty * $harga_beli;

    try {
        $pdo->beginTransaction();

        if ($id_transaksi) {
            // === LOGIC EDIT / UPDATE ===

            // 1. Ambil data transaksi LAMA sebelum diedit
            $stmtOld = $pdo->prepare("SELECT product_id, qty FROM stock_in WHERE id = ?");
            $stmtOld->execute([$id_transaksi]);
            $oldData = $stmtOld->fetch();

            if (!$oldData)
                throw new Exception("Data transaksi tidak ditemukan.");

            // 2. Kembalikan Stok Produk Lama (Revert Stock)
            // Stok Master dikurangi Qty Lama
            $revertStock = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $revertStock->execute([$oldData['qty'], $oldData['product_id']]);

            // 3. Update Data Transaksi
            $sql = "UPDATE stock_in SET tanggal=?, product_id=?, qty=?, harga_beli=?, total_harga=?, supplier=?, keterangan=?, user_id=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tanggal, $product_id, $qty, $harga_beli, $total_harga, $supplier, $keterangan, $user_id, $id_transaksi]);

            // 4. Tambahkan Stok Baru ke Produk (Add New Stock)
            // Stok Master ditambah Qty Baru
            $updateStock = $pdo->prepare("UPDATE products SET stok = stok + ?, hpp = ? WHERE id = ?");
            $updateStock->execute([$qty, $harga_beli, $product_id]);

            $msg = 'Transaksi berhasil diperbarui!';

        } else {
            // === LOGIC INSERT (BARU) ===

            // 1. Simpan ke Tabel Riwayat
            $sql = "INSERT INTO stock_in (tanggal, product_id, qty, harga_beli, total_harga, supplier, keterangan, user_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tanggal, $product_id, $qty, $harga_beli, $total_harga, $supplier, $keterangan, $user_id]);

            // 2. Update Stok & HPP Master
            $updateSql = "UPDATE products SET stok = stok + ?, hpp = ? WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([$qty, $harga_beli, $product_id]);

            $msg = 'Stok berhasil ditambahkan!';
        }

        $pdo->commit();
        setFlash('success', $msg);

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal memproses: ' . $e->getMessage());
    }

    header("Location: barang_masuk.php");
    exit;
}

// --- PROSES HAPUS (BATAL TRANSAKSI) ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    try {
        $pdo->beginTransaction();

        // 1. Ambil data transaksi lama untuk dikurangi stoknya
        $stmt = $pdo->prepare("SELECT product_id, qty FROM stock_in WHERE id = ?");
        $stmt->execute([$id]);
        $transaksi = $stmt->fetch();

        if ($transaksi) {
            // 2. Kurangi stok di Master Produk (Rollback stok)
            $updateProduct = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $updateProduct->execute([$transaksi['qty'], $transaksi['product_id']]);

            // 3. Hapus data transaksi
            $del = $pdo->prepare("DELETE FROM stock_in WHERE id = ?");
            $del->execute([$id]);

            $pdo->commit();
            setFlash('success', 'Transaksi dibatalkan & Stok dikembalikan.');
        } else {
            throw new Exception("Data transaksi tidak ditemukan.");
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal menghapus: ' . $e->getMessage());
    }

    header("Location: barang_masuk.php");
    exit;
}
?>