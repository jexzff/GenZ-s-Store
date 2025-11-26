<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    // Normalisasi role agar cocok dengan ENUM di database (user, admin, courier)
    $allowedRoles = ['user', 'admin', 'courier'];
    if (!in_array($role, $allowedRoles, true)) {
        $role = 'user';
    }

    // Validasi input
    if ($username === '' || $password === '' || $confirm === '' || $email === '') {
        $error = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email tidak valid.";
    } elseif ($password !== $confirm) {
        $error = "Konfirmasi password tidak sama.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        try {
            // Cek apakah username atau email sudah ada
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
            ]);
            
            if ($stmt->rowCount() > 0) {
                $error = "Username atau email sudah digunakan. Silakan gunakan yang lain.";
            } else {
                // Hash password untuk disimpan di kolom password_hash (sesuai schema.sql)
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert user baru sesuai struktur tabel: username, email, password_hash, role
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) 
                                     VALUES (:username, :email, :password_hash, :role)");

                $stmt->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':password_hash' => $hashedPassword,
                    ':role' => $role,
                ]);
                
                $success = "Registrasi berhasil! Silakan <a href='login.php' class='text-blue-600 hover:underline'>login</a>.";
            }
        } catch (PDOException $e) {
            // Tampilkan pesan error detail untuk sementara agar mudah debug
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-sm">
        <h2 class="text-2xl font-bold mb-2 text-center">Register</h2>
        <p class="text-xs text-gray-500 text-center mb-4">Buat akun baru untuk melanjutkan.</p>
        <?php if ($error) : ?>
            <p class="text-red-500 text-center mb-4"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($success) : ?>
            <p class="text-green-600 text-center mb-4"><?php echo $success; ?></p>
        <?php endif; ?>
        <form method="POST" action="register.php">
            <div class="mb-4">
                <label for="email" class="block text-gray-700">Email</label>
                <input type="email" id="email" name="email" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <div class="mb-4">
                <label for="username" class="block text-gray-700">Username</label>
                <input type="text" id="username" name="username" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <div class="mb-4">
                <label for="password" class="block text-gray-700">Password</label>
                <input type="password" id="password" name="password" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <div class="mb-4">
                <label for="confirm_password" class="block text-gray-700">Konfirmasi password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full border rounded-lg px-3 py-2 mt-1" required>
            </div>
            <div class="mb-6">
                <label for="role" class="block text-gray-700">Daftar sebagai</label>
                <select id="role" name="role" class="w-full border rounded-lg px-3 py-2 mt-1" required>
                    <option value="user" selected>User (Customer)</option>
                    <option value="admin">Admin</option>
                    <option value="courier">Kurir</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">Register</button>
        </form>
        <p class="text-center mt-4 text-gray-600">Sudah punya akun? <a href="login.php" class="text-blue-500 hover:underline">Login di sini</a></p>
    </div>
</body>
</html>
