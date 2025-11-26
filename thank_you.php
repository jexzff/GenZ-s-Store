<?php
session_start();
// Simple thank you and clear cart
$name = $_POST['name'] ?? '';
$address = $_POST['address'] ?? '';
$city = $_POST['city'] ?? '';
$shippingMethod = $_POST['shipping_method'] ?? '';
$shippingCost = isset($_POST['shipping_cost']) ? (int)$_POST['shipping_cost'] : 0;
$discountAmount = isset($_POST['discount_amount']) ? (int)$_POST['discount_amount'] : 0;
$grandTotal = isset($_POST['grand_total']) ? (int)$_POST['grand_total'] : 0;
$voucherCode = $_POST['voucher_code'] ?? '';
$paymentMethod = $_POST['payment_method'] ?? '';

// Hitung total produk dari cart
$cartItems = $_SESSION['cart'] ?? [];
$productsTotal = array_reduce($cartItems, function($sum, $it){ return $sum + (($it['price'] ?? 0) * ($it['qty'] ?? 1)); }, 0);

// In a real app you'd store order details in DB here
// Jika ada database.php dan koneksi PDO tersedia, simpan ke tabel orders dan order_items
if (file_exists(__DIR__ . '/database.php')) {
  try {
    require_once __DIR__ . '/database.php'; // menyediakan $pdo
    $pdo->beginTransaction();

    $orderCode = 'ORD-' . date('Ymd-His');
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    $stmtOrder = $pdo->prepare("INSERT INTO orders (order_code, user_id, name, address, city, shipping_method, shipping_cost, discount_amount, voucher_code, products_total, grand_total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $statusText = 'Menunggu konfirmasi penjual';
    $stmtOrder->execute([
      $orderCode,
      $userId,
      $name,
      $address,
      $city,
      $shippingMethod,
      $shippingCost,
      $discountAmount,
      $voucherCode,
      $productsTotal,
      $grandTotal ?: ($productsTotal + $shippingCost - $discountAmount),
      $statusText,
    ]);

    $orderId = (int)$pdo->lastInsertId();

    if ($orderId && !empty($cartItems)) {
      $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, name, price, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
      foreach ($cartItems as $item) {
        $qty = (int)($item['qty'] ?? 1);
        $price = (int)($item['price'] ?? 0);
        $subtotal = $qty * $price;

        // Usahakan ambil product_id yang benar
        $productId = null;
        if (!empty($item['product_id']) && is_numeric($item['product_id'])) {
          $productId = (int)$item['product_id'];
        } elseif (!empty($item['id']) && is_numeric($item['id'])) {
          $productId = (int)$item['id'];
        }

        $stmtItem->execute([
          $orderId,
          $productId,
          $item['name'] ?? '',
          $price,
          $qty,
          $subtotal,
        ]);
      }
    }

    $pdo->commit();
    // gunakan kode order dari DB untuk notifikasi di bawah
    $dbOrderCode = $orderCode;
  } catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
      $pdo->rollBack();
    }
    // Jika gagal, lanjutkan dengan mekanisme session saja di bawah
    $dbOrderCode = null;
  }
} else {
  $dbOrderCode = null;
}

