<?php
session_start();
$username = $_SESSION['username'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hubungi Kami — GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/genz-store/" class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</a>
      <div class="flex items-center gap-3">
        <a href="index.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm">← Kembali</a>
        <?php if ($username): ?>
          <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin logout dari akun ini?');" class="text-sm px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700">Logout</a>
        <?php else: ?>
          <a href="login.php" class="text-sm px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700">Masuk</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-10 max-w-3xl">
    <section class="bg-white rounded-xl shadow p-6 md:p-8">
      <h1 class="text-2xl md:text-3xl font-bold mb-4">Hubungi Kami — GenZ’store</h1>
      <p class="text-gray-700 mb-6">Kalau kamu punya pertanyaan, butuh bantuan, atau mau komplain soal pesanan, kamu bisa hubungi kami lewat kontak berikut:</p>

      <div class="space-y-4 text-gray-800">
        <div class="flex items-start gap-3">
          <span class="text-xl">📱</span>
          <div>
            <div class="font-semibold">WhatsApp</div>
            <a href="https://wa.me/6280000000000" target="_blank" rel="noopener" class="text-blue-600 hover:underline">+62 8xxx-xxxx-xxxx</a>
          </div>
        </div>
        <div class="flex items-start gap-3">
          <span class="text-xl">📧</span>
          <div>
            <div class="font-semibold">Email</div>
            <a href="mailto:support@genzstore.com" class="text-blue-600 hover:underline">support@genzstore.com</a>
          </div>
        </div>
        <div class="flex items-start gap-3">
          <span class="text-xl">📸</span>
          <div>
            <div class="font-semibold">Instagram</div>
            <a href="https://instagram.com/genzstore.id" target="_blank" rel="noopener" class="text-blue-600 hover:underline">@genzstore.id</a>
          </div>
        </div>
      </div>

      <div class="mt-8">
        <div class="font-semibold text-gray-900 mb-2">Jam Operasional:</div>
        <ul class="text-gray-700">
          <li>Senin – Jumat : 09.00 – 21.00</li>
          <li>Sabtu – Minggu : 10.00 – 18.00</li>
        </ul>
        <p class="text-gray-700 mt-4">Kami bakal berusaha bales chat kamu secepat mungkin.</p>
      </div>

      <div class="mt-8 grid md:grid-cols-2 gap-4">
        <a href="about.php" class="w-full text-center px-4 py-2 rounded border border-gray-300 text-gray-700 hover:bg-gray-50">Tentang GenZ’store</a>
        <a href="/genz-store/" class="w-full text-center px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Kembali ke Beranda</a>
      </div>
    </section>
  </main>

  <footer class="text-center text-sm text-gray-500 py-6">© <?php echo date('Y'); ?> GenZ's Store. All rights reserved.</footer>
</body>
</html>
