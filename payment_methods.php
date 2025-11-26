<?php
session_start();

$isLoggedIn = isset($_SESSION['username']);

if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['csrf_token'];

if (!isset($_SESSION['payment_methods']) || !is_array($_SESSION['payment_methods'])) {
  $_SESSION['payment_methods'] = [];
}
$methods = &$_SESSION['payment_methods'];

function add_notification($msg) {
  if (!isset($_SESSION['notifications']) || !is_array($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [];
  }
  $_SESSION['notifications'][] = [
    'message' => $msg,
    'time' => date('Y-m-d H:i:s')
  ];
}

function clean($s) { return trim((string)$s); }
function only_digits($s) { return preg_replace('/\D+/', '', $s); }
function mask_card($num) {
  $d = only_digits($num);
  if ($d === '') return '';
  $last4 = substr($d, -4);
  return '**** **** **** ' . $last4;
}
function valid_expiry($e) {
  if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $e)) return false;
  // Optional: check not expired (assume current year < 2100)
  [$mm, $yy] = explode('/', $e);
  $mm = (int)$mm; $yy = (int)$yy + 2000;
  $nowY = (int)date('Y'); $nowM = (int)date('m');
  return ($yy > $nowY) || ($yy === $nowY && $mm >= $nowM);
}

$errors = [];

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

  if ($action === 'add') {
    // Semua metode yang disimpan diperlakukan sebagai e-wallet / paylater
    $wallet = clean($_POST['wallet'] ?? ''); // ShopeePay, GoPay, OVO, Dana, LinkAja, Kredivo, Akulaku PayLater
    $wallet_id = clean($_POST['wallet_id'] ?? '');
    if ($wallet === '') $errors[] = 'Pilih metode pembayaran';
    if ($wallet_id === '') $errors[] = 'Nomor akun / ID wajib diisi';
    if (empty($errors)) {
      $id = bin2hex(random_bytes(6));
      $methods[$id] = [
        'id' => $id,
        'type' => 'ewallet',
        'label' => $wallet,
        'masked' => substr($wallet_id, 0, 3) . '****' . substr($wallet_id, -2),
        'is_default' => empty($methods) ? true : false,
      ];
      add_notification('Metode pembayaran berhasil ditambahkan.');
      header('Location: payment_methods.php');
      exit;
    }
  }

  if ($action === 'delete') {
    $id = $_POST['id'] ?? '';
    if ($id && isset($methods[$id])) {
      $wasDefault = !empty($methods[$id]['is_default']);
      unset($methods[$id]);
      if ($wasDefault && !empty($methods)) {
        $keys = array_keys($methods);
        $methods[$keys[0]]['is_default'] = true;
      }
      add_notification('Metode pembayaran dihapus.');
    }
    header('Location: payment_methods.php');
    exit;
  }

  if ($action === 'set_default') {
    $id = $_POST['id'] ?? '';
    if ($id && isset($methods[$id])) {
      foreach ($methods as &$m) { $m['is_default'] = false; }
      $methods[$id]['is_default'] = true;
      unset($m);
      add_notification('Metode pembayaran default diperbarui.');
    }
    header('Location: payment_methods.php');
    exit;
  }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Methods | GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">
  <header class="bg-white border-b sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/" class="flex items-center gap-2">
        <img src="uploads/logo.png" alt="GenZ's Store" class="h-8 w-auto" onerror="this.style.display='none'">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <?php $backToProfile = (isset($_GET['from']) && $_GET['from'] === 'profile'); ?>
      <div class="flex items-center gap-3">
        <a href="<?php echo $backToProfile ? 'profile.php' : 'index.php'; ?>" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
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
    <h1 class="text-3xl font-bold mb-6">💳 Payment Methods</h1>

    <?php if (!$isLoggedIn): ?>
      <div class="bg-white rounded-xl shadow p-6 text-center">
        <h2 class="text-xl font-semibold mb-2">Masuk untuk mengelola metode pembayaran</h2>
        <p class="text-gray-600 mb-4">Login dulu ya, supaya kamu bisa menambah, hapus, dan menjadikan default.</p>
        <a href="login.php" class="inline-block px-5 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Masuk</a>
      </div>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-lg p-4">
          <ul class="list-disc pl-5 text-sm">
            <?php foreach ($errors as $e): ?>
              <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- Add Payment Method -->
      <section class="bg-white rounded-xl shadow p-6 mb-8">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-xl font-semibold">Tambah Metode Pembayaran</h2>
            <p class="text-xs text-gray-500 mt-1">Pilih salah satu metode berikut: ShopeePay, GoPay, OVO, Dana, LinkAja, Kredivo, Akulaku PayLater.</p>
          </div>
        </div>
        <form method="post" id="add-form" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
          <input type="hidden" name="action" value="add">

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm text-gray-700 mb-1">Metode</label>
              <select name="wallet" class="w-full border rounded px-3 py-2 text-sm">
                <option value="" disabled selected>Pilih metode</option>
                <option value="ShopeePay">ShopeePay</option>
                <option value="GoPay">GoPay</option>
                <option value="OVO">OVO</option>
                <option value="Dana">Dana</option>
                <option value="LinkAja">LinkAja</option>
                <option value="Kredivo">Kredivo</option>
                <option value="Akulaku PayLater">Akulaku PayLater</option>
              </select>
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Nomor akun / ID</label>
              <input name="wallet_id" class="w-full border rounded px-3 py-2 text-sm" placeholder="08xxxxxxxxxx atau ID akun">
            </div>
          </div>

          <div class="pt-2">
            <button class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm font-semibold">Simpan Metode Pembayaran</button>
          </div>
        </form>
      </section>

      <!-- Methods List -->
      <section class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold">Metode Tersimpan</h2>
        </div>
        <?php if (empty($methods)): ?>
          <p class="text-gray-600">Belum ada metode pembayaran. Tambahkan di atas.</p>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($methods as $m): ?>
              <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-start justify-between">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="font-semibold">
                        <?php
                          // Semua disimpan sebagai e-wallet / paylater
                          echo 'Metode • ' . htmlspecialchars($m['label']);
                        ?>
                      </div>
                      <?php if (!empty($m['is_default'])): ?>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-green-100 text-green-700">Default</span>
                      <?php endif; ?>
                    </div>
                    <div class="text-sm text-gray-700 mb-1">
                      <?php if (!empty($m['masked'])) echo htmlspecialchars($m['masked']); ?>
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="flex flex-col gap-2">
                      <form method="post" onsubmit="return confirm('Hapus metode ini?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($m['id']); ?>">
                        <button class="w-full px-3 py-1.5 rounded bg-red-50 text-red-700 hover:bg-red-100 text-sm">Remove</button>
                      </form>
                      <?php if (empty($m['is_default'])): ?>
                        <form method="post">
                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                          <input type="hidden" name="action" value="set_default">
                          <input type="hidden" name="id" value="<?php echo htmlspecialchars($m['id']); ?>">
                          <button class="w-full px-3 py-1.5 rounded bg-green-600 text-white hover:bg-green-700 text-sm">Set as Default</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    <?php endif; ?>
  </main>

  <footer class="py-8 text-center text-sm text-gray-500">© 2025 GenZ's Store</footer>
</body>
</html>
