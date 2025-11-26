<?php
// Konfigurasi koneksi database
// Sesuaikan dengan pengaturan di phpMyAdmin / Laragon

// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_NAME', 'genz_store');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Koneksi PDO (rekomendasi)
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}

// Koneksi MySQLi (untuk kompatibilitas dengan kode lama)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Koneksi MySQLi gagal: ' . $conn->connect_error);
}

// Set charset untuk MySQLi
$conn->set_charset(DB_CHARSET);

// Fungsi helper untuk memudahkan debugging
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}