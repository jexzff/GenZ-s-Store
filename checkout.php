<?php
session_start();
require_once 'config.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Inisialisasi variabel
$error = '';
$success = '';

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    try {
        // Mulai transaksi
        $pdo->beginTransaction();

        // 1. Simpan ke tabel orders
        $stmt = $pdo->prepare("
            INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method)
            VALUES (:user_id, :total_amount, 'pending', :shipping_address, :payment_method)
        ");
        
        $stmt->execute([
            ':user_id' => $_SESSION['user_id'],
            ':total_amount' => $_POST['total_amount'],
            ':shipping_address' => $_POST['shipping_address'],
            ':payment_method' => $_POST['payment_method']
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // 2. Simpan ke tabel order_items
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, name, price, quantity, subtotal)
            VALUES (:order_id, :product_id, :name, :price, :quantity, :subtotal)
        ");
        
        foreach ($_SESSION['cart'] as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            
            $stmt->execute([
                ':order_id' => $order_id,
                ':product_id' => $item['id'],
                ':name' => $item['name'],
                ':price' => $item['price'],
                ':quantity' => $item['quantity'],
                ':subtotal' => $subtotal
            ]);
            
            // Update stok produk
            $updateStmt = $pdo->prepare("
                UPDATE products 
                SET stock = stock - :quantity 
                WHERE id = :product_id AND stock >= :quantity
            ");
            
            $updateStmt->execute([
                ':quantity' => $item['quantity'],
                ':product_id' => $item['id']
            ]);
            
            if ($updateStmt->rowCount() === 0) {
                throw new Exception("Stok produk '{$item['name']}' tidak mencukupi");
            }
        }
        
        // Commit transaksi jika semua berhasil
        $pdo->commit();
        
        // Kosongkan keranjang
        $_SESSION['cart'] = [];
        $success = "Pesanan berhasil dibuat! Nomor pesanan: #" . str_pad($order_id, 5, '0', STR_PAD_LEFT);
        
    } catch (Exception $e) {
        // Rollback jika terjadi error
        $pdo->rollBack();
        $error = "Gagal memproses pesanan: " . $e->getMessage();
    }
}

// Hitung total belanja (mendukung key qty atau quantity agar tidak ada warning)
$total = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $price = isset($item['price']) ? (float)$item['price'] : 0;
        $qty   = isset($item['quantity']) ? (int)$item['quantity'] : (int)($item['qty'] ?? 1);
        $total += $price * max(1, $qty);
    }
}
$cart = $_SESSION['cart'] ?? [];
$warnings = [];
$defaultAddress = null;
$savedPayments = [];
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Checkout - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-6">
  <div class="max-w-2xl mx-auto bg-white p-6 rounded shadow">
    <div class="flex items-center justify-between mb-4">
      <h1 class="text-2xl font-bold">Checkout</h1>
      <a href="index.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
    </div>
    <div class="mb-4">
      <?php if (!empty($warnings)): ?>
        <div class="mb-3 p-3 bg-yellow-50 border-l-4 border-yellow-400 text-yellow-800 rounded">
          <strong>Perhatian:</strong>
          <ul class="list-disc ml-5">
            <?php foreach ($warnings as $w): ?>
              <li><?php echo $w; ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <?php if (!$cart): ?>
        <p>Your cart is empty. <a href="/genz-store/" class="text-blue-600">Continue shopping</a></p>
      <?php else: ?>
        <ul class="space-y-3">
        <?php foreach ($cart as $c): ?>
          <li class="flex justify-between">
            <div><?php echo htmlspecialchars($c['name'] ?? ''); ?> x <?php echo (int)($c['qty'] ?? 1); ?></div>
            <div>Rp <?php echo number_format(($c['price'] ?? 0) * (int)($c['qty'] ?? 1), 0, ',', '.'); ?></div>
          </li>
        <?php endforeach; ?>
        </ul>
        <div class="mt-4 border-t pt-4">
          <div class="flex justify-between text-sm mb-1">
            <span>Subtotal</span>
            <span id="subtotal-text">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
          </div>
          <div class="flex justify-between text-sm mb-1">
            <span>Ongkos Kirim</span>
            <span id="shipping-text">Rp 0</span>
          </div>
          <div class="flex justify-between text-sm mb-1 text-green-600">
            <span>Diskon Voucher</span>
            <span id="discount-text">- Rp 0</span>
          </div>
          <div class="flex justify-between font-semibold mt-2 border-t pt-2">
            <span>Total Bayar</span>
            <span id="grand-total-text">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
          </div>
        </div>

        <form method="post" action="thank_you.php" class="mt-6" id="checkout-form">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <!-- Kolom kiri: Alamat + Metode Pengiriman -->
            <div class="space-y-4">
              <div class="border border-gray-200 rounded-lg p-4 bg-gray-50 text-sm">
                <div class="flex items-center justify-between mb-2">
                  <h2 class="font-semibold text-gray-800">Alamat Pengiriman</h2>
                  <a href="addresses.php" class="text-xs text-blue-600 hover:underline">Ubah alamat</a>
                </div>
                <?php if ($defaultAddress): ?>
                  <div class="text-gray-800 font-medium mb-1"><?php echo htmlspecialchars($defaultAddress['name']); ?></div>
                  <div class="text-xs text-gray-600 mb-1"><?php echo htmlspecialchars($defaultAddress['phone'] ?? ''); ?></div>
                  <?php if (!empty($defaultAddress['label'])): ?>
                    <div class="text-xs text-gray-500 mb-1"><?php echo htmlspecialchars($defaultAddress['label']); ?></div>
                  <?php endif; ?>
                  <div class="text-xs text-gray-700 mb-1"><?php echo nl2br(htmlspecialchars($defaultAddress['address'])); ?></div>
                  <div class="text-xs text-gray-500">
                    <?php if (!empty($defaultAddress['subdistrict']) || !empty($defaultAddress['district'])): ?>
                      <?php echo htmlspecialchars(trim(($defaultAddress['subdistrict'] ?? '') . ', ' . ($defaultAddress['district'] ?? ''), ' ,')); ?><br>
                    <?php endif; ?>
                    <?php if (!empty($defaultAddress['city']) || !empty($defaultAddress['province'])): ?>
                      <?php echo htmlspecialchars(trim(($defaultAddress['city'] ?? '') . ', ' . ($defaultAddress['province'] ?? ''), ' ,')); ?><br>
                    <?php endif; ?>
                    <?php if (!empty($defaultAddress['postal_code'])): ?>
                      Kode pos: <?php echo htmlspecialchars($defaultAddress['postal_code']); ?>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($defaultAddress['note'])): ?>
                    <div class="text-xs text-gray-500 mt-1">Catatan: <?php echo htmlspecialchars($defaultAddress['note']); ?></div>
                  <?php endif; ?>
                <?php else: ?>
                  <p class="text-xs text-red-600">Belum ada alamat. Tambahkan alamat di menu Address terlebih dahulu.</p>
                <?php endif; ?>
              </div>

              <!-- Hidden inputs untuk dikirim ke thank_you.php -->
              <?php if ($defaultAddress): ?>
                <input type="hidden" name="name" value="<?php echo htmlspecialchars($defaultAddress['name']); ?>">
                <input type="hidden" name="address" value="<?php echo htmlspecialchars($defaultAddress['address']); ?>">
                <input type="hidden" name="city" value="<?php echo htmlspecialchars($defaultAddress['city'] ?? ''); ?>">
              <?php endif; ?>

              <!-- Shipping Method -->
              <div>
                <label class="block mb-1 text-sm font-medium">Metode Pengiriman</label>
                <select name="shipping_method" id="shipping-method" required class="w-full border px-3 py-2 rounded text-sm bg-white">
                  <option value="" disabled selected>Pilih metode pengiriman</option>
                  <option value="J&T Express — Reguler">J&T Express — Reguler (Tarif mulai ~Rp 9.000 • Estimasi 1–3 hari)</option>
                  <option value="SiCepat Reguler (REG)">SiCepat Reguler (REG) (Tarif sekitar Rp 12.000 • Estimasi 1–2 hari)</option>
                  <option value="SiCepat BEST">SiCepat BEST (Besok Sampai) (Tarif sekitar Rp 13.000 • Estimasi 1 hari)</option>
                  <option value="AnterAja Regular">AnterAja Regular (Tarif mulai Rp 8.000 • Estimasi 1–3 hari)</option>
                  <option value="AnterAja Next Day">AnterAja Next Day (Tarif mulai Rp 12.000 • Estimasi 1 hari)</option>
                  <option value="ID Express — Reguler">ID Express — Reguler (Tarif mulai Rp 8.000 • Estimasi 1–3 hari)</option>
                  <option value="Ninja Express — Standard/Economy">Ninja Express — Standard/Economy (Tarif sekitar Rp 9.000–Rp 12.000)</option>
                </select>
              </div>
            </div>

        <!-- Kolom kanan: Metode Pembayaran + Voucher -->
        <div class="space-y-4">
          <div>
            <label class="block mb-1 text-sm font-medium">Metode Pembayaran</label>
            <?php if (!empty($savedPayments)): ?>
              <div class="space-y-2 text-sm border rounded px-3 py-2 bg-gray-50">
                <?php foreach ($savedPayments as $pm): ?>
                  <?php
                    $pmId = htmlspecialchars($pm['id']);
                    $isDefault = !empty($pm['is_default']);
                    if ($pm['type'] === 'card') {
                      $label = 'Kartu • ' . ($pm['label'] ?? '');
                    } elseif ($pm['type'] === 'ewallet') {
                      $label = 'E-Wallet • ' . ($pm['label'] ?? '');
                    } elseif ($pm['type'] === 'va') {
                      $label = 'Transfer Bank (VA) • ' . ($pm['label'] ?? '');
                    } else {
                      $label = 'COD (Bayar di Tempat)';
                    }
                  ?>
                  <label class="flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2">
                      <input type="radio" name="payment_method" value="<?php echo $pmId; ?>" class="text-blue-600" <?php if ($isDefault) echo 'checked'; ?>>
                      <span><?php echo htmlspecialchars($label); ?></span>
                    </span>
                    <?php if (!empty($pm['masked'])): ?>
                      <span class="text-xs text-gray-500"><?php echo htmlspecialchars($pm['masked']); ?></span>
                    <?php endif; ?>
                  </label>
                <?php endforeach; ?>
                <p class="text-[11px] text-gray-500 mt-1">Atur metode di halaman <a href="payment_methods.php" class="text-blue-600">Payment Methods</a>.</p>
              </div>
            <?php else: ?>
              <div class="space-y-2 text-sm border rounded px-3 py-2 bg-gray-50">
                <label class="flex items-center gap-2">
                  <input type="radio" name="payment_method" value="ShopeePay / E-Wallet" class="text-blue-600" checked>
                  <span>ShopeePay / E-Wallet</span>
                </label>
                <label class="flex items-center gap-2">
                  <input type="radio" name="payment_method" value="Transfer Bank (VA)" class="text-blue-600">
                  <span>Transfer Bank (Virtual Account)</span>
                </label>
                <label class="flex items-center gap-2">
                  <input type="radio" name="payment_method" value="Kartu Kredit/Debit" class="text-blue-600">
                  <span>Kartu Kredit/Debit</span>
                </label>
                <label class="flex items-center gap-2">
                  <input type="radio" name="payment_method" value="COD" class="text-blue-600">
                  <span>COD (Bayar di Tempat)</span>
                </label>
              </div>
            <?php endif; ?>
          </div>

          <div>
            <label class="block mb-1 text-sm font-medium">Voucher</label>
            <p class="text-xs text-gray-500 mb-2">Pilih maksimal <span class="font-semibold">2 voucher</span> yang ingin digunakan.</p>
            <div class="space-y-2 border rounded px-3 py-2 bg-gray-50 text-sm" id="voucher-list">
              <label class="flex items-start gap-2">
                <input type="checkbox" class="mt-0.5 voucher-checkbox" value="FREEONGKIR">
                <div>
                  <div class="font-semibold text-gray-800">FREEONGKIR</div>
                  <div class="text-xs text-gray-600">Potongan ongkir sampai Rp 20.000.</div>
                </div>
              </label>
              <label class="flex items-start gap-2">
                <input type="checkbox" class="mt-0.5 voucher-checkbox" value="DISKON10">
                <div>
                  <div class="font-semibold text-gray-800">DISKON10</div>
                  <div class="text-xs text-gray-600">Diskon 10% dari subtotal, maks. Rp 50.000.</div>
                </div>
              </label>
              <label class="flex items-start gap-2">
                <input type="checkbox" class="mt-0.5 voucher-checkbox" value="DISKON20K">
                <div>
                  <div class="font-semibold text-gray-800">DISKON20K</div>
                  <div class="text-xs text-gray-600">Potongan langsung Rp 20.000.</div>
                </div>
              </label>
              <p id="voucher-feedback" class="mt-1 text-[11px] text-gray-500">Kamu bisa memilih hingga 2 voucher.</p>
            </div>
          </div>

              <input type="hidden" name="shipping_cost" id="shipping-cost-input" value="0">
              <input type="hidden" name="discount_amount" id="discount-input" value="0">
              <input type="hidden" name="grand_total" id="grand-total-input" value="<?php echo (int)$total; ?>">

          <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded text-sm font-semibold mt-2">Bayar Sekarang</button>
        </div>
      </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <script>
    // Base data from PHP
    const baseSubtotal = <?php echo (int)$total; ?>;

    // Daftar kota di Indonesia (diperluas, diurutkan abjad)
    const cities = [
      'Ambon', 'Balikpapan', 'Bandar Lampung', 'Bandung', 'Banjarbaru', 'Banjarmasin', 'Batam', 'Bekasi', 'Bengkulu',
      'Binjai', 'Blitar', 'Bogor', 'Cilegon', 'Cimahi', 'Cirebon', 'Denpasar', 'Depok', 'Gorontalo',
      'Jayapura', 'Jember', 'Jambi', 'Kabupaten Bandung', 'Kabupaten Bandung Barat', 'Kabupaten Bekasi',
      'Kabupaten Bogor', 'Kabupaten Gresik', 'Kabupaten Sidoarjo', 'Kabupaten Tangerang',
      'Kediri', 'Kupang', 'Lubuklinggau', 'Madiun', 'Magelang', 'Makassar', 'Malang', 'Manado', 'Mataram', 'Medan',
      'Metro', 'Padang', 'Padang Panjang', 'Padang Sidempuan', 'Palangkaraya', 'Palembang', 'Palopo', 'Palu', 'Pangkal Pinang',
      'Parepare', 'Pekanbaru', 'Pontianak', 'Prabumulih', 'Probolinggo', 'Salatiga', 'Samarinda', 'Semarang', 'Serang',
      'Sidoarjo', 'Singkawang', 'Solo', 'Sorong', 'Subang', 'Sukabumi', 'Surabaya', 'Surakarta', 'Tasikmalaya',
      'Tangerang', 'Tangerang Selatan', 'Tanjung Balai', 'Tanjung Pinang', 'Tanjung Selor', 'Tebing Tinggi',
      'Tegal', 'Tidore Kepulauan', 'Tomohon', 'Yogyakarta'
    ].sort();

    const citySelect = document.getElementById('city-select');
    if (citySelect) {
      cities.forEach(city => {
        const opt = document.createElement('option');
        opt.value = city;
        opt.textContent = city;
        citySelect.appendChild(opt);
      });
    }

    // Tarif dasar ongkir per kurir (bisa disesuaikan nanti jika diperlukan)
    const shippingPrices = {
      'J&T Express — Reguler': 9000,                 // mulai ~Rp 9.000
      'SiCepat Reguler (REG)': 12000,                // sekitar Rp 12.000
      'SiCepat BEST': 13000,                         // sekitar Rp 13.000
      'AnterAja Regular': 8000,                      // mulai Rp 8.000
      'AnterAja Next Day': 12000,                    // mulai Rp 12.000
      'ID Express — Reguler': 8000,                  // mulai Rp 8.000
      'Ninja Express — Standard/Economy': 10000      // rata-rata antara 9.000–12.000
    };

    const vouchers = {
      'FREEONGKIR': { type: 'shipping', max: 20000 },
      'DISKON10': { type: 'percent', value: 10, max: 50000 },
      'DISKON20K': { type: 'flat', value: 20000 }
    };

    let selectedShippingCost = 0;
    let appliedVouchers = []; // array kode voucher terpilih (maks 2)

    const shippingMethodSelect = document.getElementById('shipping-method');
    const subtotalText = document.getElementById('subtotal-text');
    const shippingText = document.getElementById('shipping-text');
    const discountText = document.getElementById('discount-text');
    const grandTotalText = document.getElementById('grand-total-text');
    const shippingCostInput = document.getElementById('shipping-cost-input');
    const discountInput = document.getElementById('discount-input');
    const grandTotalInput = document.getElementById('grand-total-input');
    const voucherFeedback = document.getElementById('voucher-feedback');
    const voucherCheckboxes = document.querySelectorAll('.voucher-checkbox');

    function formatRupiah(n) {
      return 'Rp ' + n.toLocaleString('id-ID');
    }

    function calculateDiscount(subtotal, shippingCost) {
      if (!appliedVouchers || !appliedVouchers.length) return 0;
      let totalDisc = 0;
      appliedVouchers.forEach(code => {
        const v = vouchers[code];
        if (!v) return;
        let d = 0;
        if (v.type === 'shipping') {
          d = Math.min(shippingCost, v.max);
        } else if (v.type === 'percent') {
          d = Math.round(subtotal * (v.value / 100));
          if (v.max) d = Math.min(d, v.max);
        } else if (v.type === 'flat') {
          d = v.value;
        }
        totalDisc += Math.max(0, d);
      });
      return totalDisc;
    }

    function updateTotals() {
      const discount = calculateDiscount(baseSubtotal, selectedShippingCost);
      const grand = Math.max(0, baseSubtotal + selectedShippingCost - discount);

      if (shippingText) shippingText.textContent = formatRupiah(selectedShippingCost);
      if (discountText) discountText.textContent = '- ' + formatRupiah(discount);
      if (grandTotalText) grandTotalText.textContent = formatRupiah(grand);

      if (shippingCostInput) shippingCostInput.value = selectedShippingCost;
      if (discountInput) discountInput.value = discount;
      if (grandTotalInput) grandTotalInput.value = grand;
    }

    if (shippingMethodSelect) {
      shippingMethodSelect.addEventListener('change', (e) => {
        const method = e.target.value;
        selectedShippingCost = shippingPrices[method] || 0;
        updateTotals();
      });
    }

    if (voucherCheckboxes && voucherCheckboxes.length) {
      voucherCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
          // jaga maksimal 2 voucher aktif
          const checked = Array.from(voucherCheckboxes).filter(c => c.checked);
          if (checked.length > 2) {
            // batalkan centang terbaru
            cb.checked = false;
            if (voucherFeedback) {
              voucherFeedback.textContent = 'Maksimal 2 voucher dapat digunakan sekaligus.';
              voucherFeedback.className = 'mt-1 text-[11px] text-red-600';
            }
            return;
          }

          appliedVouchers = checked.map(c => c.value);
          if (voucherFeedback) {
            if (appliedVouchers.length === 0) {
              voucherFeedback.textContent = 'Kamu bisa memilih hingga 2 voucher.';
              voucherFeedback.className = 'mt-1 text-[11px] text-gray-500';
            } else {
              voucherFeedback.textContent = 'Voucher aktif: ' + appliedVouchers.join(', ');
              voucherFeedback.className = 'mt-1 text-[11px] text-green-600';
            }
          }

          updateTotals();

          if (grandTotalText) {
            grandTotalText.classList.add('transition', 'duration-300', 'scale-110');
            setTimeout(() => grandTotalText.classList.remove('scale-110'), 300);
          }
        });
      });
    }

    // Inisialisasi awal
    updateTotals();
  </script>
</body>
</html>