<?php
session_start();
$isLoggedIn = isset($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Voucher Gratis Ongkir — GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white border-b">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/" class="flex items-center gap-2">
        <img src="uploads/logo.png" alt="GenZ's Store" class="h-8 w-auto" onerror="this.style.display='none'">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <nav class="hidden md:flex items-center gap-4">
        <a href="index.php" class="text-gray-700 hover:text-blue-600">Beranda</a>
        <a href="flash_sale.php" class="text-gray-700 hover:text-blue-600">Flash Sale</a>
        <a href="vouchers.php" class="text-gray-700 hover:text-blue-600">Vouchers</a>
        <?php if ($isLoggedIn): ?>
          <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 text-sm">Logout</a>
        <?php else: ?>
          <a href="login.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Masuk</a>
          <a href="register.php" class="px-3 py-1 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 text-sm">Daftar</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="container mx-auto px-4 py-10">
    <h1 class="text-2xl md:text-3xl font-bold mb-6">Voucher Gratis Ongkir</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div id="FREEONGKIR" class="flex items-center justify-between bg-white rounded-lg shadow p-4">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
          <div>
            <div class="font-semibold text-gray-800">Gratis Ongkir Semua Kurir</div>
            <div class="text-gray-500 text-sm">Tanpa minimum belanja • Maks diskon ongkir Rp 20.000</div>
          </div>
        </div>
        <button class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm">Gunakan</button>
      </div>

      <div class="flex items-center justify-between bg-white rounded-lg shadow p-4">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
          <div>
            <div class="font-semibold text-gray-800">Gratis Ongkir Kota Besar</div>
            <div class="text-gray-500 text-sm">Min belanja Rp 50.000 • JNE/SiCepat</div>
          </div>
        </div>
        <button class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm">Gunakan</button>
      </div>

      <div class="flex items-center justify-between bg-white rounded-lg shadow p-4">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
          <div>
            <div class="font-semibold text-gray-800">Gratis Ongkir Weekend</div>
            <div class="text-gray-500 text-sm">Sabtu–Minggu • Maks diskon ongkir Rp 15.000</div>
          </div>
        </div>
        <button class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm">Gunakan</button>
      </div>

      <div class="flex items-center justify-between bg-white rounded-lg shadow p-4">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded bg-green-100 text-green-700 flex items-center justify-center text-[10px] font-semibold">ONGKIR</span>
          <div>
            <div class="font-semibold text-gray-800">Gratis Ongkir Member</div>
            <div class="text-gray-500 text-sm">Khusus pelanggan terdaftar</div>
          </div>
        </div>
        <button class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm">Gunakan</button>
      </div>
    </div>
  </main>

  <footer class="bg-white text-gray-800 py-10 px-6 border-t border-gray-300 mt-10">
    <div class="container mx-auto grid grid-cols-1 md:grid-cols-4 gap-8">
      <div>
        <h4 class="text-lg font-semibold mb-4 text-black">GenZ's Store</h4>
        <p class="text-gray-600">Discover timeless fashion and modern lifestyle products.</p>
      </div>
      <div>
        <h4 class="text-lg font-semibold mb-4 text-black">Quick Links</h4>
        <ul class="space-y-2">
          <li><a href="cart.php" class="hover:text-blue-500 transition-colors">Cart</a></li>
          <li><a href="flash_sale.php" class="hover:text-blue-500 transition-colors">Flash Sale</a></li>
          <li><a href="vouchers.php" class="hover:text-blue-500 transition-colors">Vouchers</a></li>
        </ul>
      </div>
      <div>
        <h4 class="text-lg font-semibold mb-4 text-black">Contact</h4>
        <p class="text-gray-600">Email: support@genzstore.com</p>
        <p class="text-gray-600">Phone: +1 (123) 456-7890</p>
      </div>
      <div>
        <h4 class="text-lg font-semibold mb-4 text-black">Follow Us</h4>
        <div class="flex space-x-4">
          <a href="#" class="hover:text-blue-500 transition-colors">Facebook</a>
          <a href="#" class="hover:text-blue-500 transition-colors">Instagram</a>
          <a href="#" class="hover:text-blue-500 transition-colors">Twitter</a>
        </div>
      </div>
    </div>
    <div class="mt-8 border-t border-gray-200 pt-4 text-center">
      <p class="text-gray-500"> 2025 GenZ's Store. All rights reserved.</p>
    </div>
  </footer>
</body>
</html>
