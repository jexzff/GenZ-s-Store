<?php
session_start();
$role = $_SESSION['role'] ?? 'user';
if ($role !== 'kurir') { header('Location: index.php'); exit; }
$username = $_SESSION['username'] ?? 'Kurir';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Jobdesk Kurir - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter">
  <header class="bg-white shadow-sm sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="courier_dashboard.php" class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</a>
      <div class="flex items-center gap-3">
        <span class="hidden sm:inline text-xs text-gray-500">Mode Kurir</span>
        <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">KURIR</span>
        <a href="logout.php" class="text-sm text-red-600 hover:underline">Logout</a>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold mb-1">Halo, <?php echo htmlspecialchars($username); ?> 👋</h1>
        <p class="text-sm text-gray-600">Ini adalah jobdesk kamu sebagai kurir GenZ's Store. Selesaikan pengantaran tepat waktu dan jaga rating kamu tetap tinggi.</p>
      </div>
      <div class="flex items-center gap-3">
        <div class="text-right">
          <div class="text-[11px] uppercase tracking-wide text-gray-500">Rating Kurir (dummy)</div>
          <div class="text-lg font-semibold text-yellow-500">4.9<span class="text-sm text-gray-500"> / 5.0</span></div>
        </div>
      </div>
    </div>

    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="bg-white rounded-lg shadow-sm p-4 flex items-center justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-gray-500 mb-1">Tugas Hari Ini</div>
          <div class="text-2xl font-bold">8</div>
          <div class="text-xs text-gray-500 mt-1">Total order yang harus diantar hari ini.</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 text-lg">📦</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4 flex items-center justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-gray-500 mb-1">Selesai</div>
          <div class="text-2xl font-bold text-green-600">3</div>
          <div class="text-xs text-gray-500 mt-1">Order yang sudah berhasil diantar.</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-green-50 flex items-center justify-center text-green-600 text-lg">✅</div>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4 flex items-center justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-gray-500 mb-1">Dalam Perjalanan</div>
          <div class="text-2xl font-bold text-blue-600">2</div>
          <div class="text-xs text-gray-500 mt-1">Order yang sedang kamu antar.</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 text-lg">🛵</div>
      </div>
    </section>

    <section class="bg-white rounded-lg shadow-sm p-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
          <div class="font-semibold">Daftar Tugas Pengantaran</div>
          <p class="text-xs text-gray-500">Data masih dummy. Nantinya bisa dihubungkan ke data pesanan asli dari database.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
          <span class="text-gray-500 mr-1">Filter:</span>
          <button class="px-2.5 py-1 rounded-full border border-blue-600 text-blue-600 bg-blue-50">Semua</button>
          <button class="px-2.5 py-1 rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50">Siap Diantar</button>
          <button class="px-2.5 py-1 rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50">Dalam Perjalanan</button>
          <button class="px-2.5 py-1 rounded-full border border-gray-200 text-gray-700 hover:bg-gray-50">Selesai</button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left border-t border-gray-200">
          <thead class="bg-gray-50 text-gray-700">
            <tr>
              <th class="px-3 py-2 border-b">Order ID</th>
              <th class="px-3 py-2 border-b">Nama Penerima</th>
              <th class="px-3 py-2 border-b">Alamat</th>
              <th class="px-3 py-2 border-b">Metode Bayar</th>
              <th class="px-3 py-2 border-b">Status</th>
              <th class="px-3 py-2 border-b text-center">Aksi Cepat</th>
            </tr>
          </thead>
          <tbody>
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2 border-b">ORD-00123</td>
              <td class="px-3 py-2 border-b">Budi Santoso</td>
              <td class="px-3 py-2 border-b">Jl. Melati No. 10, Jakarta</td>
              <td class="px-3 py-2 border-b">COD</td>
              <td class="px-3 py-2 border-b">
                <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">Siap Diantar</span>
              </td>
              <td class="px-3 py-2 border-b text-center space-x-1">
                <button class="px-2 py-1 text-xs rounded bg-blue-600 text-white">Berangkat</button>
                <button class="px-2 py-1 text-xs rounded bg-green-600 text-white">Sampai</button>
              </td>
            </tr>
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2 border-b">ORD-00124</td>
              <td class="px-3 py-2 border-b">Siti Aisyah</td>
              <td class="px-3 py-2 border-b">Perum Gading Indah Blok B2, Bandung</td>
              <td class="px-3 py-2 border-b">Transfer</td>
              <td class="px-3 py-2 border-b">
                <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">Dalam Perjalanan</span>
              </td>
              <td class="px-3 py-2 border-b text-center space-x-1">
                <button class="px-2 py-1 text-xs rounded bg-green-600 text-white">Sampai</button>
              </td>
            </tr>
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2 border-b">ORD-00125</td>
              <td class="px-3 py-2 border-b">Andi Wijaya</td>
              <td class="px-3 py-2 border-b">Jl. Kenanga No. 5, Surabaya</td>
              <td class="px-3 py-2 border-b">E-Wallet</td>
              <td class="px-3 py-2 border-b">
                <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Selesai</span>
              </td>
              <td class="px-3 py-2 border-b text-center text-[11px] text-gray-500">Order sudah selesai ✅</td>
            </tr>
          </tbody>
        </table>
      </div>

      <p class="mt-3 text-xs text-gray-500">Tombol di atas belum terhubung ke backend (hanya tampilan). Nantinya bisa dibuat untuk update status order secara real-time.</p>
    </section>
  </main>
</body>
</html>
