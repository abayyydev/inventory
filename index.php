<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        // Set SweetAlert success di session untuk ditampilkan di dashboard
        setFlash('success', 'Selamat datang, ' . $user['nama']);
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory Service AC</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-slate-100 h-screen flex items-center justify-center p-4 font-sans">

    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-sm border border-slate-200">
        <div class="text-center mb-8">
            <div
                class="bg-blue-600 text-white w-12 h-12 rounded-lg flex items-center justify-center mx-auto mb-3 shadow-lg shadow-blue-200">
                <span class="text-xl font-bold">AC</span>
            </div>
            <h2 class="text-2xl font-bold text-slate-800">Inventory System</h2>
            <p class="text-slate-500 text-sm">Masuk untuk mengelola stok</p>
        </div>

        <form method="POST" action="">
            <div class="mb-4">
                <label class="block text-slate-600 text-sm font-bold mb-2">Username</label>
                <input type="text" name="username" required
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50"
                    placeholder="admin">
            </div>
            <div class="mb-6">
                <label class="block text-slate-600 text-sm font-bold mb-2">Password</label>
                <input type="password" name="password" required
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-slate-50"
                    placeholder="••••••">
            </div>
            <button type="submit"
                class="w-full bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 transition duration-300 shadow-lg shadow-blue-200">
                Masuk Sistem
            </button>
        </form>

        <p class="text-center text-xs text-slate-400 mt-6">© 2024 Service AC Inventory</p>
    </div>

    <?php if (isset($error)): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal Masuk',
                text: '<?php echo $error; ?>',
                confirmButtonColor: '#2563EB'
            });
        </script>
    <?php endif; ?>

</body>

</html>