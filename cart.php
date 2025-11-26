<?php
session_start();
require_once __DIR__ . '/courier_guard.php';
$cart = $_SESSION['cart'] ?? [];
$saved = $_SESSION['saved'] ?? [];

// Handle checkout selection (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'go_checkout') {
  $selected = $_POST['selected_ids'] ?? [];
  if (is_array($selected) && !empty($selected)) {
    $selected = array_map('strval', $selected);
    $checkoutCart = [];
    foreach ($cart as $key => $item) {
      if (in_array((string)$key, $selected, true)) {
        $checkoutCart[$key] = $item;
      }
    }
    if (!empty($checkoutCart)) {
      $_SESSION['checkout_cart'] = $checkoutCart;
      header('Location: checkout.php');
      exit;
    }
  }
  // jika tidak ada yang dipilih, kembali ke cart tanpa perubahan
  header('Location: cart.php');
  exit;
}

// Handle simple actions: increase, decrease, remove, clear
$action = $_GET['action'] ?? null;
$id = isset($_GET['id']) ? (string)$_GET['id'] : null;
if ($action && $id) {
  if (isset($cart[$id])) {
    if ($action === 'inc') {
      $cart[$id]['qty'] = min(99, (int)$cart[$id]['qty'] + 1);
    } elseif ($action === 'dec') {
      $cart[$id]['qty'] = max(1, (int)$cart[$id]['qty'] - 1);
    } elseif ($action === 'remove') {
      unset($cart[$id]);
    } elseif ($action === 'save') {
      // move item to saved list
      $item = $cart[$id];
      unset($cart[$id]);
      $saved[$id] = $item;
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['saved'] = $saved;
    header('Location: cart.php');
    exit;
  }
}
if ($action === 'clear') {
  $_SESSION['cart'] = [];
  header('Location: cart.php');
  exit;
}

// Handle restore saved item
if ($action === 'restore' && $id && isset($saved[$id])) {
  $item = $saved[$id]; unset($saved[$id]);
  if (isset($cart[$id])) { $cart[$id]['qty'] += $item['qty'] ?? 1; } else { $cart[$id] = $item; }
  $_SESSION['cart'] = $cart; $_SESSION['saved'] = $saved;
  header('Location: cart.php'); exit;
}

// Voucher & shipping (simple placeholders)
$applied_voucher = $_SESSION['applied_voucher'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['voucher'])) {
    $code = strtoupper(trim($_POST['voucher']));
    if ($code === 'DISKON10') { $_SESSION['applied_voucher'] = ['code'=>$code,'type'=>'percent','value'=>10]; }
    elseif ($code === 'HEMAT20') { $_SESSION['applied_voucher'] = ['code'=>$code,'type'=>'percent','value'=>20]; }
    else { $_SESSION['applied_voucher'] = null; }
    header('Location: cart.php'); exit;
  }
  if (isset($_POST['shipping_city'], $_POST['shipping_courier'])) {
    $_SESSION['shipping_city'] = $_POST['shipping_city'];
    $_SESSION['shipping_courier'] = $_POST['shipping_courier'];
    header('Location: cart.php'); exit;
  }
  if (isset($_POST['buyer_note'])) {
    $_SESSION['buyer_note'] = trim($_POST['buyer_note']);
    header('Location: cart.php'); exit;
  }
}

