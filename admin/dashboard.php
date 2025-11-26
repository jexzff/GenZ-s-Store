<?php
session_start();

// Periksa apakah user sudah login dan role-nya adalah admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

include '../database.php'; // Menggunakan koneksi PDO

$message = '';
$upload_dir = '../uploads/'; // Direktori untuk menyimpan gambar produk

// Pastikan direktori uploads ada
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Logika untuk menambah produk baru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_produk'])) {
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];
    $gambar = $_FILES['gambar'];

    $file_name = '';
    if ($gambar['error'] == UPLOAD_ERR_OK) {
        $file_tmp_name = $gambar['tmp_name'];
        $file_name = basename($gambar['name']);
        $file_destination = $upload_dir . $file_name;

        // Pindahkan file yang diunggah
        if (move_uploaded_file($file_tmp_name, $file_destination)) {
            $message = "Gambar berhasil diunggah.";
        } else {
            $message = "Gagal mengunggah gambar.";
        }
    } else {
        $message = "Kesalahan upload gambar: " . $gambar['error'];
    }

    if ($file_name != '') {
        // Simpan path relatif dari root untuk dipakai di beranda (index.php)
        $db_image_path = 'uploads/' . $file_name;

        try {
            // Coba pakai kolom img terlebih dahulu
            $stmt = $pdo->prepare("INSERT INTO products (name, price, img) VALUES (?, ?, ?)");
            if ($stmt->execute([$nama_produk, $harga, $db_image_path])) {
                $message .= " Produk baru berhasil ditambahkan.";
            } else {
                $message .= " Gagal menambahkan produk.";
            }
        } catch (PDOException $e) {
            try {
                // Fallback jika kolom img tidak ada: coba kolom image_url
                $stmt = $pdo->prepare("INSERT INTO products (name, price, image_url) VALUES (?, ?, ?)");
                if ($stmt->execute([$nama_produk, $harga, $db_image_path])) {
                    $message .= " Produk baru berhasil ditambahkan.";
                } else {
                    $message .= " Gagal menambahkan produk.";
                }
            } catch (PDOException $e2) {
                $message .= " Terjadi kesalahan database: " . $e2->getMessage();
            }
        }
    } else {
        $message .= " Tidak ada gambar yang diunggah.";
    }
}

// Logika untuk menghapus produk
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $produk_id = $_GET['id'];
    try {
        // Ambil nama gambar sebelum menghapus produk
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$produk_id]);
        $produk = $stmt->fetch();
        if ($produk) {
            $path = '';
            if (!empty($produk['img'] ?? '')) {
                $path = $produk['img'];
            } elseif (!empty($produk['image_url'] ?? '')) {
                $path = $produk['image_url'];
            }
            if ($path && strpos($path, 'uploads/') === 0) {
                $localPath = dirname(__DIR__) . '/' . $path;
                if (file_exists($localPath)) {
                    @unlink($localPath); // Hapus file gambar dari server jika lokal
                }
            }
        }

        // Hapus produk dari database
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$produk_id]);
        $message = "Produk berhasil dihapus.";
    } catch (PDOException $e) {
        $message = "Terjadi kesalahan saat menghapus produk: " . $e->getMessage();
    }
}

// Ambil semua data produk dari database untuk ditampilkan
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
    $produk_list = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Gagal mengambil data produk: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - GenZ's Store</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f7fafc;
        }
        .container {
            max-width: 1200px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">GenZ's Store</h1>
            <nav class="space-x-4">
                <a href="../admin_dashboard.php" class="px-4 py-2 bg-gray-800 text-white font-semibold rounded-lg shadow-md hover:bg-gray-900 transition duration-300">Kembali</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8 flex-grow">
        <h2 class="text-3xl font-bold text-gray-800 mb-6 text-center">Dashboard Admin</h2>

        <?php if ($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded-lg" role="alert">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <!-- Form Tambah Produk -->
        <div class="bg-white p-6 rounded-lg shadow-md mb-8">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Tambah Produk Baru</h3>
            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label for="nama_produk" class="block text-gray-700">Nama Produk</label>
                    <input type="text" id="nama_produk" name="nama_produk" required class="w-full border rounded-lg px-3 py-2 mt-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="deskripsi" class="block text-gray-700">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="w-full border rounded-lg px-3 py-2 mt-1 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex space-x-4">
                    <div class="w-1/2">
                        <label for="harga" class="block text-gray-700">Harga</label>
                        <input type="number" id="harga" name="harga" required class="w-full border rounded-lg px-3 py-2 mt-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="w-1/2">
                        <label for="stok" class="block text-gray-700">Stok</label>
                        <input type="number" id="stok" name="stok" required class="w-full border rounded-lg px-3 py-2 mt-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label for="gambar" class="block text-gray-700">Gambar</label>
                    <input type="file" id="gambar" name="gambar" required class="w-full mt-1">
                </div>
                <button type="submit" name="tambah_produk" class="w-full bg-blue-500 text-white font-bold py-2 px-4 rounded-lg shadow-md hover:bg-blue-600 transition duration-300">Tambah Produk</button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Daftar Produk</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">ID</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">Gambar</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">Nama Produk</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">Harga</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">Stok</th>
                            <th class="py-3 px-4 text-left font-semibold text-gray-600 border-b">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produk_list as $produk): ?>
                        <tr>
                            <td class="py-3 px-4 border-b border-gray-200"><?= htmlspecialchars($produk['id']) ?></td>
                            <td class="py-3 px-4 border-b border-gray-200">
                                <?php
                                    $imgPath = '';
                                    if (!empty($produk['img'] ?? '')) {
                                        $imgPath = $produk['img'];
                                    } elseif (!empty($produk['image_url'] ?? '')) {
                                        $imgPath = $produk['image_url'];
                                    }
                                    if ($imgPath) {
                                        // Path disimpan relatif dari root (uploads/...), jadi dari folder admin perlu ../
                                        $src = '../' . ltrim($imgPath, '/');
                                    } else {
                                        $src = 'https://via.placeholder.com/100x100?text=No+Image';
                                    }
                                ?>
                                <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($produk['name']) ?>" class="w-16 h-16 object-cover rounded-lg">
                            </td>
                            <td class="py-3 px-4 border-b border-gray-200"><?= htmlspecialchars($produk['name']) ?></td>
                            <td class="py-3 px-4 border-b border-gray-200">Rp<?= number_format((float)$produk['price'], 0, ',', '.') ?></td>
                            <td class="py-3 px-4 border-b border-gray-200">-</td>
                            <td class="py-3 px-4 border-b border-gray-200">
                                <a href="edit_produk.php?id=<?= $produk['id'] ?>" class="text-blue-500 hover:underline">Edit</a> |
                                <a href="?action=delete&id=<?= $produk['id'] ?>" class="text-red-500 hover:underline" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($produk_list)): ?>
                            <tr>
                                <td colspan="6" class="py-4 text-center text-gray-500">Belum ada produk.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white text-gray-500 text-center py-4 mt-8 shadow-inner">
        <p>&copy; <?php echo date("Y"); ?> GenZ's Store. All rights reserved.</p>
    </footer>

</body>
</html>
