<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$orderId = $_GET['id'] ?? null;
if (!$orderId) { header('Location: account.php'); exit; }
$items = [];
$order = null;
try {
  if (file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php';
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    if ($order) {
      $stmt2 = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
      $stmt2->execute([$orderId]);
      $items = $stmt2->fetchAll();
    }
  }
} catch (Exception $e) {
}
function formatRupiah($n) { return 'Rp ' . number_format($n,0,',','.'); }
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Order Detail</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <div class="container mx-auto px-4 py-8">
    <?php if (!$order): ?>
      <div class="bg-white p-6 rounded shadow">Order tidak ditemukan atau Anda tidak berizin melihatnya.</div>
    <?php else: ?>
      <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4">Order #<?php echo htmlspecialchars($order['id']); ?></h2>
        <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
        <p><strong>Total:</strong> <?php echo formatRupiah($order['total_amount']); ?></p>
        <p><strong>Tanggal:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>

        <h3 class="mt-4 font-semibold">Items</h3>
        <ul class="mt-2">
          <?php foreach ($items as $it): ?>
            <li class="flex justify-between py-2 border-b">
              <div>
                <div class="font-semibold"><?php echo htmlspecialchars($it['name']); ?></div>
                <div class="text-sm text-gray-600">Qty: <?php echo htmlspecialchars($it['qty']); ?></div>
              </div>
              <div class="font-semibold"><?php echo formatRupiah($it['price'] * $it['qty']); ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>