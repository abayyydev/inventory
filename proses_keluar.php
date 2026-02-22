<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- PROSES TAMBAH & EDIT SPK ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_transaksi = $_POST['id_transaksi'] ?? '';
    $no_spk = $_POST['no_spk'];
    $tanggal = $_POST['tanggal'];
    $product_id = $_POST['product_id'];
    $qty = $_POST['qty'];
    $teknisi_id = $_POST['teknisi_id'];
    $keterangan = $_POST['keterangan'];
    $user_id = $_SESSION['user_id'];

    try {
        $pdo->beginTransaction();

        // 1. Cek Stok Tersedia (Ambil data produk saat ini)
        $stmtProd = $pdo->prepare("SELECT stok, nama_produk FROM products WHERE id = ?");
        $stmtProd->execute([$product_id]);
        $produk = $stmtProd->fetch();

        if (!$produk)
            throw new Exception("Produk tidak ditemukan.");

        if ($id_transaksi) {
            // === LOGIC EDIT ===

            // Ambil data transaksi lama
            $stmtOld = $pdo->prepare("SELECT product_id, qty FROM stock_out WHERE id = ?");
            $stmtOld->execute([$id_transaksi]);
            $oldData = $stmtOld->fetch();

            if (!$oldData)
                throw new Exception("Data transaksi lama hilang.");

            // Hitung selisih stok
            // Kembalikan stok lama dulu sementara
            $tempStok = $produk['stok'] + $oldData['qty'];

            // Cek apakah cukup untuk qty baru
            if ($tempStok < $qty) {
                throw new Exception("Stok tidak cukup! (Sisa: $tempStok, Diminta: $qty)");
            }

            // Update Transaksi
            $sql = "UPDATE stock_out SET no_spk=?, tanggal=?, product_id=?, qty=?, teknisi_id=?, keterangan=?, user_id=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$no_spk, $tanggal, $product_id, $qty, $teknisi_id, $keterangan, $user_id, $id_transaksi]);

            // Update Stok Master (Revert stok lama, kurangi stok baru)
            // Rumus: Stok Sekarang + Qty Lama - Qty Baru
            $updateStock = $pdo->prepare("UPDATE products SET stok = stok + ? - ? WHERE id = ?");
            $updateStock->execute([$oldData['qty'], $qty, $product_id]);

            $msg = 'Data SPK berhasil diperbarui!';

        } else {
            // === LOGIC INSERT ===

            // Validasi Stok
            if ($produk['stok'] < $qty) {
                throw new Exception("Stok tidak mencukupi! Stok saat ini: " . floatval($produk['stok']));
            }

            // Simpan Transaksi
            $sql = "INSERT INTO stock_out (no_spk, tanggal, product_id, qty, teknisi_id, keterangan, user_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$no_spk, $tanggal, $product_id, $qty, $teknisi_id, $keterangan, $user_id]);

            // Kurangi Stok Master
            $updateStock = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $updateStock->execute([$qty, $product_id]);

            $msg = 'Barang berhasil dikeluarkan (SPK Created)!';
        }

        $pdo->commit();
        setFlash('success', $msg);

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal: ' . $e->getMessage());
    }

    header("Location: barang_keluar.php");
    exit;
}

// --- PROSES HAPUS (BATAL SPK) ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    try {
        $pdo->beginTransaction();

        // Ambil data lama
        $stmt = $pdo->prepare("SELECT product_id, qty FROM stock_out WHERE id = ?");
        $stmt->execute([$id]);
        $transaksi = $stmt->fetch();

        if ($transaksi) {
            // Kembalikan stok ke gudang
            $updateProduct = $pdo->prepare("UPDATE products SET stok = stok + ? WHERE id = ?");
            $updateProduct->execute([$transaksi['qty'], $transaksi['product_id']]);

            // Hapus data
            $del = $pdo->prepare("DELETE FROM stock_out WHERE id = ?");
            $del->execute([$id]);

            $pdo->commit();
            setFlash('success', 'Transaksi dibatalkan. Stok dikembalikan ke gudang.');
        } else {
            throw new Exception("Data tidak ditemukan.");
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Gagal menghapus: ' . $e->getMessage());
    }

    header("Location: barang_keluar.php");
    exit;
}
?>