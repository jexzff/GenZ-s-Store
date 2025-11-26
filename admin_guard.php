<?php
// Guard global untuk role admin: paksa ke halaman dashboard admin
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['username']);
$role = $_SESSION['role'] ?? 'user';

// Halaman yang tidak perlu / tidak boleh di-redirect
$current = basename($_SERVER['PHP_SELF']);
$skipRedirect = [
    'admin_dashboard.php',
    'manage_products.php',
    'index.php',
    'login.php',
    'logout.php',
    'register.php',
];

if ($isLoggedIn && $role === 'admin' && !in_array($current, $skipRedirect, true)) {
    header('Location: admin_dashboard.php');
    exit;
}
