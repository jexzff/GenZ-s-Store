<?php
session_start();
// Accept either user_id or username as logged-in indicator
if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) { header('Location: login.php'); exit; }

$hasDb = file_exists(__DIR__ . '/database.php');
if ($hasDb) { require_once __DIR__ . '/database.php'; }
$userId = $_SESSION['user_id'] ?? null;
$errors = [];
$success = '';
// simple CSRF token
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$token = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $token) {
    $errors[] = 'Invalid CSRF token.';
  } else {
    $username = trim($_POST['username'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $newpass = $_POST['password'] ?? '';
    if ($username === '') $errors[] = 'Username tidak boleh kosong.';
    if ($email === false) $errors[] = 'Email tidak valid.';
    if (empty($errors)) {
      // Always update session (fallback profile store)
      $_SESSION['username'] = $username;
      $_SESSION['user_email'] = $email;

      // If DB exists and user_id available, update DB too (best-effort)
      if ($hasDb && $userId) {
        $params = ['username' => $username, 'email' => $email, 'id' => $userId];
        if (!empty($newpass)) {
          $hash = password_hash($newpass, PASSWORD_DEFAULT);
          $sql = 'UPDATE users_new SET username=:username, email=:email, password=:password WHERE id=:id';
          $params['password'] = $hash;
        } else {
          $sql = 'UPDATE users_new SET username=:username, email=:email WHERE id=:id';
        }
        try {
          $stmt = $pdo->prepare($sql);
          $stmt->execute($params);
        } catch (Exception $e) {
          $errors[] = 'Gagal menyimpan ke database, tetapi perubahan disimpan di sesi: ' . $e->getMessage();
        }
      }

      if (!$errors) $success = 'Profil diperbarui.';
    }
  }
}
// fetch current (DB if available, else from session)
$user = null;
if ($hasDb && $userId) {
  try {
    $stmt = $pdo->prepare('SELECT id, username, email FROM users_new WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
  } catch (Exception $e) { /* fallback to session */ }
}
if (!$user) {
  $user = [
    'id' => $userId,
    'username' => $_SESSION['username'] ?? '',
    'email' => $_SESSION['user_email'] ?? ''
  ];
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Profil Pengguna</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-30">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/genz-store/" class="flex items-center gap-2">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <div class="flex items-center gap-3">
        <a href="index.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
        <a href="user_dashboard.php" class="text-sm text-blue-600 hover:underline">Dashboard</a>
        <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="text-sm px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700">Logout</a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-6 max-w-6xl">
    <?php $initials = strtoupper(substr($user['username'] ?? 'U', 0, 1)); ?>
    <!-- Header profil utama -->
    <section class="bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 rounded-2xl shadow-lg mb-8 px-6 py-5 flex flex-col sm:flex-row items-center gap-4 text-white">
      <div class="relative">
        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/10 border border-white/40 flex items-center justify-center text-2xl font-semibold">
          <?php echo htmlspecialchars($initials); ?>
        </div>
      </div>
      <div class="flex-1 w-full">
        <div class="flex flex-wrap items-center gap-2 mb-1">
          <h1 class="text-xl sm:text-2xl font-semibold">Profil Saya</h1>
          <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white/15 text-[11px] font-medium tracking-wide">Member GenZ</span>
        </div>
        <p class="text-xs sm:text-sm text-white/80">Kelola semua informasi akun, alamat, pembayaran, keamanan, dan preferensi aplikasi kamu di satu tempat.</p>
        <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] sm:text-xs text-white/70">
          <span>Nama pengguna: <span class="font-semibold text-white"><?php echo htmlspecialchars($user['username'] ?? ''); ?></span></span>
          <span class="hidden sm:inline">|</span>
          <span>Email: <span class="font-semibold text-white"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span></span>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
      <!-- Sidebar ringkas -->
      <aside class="bg-white rounded-2xl shadow-sm p-4 text-sm lg:col-span-1 flex flex-col gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-sm font-semibold">
            <?php echo htmlspecialchars($initials); ?>
          </div>
          <div>
            <div class="font-semibold text-gray-900 text-sm"><?php echo htmlspecialchars($user['username'] ?? ''); ?></div>
            <div class="text-[11px] text-gray-500">Akun &amp; Keamanan</div>
          </div>
        </div>

        <div class="text-[11px] text-gray-500 border-t pt-3">
          <p class="mb-1 font-semibold text-gray-700 text-xs">Ringkasan</p>
          <p>Atur profil, pesanan, alamat, dan pengaturan aplikasi kamu dengan cepat.</p>
        </div>

        <nav class="border-t pt-3 space-y-1 text-xs sm:text-sm">
          <a href="#account-info" class="block px-2 py-2 rounded text-blue-600 bg-blue-50">Informasi Akun</a>
          <a href="addresses.php?from=profile" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Address / Alamat</a>
          <a href="payment_methods.php?from=profile" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Payment Methods</a>
          <a href="user_dashboard.php?from=profile" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Orders</a>
          <a href="#wishlist" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Wishlist</a>
          <a href="#security" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Security</a>
          <a href="#settings" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Settings</a>
          <a href="#help" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">Help Center</a>
          <a href="#about" class="block px-2 py-2 rounded hover:bg-gray-50 text-gray-700">About App</a>
        </nav>
      </aside>

      <!-- Konten utama: grid kartu menu profil -->
      <section class="lg:col-span-3 space-y-5">
        <?php if ($success): ?><div class="mb-2 p-3 bg-green-50 text-green-700 rounded-lg text-sm"><?php echo $success; ?></div><?php endif; ?>
        <?php if ($errors): ?>
          <div class="mb-2 p-3 bg-red-50 text-red-700 rounded-lg text-sm">
            <?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
          </div>
        <?php endif; ?>

        <!-- 1. Informasi Akun (full width di atas) -->
        <div class="grid grid-cols-1">
          <div id="account-info" class="bg-white rounded-2xl shadow-sm p-5 md:p-6 border border-gray-100 flex flex-col gap-4">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-semibold">1</div>
              <div>
                <h2 class="text-base font-semibold text-gray-900">Informasi Akun</h2>
                <p class="text-xs text-gray-500">Nama, email, nomor HP, username, dan foto profil.</p>
              </div>
            </div>
            <div class="flex items-center gap-4 border rounded-xl px-4 py-3 bg-gray-50/60">
              <div class="w-14 h-14 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xl font-semibold">
                <?php echo htmlspecialchars($initials); ?>
              </div>
              <div class="flex-1 text-sm text-gray-600">
                <div class="font-semibold text-gray-800 text-base mb-1"><?php echo htmlspecialchars($user['username'] ?? ''); ?></div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:gap-3 text-xs sm:text-sm">
                  <span>Email: <span class="font-medium text-gray-800"><?php echo htmlspecialchars($user['email'] ?? ''); ?></span></span>
                  <span class="hidden sm:inline text-gray-400">|</span>
                  <span>Nomor HP: <span class="text-gray-500">Belum diatur</span></span>
                </div>
                <button type="button" class="mt-2 inline-flex items-center px-3 py-1.5 rounded-full border border-blue-500 text-blue-600 text-xs hover:bg-blue-50">Ganti foto profil</button>
              </div>
            </div>
            <form method="post" class="space-y-3 text-sm mt-2">
              <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama / Username</label>
                <input name="username" class="border rounded-lg px-3 py-2 w-full text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/60" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input name="email" class="border rounded-lg px-3 py-2 w-full text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/60" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                <p class="text-xs text-gray-500 mt-1">Digunakan untuk notifikasi pesanan dan pemulihan akun.</p>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                <input type="password" name="password" class="border rounded-lg px-3 py-2 w-full text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/60" placeholder="Kosongkan jika tidak diubah">
                <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter. Jangan berikan password ke siapa pun.</p>
              </div>
              <div class="flex flex-wrap items-center gap-3 pt-1">
                <button class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm hover:bg-blue-700 shadow-sm">Simpan Perubahan</button>
                <a href="/genz-store/" class="text-xs text-gray-500 hover:underline">Batal &amp; kembali belanja</a>
              </div>
            </form>
          </div>

          <!-- Grid kartu lainnya -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- 2. Address / Alamat -->
            <div id="address" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-semibold">2</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Address / Alamat</h2>
                  <p class="text-xs text-gray-500">Kelola daftar alamat pengiriman dan pilih alamat utama.</p>
                </div>
              </div>
              <ul class="text-xs sm:text-sm text-gray-600 list-disc list-inside">
                <li>Daftar alamat</li>
                <li>Tambah alamat baru</li>
                <li>Edit alamat</li>
                <li>Set alamat utama</li>
              </ul>
              <div class="pt-1">
                <a href="addresses.php?from=profile" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs hover:bg-emerald-700 shadow-sm">Kelola alamat</a>
              </div>
            </div>

            <!-- 3. Payment Methods -->
            <div id="payment" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-pink-50 text-pink-600 flex items-center justify-center text-sm font-semibold">3</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Payment Methods</h2>
                  <p class="text-xs text-gray-500">Atur e-wallet &amp; paylater yang dihubungkan.</p>
                </div>
              </div>
              <ul class="text-xs sm:text-sm text-gray-600 list-disc list-inside">
                <li>E-wallet yang tersimpan</li>
                <li>Rekening pembayaran</li>
                <li>Riwayat pembayaran</li>
              </ul>
              <div class="pt-1 flex flex-wrap gap-2">
                <a href="payment_methods.php?from=profile" class="inline-flex items-center px-4 py-2 rounded-lg bg-pink-600 text-white text-xs hover:bg-pink-700 shadow-sm">Kelola payment methods</a>
              </div>
            </div>

            <!-- 4. Orders -->
            <div id="orders" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center text-sm font-semibold">4</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Orders</h2>
                  <p class="text-xs text-gray-500">Lihat semua pesanan dan statusnya.</p>
                </div>
              </div>
              <ul class="text-xs sm:text-sm text-gray-600 list-disc list-inside">
                <li>Pesanan saya</li>
                <li>Status: Menunggu bayar, Dikemas, Dikirim, Selesai</li>
              </ul>
              <div class="pt-1 flex flex-wrap gap-2">
                <a href="user_dashboard.php?from=profile" class="inline-flex items-center px-4 py-2 rounded-lg bg-amber-500 text-white text-xs hover:bg-amber-600 shadow-sm">Lihat pesanan</a>
              </div>
            </div>

            <!-- 5. Wishlist / Favorite -->
            <div id="wishlist" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center text-sm font-semibold">5</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Wishlist / Favorite</h2>
                  <p class="text-xs text-gray-500">Kumpulkan produk yang kamu suka di satu tempat.</p>
                </div>
              </div>
              <p class="text-xs text-gray-600">Fitur wishlist akan menampilkan produk yang kamu simpan untuk dibeli nanti.</p>
              <button type="button" class="inline-flex items-center px-4 py-2 rounded-lg border border-purple-400 text-purple-600 text-xs bg-purple-50 cursor-not-allowed">Segera hadir</button>
            </div>

            <!-- 6. Security / Keamanan -->
            <div id="security" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 text-red-600 flex items-center justify-center text-sm font-semibold">6</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Security / Keamanan</h2>
                  <p class="text-xs text-gray-500">Lindungi akunmu dari akses yang tidak dikenal.</p>
                </div>
              </div>
              <ul class="text-xs sm:text-sm text-gray-600 list-disc list-inside">
                <li>Ganti password</li>
                <li>OTP / verifikasi nomor HP</li>
                <li>Login activity</li>
                <li>2FA (opsional)</li>
              </ul>
              <p class="text-[11px] text-gray-500">Saat ini kamu bisa mengganti password dari bagian Informasi Akun.</p>
            </div>

            <!-- 7. Settings / Pengaturan -->
            <div id="settings" class="bg-white rounded-2xl shadow-sm p-4 border border-gray-100 flex flex-col gap-2.5">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-sky-50 text-sky-600 flex items-center justify-center text-sm font-semibold">7</div>
                <div>
                  <h2 class="text-base font-semibold text-gray-900">Settings / Pengaturan</h2>
                  <p class="text-xs text-gray-500">Sesuaikan pengalaman penggunaan aplikasi.</p>
                </div>
              </div>
              <ul class="text-xs sm:text-sm text-gray-600 list-disc list-inside">
                <li>Bahasa</li>
                <li>Notifikasi</li>
                <li>Tema (Dark mode)</li>
                <li>Privasi &amp; izin</li>
              </ul>
              <p class="text-[11px] text-gray-500">Pengaturan detail dapat ditambahkan sesuai kebutuhan pengembangan berikutnya.</p>
            </div>
            <div class="pt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
              <p class="text-[11px] text-gray-500">Pastikan kamu ingat email dan password sebelum logout.</p>
              <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-red-600 text-white text-xs hover:bg-red-700 shadow-sm">Keluar dari akun</a>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</body>
</html>