// build a simple order snapshot
$order = [
  'id' => $dbOrderCode ?: ('ORD-' . date('Ymd-His')),
  'name' => $name,
  'address' => $address,
  'city' => $city,
  'shipping_method' => $shippingMethod,
  'shipping_cost' => $shippingCost,
  'discount_amount' => $discountAmount,
  'grand_total' => $grandTotal,
  'voucher_code' => $voucherCode,
  'payment_method' => $paymentMethod,
  'items' => $cartItems,
  'total' => $productsTotal,
  'created_at' => date('Y-m-d H:i:s'),
  'status' => 'Penjual telah memproses pesanan Anda'
];
// store order
if (!isset($_SESSION['orders']) || !is_array($_SESSION['orders'])) $_SESSION['orders'] = [];
$_SESSION['orders'][] = $order;
// push notification
if (!isset($_SESSION['notifications']) || !is_array($_SESSION['notifications'])) $_SESSION['notifications'] = [];
$_SESSION['notifications'][] = 'Pesanan ' . $order['id'] . ' berhasil dibuat. Total: Rp ' . number_format($order['total'], 0, ',', '.') . '.';
// clear cart
$_SESSION['cart'] = [];
if (isset($_SESSION['checkout_cart'])) {
  unset($_SESSION['checkout_cart']);
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Thank you - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
  <header id="navbar" class="sticky top-0 z-50">
    <!-- Mobile header sederhana: logo, kembali, profil, cart -->
    <div class="flex items-center justify-between md:hidden px-4 py-3 bg-white/80 backdrop-blur-sm shadow-sm">
      <a href="/genz-store/" class="flex items-center gap-2">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <div class="flex items-center gap-3">
        <a href="/genz-store/" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
        <?php if (!empty($_SESSION['username'])): ?>
          <div class="relative">
            <button id="account-btn" class="p-2 rounded hover:bg-gray-100 transition text-gray-700 flex items-center gap-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 0115 0"/></svg>
              <span class="text-sm hidden sm:inline">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
              <svg class="w-4 h-4 text-gray-500" viewBox="0 0 20 20" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 8l4 4 4-4"/></svg>
            </button>
            <div id="account-menu" class="hidden absolute right-0 mt-2 w-44 bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 z-50">
              <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profil</a>
              <a href="account.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Pesanan Saya</a>
              <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="block px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded">Logout</a>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="p-2 rounded hover:bg-gray-100 transition text-gray-700">Masuk</a>
          <a href="register.php" class="ml-1 px-3 py-1 border border-gray-200 rounded hover:bg-gray-50 text-sm">Daftar</a>
        <?php endif; ?>
        <a href="cart.php" id="cart-btn" class="relative p-2 rounded hover:bg-gray-100 transition text-gray-700" aria-label="Keranjang">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 3h1.386a1 1 0 01.96.717L5.25 6.75H19.5l-2.25 7.5H7.5l-.75-3M7.5 17.25a1.5 1.5 0 103 0m4.5 0a1.5 1.5 0 103 0"/></svg>
          <span id="cart-count" class="absolute -top-2 -right-2 inline-flex items-center justify-center text-[10px] px-1.5 py-0.5 text-white bg-red-600 rounded-full">0</span>
        </a>
      </div>
    </div>

    <!-- Desktop header sederhana: logo, kembali, profil, cart -->
    <div class="hidden md:block bg-white/80 backdrop-blur-sm shadow-sm">
      <div class="container mx-auto px-4 py-3">
        <div class="flex items-center justify-between gap-6">
          <a href="/genz-store/" class="flex items-center gap-2 shrink-0">
            <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
          </a>
          <div class="flex items-center gap-3">
            <a href="/genz-store/" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
            <?php if (!empty($_SESSION['username'])): ?>
              <div class="relative">
                <button id="account-btn-desktop" class="p-2 rounded hover:bg-gray-100 transition text-gray-700 flex items-center gap-2">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a8.25 8.25 0 0115 0"/></svg>
                  <span class="text-sm hidden lg:inline">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                  <svg class="w-4 h-4 text-gray-500" viewBox="0 0 20 20" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 8l4 4 4-4"/></svg>
                </button>
                <div id="account-menu-desktop" class="hidden absolute right-0 mt-2 w-44 bg-white rounded-md shadow-lg ring-1 ring-black ring-opacity-5 z-50">
                  <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profil</a>
                  <a href="account.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Pesanan Saya</a>
                  <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="block px-4 py-2 text-sm bg-red-600 text-white hover:bg-red-700 rounded">Logout</a>
                </div>
              </div>
            <?php else: ?>
              <a href="login.php" class="p-2 rounded hover:bg-gray-100 transition text-gray-700">Masuk</a>
              <a href="register.php" class="ml-1 px-3 py-1 border border-gray-200 rounded hover:bg-gray-50 text-sm">Daftar</a>
            <?php endif; ?>
            <a href="cart.php" id="cart-btn-desktop" class="relative p-2 rounded hover:bg-gray-100 transition text-gray-700" aria-label="Keranjang">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 3h1.386a1 1 0 01.96.717L5.25 6.75H19.5l-2.25 7.5H7.5l-.75-3M7.5 17.25a1.5 1.5 0 103 0m4.5 0a1.5 1.5 0 103 0"/></svg>
              <span id="cart-count-desktop" class="absolute -top-2 -right-2 inline-flex items-center justify-center text-[10px] px-1.5 py-0.5 text-white bg-red-600 rounded-full">0</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </header>

  <div class="max-w-2xl mx-auto bg-white p-6 rounded shadow mt-6">
    <h1 class="text-2xl font-bold mb-4">Terima kasih atas pesanan Anda!</h1>
    <p class="text-gray-800">Terima kasih, <?php echo htmlspecialchars($name); ?>. Pesanan Anda berhasil dibuat.</p>

    <div class="mt-4 p-3 rounded border border-green-200 bg-green-50 text-green-800 text-sm">
      <div class="font-semibold mb-1">Status Pesanan</div>
      <div><?php echo htmlspecialchars($order['status']); ?></div>
    </div>

    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
      <div>
        <h2 class="font-semibold mb-2">Detail Pengiriman</h2>
        <p class="text-gray-700 whitespace-pre-line"><?php echo htmlspecialchars($address); ?></p>
        <?php if ($city): ?>
          <p class="text-gray-700 mt-1">Kota: <?php echo htmlspecialchars($city); ?></p>
        <?php endif; ?>
        <?php if ($shippingMethod): ?>
          <p class="text-gray-700 mt-1">Metode: <?php echo htmlspecialchars($shippingMethod); ?></p>
        <?php endif; ?>
      </div>
      <div>
        <h2 class="font-semibold mb-2">Ringkasan Pembayaran</h2>
        <div class="flex justify-between mb-1">
          <span>Subtotal Produk</span>
          <span>Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></span>
        </div>
        <div class="flex justify-between mb-1">
          <span>Ongkos Kirim</span>
          <span>Rp <?php echo number_format($shippingCost, 0, ',', '.'); ?></span>
        </div>
        <div class="flex justify-between mb-1 text-green-600">
          <span>Diskon Voucher</span>
          <span>- Rp <?php echo number_format($discountAmount, 0, ',', '.'); ?></span>
        </div>
        <?php if ($voucherCode): ?>
          <div class="text-xs text-gray-500 mb-1">Voucher digunakan: <?php echo htmlspecialchars(strtoupper($voucherCode)); ?></div>
        <?php endif; ?>
        <div class="flex justify-between mt-2 border-t pt-2 font-semibold">
          <span>Total Bayar</span>
          <span>Rp <?php echo number_format($grandTotal ?: $order['total'] + $shippingCost - $discountAmount, 0, ',', '.'); ?></span>
        </div>
        <?php if ($paymentMethod): ?>
          <div class="mt-2 text-xs text-gray-600">Metode Pembayaran: <span class="font-medium"><?php echo htmlspecialchars($paymentMethod); ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="mt-6">
      <a href="/genz-store/" class="text-blue-600">Lanjut belanja</a>
    </div>
  </div>
  <script>
    // Dropdown akun (mobile & desktop)
    const accountBtnMobile = document.getElementById('account-btn');
    const accountMenuMobile = document.getElementById('account-menu');
    const accountBtnDesktop = document.getElementById('account-btn-desktop');
    const accountMenuDesktop = document.getElementById('account-menu-desktop');

    function toggleMenu(btn, menu) {
      if (!btn || !menu) return;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        menu.classList.toggle('hidden');
      });
      document.addEventListener('click', (ev) => {
        if (!menu) return;
        if (menu.contains(ev.target) || btn.contains(ev.target)) return;
        menu.classList.add('hidden');
      });
    }

    toggleMenu(accountBtnMobile, accountMenuMobile);
    toggleMenu(accountBtnDesktop, accountMenuDesktop);
  </script>
</body>
</html>