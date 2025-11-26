<?php
session_start();

// Basic login check
$isLoggedIn = isset($_SESSION['username']);

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['csrf_token'];

// Define available vouchers (5 per category)
$vouchers = [
  // Akhir Tahun (group: akhir)
  'AKHIRTAHUN2025' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun 20%',
    'desc'  => 'Diskon 20% untuk semua produk. Maks potongan Rp 150.000',
    'type'  => 'percent',
    'value' => 20,
    'cap'   => 150000,
    'badge' => 'Hot',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],
  'AKHIRTAHUN15' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun 15%',
    'desc'  => 'Diskon 15% tanpa minimum belanja. Maks potongan Rp 120.000',
    'type'  => 'percent',
    'value' => 15,
    'cap'   => 120000,
    'badge' => 'Rekomendasi',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],
  'AKHIRTAHUN100K' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun 100Rb',
    'desc'  => 'Potongan langsung Rp 100.000 untuk minimal belanja Rp 500.000',
    'type'  => 'flat',
    'value' => 100000,
    'min'   => 500000,
    'badge' => 'Populer',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],
  'AKHIRTAHUN30' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun 30%',
    'desc'  => 'Diskon 30% untuk produk fashion. Maks potongan Rp 200.000',
    'type'  => 'percent',
    'value' => 30,
    'cap'   => 200000,
    'badge' => 'Terbatas',
    'color' => 'red',
    'expires' => '2025-12-25'
  ],
  'AKHIRTAHUN50K' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun 50Rb',
    'desc'  => 'Potongan Rp 50.000 untuk minimal belanja Rp 250.000',
    'type'  => 'flat',
    'value' => 50000,
    'min'   => 250000,
    'badge' => 'Hemat',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],

  // Akhir Tahun tambahan (group: akhir)
  'AKHIRTAHUNCB50' => [
    'group' => 'akhir',
    'title' => 'Cashback Akhir Tahun 50Rb',
    'desc'  => 'Cashback saldo belanja Rp 50.000 untuk minimal belanja Rp 300.000',
    'type'  => 'flat',
    'value' => 50000,
    'min'   => 300000,
    'badge' => 'Cashback',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],
  'AKHIRTAHUNSUPER' => [
    'group' => 'akhir',
    'title' => 'Voucher Akhir Tahun Super 25%',
    'desc'  => 'Diskon 25% untuk semua kategori, maks potongan Rp 250.000',
    'type'  => 'percent',
    'value' => 25,
    'cap'   => 250000,
    'badge' => 'Super Deal',
    'color' => 'red',
    'expires' => '2025-12-31'
  ],

  // Diskon umum (group: diskon)
  'DISKON10' => [
    'group' => 'diskon',
    'title' => 'Diskon 10% Semua Produk',
    'desc'  => 'Diskon 10% tanpa minimum belanja. Maks potongan Rp 50.000',
    'type'  => 'percent',
    'value' => 10,
    'cap'   => 50000,
    'badge' => 'Harian',
    'color' => 'blue',
    'expires' => '2025-12-31'
  ],
  'DISKON20' => [
    'group' => 'diskon',
    'title' => 'Diskon 20% Produk Fashion',
    'desc'  => 'Diskon 20% khusus kategori fashion. Maks potongan Rp 100.000',
    'type'  => 'percent',
    'value' => 20,
    'cap'   => 100000,
    'badge' => 'Fashion',
    'color' => 'blue',
    'expires' => '2025-11-30'
  ],
  'DISKON50K' => [
    'group' => 'diskon',
    'title' => 'Voucher Diskon 50Rb',
    'desc'  => 'Potongan langsung Rp 50.000 untuk minimum belanja Rp 250.000',
    'type'  => 'flat',
    'value' => 50000,
    'min'   => 250000,
    'badge' => 'Populer',
    'color' => 'blue',
    'expires' => '2025-10-31'
  ],

  // Cashback (group: cashback)
  'CASHBACK20' => [
    'group' => 'cashback',
    'title' => 'Cashback 20% s/d 40Rb',
    'desc'  => 'Cashback saldo belanja 20% maks Rp 40.000 untuk semua produk',
    'type'  => 'percent',
    'value' => 20,
    'cap'   => 40000,
    'badge' => 'Cashback',
    'color' => 'purple',
    'expires' => '2025-09-30'
  ],
  'CASHBACK75K' => [
    'group' => 'cashback',
    'title' => 'Cashback 75Rb',
    'desc'  => 'Cashback saldo belanja Rp 75.000 untuk minimum belanja Rp 500.000',
    'type'  => 'flat',
    'value' => 75000,
    'min'   => 500000,
    'badge' => 'Spesial',
    'color' => 'purple',
    'expires' => '2025-12-31'
  ],

  // Hari Raya (group: raya)
  'HARIRAYA2025' => [
    'group' => 'raya',
    'title' => 'Voucher Hari Raya 50Rb',
    'desc'  => 'Potongan langsung Rp 50.000 untuk minimal belanja Rp 300.000',
    'type'  => 'flat',
    'value' => 50000,
    'min'   => 300000,
    'badge' => 'Baru',
    'color' => 'green',
    'expires' => '2025-05-31'
  ],
  'HARIRAYA10' => [
    'group' => 'raya',
    'title' => 'Voucher Hari Raya 10%',
    'desc'  => 'Diskon 10% untuk semua produk. Maks potongan Rp 80.000',
    'type'  => 'percent',
    'value' => 10,
    'cap'   => 80000,
    'badge' => 'Rekomendasi',
    'color' => 'green',
    'expires' => '2025-05-31'
  ],
  'HARIRAYA25' => [
    'group' => 'raya',
    'title' => 'Voucher Hari Raya 25%',
    'desc'  => 'Diskon 25% kategori elektronik. Maks potongan Rp 150.000',
    'type'  => 'percent',
    'value' => 25,
    'cap'   => 150000,
    'badge' => 'Terbatas',
    'color' => 'green',
    'expires' => '2025-05-20'
  ],
  'HARIRAYA150K' => [
    'group' => 'raya',
    'title' => 'Voucher Hari Raya 150Rb',
    'desc'  => 'Potongan Rp 150.000 untuk minimal belanja Rp 1.000.000',
    'type'  => 'flat',
    'value' => 150000,
    'min'   => 1000000,
    'badge' => 'Spesial',
    'color' => 'green',
    'expires' => '2025-05-31'
  ],
  'HARIRAYA75K' => [
    'group' => 'raya',
    'title' => 'Voucher Hari Raya 75Rb',
    'desc'  => 'Potongan Rp 75.000 untuk minimal belanja Rp 400.000',
    'type'  => 'flat',
    'value' => 75000,
    'min'   => 400000,
    'badge' => 'Hemat',
    'color' => 'green',
    'expires' => '2025-05-31'
  ],
];

