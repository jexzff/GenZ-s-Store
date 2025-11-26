<?php
session_start();
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user) {
            // Verifikasi password menggunakan kolom password_hash (sesuai schema.sql)
            $hash = $user['password_hash'] ?? '';
            if ($hash && password_verify($password, $hash)) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;

                // Routing berdasarkan role: admin -> admin_dashboard, courier -> courier_dashboard, lainnya -> user_dashboard
                $role = $user['role'] ?? 'user';
                if ($role === 'admin') {
                    $redirect = 'admin_dashboard.php';
                } elseif ($role === 'courier') {
                    $redirect = 'courier_dashboard.php';
                } else {
                    $redirect = 'user_dashboard.php';
                }

                header("Location: " . $redirect);
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    } catch (PDOException $e) {
        $error = "Terjadi kesalahan. Silakan coba lagi nanti.";
        // $error = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-sm">
        <h2 class="text-2xl font-bold mb-2 text-center">Login</h2>
        <p class="text-xs text-gray-500 text-center mb-4">Masuk dengan username dan password untuk melanjutkan.</p>
        <?php if ($error) : ?>
            <p class="text-red-500 text-center mb-4"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form action="login.php" method="post">
            <div class="mb-4">
                <label for="username" class="block text-gray-700">Username</label>
                <input type="text" id="username" name="username" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700">Password</label>
                <input type="password" id="password" name="password" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">Login</button>
        </form>
        <p class="text-center mt-4 text-gray-600">Belum punya akun? <a href="register.php" class="text-blue-500 hover:underline">Daftar sekarang</a></p>
    </div>
</body>
</html>