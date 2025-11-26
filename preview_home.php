<?php
session_start();
// Hanya boleh diakses admin sebagai preview
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

// Ambil banner aktif (type banner atau slider)
$banners = [];
try {
    $stmt = $pdo->query("SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC, id DESC");
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $banners = [];
}

// Ambil produk terbaru
$products = [];
try {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC, id DESC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        if (empty($row['image_url'] ?? '') && !empty($row['img'] ?? '')) {
            $row['image_url'] = $row['img'];
        }
        $products[] = $row;
    }
} catch (Throwable $e) {
    $products = [];
}

function formatRupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Preview Beranda Toko - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-inter min-h-screen">
  <!-- Navbar khusus admin: profil + tombol kembali dashboard -->
  <header class="bg-white shadow-sm sticky top-0 z-20">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <div class="flex items-center gap-2">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 text-[11px] font-medium">Admin Preview</span>
      </div>
      <div class="flex items-center gap-3">
        <?php $adminName = htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>
        <div class="hidden sm:flex items-center gap-2 text-sm text-gray-700">
          <span class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-semibold"><?php echo strtoupper(substr($adminName,0,2)); ?></span>
          <div class="flex flex-col leading-tight">
            <span class="font-medium"><?php echo $adminName; ?></span>
            <span class="text-[11px] text-gray-500">Role: Admin</span>
          </div>
        </div>
        <a href="admin_dashboard.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali ke Dashboard</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 py-6 space-y-6">
    <section class="mb-2">
      <h1 class="text-xl font-semibold text-gray-900">Preview Beranda Toko</h1>
      <p class="text-sm text-gray-600">Halaman ini <span class="font-semibold">khusus admin</span> untuk mengecek tampilan slider dan produk di beranda, tanpa fitur checkout atau keranjang.</p>
    </section>

    <!-- Banner / Slider Preview -->
    <section class="bg-white rounded-lg shadow-sm p-4">
      <h2 class="text-sm font-semibold mb-3">Banner / Slider Aktif</h2>
      <?php if (empty($banners)): ?>
        <p class="text-sm text-gray-500">Belum ada banner atau slider aktif.</p>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <?php foreach ($banners as $b): ?>
            <div class="border rounded-lg overflow-hidden bg-gray-50">
              <?php if (!empty($b['image_url'])): ?>
                <img src="<?php echo htmlspecialchars($b['image_url']); ?>" alt="<?php echo htmlspecialchars($b['title'] ?? ''); ?>" class="w-full h-40 object-cover">
              <?php endif; ?>
              <div class="px-3 py-2 text-sm">
                <div class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($b['title'] ?? ''); ?></div>
                <div class="text-xs text-gray-500 mt-1 flex justify-between">
                  <span>Type: <?php echo htmlspecialchars($b['type'] ?? ''); ?></span>
                  <span>Status: <?php echo !empty($b['is_active']) ? 'Aktif' : 'Nonaktif'; ?></span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Produk Preview: layout kartu disamakan dengan beranda customer -->
    <section id="belanja" class="py-6 px-0 bg-transparent">
      <div class="container mx-auto px-0">
        <h3 class="text-3xl font-bold text-center mb-8 fade-in">Preview Katalog Produk</h3>
        <?php if (empty($products)): ?>
          <p class="text-sm text-gray-500 text-center">Belum ada produk yang dapat ditampilkan.</p>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($products as $p): ?>
              <div class="bg-white rounded shadow p-4 flex flex-col items-stretch">
                <div class="w-full h-64 bg-white flex items-center justify-center mb-3 overflow-hidden">
                  <img src="<?php echo htmlspecialchars($p['image_url'] ?? 'https://via.placeholder.com/600x400'); ?>" alt="<?php echo htmlspecialchars($p['name'] ?? ''); ?>" class="max-h-full w-auto object-contain">
                </div>
                <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($p['name'] ?? ''); ?></h3>
                <p class="text-red-600 font-bold mb-1"><?php echo formatRupiah($p['price'] ?? 0); ?></p>
                <p class="text-[11px] text-gray-500 mb-2">Stok: <?php echo (int)($p['stock'] ?? 0); ?> pcs | Status: <?php echo htmlspecialchars($p['status'] ?? 'active'); ?></p>
                <?php if (!empty($p['description'] ?? '')): ?>
                  <p class="text-xs text-gray-500 line-clamp-2"><?php echo htmlspecialchars($p['description']); ?></p>
                <?php endif; ?>
                <!-- Tidak ada tombol Add to Cart / keranjang di mode admin preview -->
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>
