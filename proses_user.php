<?php
require_once 'config.php';

// Security: Hanya Admin yang boleh akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// --- PROSES TAMBAH & EDIT USER ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id_user'] ?? '';
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    $password = $_POST['password']; // Bisa kosong jika edit

    try {
        if ($id) {
            // === EDIT USER ===
            if (!empty($password)) {
                // Update dengan password baru
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET nama=?, username=?, role=?, password=? WHERE id=?");
                $stmt->execute([$nama, $username, $role, $hash, $id]);
            } else {
                // Update tanpa ganti password
                $stmt = $pdo->prepare("UPDATE users SET nama=?, username=?, role=? WHERE id=?");
                $stmt->execute([$nama, $username, $role, $id]);
            }
            setFlash('success', 'Data user berhasil diperbarui!');
        } else {
            // === TAMBAH USER BARU ===
            // Cek username kembar
            $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $cek->execute([$username]);
            if ($cek->rowCount() > 0) {
                setFlash('error', 'Username sudah digunakan!');
                header("Location: users.php");
                exit;
            }

            if (empty($password))
                throw new Exception("Password wajib diisi untuk user baru.");

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $username, $hash, $role]);
            setFlash('success', 'User baru berhasil ditambahkan!');
        }
    } catch (Exception $e) {
        setFlash('error', 'Gagal: ' . $e->getMessage());
    }

    header("Location: users.php");
    exit;
}

// --- PROSES HAPUS USER ---
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    // Mencegah Admin menghapus dirinya sendiri
    if ($id == $_SESSION['user_id']) {
        setFlash('error', 'Anda tidak bisa menghapus akun sendiri!');
        header("Location: users.php");
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        setFlash('success', 'User berhasil dihapus.');
    } catch (PDOException $e) {
        setFlash('error', 'Gagal menghapus user.');
    }

    header("Location: users.php");
    exit;
}
?>