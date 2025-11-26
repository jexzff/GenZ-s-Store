<?php
session_start();
require_once __DIR__ . '/courier_guard.php';
require_once __DIR__ . '/db.php';
$username = $_SESSION['username'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $text = trim($_POST['comment'] ?? '');
  if ($name !== '' && $text !== '') {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO comments (user_id, name, comment_text) VALUES (?, ?, ?)');
    $stmt->execute([$userId ?: null, $name, $text]);
    header('Location: about.php');
    exit;
  }
}

$comments = [];
try {
  $pdo = db();
  $comments = $pdo->query('SELECT name, comment_text, created_at FROM comments ORDER BY created_at DESC LIMIT 20')->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About — GenZ's Store</title>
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

  <main class="container mx-auto px-4 py-10 max-w-4xl">
    <section class="bg-white rounded-xl shadow p-6 md:p-8">
      <h1 class="text-2xl md:text-3xl font-bold mb-3">About — GenZ’store</h1>
      <p class="text-gray-700 leading-relaxed mb-4">
        GenZ’store adalah platform belanja online yang dibuat khusus untuk kamu yang pengen belanja dengan cara yang lebih cepat, simpel, dan kekinian. Kami menyediakan berbagai pilihan produk yang cocok buat kebutuhan anak muda—mulai dari fashion, aksesoris, sampai barang-barang lifestyle yang lagi trend.
      </p>
      <p class="text-gray-700 leading-relaxed mb-6">
        Di GenZ’store, kami percaya kalau belanja itu harus gampang, aman, dan nyaman. Karena itu, kami selalu berusaha ngasih harga terbaik, produk dengan kualitas terpercaya, dan pengiriman yang cepat.
      </p>

      <div class="grid md:grid-cols-2 gap-6 mb-6">
        <div class="bg-blue-50 border border-blue-100 rounded-lg p-5">
          <div class="font-semibold text-gray-900 mb-2">Kenapa pilih GenZ’store?</div>
          <ul class="text-gray-800 space-y-2">
            <li>✨ Produk kekinian & up-to-date</li>
            <li>💸 Harga bersahabat</li>
            <li>📦 Pengiriman cepat</li>
            <li>⚡ Proses belanja simpel</li>
            <li>💬 Customer service responsif</li>
          </ul>
        </div>
        <div class="bg-gray-50 border border-gray-200 rounded-lg p-5">
          <div class="font-semibold text-gray-900 mb-2">Misi Kami</div>
          <p class="text-gray-700">Membuat pengalaman belanja online jadi mudah, menyenangkan, dan relevan buat generasi sekarang—tanpa ribet.</p>
        </div>
      </div>

      <p class="text-gray-700 leading-relaxed mb-6">
        GenZ’store hadir untuk bantu kamu dapetin barang yang kamu mau tanpa ribet. Kamu tinggal pilih, checkout, selesai—barang langsung jalan ke kamu!
      </p>

      <div class="flex flex-wrap items-center gap-3">
        <a href="contact.php" class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Hubungi Kami</a>
        <a href="mailto:support@genzstore.com" class="px-4 py-2 rounded border border-gray-300 text-gray-700 hover:bg-gray-50">Email: support@genzstore.com</a>
      </div>
    </section>

    <section class="mt-8 bg-white rounded-xl shadow p-6 md:p-8">
      <h3 class="text-2xl font-bold mb-6">Customer Comments</h3>
      <div class="bg-gray-50 p-6 rounded-lg shadow max-w-2xl mx-auto">
        <form id="comment-form" method="post" action="about.php">
          <div class="mb-4">
            <label for="comment-name" class="block text-gray-700 font-semibold mb-2">Your Name</label>
            <input type="text" id="comment-name" name="name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-blue-500 transition-colors">
          </div>
          <div class="mb-4">
            <label for="comment-text" class="block text-gray-700 font-semibold mb-2">Your Comment</label>
            <textarea id="comment-text" name="comment" rows="4" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:border-blue-500 transition-colors"></textarea>
          </div>
          <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">Submit Comment</button>
        </form>
        <div id="comments-display" class="mt-6">
          <?php if ($comments): ?>
            <div class="space-y-3">
              <?php foreach ($comments as $c): ?>
                <div class="bg-white border border-gray-200 rounded p-3">
                  <div class="text-sm text-gray-500 mb-1"><?php echo htmlspecialchars($c['name']); ?> • <?php echo htmlspecialchars(date('d M Y H:i', strtotime($c['created_at']))); ?></div>
                  <div class="text-gray-800"><?php echo nl2br(htmlspecialchars($c['comment_text'])); ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="text-sm text-gray-500">Belum ada komentar.</div>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="text-center text-sm text-gray-500 py-6">© <?php echo date('Y'); ?> GenZ's Store. All rights reserved.</footer>
</body>
</html>
