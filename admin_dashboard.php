<?php
session_start();
$role = $_SESSION['role'] ?? 'user';
if ($role !== 'admin') { header('Location: index.php'); exit; }
$username = $_SESSION['username'] ?? 'Admin';

// Ambil ringkasan data dasar untuk mengisi statistik
require_once __DIR__ . '/database.php';

$totalProducts     = 0;
$totalOrders       = 0;
$totalUsers        = 0;
$ordersProcessing  = 0;
$ordersShipped     = 0;
$ordersDone        = 0;
$ordersPending     = 0;
$totalRevenue      = 0;
$promoActive       = 0;

// Monitoring tambahan
$topProducts = [];
$lowStock    = [];

if (isset($pdo)) {
    try {
        $totalProducts = (int) ($pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?? 0);
    } catch (Throwable $e) {}

    try {
        $totalOrders = (int) ($pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn() ?? 0);
    } catch (Throwable $e) {}

    try {
        $totalUsers = (int) ($pdo->query("SELECT COUNT(*) FROM users_new")->fetchColumn() ?? 0);
    } catch (Throwable $e) {}

    // Hitung status pesanan
    try {
        $stmt = $pdo->query("SELECT status, COUNT(*) AS total FROM orders GROUP BY status");
        $byStatus = $stmt ? $stmt->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $ordersPending    = (int)($byStatus['pending'] ?? 0);
        $ordersProcessing = (int)($byStatus['paid'] ?? ($byStatus['processing'] ?? 0));
        $ordersShipped    = (int)($byStatus['shipped'] ?? 0);
        $ordersDone       = (int)($byStatus['delivered'] ?? ($byStatus['completed'] ?? 0));
    } catch (Throwable $e) {}

    // Total pendapatan dari pesanan yang sudah dibayar / terkirim / selesai
    try {
        $stmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status IN ('paid','shipped','delivered','completed')");
        $totalRevenue = (float) ($stmt ? $stmt->fetchColumn() : 0);
    } catch (Throwable $e) {}

    // Hitung promo aktif dari tabel banners (banner + slider yang aktif)
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM banners WHERE is_active = 1");
        $promoActive = (int) ($stmt ? $stmt->fetchColumn() : 0);
    } catch (Throwable $e) {}

    // Produk laris berdasarkan order_items
    try {
        $sql = "SELECT oi.name, SUM(oi.qty) AS total_qty
                FROM order_items oi
                GROUP BY oi.name
                ORDER BY total_qty DESC
                LIMIT 5";
        $stmt = $pdo->query($sql);
        $topProducts = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {}

    // Placeholder stok menipis: jika suatu saat ada kolom stok di tabel lain, bisa dihubungkan di sini
}
function formatRupiah($n) { return 'Rp ' . number_format($n,0,',','.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <a href="/genz-store/" class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</a>
        <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 text-xs font-medium">
          <i class="fa-solid fa-user-shield text-[11px]"></i>
          <span>Role: Admin</span>
        </span>
      </div>
      <nav class="flex items-center gap-3 text-sm text-gray-700">
        <span class="hidden sm:inline text-xs text-gray-500">Hi, <?php echo htmlspecialchars($username); ?></span>
        <a href="index.php" class="inline-flex items-center gap-1 px-3 py-1 rounded border border-gray-200 hover:bg-gray-50 transition-colors">
          <i class="fa-solid fa-arrow-left text-xs"></i>
          <span>Kembali ke Toko</span>
        </a>
        <a href="logout.php" class="inline-flex items-center gap-1 text-red-500 hover:text-red-600">
          <i class="fa-solid fa-right-from-bracket text-xs"></i>
          <span>Logout</span>
        </a>
      </nav>
    </div>
  </header>
  <main class="max-w-6xl mx-auto px-4 py-6 space-y-5">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-2 mb-1">
      <div>
        <h1 class="text-xl font-semibold mb-1">Dashboard Admin</h1>
        <p class="text-sm text-gray-600">Pantau performa toko, kelola pesanan, promo, dan konten dari satu halaman.</p>
      </div>
    </div>

    <!-- Panel Atas (KPI) -->
    <section class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4">
      <div class="bg-white rounded-lg shadow-sm p-4">
        <div class="text-xs text-gray-500 mb-1">Total Order</div>
        <div class="text-2xl font-semibold text-gray-900"><?php echo number_format($totalOrders); ?></div>
        <div class="mt-1 text-xs text-gray-400">Semua status</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <div class="text-xs text-gray-500 mb-1">Order Diproses</div>
        <div class="text-xl font-semibold text-gray-900"><?php echo number_format($ordersProcessing); ?></div>
        <div class="mt-1 text-xs text-gray-400">Status paid / processing</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <div class="text-xs text-gray-500 mb-1">Order Dikirim</div>
        <div class="text-xl font-semibold text-gray-900"><?php echo number_format($ordersShipped); ?></div>
        <div class="mt-1 text-xs text-gray-400">Status shipped</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <div class="text-xs text-gray-500 mb-1">Order Selesai</div>
        <div class="text-xl font-semibold text-gray-900"><?php echo number_format($ordersDone); ?></div>
        <div class="mt-1 text-xs text-gray-400">Status delivered / completed</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <div class="text-xs text-gray-500 mb-1">Total Pendapatan</div>
        <div class="text-xl font-semibold text-emerald-600"><?php echo formatRupiah($totalRevenue); ?></div>
        <div class="mt-1 text-xs text-gray-400">Dari order berhasil</div>
      </div>
    </section>

    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="bg-white rounded-lg shadow-sm p-4 flex flex-col justify-between min-h-[120px]">
        <div class="font-semibold mb-2">Ringkasan Toko</div>
        <ul class="text-sm text-gray-700 space-y-1">
          <li>Total Produk: <span class="font-semibold text-gray-900"><?php echo number_format($totalProducts); ?></span></li>
          <li>User Terdaftar: <span class="font-semibold text-gray-900"><?php echo number_format($totalUsers); ?></span></li>
        </ul>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4 flex flex-col justify-between min-h-[120px]">
        <div class="font-semibold mb-2">Status Pesanan</div>
        <ul class="text-sm text-gray-700 space-y-1">
          <li>Menunggu (Pending): <span class="font-semibold text-gray-900"><?php echo number_format($ordersPending); ?></span></li>
          <li>Diproses: <span class="font-semibold text-gray-900"><?php echo number_format($ordersProcessing); ?></span></li>
          <li>Dikirim: <span class="font-semibold text-gray-900"><?php echo number_format($ordersShipped); ?></span></li>
          <li>Selesai: <span class="font-semibold text-gray-900"><?php echo number_format($ordersDone); ?></span></li>
        </ul>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4 flex flex-col justify-between min-h-[120px]">
        <div class="font-semibold mb-2">Promo Aktif</div>
        <ul class="text-sm text-gray-700 space-y-1">
          <li>Banner / Slider Aktif: <span class="font-semibold text-gray-900"><?php echo number_format($promoActive); ?></span></li>
          <li>Halaman Promo &amp; Voucher: <a href="vouchers.php" class="text-blue-600 hover:underline text-xs">Lihat detail</a></li>
        </ul>
      </div>
    </section>

    <!-- Quick Actions -->
    <section class="bg-white rounded-lg shadow-sm p-4">
      <div class="flex items-center justify-between mb-3">
        <div class="font-semibold">Quick Actions</div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        <div class="space-y-2">
          <div class="text-gray-800 font-medium mb-1">Produk</div>
          <a href="manage_products.php" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-box-open text-xs text-gray-700"></i>
              <span>Kelola Produk</span>
            </span>
          </a>
        </div>
        <div class="space-y-2">
          <div class="text-gray-800 font-medium mb-1">Pesanan &amp; Pembayaran</div>
          <a href="manage_orders.php" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-receipt text-xs text-gray-700"></i>
              <span>Kelola Pesanan</span>
            </span>
          </a>
          <a href="manage_orders.php?status=pending" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-credit-card text-xs text-gray-700"></i>
              <span>Verifikasi Pembayaran</span>
            </span>
          </a>
          <a href="vouchers.php" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-ticket-simple text-xs text-gray-700"></i>
              <span>Tambah Promo / Voucher</span>
            </span>
          </a>
        </div>
        <div class="space-y-2">
          <div class="text-gray-800 font-medium mb-1">Branding &amp; Tampilan</div>
          <a href="manage_banner.php" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-rectangle-ad text-xs text-gray-700"></i>
              <span>Kelola Banner</span>
            </span>
          </a>
          <a href="manage_slider.php" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors h-10">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-sliders text-xs text-gray-700"></i>
              <span>Kelola Slider</span>
            </span>
          </a>
        </div>
      </div>
    </section>

    <!-- Monitoring & Konten -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <!-- Monitoring -->
      <div class="bg-white rounded-lg shadow-sm p-4 space-y-3">
        <div class="flex items-center justify-between">
          <div class="font-semibold">Monitoring</div>
          <span class="text-[11px] text-gray-400">Grafik penjualan &amp; order</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-gray-600">
          <div class="border border-dashed border-gray-200 rounded-md h-32 flex flex-col items-center justify-center bg-gray-50">
            <span class="font-medium mb-1">Grafik Order</span>
            <span class="text-[11px] text-gray-400">Slot line chart harian (next step)</span>
          </div>
          <div class="border border-dashed border-gray-200 rounded-md h-32 flex flex-col items-center justify-center bg-gray-50">
            <span class="font-medium mb-1">Grafik Penjualan</span>
            <span class="text-[11px] text-gray-400">Slot bar chart pendapatan (next step)</span>
          </div>
        </div>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs text-gray-700">
          <div>
            <div class="font-semibold mb-1">Produk Laris</div>
            <?php if (empty($topProducts)): ?>
              <p class="text-[11px] text-gray-400">Belum ada data penjualan.</p>
            <?php else: ?>
              <ul class="space-y-1">
                <?php foreach ($topProducts as $tp): ?>
                  <li class="flex justify-between">
                    <span class="truncate max-w-[140px]"><?php echo htmlspecialchars($tp['name']); ?></span>
                    <span class="font-semibold"><?php echo (int)$tp['total_qty']; ?>x</span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
          <div>
            <div class="font-semibold mb-1">Stok Menipis</div>
            <p class="text-[11px] text-gray-400">Belum ada tracking stok di database baru. Bisa dihubungkan ke tabel stok nanti.</p>
          </div>
        </div>
      </div>

      <!-- Konten & Branding -->
      <div class="bg-white rounded-lg shadow-sm p-4 space-y-3">
        <div class="flex items-center justify-between">
          <div class="font-semibold">Konten &amp; Branding</div>
          <span class="text-[11px] text-gray-400">Banner, slider, review, komplain</span>
        </div>
        <div class="border border-dashed border-gray-200 rounded-md h-32 flex flex-col items-center justify-center bg-gray-50 mb-3">
          <span class="font-medium mb-1">Preview Banner / Slider</span>
          <span class="text-[11px] text-gray-400">Area pratinjau konten (bisa diisi gambar aktif)</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
          <a href="manage_banner.php" class="flex items-center justify-between px-3 py-2 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-rectangle-ad text-xs text-gray-700"></i>
              <span>Banner</span>
            </span>
          </a>
          <a href="manage_slider.php" class="flex items-center justify-between px-3 py-2 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-sliders text-xs text-gray-700"></i>
              <span>Slider</span>
            </span>
          </a>
          <a href="manage_reviews.php" class="flex items-center justify-between px-3 py-2 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-comments text-xs text-gray-700"></i>
              <span>Review</span>
            </span>
          </a>
          <a href="support_center.php" class="flex items-center justify-between px-3 py-2 rounded-md bg-gray-100 hover:bg-gray-200 transition-colors">
            <span class="inline-flex items-center gap-2">
              <i class="fa-solid fa-headset text-xs text-gray-700"></i>
              <span>Komplain</span>
            </span>
          </a>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
