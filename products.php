<?php
session_start();
require_once __DIR__ . '/config.php';

// Ambil semua produk (hanya yang aktif) urut terbaru
$products = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY created_at DESC, id DESC");
        $products = $stmt->fetchAll();
    } catch (Throwable $e) {
        $products = [];
    }
}

function formatRupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

include __DIR__ . '/header.php';
?>

<div class="bg-gray-50 min-h-screen">
  <div class="max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Semua Produk</h1>
        <p class="text-sm text-gray-600 mt-1">Lihat seluruh produk GenZ's Store beserta detailnya.</p>
      </div>
    </div>

    <?php if (empty($products)): ?>
      <div class="bg-white rounded-lg shadow-sm p-8 text-center text-gray-500">
        Belum ada produk yang tersedia.
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($products as $p): ?>
          <?php
            $img = '';
            if (!empty($p['img'] ?? '')) {
                $img = $p['img'];
            } elseif (!empty($p['image_url'] ?? '')) {
                $img = $p['image_url'];
            }

            $basePrice  = (float)($p['price'] ?? 0);
            $compare    = isset($p['compare_price']) ? (float)$p['compare_price'] : 0;
            $discount   = isset($p['discount_price']) ? (float)$p['discount_price'] : 0;
            $category   = $p['category_slug'] ?? 'all';
            $stock      = (int)($p['stock'] ?? 0);
            $status     = $p['status'] ?? 'active';
            $isFeatured = !empty($p['is_featured'] ?? 0);
            $isRecom    = !empty($p['is_recommended'] ?? 0);
            $isPreorder = !empty($p['is_preorder'] ?? 0);
          ?>

          <div class="bg-white rounded-lg shadow-sm overflow-hidden flex flex-col">
            <a href="product.php?id=<?= (int)$p['id']; ?>" class="block bg-gray-50">
              <?php if ($img): ?>
                <img src="<?= htmlspecialchars($img); ?>" alt="<?= htmlspecialchars($p['name'] ?? ''); ?>" class="w-full h-52 object-cover">
              <?php else: ?>
                <div class="w-full h-52 flex items-center justify-center text-gray-400 text-sm">
                  Tidak ada gambar
                </div>
              <?php endif; ?>
            </a>

            <div class="flex-1 p-4 flex flex-col">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <h2 class="text-sm font-semibold text-gray-900 line-clamp-2 mb-1">
                    <a href="product.php?id=<?= (int)$p['id']; ?>" class="hover:text-indigo-600">
                      <?= htmlspecialchars($p['name'] ?? ''); ?>
                    </a>
                  </h2>
                  <div class="text-[11px] text-gray-500 flex flex-wrap gap-2">
                    <?php if (!empty($p['sku'] ?? '')): ?>
                      <span>SKU: <?= htmlspecialchars($p['sku']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($category)): ?>
                      <span>Kategori: <?= htmlspecialchars($category); ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="text-right">
                  <div class="text-xs mb-1">
                    <?php if ($status === 'active'): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-green-50 text-green-700 text-[10px]">Aktif</span>
                    <?php else: ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 text-[10px]">Nonaktif</span>
                    <?php endif; ?>
                  </div>
                  <div class="text-[11px] text-gray-500">
                    Stok: <span class="font-semibold <?= $stock <= 5 ? 'text-red-600' : 'text-gray-900'; ?>"><?= $stock; ?> pcs</span>
                  </div>
                </div>
              </div>

              <div class="mt-3">
                <div class="flex items-baseline gap-2">
                  <span class="text-lg font-bold text-indigo-600"><?= formatRupiah($basePrice); ?></span>
                  <?php if ($compare > 0 && $compare > $basePrice): ?>
                    <span class="text-xs text-gray-400 line-through"><?= formatRupiah($compare); ?></span>
                  <?php endif; ?>
                  <?php if ($discount > 0 && $discount < $basePrice): ?>
                    <span class="text-xs text-emerald-600 font-medium">Diskon: <?= formatRupiah($discount); ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <?php if (!empty($p['description'] ?? '')): ?>
                <p class="mt-3 text-xs text-gray-600 line-clamp-3">
                  <?= htmlspecialchars($p['description']); ?>
                </p>
              <?php endif; ?>

              <div class="mt-3 flex flex-wrap gap-1 text-[10px]">
                <?php if ($isFeatured): ?>
                  <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">Unggulan</span>
                <?php endif; ?>
                <?php if ($isRecom): ?>
                  <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700">Rekomendasi</span>
                <?php endif; ?>
                <?php if ($isPreorder): ?>
                  <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">Pre-order</span>
                <?php endif; ?>
              </div>

              <div class="mt-4 flex items-center justify-between">
                <a href="product.php?id=<?= (int)$p['id']; ?>" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">Lihat Detail</a>
                <form method="post" action="cart.php" class="ml-2">
                  <input type="hidden" name="product_id" value="<?= (int)$p['id']; ?>">
                  <input type="hidden" name="quantity" value="1">
                  <button type="submit" name="add_to_cart" class="inline-flex items-center px-3 py-1.5 rounded-md bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">
                    <i class="fas fa-shopping-cart mr-1"></i> Keranjang
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
