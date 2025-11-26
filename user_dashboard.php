<?php
session_start();
$isLoggedIn = isset($_SESSION['username']);
if (!$isLoggedIn) {
  header('Location: login.php');
  exit;
}

$username = $_SESSION['username'];
$notifications = $_SESSION['notifications'] ?? [];
$orders = $_SESSION['orders'] ?? [];

// Handle simple actions
if (isset($_GET['action'])) {
  if ($_GET['action'] === 'clear_notif') {
    $_SESSION['notifications'] = [];
    header('Location: user_dashboard.php');
    exit;
  }
}

function format_price($v) { return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/genz-store/" class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</a>
      <?php $backToProfile = (isset($_GET['from']) && $_GET['from'] === 'profile'); ?>
      <div class="flex items-center gap-3">
        <a href="<?php echo $backToProfile ? 'profile.php' : 'index.php'; ?>" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
        <a href="/genz-store/" class="text-sm text-blue-600 hover:underline">Belanja</a>
        <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="text-sm px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700">Logout</a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-6">Halo, <?php echo htmlspecialchars($username); ?></h1>

    <!-- Notifikasi (penuh lebar) -->
    <section class="bg-white rounded shadow p-4 mb-6">
      <div class="flex items-center justify-between mb-3">
        <h2 class="font-semibold">Notifikasi</h2>
        <?php if (!empty($notifications)): ?>
          <a href="?action=clear_notif" class="text-xs text-blue-600 hover:underline">Bersihkan</a>
        <?php endif; ?>
      </div>
      <?php if (empty($notifications)): ?>
        <div class="text-gray-500 text-sm">Belum ada notifikasi.</div>
      <?php else: ?>
        <ul class="divide-y">
          <?php foreach (array_reverse($notifications) as $n): ?>
            <?php
              $msg = is_array($n) ? ($n['message'] ?? '') : $n;
              $time = is_array($n) ? ($n['time'] ?? '') : '';
            ?>
            <li class="py-2 text-sm flex items-center justify-between">
              <span><?php echo htmlspecialchars((string)$msg); ?></span>
              <?php if (!empty($time)): ?>
                <span class="text-xs text-gray-500 ml-3"><?php echo htmlspecialchars((string)$time); ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <!-- Riwayat Pesanan (penuh lebar) -->
    <section class="bg-white rounded shadow p-4">
      <h2 class="font-semibold mb-3">Riwayat Pesanan</h2>
      <?php if (empty($orders)): ?>
        <div class="text-gray-500 text-sm">Belum ada pesanan.</div>
      <?php else: ?>
        <div class="overflow-auto">
          <table class="min-w-full text-sm">
            <thead>
              <tr class="text-left text-gray-600">
                <th class="py-2 pr-4">Order ID</th>
                <th class="py-2 pr-4">Tanggal</th>
                <th class="py-2 pr-4">Total</th>
                <th class="py-2 pr-4">Status</th>
                <th class="py-2 pr-4">Item</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <?php foreach (array_reverse($orders) as $o): ?>
                <tr>
                  <td class="py-2 pr-4 font-medium"><?php echo htmlspecialchars($o['id']); ?></td>
                  <td class="py-2 pr-4"><?php echo htmlspecialchars($o['created_at']); ?></td>
                  <td class="py-2 pr-4"><?php echo format_price($o['total'] ?? 0); ?></td>
                  <td class="py-2 pr-4">
                    <?php
                      $status = $o['status'] ?? '';
                      if (!$status) {
                        echo '<span class="text-gray-400 text-xs">-</span>';
                      } else {
                        $statusLabel = htmlspecialchars($status);
                        $badgeClass = 'bg-gray-100 text-gray-700';
                        if (stripos($status, 'menunggu') !== false || stripos($status, 'bayar') !== false) {
                          $badgeClass = 'bg-amber-100 text-amber-700';
                        } elseif (stripos($status, 'kemas') !== false) {
                          $badgeClass = 'bg-blue-100 text-blue-700';
                        } elseif (stripos($status, 'kirim') !== false) {
                          $badgeClass = 'bg-indigo-100 text-indigo-700';
                        } elseif (stripos($status, 'selesai') !== false) {
                          $badgeClass = 'bg-emerald-100 text-emerald-700';
                        }
                        echo '<span class="inline-flex px-2 py-0.5 rounded-full text-xs '.$badgeClass.'">'.$statusLabel.'</span>';
                      }
                    ?>
                  </td>
                  <td class="py-2 pr-4">
                    <?php if (!empty($o['items'])): ?>
                      <ul class="list-disc ml-5">
                        <?php foreach ($o['items'] as $it): ?>
                          <li><?php echo htmlspecialchars(($it['name'] ?? 'Produk') . ' x ' . (int)($it['qty'] ?? 1)); ?></li>
                        <?php endforeach; ?>
                      </ul>
                    <?php else: ?>
                      <span class="text-gray-500">-</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
