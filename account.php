<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}
$user = ['id' => $_SESSION['user_id'] ?? null, 'username' => $_SESSION['username'] ?? ''];
$orders = [];
try {
  if (file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php'; // provides $pdo
    $stmt = $pdo->prepare('SELECT id, username, email, role FROM users_new WHERE id = ?');
    $stmt->execute([$user['id']]);
    $dbUser = $stmt->fetch();
    if ($dbUser) {
      $user = array_merge($user, $dbUser);
    }
    // try to fetch orders (if table exists)
    $stmt2 = $pdo->prepare("SELECT id, total_amount, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt2->execute([$user['id']]);
    $orders = $stmt2->fetchAll();
  }
} catch (Exception $e) {
  // ignore DB errors for now
}
$cart = $_SESSION['cart'] ?? [];
function formatRupiah($n) { return 'Rp ' . number_format($n,0,',','.'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>My Account - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow py-4">
    <div class="container mx-auto px-4 flex justify-between items-center">
      <a href="/" class="font-bold text-xl">GenZ's Store</a>
      <div>
        <a href="logout.php" class="text-sm text-red-500">Logout</a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-4">Hello, <?php echo htmlspecialchars($user['username'] ?? ''); ?></h1>

    <section class="bg-white shadow rounded p-4 mb-6">
      <h2 class="font-semibold mb-2">Account Details</h2>
      <p><strong>User ID:</strong> <?php echo htmlspecialchars($user['id']); ?></p>
      <p><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
      <?php if (!empty($user['email'])): ?>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
      <?php endif; ?>
    </section>

    <section class="bg-white shadow rounded p-4 mb-6">
      <h2 class="font-semibold mb-2">Cart Snapshot</h2>
      <?php if (empty($cart)): ?>
        <p class="text-gray-600">Keranjang kosong.</p>
      <?php else: ?>
        <ul class="space-y-2">
          <?php $total=0; foreach ($cart as $ci): $total += ($ci['price']*$ci['qty']); ?>
            <li class="flex justify-between items-center">
              <div class="flex items-center gap-3">
                <?php if (!empty($ci['img'])): ?><img src="<?php echo htmlspecialchars($ci['img']); ?>" class="w-12 h-12 object-cover rounded" alt="<?php echo htmlspecialchars($ci['name']); ?>"><?php endif; ?>
                <div>
                  <div class="font-semibold"><?php echo htmlspecialchars($ci['name']); ?></div>
                  <div class="text-sm text-gray-600"><?php echo htmlspecialchars($ci['qty']); ?> x <?php echo formatRupiah($ci['price']); ?></div>
                </div>
              </div>
              <div class="font-semibold"><?php echo formatRupiah($ci['price']*$ci['qty']); ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="mt-4 font-bold">Total: <?php echo formatRupiah($total); ?></div>
      <?php endif; ?>
    </section>

    <section class="bg-white shadow rounded p-4">
      <h2 class="font-semibold mb-2">Orders</h2>
      <?php if (empty($orders)): ?>
        <p class="text-gray-600">Tidak ada pesanan ditemukan.</p>
      <?php else: ?>
        <table class="w-full text-left">
          <thead>
            <tr>
              <th class="py-2">Order ID</th>
              <th class="py-2">Total</th>
              <th class="py-2">Status</th>
              <th class="py-2">Tanggal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr class="border-t">
                <td class="py-2"><?php echo htmlspecialchars($o['id']); ?></td>
                <td class="py-2"><?php echo formatRupiah($o['total_amount']); ?></td>
                <td class="py-2"><?php echo htmlspecialchars($o['status']); ?></td>
                <td class="py-2"><?php echo htmlspecialchars($o['created_at']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>