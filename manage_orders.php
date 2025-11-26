<?php
session_start();
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
$orderId      = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Update status pesanan (verifikasi pembayaran / proses / kirim / selesai / batal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'], $_POST['order_id'])) {
    $id     = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? '';
    $allowed = ['pending','paid','shipped','delivered','cancelled'];
    if ($id > 0 && in_array($status, $allowed, true)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
        } catch (Throwable $e) {
            // abaikan error, bisa ditingkatkan dengan flash message
        }
    }
    $redirectStatus = $_POST['redirect_status'] ?? 'all';
    header('Location: manage_orders.php?status=' . urlencode($redirectStatus));
    exit;
}

// Ambil daftar pesanan
$orders = [];
try {
    $sql = "SELECT o.id, o.user_id, o.total_amount, o.status, o.created_at, u.username
            FROM orders o
            LEFT JOIN users_new u ON u.id = o.user_id";
    $params = [];
    if ($statusFilter !== 'all') {
        $sql .= " WHERE o.status = ?";
        $params[] = $statusFilter;
    }
    $sql .= " ORDER BY o.created_at DESC, o.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $orders = [];
}

// Detail satu pesanan
$orderDetail = null;
$orderItems  = [];
if ($orderId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT o.*, u.username, u.email
                                FROM orders o
                                LEFT JOIN users_new u ON u.id = o.user_id
                                WHERE o.id = ?");
        $stmt->execute([$orderId]);
        $orderDetail = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}

function formatRupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kelola Pesanan - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter min-h-screen">
  <main class="max-w-6xl mx-auto px-4 py-6 space-y-6">
    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold">Kelola Pesanan</h1>
        <p class="text-sm text-gray-600">Lihat dan proses semua pesanan masuk, termasuk verifikasi pembayaran.</p>
      </div>
      <div class="flex items-center gap-3">
        <a href="admin_dashboard.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali ke Dashboard</a>
      </div>
    </header>

    <!-- Filter Status -->
    <section class="bg-white rounded-lg shadow-sm p-4 text-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div class="font-semibold">Daftar Pesanan</div>
        <form method="get" class="flex items-center gap-2">
          <label class="text-xs text-gray-500">Filter Status:</label>
          <select name="status" class="border rounded px-2 py-1 text-sm" onchange="this.form.submit()">
            <?php
            $options = [
              'all'       => 'Semua',
              'pending'   => 'Pending / Menunggu Bayar',
              'paid'      => 'Dibayar / Diproses',
              'shipped'   => 'Dikirim',
              'delivered' => 'Selesai',
              'cancelled' => 'Dibatalkan',
            ];
            foreach ($options as $val => $label): ?>
              <option value="<?php echo $val; ?>" <?php echo $statusFilter === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <?php if (empty($orders)): ?>
        <p class="text-sm text-gray-500">Belum ada pesanan untuk filter ini.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs md:text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-2 text-left font-medium text-gray-600">ID</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Customer</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Total</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Status</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Tanggal</th>
                <th class="px-3 py-2 text-right font-medium text-gray-600">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td class="px-3 py-2 align-top text-gray-800">#<?php echo (int)$o['id']; ?></td>
                  <td class="px-3 py-2 align-top text-gray-700"><?php echo htmlspecialchars($o['username'] ?? 'Guest'); ?></td>
                  <td class="px-3 py-2 align-top font-semibold text-gray-900"><?php echo formatRupiah($o['total_amount']); ?></td>
                  <td class="px-3 py-2 align-top">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px]
                      <?php
                      $st = $o['status'];
                      if ($st === 'pending') echo 'bg-yellow-50 text-yellow-700';
                      elseif ($st === 'paid') echo 'bg-blue-50 text-blue-700';
                      elseif ($st === 'shipped') echo 'bg-indigo-50 text-indigo-700';
                      elseif ($st === 'delivered') echo 'bg-emerald-50 text-emerald-700';
                      elseif ($st === 'cancelled') echo 'bg-red-50 text-red-700';
                      else echo 'bg-gray-50 text-gray-600';
                      ?>
                    ">
                      <?php echo htmlspecialchars($st); ?>
                    </span>
                  </td>
                  <td class="px-3 py-2 align-top text-gray-600 text-xs"><?php echo htmlspecialchars($o['created_at']); ?></td>
                  <td class="px-3 py-2 align-top text-right space-x-2 whitespace-nowrap">
                    <a href="manage_orders.php?id=<?php echo (int)$o['id']; ?>&status=<?php echo urlencode($statusFilter); ?>" class="text-xs text-blue-600 hover:underline">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($orderDetail): ?>
    <!-- Detail Pesanan & Ubah Status -->
    <section class="bg-white rounded-lg shadow-sm p-4 text-sm">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-3">
        <div>
          <h2 class="font-semibold">Detail Pesanan #<?php echo (int)$orderDetail['id']; ?></h2>
          <p class="text-xs text-gray-500">Customer: <?php echo htmlspecialchars($orderDetail['username'] ?? 'Guest'); ?> | Email: <?php echo htmlspecialchars($orderDetail['email'] ?? '-'); ?></p>
        </div>
        <form method="post" class="flex flex-wrap items-center gap-2">
          <input type="hidden" name="order_id" value="<?php echo (int)$orderDetail['id']; ?>">
          <input type="hidden" name="redirect_status" value="<?php echo htmlspecialchars($statusFilter); ?>">
          <label class="text-xs text-gray-500">Ubah Status:</label>
          <select name="status" class="border rounded px-2 py-1 text-sm">
            <?php foreach (['pending','paid','shipped','delivered','cancelled'] as $st): ?>
              <option value="<?php echo $st; ?>" <?php echo $orderDetail['status'] === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" name="update_status" class="px-3 py-1 rounded bg-blue-600 text-white text-xs hover:bg-blue-700">Simpan</button>
        </form>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <h3 class="font-semibold mb-2">Ringkasan</h3>
          <ul class="text-sm text-gray-700 space-y-1">
            <li>Total: <span class="font-semibold text-gray-900"><?php echo formatRupiah($orderDetail['total_amount']); ?></span></li>
            <li>Status: <span class="font-semibold text-gray-900"><?php echo htmlspecialchars($orderDetail['status']); ?></span></li>
            <li>Dibuat: <span class="text-gray-600 text-xs"><?php echo htmlspecialchars($orderDetail['created_at']); ?></span></li>
          </ul>
        </div>
        <div>
          <h3 class="font-semibold mb-2">Item Pesanan</h3>
          <?php if (empty($orderItems)): ?>
            <p class="text-sm text-gray-500">Tidak ada item di pesanan ini.</p>
          <?php else: ?>
            <ul class="divide-y divide-gray-100 text-sm text-gray-700">
              <?php foreach ($orderItems as $it): ?>
                <li class="py-2 flex items-center justify-between gap-3">
                  <div>
                    <div class="font-medium"><?php echo htmlspecialchars($it['name']); ?></div>
                    <div class="text-xs text-gray-500"><?php echo (int)$it['qty']; ?> x <?php echo formatRupiah($it['price']); ?></div>
                  </div>
                  <div class="text-sm font-semibold"><?php echo formatRupiah($it['price'] * $it['qty']); ?></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </main>
</body>
</html>
