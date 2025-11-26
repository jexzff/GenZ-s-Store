<?php
session_start();
require_once 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid product ID');
}

try {
    // Ambil detail produk dari database dengan alias agar kompatibel dengan struktur lama
    $stmt = $pdo->prepare("SELECT *, COALESCE(img, image_url) AS image, COALESCE(compare_price, price) AS old_price, category_slug AS category FROM products WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => $_GET['id']]);
    $product = $stmt->fetch();

    if (!$product) {
        die('Produk tidak ditemukan');
    }

    // Hitung diskon jika ada (old_price sudah di-alias dari compare_price / price)
    $discount = ($product['old_price'] ?? 0) > 0
        ? round((($product['old_price'] - $product['price']) / $product['old_price']) * 100)
        : 0;
    
    // Tampilkan detail produk dalam format HTML
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Product Images -->
        <div class="space-y-4">
            <div class="bg-white p-4 rounded-lg border border-gray-200">
                <img src="<?= htmlspecialchars($product['image']) ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>"
                     class="w-full h-64 object-contain">
            </div>
            <div class="grid grid-cols-4 gap-2">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="bg-white p-2 rounded border border-gray-200 cursor-pointer hover:border-indigo-500">
                        <img src="<?= htmlspecialchars($product['image']) ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>"
                             class="w-full h-16 object-cover">
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Product Info -->
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                <?= htmlspecialchars($product['name']) ?>
            </h1>
            
            <div class="mt-2">
                <div class="flex items-center">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fas fa-star text-yellow-400"></i>
                    <?php endfor; ?>
                    <span class="text-gray-500 text-sm ml-2">(<?= rand(10, 100) ?> ulasan)</span>
                </div>
                <span class="text-green-600 text-sm font-medium mt-1 block">
                    <i class="fas fa-check-circle"></i> Stok Tersedia
                </span>
            </div>

            <!-- Price -->
            <div class="mt-4">
                <span class="text-2xl font-bold text-indigo-600">
                    <?= formatRupiah($product['price']) ?>
                </span>
                <?php if ($discount > 0): ?>
                    <span class="ml-3 text-sm text-gray-500 line-through">
                        <?= formatRupiah($product['old_price']) ?>
                    </span>
                    <span class="ml-2 px-2 py-1 text-xs font-semibold text-white bg-red-500 rounded">
                        Hemat <?= $discount ?>%
                    </span>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="mt-4 text-gray-600 text-sm">
                <?= nl2br(htmlspecialchars($product['description'])) ?>
            </div>

            <!-- Add to Cart Form -->
            <form class="mt-6" method="post" action="add_to_cart.php">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <div class="flex items-center space-x-4">
                    <div class="flex items-center border border-gray-300 rounded-md">
                        <button type="button" class="w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-100">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="number" name="quantity" value="1" min="1" max="10" 
                               class="w-16 text-center border-0 focus:ring-0">
                        <button type="button" class="w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-100">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <button type="submit" name="add_to_cart" 
                            class="flex-1 bg-indigo-600 border border-transparent rounded-md py-3 px-6 flex items-center justify-center text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        Masukkan Keranjang
                    </button>
                </div>
            </form>

            <!-- Product Meta -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="space-y-2">
                    <div class="flex items-center">
                        <span class="text-gray-500 w-32">Kategori</span>
                        <span class="text-gray-900"><?= htmlspecialchars($product['category'] ?? 'Elektronik') ?></span>
                    </div>
                    <div class="flex items-center">
                        <span class="text-gray-500 w-32">Berat</span>
                        <span class="text-gray-900">500 gram</span>
                    </div>
                    <div class="flex items-center">
                        <span class="text-gray-500 w-32">Kondisi</span>
                        <span class="text-green-600 font-medium">Baru</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
} catch (PDOException $e) {
    echo '<div class="text-red-500">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

function formatRupiah($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
}
?>