function format_price($v) { return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
$total = 0;
foreach ($cart as $item) { $total += ($item['price'] ?? 0) * ($item['qty'] ?? 1); }

// shipping cost (placeholder)
$shipping_city = $_SESSION['shipping_city'] ?? '';
$shipping_courier = $_SESSION['shipping_courier'] ?? '';
$shipping_cost = 0;
if ($shipping_city && $shipping_courier) {
  $base = 15000; // base
  if ($shipping_courier === 'jne') $base = 14000;
  if ($shipping_courier === 'pos') $base = 12000;
  if ($shipping_courier === 'sicepat') $base = 16000;
  $shipping_cost = $base + (count($cart) * 2000);
}

// voucher discount
$discount = 0;
if (!empty($_SESSION['applied_voucher'])) {
  $v = $_SESSION['applied_voucher'];
  if ($v['type'] === 'percent') { $discount = round(($v['value'] / 100) * $total); }
}

// Biaya layanan: 10% dari (total - diskon) dengan minimum 10.000 dan maksimum 200.000
$base_for_service = max(0, $total - $discount);
$service_fee = (int) round(0.1 * $base_for_service);
$service_fee = max(10000, min(200000, $service_fee));
$grand_total = $base_for_service + $service_fee + $shipping_cost;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Keranjang - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/genz-store/" class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</a>
      <div class="flex items-center gap-3">
        <a href="index.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
        <a href="/genz-store/" class="text-sm text-blue-600 hover:underline">Lanjut Belanja</a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Keranjang Belanja</h1>

    <?php if (empty($cart)): ?>
      <div class="bg-white rounded shadow p-6 text-center">
        <p class="text-gray-600">Keranjang Anda masih kosong.</p>
        <a href="/genz-store/" class="inline-block mt-4 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Mulai Belanja</a>
      </div>
    <?php else: ?>
      <form method="post" action="cart.php" class="space-y-6">
        <input type="hidden" name="action" value="go_checkout">
        <div class="space-y-4">
          <?php foreach ($cart as $ci): 
            $line = ($ci['price'] ?? 0) * ($ci['qty'] ?? 1);
          ?>
            <div class="bg-white rounded shadow p-4 flex items-center gap-4 transition duration-200 ease-out hover:shadow-lg hover:-translate-y-0.5">
              <div>
                <input
                  type="checkbox"
                  name="selected_ids[]"
                  value="<?php echo htmlspecialchars($ci['id']); ?>"
                  class="w-4 h-4 text-blue-600 rounded border-gray-300 cart-select-item"
                  data-price="<?php echo (float)($ci['price'] ?? 0); ?>"
                  data-qty="<?php echo (int)($ci['qty'] ?? 1); ?>"
                  checked>
              </div>
              <?php if (!empty($ci['img'])): ?>
                <img src="<?php echo htmlspecialchars($ci['img']); ?>" class="w-20 h-20 object-cover rounded" alt="<?php echo htmlspecialchars($ci['name'] ?? ''); ?>" />
              <?php else: ?>
                <div class="w-20 h-20 rounded bg-gray-100 flex items-center justify-center text-gray-400">No Image</div>
              <?php endif; ?>
              <div class="flex-1">
                <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($ci['name'] ?? ''); ?></div>
                <div class="text-sm text-gray-500"><?php echo format_price($ci['price'] ?? 0); ?></div>
                <div class="mt-2 flex items-center gap-2">
                  <a href="?action=dec&id=<?php echo urlencode($ci['id']); ?>" class="px-2 py-1 bg-gray-200 rounded">-</a>
                  <span class="px-3 py-1 border rounded bg-white"><?php echo (int)($ci['qty'] ?? 1); ?></span>
                  <a href="?action=inc&id=<?php echo urlencode($ci['id']); ?>" class="px-2 py-1 bg-gray-200 rounded">+</a>
                  <a href="?action=save&id=<?php echo urlencode($ci['id']); ?>" class="ml-3 text-gray-600 hover:underline">Simpan untuk nanti</a>
                  <a href="?action=remove&id=<?php echo urlencode($ci['id']); ?>" class="ml-3 text-red-600 hover:underline">Hapus</a>
                </div>
              </div>
              <div class="text-right font-semibold text-gray-900"><?php echo format_price($line); ?></div>
            </div>
          <?php endforeach; ?>

          <?php if (!empty($saved)): ?>
            <div class="bg-white rounded shadow p-4">
              <div class="font-semibold mb-2">Disimpan untuk Nanti</div>
              <div class="space-y-3">
                <?php foreach ($saved as $si): ?>
                  <div class="flex items-center justify-between">
                    <div class="text-gray-800"><?php echo htmlspecialchars($si['name'] ?? ''); ?> (<?php echo (int)($si['qty'] ?? 1); ?>)</div>
                    <div class="flex items-center gap-3">
                      <div class="text-sm text-gray-600"><?php echo format_price(($si['price'] ?? 0) * ($si['qty'] ?? 1)); ?></div>
                      <a href="?action=restore&id=<?php echo urlencode($si['id']); ?>" class="text-blue-600 hover:underline">Kembalikan</a>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>

        <!-- Bar checkout di bawah, horizontal arrangement -->
        <div class="bg-white rounded shadow p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
          <div>
            <div class="flex items-center gap-2 text-sm text-gray-700 mb-1">
              <span class="font-semibold" id="cart-selected-count"><?php echo count($cart); ?> barang</span>
              <span class="text-gray-400">•</span>
              <span>Perkiraan subtotal: <span class="font-semibold" id="cart-selected-subtotal"><?php echo format_price($total); ?></span></span>
            </div>
            <p class="text-xs text-gray-500">Pilih (centang) barang yang mau di-checkout, lalu klik tombol "Bayar sekarang".</p>
          </div>
          <div class="flex flex-col md:flex-row md:items-center gap-2 w-full md:w-auto">
            <button type="submit" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white rounded px-5 py-2 text-sm font-semibold text-center">Bayar sekarang</button>
            <a href="?action=clear" class="w-full md:w-auto inline-flex items-center justify-center rounded px-5 py-2 text-sm font-semibold bg-red-600 text-white hover:bg-red-700">Kosongkan keranjang</a>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </main>

  <?php if (!empty($cart)): ?>
  <section class="container mx-auto px-4 pb-12">
    <h2 class="text-xl font-semibold mb-4">Rekomendasi untuk Anda</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <?php $recs = [
        ['name'=>'Kaos Basic Oversize','price'=>99000,'img'=>'https://images.unsplash.com/photo-1520975914043-7e4a5a8f4d3b?q=80&w=600&auto=format&fit=crop'],
        ['name'=>'Wallet Minimal','price'=>129000,'img'=>'https://images.unsplash.com/photo-1532634896-26909d0d8b85?q=80&w=600&auto=format&fit=crop'],
        ['name'=>'Earbuds Wireless','price'=>399000,'img'=>'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?q=80&w=600&auto=format&fit=crop'],
        ['name'=>'Hoodie Urban','price'=>259000,'img'=>'https://images.unsplash.com/photo-1517603020527-3f2f5d8a9b16?q=80&w=600&auto=format&fit=crop'],
      ]; foreach ($recs as $r): ?>
      <div class="bg-white rounded shadow p-3">
        <img src="<?php echo $r['img']; ?>" class="w-full h-32 object-cover rounded mb-2" alt="<?php echo htmlspecialchars($r['name']); ?>">
        <div class="font-medium"><?php echo htmlspecialchars($r['name']); ?></div>
        <div class="text-sm text-gray-600 mb-2"><?php echo format_price($r['price']); ?></div>
        <a href="/genz-store/#belanja" class="inline-block text-blue-600 text-sm">Lihat</a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const checkboxes = document.querySelectorAll('.cart-select-item');
      const countEl = document.getElementById('cart-selected-count');
      const subtotalEl = document.getElementById('cart-selected-subtotal');

      function formatRupiah(n) {
        return 'Rp ' + Number(n).toLocaleString('id-ID');
      }

      function recalcCartSelection() {
        let total = 0;
        let items = 0;
        checkboxes.forEach(cb => {
          if (cb.checked) {
            const price = Number(cb.getAttribute('data-price')) || 0;
            const qty = Number(cb.getAttribute('data-qty')) || 1;
            total += price * qty;
            items += 1;
          }
        });
        if (countEl) countEl.textContent = items + ' barang';
        if (subtotalEl) subtotalEl.textContent = formatRupiah(total);
      }

      if (checkboxes.length) {
        checkboxes.forEach(cb => cb.addEventListener('change', recalcCartSelection));
        recalcCartSelection();
      }
    });
  </script>
</body>
</html>
