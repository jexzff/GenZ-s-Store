<?php
session_start();
$isLoggedIn = isset($_SESSION['username']);
$role = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Flash Sale — GenZ's Store</title>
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
        <a href="about.php" class="text-gray-700 hover:text-blue-600">About</a>
        <a href="vouchers.php" class="text-gray-700 hover:text-blue-600">Vouchers</a>
        <span class="text-gray-400">|</span>
        <?php if ($isLoggedIn): ?>
          <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 text-sm">Logout</a>
        <?php else: ?>
          <a href="login.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Masuk</a>
          <a href="register.php" class="px-3 py-1 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 text-sm">Daftar</a>
        <?php endif; ?>
      </nav>
      <div class="md:hidden">
        <a href="cart.php" class="p-2 rounded hover:bg-gray-100" aria-label="Keranjang">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 3h1.386a1 1 0 01.96.717L5.25 6.75H19.5l-2.25 7.5H7.5l-.75-3M7.5 17.25a1.5 1.5 0 103 0m4.5 0a1.5 1.5 0 103 0"/></svg>
        </a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-10">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl md:text-3xl font-bold">Flash Sale</h1>
      <div class="text-sm text-gray-600">Berakhir dalam: <span id="fs-countdown" class="font-mono text-blue-600">00:00:00</span></div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- AirPods 4 -->
      <div class="relative bg-white rounded-lg shadow p-4 flex flex-col items-center">
        <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Flash Sale</span>
        <img src="https://cdnpro.eraspace.com/media/catalog/product/a/p/apple_airpods_4th_gen__1.jpg" alt="AirPods 4" class="w-full h-56 object-contain mb-4 rounded bg-gray-50">
        <h5 class="font-semibold text-lg mb-2">AirPods 4</h5>
        <p class="mb-2 text-center"><del>Rp 2.499.000</del> <span class="text-red-600 font-bold">Rp 1.999.000</span></p>
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 add-to-cart" data-name="AirPods 4" data-price="1999000">Add to Cart</button>
      </div>

      <!-- Puma Speedcat OG -->
      <div class="relative bg-white rounded-lg shadow p-4 flex flex-col items-center">
        <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Flash Sale</span>
        <img src="https://images.puma.com/image/upload/f_auto,q_auto,b_rgb:fafafa,w_2000,h_2000/global/398846/02/fnd/IDN/fmt/png/Sepatu-Speedcat-OG-Unisex-Sneakers" alt="Puma Speedcat OG" class="w-full h-56 object-contain mb-4 rounded bg-gray-50">
        <h5 class="font-semibold text-lg mb-2">Puma Speedcat OG</h5>
        <p class="mb-2 text-center"><del>Rp 2.099.000</del> <span class="text-red-600 font-bold">Rp 1.699.000</span></p>
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 add-to-cart" data-name="Puma Speedcat OG" data-price="1699000">Add to Cart</button>
      </div>

      <!-- Crocs Classic Unisex Clog - Bone -->
      <div class="relative bg-white rounded-lg shadow p-4 flex flex-col items-center">
        <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Flash Sale</span>
        <img src="https://www.crocs.co.id/media/catalog/product/cache/94b40b305aac1a23ab36b89567ee43e0/0/7/07-CROCS-FFSSDCCRA-CCR10001-2Y2-White.jpg" alt="Crocs Classic Unisex Clog - Bone" class="w-full h-56 object-contain mb-4 rounded bg-gray-50">
        <h5 class="font-semibold text-lg mb-2">Crocs Classic Unisex Clog - Bone</h5>
        <p class="mb-2 text-center"><del>Rp 999.000</del> <span class="text-red-600 font-bold">Rp 749.000</span></p>
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 add-to-cart" data-name="Crocs Classic Unisex Clog - Bone" data-price="749000">Add to Cart</button>
      </div>

      <!-- Frank & Co Jewellery -->
      <div class="relative bg-white rounded-lg shadow p-4 flex flex-col items-center">
        <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Flash Sale</span>
        <img src="https://frankandcojewellery.com/media/thumb/banner-image/2024/12/19/agckdcmtyqdzgpxh4eumzi_size_600.webp" alt="Frank & Co Jewellery" class="w-full h-56 object-contain mb-4 rounded bg-gray-50">
        <h5 class="font-semibold text-lg mb-2">Frank &amp; Co Jewellery</h5>
        <p class="mb-2 text-center"><del>Rp 3.499.000</del> <span class="text-red-600 font-bold">Rp 2.799.000</span></p>
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 add-to-cart" data-name="Frank &amp; Co Jewellery" data-price="2799000">Add to Cart</button>
      </div>

      <!-- Apple Watch Series 10 -->
      <div class="relative bg-white rounded-lg shadow p-4 flex flex-col items-center">
        <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-semibold px-2 py-1 rounded">Flash Sale</span>
        <img src="https://cdnpro.eraspace.com/media/catalog/product/a/p/apple_watch_series_10_42mm_gps_jet_black_aluminium_case_with_black_sport_band_1.jpg" alt="Apple Watch Series 10" class="w-full h-56 object-contain mb-4 rounded bg-gray-50">
        <h5 class="font-semibold text-lg mb-2">Apple Watch Series 10</h5>
        <p class="mb-2 text-center"><del>Rp 7.299.000</del> <span class="text-red-600 font-bold">Rp 6.599.000</span></p>
        <button class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 add-to-cart" data-name="Apple Watch Series 10" data-price="6599000">Add to Cart</button>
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
          <li><a href="vouchers.php" class="hover:text-blue-500 transition-colors">Vouchers</a></li>
          <li><a href="flash_sale.php" class="hover:text-blue-500 transition-colors">Flash Sale</a></li>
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

  <script>
    // simple demo countdown (e.g., 3 hours)
    const end = Date.now() + 3 * 60 * 60 * 1000;
    const el = document.getElementById('fs-countdown');
    function fmt(n){return String(n).padStart(2,'0');}
    const t = setInterval(()=>{
      const diff = Math.max(0, end - Date.now());
      const h = Math.floor(diff/3600000);
      const m = Math.floor((diff%3600000)/60000);
      const s = Math.floor((diff%60000)/1000);
      if(el) el.textContent = `${fmt(h)}:${fmt(m)}:${fmt(s)}`;
      if(diff<=0) clearInterval(t);
    },1000);
  </script>
</body>
</html>