function add_notification($msg) {
  if (!isset($_SESSION['notifications']) || !is_array($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [];
  }
  $_SESSION['notifications'][] = [
    'message' => $msg,
    'time' => date('Y-m-d H:i:s')
  ];
}

// Handle apply voucher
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
  $code = strtoupper(trim($_POST['voucher_code'] ?? ''));
  if ($code && isset($vouchers[$code])) {
    $v = $vouchers[$code];
    $_SESSION['applied_voucher'] = [
      'code' => $code,
      'title' => $v['title'],
      'type' => $v['type'],
      'value' => $v['value'],
      'cap' => $v['cap'] ?? null,
      'min' => $v['min'] ?? null,
      'expires' => $v['expires']
    ];
    add_notification('Voucher "' . $v['title'] . '" berhasil diterapkan ke keranjangmu.');
    header('Location: cart.php');
    exit;
  } else {
    add_notification('Kode voucher tidak valid.');
    header('Location: vouchers.php');
    exit;
  }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Voucher | GenZ's Store</title>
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
    </div>
  </header>

  <main class="container mx-auto px-4 py-8" id="all-vouchers">
    <h1 class="text-3xl font-bold mb-6">🎟️ Promo &amp; Vouchers</h1>

    <!-- Voucher Gratis Ongkir (ringkasan) -->
    <section id="voucher-gratis-ongkir" class="mb-8 bg-white rounded-xl shadow overflow-hidden">
      <div class="p-6">
        <div class="flex items-center justify-between mb-4">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl">🚚</div>
            <div>
              <h2 class="text-xl font-semibold">Voucher Gratis Ongkir</h2>
              <p class="text-sm text-gray-600">Pilih voucher ongkir sesuai kebutuhan belanja kamu.</p>
            </div>
          </div>
          <a href="free_shipping.php#FREEONGKIR" class="hidden md:inline-flex px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Lihat Semua Voucher Ongkir</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="flex items-center justify-between bg-gradient-to-r from-green-50 to-white border border-green-100 rounded-lg px-4 py-3">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
              <div>
                <div class="font-semibold text-gray-800">Gratis Ongkir Semua Kurir</div>
                <div class="text-xs text-gray-500">Tanpa minimum belanja • Maks diskon ongkir Rp 20.000</div>
              </div>
            </div>
            <span class="text-[11px] px-2 py-1 rounded bg-green-100 text-green-700">Tanpa Minimum</span>
          </div>

          <div class="flex items-center justify-between bg-gradient-to-r from-green-50 to-white border border-green-100 rounded-lg px-4 py-3">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
              <div>
                <div class="font-semibold text-gray-800">Gratis Ongkir Kota Besar</div>
                <div class="text-xs text-gray-500">Min. belanja Rp 50.000 • JNE / SiCepat</div>
              </div>
            </div>
            <span class="text-[11px] px-2 py-1 rounded bg-yellow-100 text-yellow-700">Min. Rp 50.000</span>
          </div>

          <div class="flex items-center justify-between bg-gradient-to-r from-green-50 to-white border border-green-100 rounded-lg px-4 py-3">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
              <div>
                <div class="font-semibold text-gray-800">Gratis Ongkir Weekend</div>
                <div class="text-xs text-gray-500">Khusus Sabtu–Minggu • Maks diskon Rp 15.000</div>
              </div>
            </div>
            <span class="text-[11px] px-2 py-1 rounded bg-blue-100 text-blue-700">Weekend</span>
          </div>

          <div class="flex items-center justify-between bg-gradient-to-r from-green-50 to-white border border-green-100 rounded-lg px-4 py-3">
            <div class="flex items-center gap-3">
              <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
              <div>
                <div class="font-semibold text-gray-800">Gratis Ongkir Member</div>
                <div class="text-xs text-gray-500">Khusus pelanggan terdaftar / member loyal</div>
              </div>
            </div>
            <span class="text-[11px] px-2 py-1 rounded bg-purple-100 text-purple-700">Member</span>
          </div>
        </div>

        <div class="mt-4 md:hidden text-right">
          <a href="free_shipping.php#FREEONGKIR" class="inline-flex px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Lihat Semua Voucher Ongkir</a>
        </div>
      </div>
      <div class="bg-gradient-to-r from-green-50 to-transparent h-1"></div>
    </section>

    <?php if (!$isLoggedIn): ?>
      <div class="bg-white rounded-xl shadow p-6 text-center">
        <h2 class="text-xl font-semibold mb-2">Masuk untuk menyimpan dan pakai voucher</h2>
        <p class="text-gray-600 mb-4">Login dulu ya, supaya kami bisa menerapkan voucher ke keranjangmu.</p>
        <a href="login.php" class="inline-block px-5 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Masuk</a>
      </div>
    <?php else: ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Voucher Akhir Tahun (list) -->
      <section id="promo-akhir-tahun" class="bg-white rounded-xl shadow overflow-hidden">
        <div class="p-6">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-2xl">🎉</div>
            <h2 class="text-xl font-semibold">Voucher Akhir Tahun</h2>
          </div>
          <div class="space-y-4">
            <?php foreach ($vouchers as $code => $v): if (($v['group'] ?? '') !== 'akhir') continue; ?>
              <div class="rounded-lg border border-gray-100 p-4 hover:shadow transition">
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="text-base font-semibold"><?php echo htmlspecialchars($v['title']); ?></div>
                      <?php $badgeColor = ($v['color']==='red' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700'); ?>
                      <span class="text-[10px] px-2 py-0.5 rounded <?php echo $badgeColor; ?>"><?php echo htmlspecialchars($v['badge'] ?? ''); ?></span>
                    </div>
                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($v['desc']); ?> • Berlaku hingga <?php echo htmlspecialchars($v['expires']); ?></div>
                  </div>
                  <div class="text-right shrink-0">
                    <code class="text-xs bg-gray-100 px-2 py-1 rounded inline-block mb-2"><?php echo htmlspecialchars($code); ?></code>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                      <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($code); ?>">
                      <button class="px-3 py-1.5 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Terapkan</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bg-gradient-to-r from-red-50 to-transparent h-1"></div>
      </section>

      <!-- Voucher Hari Raya (list) -->
      <section id="promo-hari-raya" class="bg-white rounded-xl shadow overflow-hidden">
        <div class="p-6">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl">🕌</div>
            <h2 class="text-xl font-semibold">Voucher Hari Raya</h2>
          </div>
          <div class="space-y-4">
            <?php foreach ($vouchers as $code => $v): if (($v['group'] ?? '') !== 'raya') continue; ?>
              <div class="rounded-lg border border-gray-100 p-4 hover:shadow transition">
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="text-base font-semibold"><?php echo htmlspecialchars($v['title']); ?></div>
                      <?php $badgeColor = ($v['color']==='green' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'); ?>
                      <span class="text-[10px] px-2 py-0.5 rounded <?php echo $badgeColor; ?>"><?php echo htmlspecialchars($v['badge'] ?? ''); ?></span>
                    </div>
                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($v['desc']); ?> • Berlaku hingga <?php echo htmlspecialchars($v['expires']); ?></div>
                  </div>
                  <div class="text-right shrink-0">
                    <code class="text-xs bg-gray-100 px-2 py-1 rounded inline-block mb-2"><?php echo htmlspecialchars($code); ?></code>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                      <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($code); ?>">
                      <button class="px-3 py-1.5 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Terapkan</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bg-gradient-to-r from-green-50 to-transparent h-1"></div>
      </section>
    </div>

    <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Voucher Diskon Umum (list) -->
      <section id="voucher-diskon" class="bg-white rounded-xl shadow overflow-hidden">
        <div class="p-6">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-2xl">% </div>
            <h2 class="text-xl font-semibold">Voucher Diskon Spesial</h2>
          </div>
          <div class="space-y-4">
            <?php foreach ($vouchers as $code => $v): if (($v['group'] ?? '') !== 'diskon') continue; ?>
              <div class="rounded-lg border border-gray-100 p-4 hover:shadow transition">
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="text-base font-semibold"><?php echo htmlspecialchars($v['title']); ?></div>
                      <?php $badgeColor = ($v['color']==='blue' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700'); ?>
                      <span class="text-[10px] px-2 py-0.5 rounded <?php echo $badgeColor; ?>"><?php echo htmlspecialchars($v['badge'] ?? ''); ?></span>
                    </div>
                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($v['desc']); ?> • Berlaku hingga <?php echo htmlspecialchars($v['expires']); ?></div>
                  </div>
                  <div class="text-right shrink-0">
                    <code class="text-xs bg-gray-100 px-2 py-1 rounded inline-block mb-2"><?php echo htmlspecialchars($code); ?></code>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                      <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($code); ?>">
                      <button class="px-3 py-1.5 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Terapkan</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bg-gradient-to-r from-blue-50 to-transparent h-1"></div>
      </section>

      <!-- Voucher Cashback (list) -->
      <section id="voucher-cashback" class="bg-white rounded-xl shadow overflow-hidden">
        <div class="p-6">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 rounded-full bg-purple-100 text-purple-600 flex items-center justify-center text-2xl">💰</div>
            <h2 class="text-xl font-semibold">Voucher Cashback</h2>
          </div>
          <div class="space-y-4">
            <?php foreach ($vouchers as $code => $v): if (($v['group'] ?? '') !== 'cashback') continue; ?>
              <div class="rounded-lg border border-gray-100 p-4 hover:shadow transition">
                <div class="flex items-start justify-between gap-4">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="text-base font-semibold"><?php echo htmlspecialchars($v['title']); ?></div>
                      <?php $badgeColor = ($v['color']==='purple' ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-700'); ?>
                      <span class="text-[10px] px-2 py-0.5 rounded <?php echo $badgeColor; ?>"><?php echo htmlspecialchars($v['badge'] ?? ''); ?></span>
                    </div>
                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($v['desc']); ?> • Berlaku hingga <?php echo htmlspecialchars($v['expires']); ?></div>
                  </div>
                  <div class="text-right shrink-0">
                    <code class="text-xs bg-gray-100 px-2 py-1 rounded inline-block mb-2"><?php echo htmlspecialchars($code); ?></code>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                      <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($code); ?>">
                      <button class="px-3 py-1.5 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Terapkan</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bg-gradient-to-r from-purple-50 to-transparent h-1"></div>
      </section>
    </div>

    <?php if (!empty($_SESSION['applied_voucher'])): $ap = $_SESSION['applied_voucher']; ?>
      <div class="mt-6 bg-blue-50 border border-blue-200 text-blue-800 rounded-lg p-4 flex items-center justify-between">
        <div>
          <div class="font-semibold">Voucher aktif: <?php echo htmlspecialchars($ap['title']); ?></div>
          <div class="text-sm">Kode: <?php echo htmlspecialchars($ap['code']); ?> • Berlaku hingga <?php echo htmlspecialchars($ap['expires']); ?></div>
        </div>
        <a href="cart.php" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Lihat Keranjang</a>
      </div>
    <?php endif; ?>

    <?php endif; ?>
  </main>

  <footer class="py-8 text-center text-sm text-gray-500">© 2025 GenZ's Store</footer>
</body>
</html>
