<?php
session_start();
require_once 'config.php';

function formatRupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

try {
    // Ambil detail produk, alias kolom agar kompatibel dengan struktur lama
    // image   -> COALESCE(img, image_url)
    // old_price -> COALESCE(compare_price, price)
    // category -> category_slug
    $stmt = $pdo->prepare("SELECT *, COALESCE(img, image_url) AS image, COALESCE(compare_price, price) AS old_price, category_slug AS category FROM products WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => $_GET['id']]);

    $product = $stmt->fetch();

    if (!$product) {
        header('Location: 404.php');
        exit;
    }

    // Hitung diskon jika ada (old_price sudah di-alias dari compare_price / price)
    $discount = ($product['old_price'] ?? 0) > 0
        ? round((($product['old_price'] - $product['price']) / $product['old_price']) * 100)
        : 0;
    
    // Inisialisasi cart jika belum ada
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Handle add to cart
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
        $product_id = (int)$_GET['id'];
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'quantity' => $quantity
            ];
        }
        
        // Redirect ke halaman cart atau refresh halaman
        header('Location: cart.php');
        exit;
    }
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

include 'header.php';
?>

<div class="min-h-screen flex items-center justify-center px-3 md:px-6 lg:px-10 py-6 md:py-10 bg-gray-50">
  <div class="w-full max-w-6xl bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="grid grid-cols-1 lg:grid-cols-[1.1fr,1.3fr]">
      <!-- Gambar Produk -->
      <div class="flex items-center justify-center p-6 md:p-8 lg:p-10 bg-gray-50">
        <div class="w-full max-w-md aspect-square flex items-center justify-center p-6 bg-white rounded-2xl border border-gray-100">
          <img src="<?= htmlspecialchars($product['image']); ?>" 
               alt="<?= htmlspecialchars($product['name']); ?>" 
               class="max-h-full max-w-full object-contain">
        </div>
      </div>

      <!-- Info Produk -->
      <div class="p-6 md:p-8 lg:p-10 flex flex-col gap-6">
        <div class="flex items-start justify-between gap-4">
          <div>
            <a href="index.php#belanja" class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1 mb-1">&larr; Kembali</a>
            <p class="text-[11px] uppercase tracking-[0.2em] text-gray-500 mb-1"><?= htmlspecialchars($product['category'] ?? 'Produk'); ?></p>
            <h1 class="text-2xl md:text-3xl font-bold leading-snug text-gray-900"><?= htmlspecialchars($product['name']); ?></h1>
          </div>
          <div class="flex flex-col items-end gap-1">
            <span class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-700 px-3 py-1 text-[11px] font-medium border border-emerald-100">Stok Tersedia</span>
            <div class="flex items-center gap-1 text-xs text-amber-500 mt-1">
              <span>★★★★★</span>
              <span class="text-[11px] text-gray-500">(120+ ulasan)</span>
            </div>
          </div>
        </div>

        <!-- Harga -->
        <div class="flex flex-col gap-2">
          <div class="flex items-baseline gap-3">
            <span class="text-2xl md:text-3xl font-semibold text-red-600"><?= formatRupiah($product['price']); ?></span>
            <?php if (!empty($product['old_price']) && $product['old_price'] > $product['price']): ?>
              <span class="text-sm text-gray-400 line-through"><?= formatRupiah($product['old_price']); ?></span>
            <?php endif; ?>
          </div>
          <p class="text-xs text-emerald-600 font-medium">Gratis ongkir ke beberapa kota &amp; garansi barang asli.</p>
        </div>

        <!-- Deskripsi singkat + info layanan -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
          <div class="space-y-2">
            <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>
          </div>
          <div class="space-y-2">
            <div class="flex items-center gap-3 p-3 rounded-xl bg-blue-50 border border-blue-100">
              <div class="h-8 w-8 rounded-full bg-blue-600/10 flex items-center justify-center text-blue-600 text-xs font-semibold">24H</div>
              <div>
                <p class="text-xs font-semibold text-gray-900">Pengiriman Cepat</p>
                <p class="text-[11px] text-gray-600">Pesanan diproses maksimal 1x24 jam di hari kerja.</p>
              </div>
            </div>
            <div class="flex items-center gap-3 p-3 rounded-xl bg-emerald-50 border border-emerald-100">
              <div class="h-8 w-8 rounded-full bg-emerald-600/10 flex items-center justify-center text-emerald-600 text-xs font-semibold">✓</div>
              <div>
                <p class="text-xs font-semibold text-gray-900">Garansi Kepuasan</p>
                <p class="text-[11px] text-gray-600">Barang cacat/rusak bisa retur sesuai ketentuan toko.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Detail produk sederhana -->
        <div class="border-t border-gray-100 pt-4 mt-2">
          <h2 class="text-sm font-semibold text-gray-900 mb-2">Detail Produk</h2>
          <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm text-gray-700">
            <div class="flex flex-col gap-0.5">
              <dt class="text-[11px] font-medium text-gray-500 uppercase tracking-wide">Kategori</dt>
              <dd class="text-gray-800"><?= htmlspecialchars($product['category'] ?? '-'); ?></dd>
            </div>
            <?php if (!empty($product['sku'])): ?>
            <div class="flex flex-col gap-0.5">
              <dt class="text-[11px] font-medium text-gray-500 uppercase tracking-wide">SKU</dt>
              <dd class="text-gray-800"><?= htmlspecialchars($product['sku']); ?></dd>
            </div>
            <?php endif; ?>
            <?php if (!empty($product['size_info'])): ?>
            <div class="flex flex-col gap-0.5">
              <dt class="text-[11px] font-medium text-gray-500 uppercase tracking-wide">Ukuran / Varian</dt>
              <dd class="text-gray-800"><?= nl2br(htmlspecialchars($product['size_info'])); ?></dd>
            </div>
            <?php endif; ?>
            <div class="flex flex-col gap-0.5">
              <dt class="text-[11px] font-medium text-gray-500 uppercase tracking-wide">Stok</dt>
              <dd class="text-gray-800"><?= (int)($product['stock'] ?? 0); ?> pcs</dd>
            </div>
          </dl>
        </div>

        <!-- Tombol aksi -->
        <div class="mt-4 flex flex-wrap items-center gap-3">
          <form method="post" class="inline-flex">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" name="add_to_cart" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 shadow-sm">
              Tambah ke Keranjang
            </button>
          </form>
          <a href="products.php" class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 text-gray-800 text-sm font-medium hover:bg-gray-50">
            Lihat Produk Lain
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Quick View -->
<div id="quickViewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center border-b pb-3">
            <h3 class="text-xl font-bold text-gray-900">Quick View</h3>
            <button onclick="closeQuickView()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <div class="mt-4" id="quickViewContent">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script>
// Function to open quick view modal
function openQuickView(productId) {
    // Show loading state
    document.getElementById('quickViewContent').innerHTML = '<div class="flex justify-center items-center h-64"><i class="fas fa-spinner fa-spin text-4xl text-indigo-600"></i></div>';
    
    // Show modal
    document.getElementById('quickViewModal').classList.remove('hidden');
    
    // Fetch product details
    fetch(`get_product.php?id=${productId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('quickViewContent').innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('quickViewContent').innerHTML = '<div class="text-red-500 text-center p-4">Gagal memuat detail produk. Silakan coba lagi.</div>';
        });
}

// Function to close quick view modal
function closeQuickView() {
    document.getElementById('quickViewModal').classList.add('hidden');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('quickViewModal');
    if (event.target == modal) {
        modal.classList.add('hidden');
    }
}
</script>

<?php include 'footer.php'; ?>