<?php
// Koneksi ke database
$servername = "localhost";
$username = "root"; // default Laragon
$password = "";     // default Laragon kosong
$dbname = "genz_store";

$conn = new mysqli($servername, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Ambil data dari form dengan aman
$name = $_POST['name'];
$comment = $_POST['comment'];

// Simpan ke tabel pakai prepared statement
$stmt = $conn->prepare("INSERT INTO comments (name, comment) VALUES (?, ?)");
$stmt->bind_param("ss", $name, $comment);

if ($stmt->execute()) {
    echo "Komentar berhasil disimpan!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
