<?php
session_start();
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/database.php';

// Pastikan tabel banners tersedia (dipakai juga untuk slider)
if (isset($pdo)) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS banners (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(20) NOT NULL DEFAULT 'banner',
        title VARCHAR(255) NOT NULL,
        image_url VARCHAR(500) DEFAULT NULL,
        link_url VARCHAR(500) DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

// Handle form submit tambah slider
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title     = trim($_POST['title'] ?? '');
    $imageUrl  = trim($_POST['image_url'] ?? '');
    $linkUrl   = trim($_POST['link_url'] ?? '');
    $isActive  = isset($_POST['is_active']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') {
        $error = 'Judul slider wajib diisi.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO banners (type, title, image_url, link_url, is_active, sort_order) VALUES ("slider", ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $imageUrl, $linkUrl, $isActive, $sortOrder]);
        header('Location: manage_slider.php');
        exit;
    }
}

// Handle hapus
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare('DELETE FROM banners WHERE id = ? AND type = "slider"');
    $stmt->execute([$id]);
    header('Location: manage_slider.php');
    exit;
}

// Handle toggle aktif/nonaktif
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    $stmt = $pdo->prepare('UPDATE banners SET is_active = 1 - is_active WHERE id = ? AND type = "slider"');
    $stmt->execute([$id]);
    header('Location: manage_slider.php');
    exit;
}

// Ambil semua slider
$sliders = [];
if (isset($pdo)) {
    $stmt = $pdo->prepare('SELECT * FROM banners WHERE type = "slider" ORDER BY sort_order ASC, id DESC');
    $stmt->execute();
    $sliders = $stmt->fetchAll();
}
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kelola Slider - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter min-h-screen">
  <main class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    <header class="flex items-center justify-between">
      <h1 class="text-xl font-semibold">Kelola Slider</h1>
      <a href="admin_dashboard.php" class="text-sm text-blue-600 hover:underline">← Kembali ke Dashboard</a>
    </header>

    <section class="bg-white rounded-lg shadow-sm p-4">
      <h2 class="text-sm font-semibold mb-3">Tambah Slide Baru</h2>
      <?php if ($error): ?>
        <div class="mb-3 text-sm text-red-600"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      <form method="post" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
        <input type="hidden" name="action" value="create">
        <div class="md:col-span-2">
          <label class="block mb-1">Judul Slider</label>
          <input type="text" name="title" class="w-full border rounded px-3 py-2 text-sm" required>
        </div>
        <div>
          <label class="block mb-1">URL Gambar</label>
          <input type="url" name="image_url" class="w-full border rounded px-3 py-2 text-sm" placeholder="https://...">
        </div>
        <div>
          <label class="block mb-1">Link Tujuan (opsional)</label>
          <input type="url" name="link_url" class="w-full border rounded px-3 py-2 text-sm" placeholder="https://...">
        </div>
        <div>
          <label class="block mb-1">Urutan</label>
          <input type="number" name="sort_order" value="0" class="w-full border rounded px-3 py-2 text-sm">
        </div>
        <div class="flex items-center gap-2 mt-1">
          <input id="is_active" type="checkbox" name="is_active" checked class="rounded border-gray-300">
          <label for="is_active" class="text-sm text-gray-700">Aktif</label>
        </div>
        <div class="md:col-span-2 flex justify-end">
          <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">Simpan Slide</button>
        </div>
      </form>
    </section>

    <section class="bg-white rounded-lg shadow-sm p-4">
      <h2 class="text-sm font-semibold mb-3">Daftar Slider</h2>
      <?php if (empty($sliders)): ?>
        <p class="text-sm text-gray-500">Belum ada slider.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs md:text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Judul</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Gambar</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Link</th>
                <th class="px-3 py-2 text-center font-medium text-gray-600">Urutan</th>
                <th class="px-3 py-2 text-center font-medium text-gray-600">Status</th>
                <th class="px-3 py-2 text-right font-medium text-gray-600">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <?php foreach ($sliders as $slide): ?>
                <tr>
                  <td class="px-3 py-2 align-top max-w-xs">
                    <div class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($slide['title']); ?></div>
                  </td>
                  <td class="px-3 py-2 align-top">
                    <?php if (!empty($slide['image_url'])): ?>
                      <img src="<?php echo htmlspecialchars($slide['image_url']); ?>" alt="Slide" class="w-24 h-12 object-cover rounded border">
                    <?php else: ?>
                      <span class="text-gray-400">(tidak ada)</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-2 align-top">
                    <?php if (!empty($slide['link_url'])): ?>
                      <a href="<?php echo htmlspecialchars($slide['link_url']); ?>" target="_blank" class="text-blue-600 hover:underline truncate inline-block max-w-[160px]">Link</a>
                    <?php else: ?>
                      <span class="text-gray-400">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-2 text-center align-top"><?php echo (int) $slide['sort_order']; ?></td>
                  <td class="px-3 py-2 text-center align-top">
                    <?php if ((int)$slide['is_active'] === 1): ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-green-50 text-green-700 text-[11px]">Aktif</span>
                    <?php else: ?>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 text-[11px]">Non-aktif</span>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-2 text-right align-top space-x-2 whitespace-nowrap">
                    <a href="manage_slider.php?toggle=<?php echo (int)$slide['id']; ?>" class="text-xs text-indigo-600 hover:underline"><?php echo (int)$slide['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan'; ?></a>
                    <a href="manage_slider.php?delete=<?php echo (int)$slide['id']; ?>" class="text-xs text-red-600 hover:underline" onclick="return confirm('Hapus slide ini?');">Hapus</a>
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
