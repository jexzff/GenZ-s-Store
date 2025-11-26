<?php

// Konfigurasi database
$host = 'localhost';
$dbname = 'genz_store'; // Nama database
$username = 'root'; // Nama pengguna default Laragon
$password = ''; // Kata sandi default Laragon (kosong)

try {
    // Buat koneksi PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);

    // Set mode error PDO ke exception agar error dapat ditangkap
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set mode fetch default ke asosiatif
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Jika koneksi gagal, hentikan skrip dan tampilkan pesan error
    die("Koneksi gagal: " . $e->getMessage());
}

?>