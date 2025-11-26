<?php
session_start();

$isLoggedIn = isset($_SESSION['username']);

if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['csrf_token'];

if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
  $_SESSION['wishlist'] = [];
}
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}
$wishlist = &$_SESSION['wishlist'];
$cart = &$_SESSION['cart'];

function add_notification($msg) {
  if (!isset($_SESSION['notifications']) || !is_array($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [];
  }
  $_SESSION['notifications'][] = [
    'message' => $msg,
    'time' => date('Y-m-d H:i:s')
  ];
}

function format_price($num) {
  return 'Rp ' . number_format((float)$num, 0, ',', '.');
}

function clean($s) { return trim((string)$s); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(400);
    echo 'Invalid CSRF token';
    exit;
  }
  if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
  }

  $action = $_POST['action'] ?? '';
  $id = clean($_POST['id'] ?? '');

  if ($action === 'remove' && $id !== '') {
    if (isset($wishlist[$id])) {
      unset($wishlist[$id]);
      add_notification('Produk dihapus dari wishlist.');
    }
    header('Location: wishlist.php');
    exit;
  }

  if ($action === 'add_to_cart' && $id !== '') {
    if (isset($wishlist[$id])) {
      $item = $wishlist[$id];
      if (!isset($cart[$id])) {
        $cart[$id] = [
          'id' => $id,
          'name' => $item['name'] ?? 'Produk',
          'price' => (int)($item['price'] ?? 0),
          'qty' => 1,
          'img' => $item['img'] ?? ''
        ];
      } else {
        $cart[$id]['qty'] = min(99, (int)$cart[$id]['qty'] + 1);
      }
      add_notification('Produk ditambahkan ke keranjang dari wishlist.');
    }
    header('Location: cart.php');
    exit;
  }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Wishlist | GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">
  <header class="bg-white border-b sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/" class="flex items-center gap-2">
        <img src="uploads/logo.png" alt="GenZ's Store" class="h-8 w-auto" onerror="this.style.display='none'">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <div class="flex items-center gap-3">
        <a href="index.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm">← Kembali</a>
        <?php if ($isLoggedIn): ?>
          <a href="cart.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Lihat Keranjang</a>
        <?php else: ?>
          <a href="login.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Masuk</a>
          <a href="register.php" class="px-3 py-1 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 text-sm">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">❤️ Wishlist</h1>

    <?php if (!$isLoggedIn): ?>
      <div class="bg-white rounded-xl shadow p-6 text-center">
        <h2 class="text-xl font-semibold mb-2">Masuk untuk melihat wishlist</h2>
        <p class="text-gray-600 mb-4">Login dulu ya, supaya kamu bisa menyimpan produk untuk dibeli nanti.</p>
        <a href="login.php" class="inline-block px-5 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Masuk</a>
      </div>
    <?php else: ?>

      <?php if (empty($wishlist)): ?>
        <div class="bg-white rounded-xl shadow p-6 text-center">
          <p class="text-gray-600">Wishlist kamu masih kosong.</p>
          <a href="index.php#belanja" class="inline-block mt-3 px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Belanja Sekarang</a>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <?php foreach ($wishlist as $w): ?>
            <div class="bg-white rounded-lg shadow hover:shadow-lg transition-shadow duration-300 p-4 flex flex-col">
              <img src="<?php echo htmlspecialchars($w['img'] ?? ''); ?>" alt="<?php echo htmlspecialchars($w['name']); ?>" class="w-full h-40 object-cover mb-4 rounded">
              <div class="font-semibold mb-1"><?php echo htmlspecialchars($w['name']); ?></div>
              <div class="text-red-600 font-bold mb-3"><?php echo format_price($w['price'] ?? 0); ?></div>
              <div class="mt-auto flex gap-2">
                <form method="post">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                  <input type="hidden" name="action" value="add_to_cart">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($w['id']); ?>">
                  <button class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Add to Cart</button>
                </form>
                <form method="post" onsubmit="return confirm('Hapus dari wishlist?');">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($w['id']); ?>">
                  <button class="px-3 py-2 rounded bg-red-50 text-red-700 hover:bg-red-100 text-sm">Remove</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php endif; ?>
  </main>

  <footer class="py-8 text-center text-sm text-gray-500">© 2025 GenZ's Store</footer>
</body>
</html>
