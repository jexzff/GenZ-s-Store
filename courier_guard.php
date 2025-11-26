<?php
// Guard global untuk role kurir: paksa ke halaman jobdesk kurir
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['username']);
$role = $_SESSION['role'] ?? 'user';

// Halaman yang tidak perlu / tidak boleh di-redirect
$current = basename($_SERVER['PHP_SELF']);
$skipRedirect = [
    'courier_dashboard.php',
    'login.php',
    'logout.php',
    'register.php',
];

if ($isLoggedIn && $role === 'courier' && !in_array($current, $skipRedirect, true)) {
    header('Location: courier_dashboard.php');
    exit;
}
