<?php
session_start();
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/database.php';

// Pastikan struktur tabel products mendukung kebutuhan kelola produk
if (isset($pdo)) {
    // Tambah kolom-kolom yang dibutuhkan jika belum ada (abaikan error jika sudah ada)
    $alterStatements = [
        "ALTER TABLE products ADD COLUMN description TEXT NULL",
        "ALTER TABLE products ADD COLUMN category_slug VARCHAR(100) DEFAULT 'all'",
        "ALTER TABLE products ADD COLUMN sku VARCHAR(100) NULL",
        "ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0",
        "ALTER TABLE products ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'",
        "ALTER TABLE products ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE products ADD COLUMN is_recommended TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE products ADD COLUMN is_preorder TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE products ADD COLUMN compare_price DECIMAL(12,2) NULL",
        "ALTER TABLE products ADD COLUMN discount_price DECIMAL(12,2) NULL",
        "ALTER TABLE products ADD COLUMN video_url VARCHAR(500) NULL",
        "ALTER TABLE products ADD COLUMN size_info TEXT NULL",
    ];
    foreach ($alterStatements as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // kemungkinan kolom sudah ada, bisa diabaikan
        }
    }
}

$errors = [];
$success = '';

function sanitize($v) {
    return trim($v ?? '');
}

// Handle create / update produk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name   = sanitize($_POST['name'] ?? '');
    $price  = (float)($_POST['price'] ?? 0);
    $stock  = (int)($_POST['stock'] ?? 0);
    $sku    = sanitize($_POST['sku'] ?? '');
    $category = sanitize($_POST['category_slug'] ?? 'all');
    $description = sanitize($_POST['description'] ?? '');
    $sizeInfo = sanitize($_POST['size_info'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $isRecommended = isset($_POST['is_recommended']) ? 1 : 0;
    $isPreorder = isset($_POST['is_preorder']) ? 1 : 0;
    $comparePrice = strlen($_POST['compare_price'] ?? '') ? (float)$_POST['compare_price'] : null;
    $discountPrice = strlen($_POST['discount_price'] ?? '') ? (float)$_POST['discount_price'] : null;
    $videoUrl = sanitize($_POST['video_url'] ?? '');

    if ($name === '') $errors[] = 'Nama produk wajib diisi.';
    if ($price <= 0) $errors[] = 'Harga harus lebih besar dari 0.';

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    $imagePath = '';

    // Upload foto jika ada file baru
    if (!empty($_FILES['image']['name'] ?? '')) {
        $f = $_FILES['image'];
        if ($f['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $fileName = 'product_' . time() . '_' . mt_rand(1000,9999) . ($ext ? ('.' . $ext) : '');
            $dest = $uploadDir . $fileName;
            if (move_uploaded_file($f['tmp_name'], $dest)) {
                $imagePath = 'uploads/' . $fileName;
            } else {
                $errors[] = 'Gagal mengunggah gambar produk.';
            }
        } else {
            $errors[] = 'Terjadi kesalahan saat upload gambar (kode ' . (int)$f['error'] . ').';
        }
    }

    if (empty($errors) && isset($pdo)) {
        if ($action === 'create') {
            try {
                // Coba simpan ke kolom lengkap; fallback jika kolom belum ada
                $sql = "INSERT INTO products (name, price, img, description, category_slug, sku, stock, status, is_featured, is_recommended, is_preorder, compare_price, discount_price, video_url, size_info)
                        VALUES (:name, :price, :img, :description, :category_slug, :sku, :stock, :status, :is_featured, :is_recommended, :is_preorder, :compare_price, :discount_price, :video_url, :size_info)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $name,
                    ':price' => $price,
                    ':img' => $imagePath,
                    ':description' => $description,
                    ':category_slug' => $category,
                    ':sku' => $sku,
                    ':stock' => $stock,
                    ':status' => $status,
                    ':is_featured' => $isFeatured,
                    ':is_recommended' => $isRecommended,
                    ':is_preorder' => $isPreorder,
                    ':compare_price' => $comparePrice,
                    ':discount_price' => $discountPrice,
                    ':video_url' => $videoUrl,
                    ':size_info' => $sizeInfo,
                ]);
                $success = 'Produk baru berhasil ditambahkan.';
            } catch (Throwable $e) {
                $errors[] = 'Gagal menyimpan produk: ' . $e->getMessage();
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'ID produk tidak valid.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
                    $stmt->execute([$id]);
                    $current = $stmt->fetch();
                    if (!$current) {
                        $errors[] = 'Produk tidak ditemukan.';
                    } else {
                        $finalImage = $current['img'] ?? ($current['image_url'] ?? '');
                        if ($imagePath !== '') {
                            $finalImage = $imagePath;
                        }
                        $sql = "UPDATE products SET
                                name = :name,
                                price = :price,
                                description = :description,
                                category_slug = :category_slug,
                                sku = :sku,
                                stock = :stock,
                                status = :status,
                                is_featured = :is_featured,
                                is_recommended = :is_recommended,
                                is_preorder = :is_preorder,
                                compare_price = :compare_price,
                                discount_price = :discount_price,
                                video_url = :video_url,
                                size_info = :size_info";
                        if ($finalImage !== '') {
                            $sql .= ", img = :img";
                        }
                        $sql .= " WHERE id = :id";
                        $stmt = $pdo->prepare($sql);
                        $params = [
                            ':id' => $id,
                            ':name' => $name,
                            ':price' => $price,
                            ':description' => $description,
                            ':category_slug' => $category,
                            ':sku' => $sku,
                            ':stock' => $stock,
                            ':status' => $status,
                            ':is_featured' => $isFeatured,
                            ':is_recommended' => $isRecommended,
                            ':is_preorder' => $isPreorder,
                            ':compare_price' => $comparePrice,
                            ':discount_price' => $discountPrice,
                            ':video_url' => $videoUrl,
                            ':size_info' => $sizeInfo,
                        ];
                        if ($finalImage !== '') {
                            $params[':img'] = $finalImage;
                        }
                        $stmt->execute($params);
                        $pdo->commit();
                        $success = 'Produk berhasil diperbarui.';
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $errors[] = 'Gagal memperbarui produk: ' . $e->getMessage();
                }
            }
        }
    }
}

// Handle toggle status (aktif/nonaktif) dan soft delete
if (isset($_GET['toggle']) && isset($pdo)) {
    $id = (int)$_GET['toggle'];
    try {
        $pdo->exec("UPDATE products SET status = IF(status='active','inactive','active') WHERE id = " . $id);
        header('Location: manage_products.php');
        exit;
    } catch (Throwable $e) {}
}

if (isset($_GET['delete']) && isset($pdo)) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p) {
            $path = '';
            if (!empty($p['img'] ?? '')) $path = $p['img'];
            elseif (!empty($p['image_url'] ?? '')) $path = $p['image_url'];
            if ($path && strpos($path, 'uploads/') === 0) {
                $file = __DIR__ . '/' . $path;
                if (file_exists($file)) @unlink($file);
            }
        }
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: manage_products.php');
        exit;
    } catch (Throwable $e) {}
}

// Ambil produk untuk list & monitoring
$products = [];
$bestProducts = [];
$leastProducts = [];
$lowStockProducts = [];

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC, id DESC");
        $products = $stmt->fetchAll();
    } catch (Throwable $e) {}

    // Produk laris & jarang dibeli
    try {
        $sql = "SELECT oi.product_id, oi.name, SUM(oi.qty) AS total_qty
                FROM order_items oi
                GROUP BY oi.product_id, oi.name
                ORDER BY total_qty DESC
                LIMIT 5";
        $bestProducts = $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {}

    try {
        $sql = "SELECT p.id, p.name, COALESCE(SUM(oi.qty),0) AS total_qty
                FROM products p
                LEFT JOIN order_items oi ON oi.product_id = p.id
                GROUP BY p.id, p.name
                ORDER BY total_qty ASC
                LIMIT 5";
        $leastProducts = $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {}

    try {
        $sql = "SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 10";
        $lowStockProducts = $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {}
}

$editProduct = null;
if (isset($_GET['edit']) && isset($pdo)) {
    $id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $editProduct = $stmt->fetch();
    } catch (Throwable $e) {}
}

?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kelola Produk - GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-inter min-h-screen">
  <main class="max-w-6xl mx-auto px-4 py-6 space-y-6">
    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <div>
        <h1 class="text-xl font-semibold">Kelola Produk</h1>
        <p class="text-sm text-gray-600">Tambah, perbarui, atur stok, dan analisis performa produk.</p>
      </div>
      <div class="flex items-center gap-3">
        <a href="admin_dashboard.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali ke Dashboard</a>
        <a href="preview_home.php" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">Kembali ke Toko</a>
      </div>
    </header>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded text-sm">
        <ul class="list-disc pl-5 space-y-1">
          <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php elseif ($success): ?>
      <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded text-sm">
        <?php echo htmlspecialchars($success); ?>
      </div>
    <?php endif; ?>

    <!-- Form Tambah / Edit Produk -->
    <section class="bg-white rounded-lg shadow-sm p-4">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-semibold"><?php echo $editProduct ? 'Edit Produk' : 'Tambah Produk Baru'; ?></h2>
      </div>
      <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
        <input type="hidden" name="action" value="<?php echo $editProduct ? 'update' : 'create'; ?>">
        <?php if ($editProduct): ?>
          <input type="hidden" name="id" value="<?php echo (int)$editProduct['id']; ?>">
        <?php endif; ?>

        <div class="md:col-span-2">
          <label class="block mb-1">Nama Produk</label>
          <input type="text" name="name" class="w-full border rounded px-3 py-2" required value="<?php echo htmlspecialchars($editProduct['name'] ?? ''); ?>">
        </div>

        <div>
          <label class="block mb-1">Harga</label>
          <input type="number" name="price" class="w-full border rounded px-3 py-2" required value="<?php echo htmlspecialchars($editProduct['price'] ?? ''); ?>">
        </div>
        <div>
          <label class="block mb-1">Stok</label>
          <input type="number" name="stock" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editProduct['stock'] ?? '0'); ?>">
        </div>

        <div>
          <label class="block mb-1">SKU / Kode Produk</label>
          <input type="text" name="sku" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editProduct['sku'] ?? ''); ?>">
        </div>
        <div>
          <label class="block mb-1">Kategori</label>
          <input type="text" name="category_slug" class="w-full border rounded px-3 py-2" placeholder="contoh: pakaian-pria" value="<?php echo htmlspecialchars($editProduct['category_slug'] ?? 'all'); ?>">
        </div>

        <div class="md:col-span-2">
          <label class="block mb-1">Deskripsi</label>
          <textarea name="description" rows="3" class="w-full border rounded px-3 py-2"><?php echo htmlspecialchars($editProduct['description'] ?? ''); ?></textarea>
        </div>

        <div class="md:col-span-2">
          <label class="block mb-1">Info Ukuran / Varian (opsional)</label>
          <textarea name="size_info" rows="2" class="w-full border rounded px-3 py-2" placeholder="Contoh: Baju - S, M, L / Tumbler - 350ml, 500ml, 750ml"><?php echo htmlspecialchars($editProduct['size_info'] ?? ''); ?></textarea>
        </div>

        <div>
          <label class="block mb-1">Harga Coret (opsional)</label>
          <input type="number" step="0.01" name="compare_price" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editProduct['compare_price'] ?? ''); ?>">
        </div>
        <div>
          <label class="block mb-1">Harga Diskon (opsional)</label>
          <input type="number" step="0.01" name="discount_price" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editProduct['discount_price'] ?? ''); ?>">
        </div>

        <div>
          <label class="block mb-1">Status</label>
          <select name="status" class="w-full border rounded px-3 py-2">
            <?php $st = $editProduct['status'] ?? 'active'; ?>
            <option value="active" <?php echo $st === 'active' ? 'selected' : ''; ?>>Aktif (tampil di katalog)</option>
            <option value="inactive" <?php echo $st === 'inactive' ? 'selected' : ''; ?>>Nonaktif / Disembunyikan</option>
          </select>
        </div>
        <div class="flex flex-col justify-center gap-2">
          <?php $ef = (int)($editProduct['is_featured'] ?? 0); $er = (int)($editProduct['is_recommended'] ?? 0); $ep = (int)($editProduct['is_preorder'] ?? 0); ?>
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_featured" <?php echo $ef ? 'checked' : ''; ?>>
            <span>Produk Unggulan</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_recommended" <?php echo $er ? 'checked' : ''; ?>>
            <span>Produk Rekomendasi</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_preorder" <?php echo $ep ? 'checked' : ''; ?>>
            <span>Pre-order</span>
          </label>
        </div>

        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block mb-1">Foto Produk (HD)</label>
            <input type="file" name="image" class="w-full border rounded px-3 py-2 bg-white">
            <?php if ($editProduct): ?>
              <?php
                $img = '';
                if (!empty($editProduct['img'] ?? '')) $img = $editProduct['img'];
                elseif (!empty($editProduct['image_url'] ?? '')) $img = $editProduct['image_url'];
              ?>
              <?php if ($img): ?>
                <div class="mt-2">
                  <img src="<?php echo htmlspecialchars($img); ?>" alt="Current" class="w-24 h-24 object-cover rounded border">
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
          <div>
            <label class="block mb-1">Video Produk (opsional)</label>
            <input type="url" name="video_url" class="w-full border rounded px-3 py-2" placeholder="https://..." value="<?php echo htmlspecialchars($editProduct['video_url'] ?? ''); ?>">
            <p class="text-xs text-gray-500 mt-1">Link ke video YouTube/host lain, jika ada.</p>
          </div>
        </div>

        <div class="md:col-span-2 flex justify-end mt-2">
          <button type="submit" class="px-4 py-2 rounded bg-blue-600 text-white text-sm hover:bg-blue-700">
            <?php echo $editProduct ? 'Simpan Perubahan' : 'Tambah Produk'; ?>
          </button>
        </div>
      </form>
    </section>

    <!-- Daftar Produk -->
    <section class="bg-white rounded-lg shadow-sm p-4">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-semibold">Daftar Produk</h2>
      </div>
      <?php if (empty($products)): ?>
        <p class="text-sm text-gray-500">Belum ada produk.</p>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="min-w-full text-xs md:text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Produk</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Harga</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Stok</th>
                <th class="px-3 py-2 text-left font-medium text-gray-600">Status</th>
                <th class="px-3 py-2 text-right font-medium text-gray-600">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <?php foreach ($products as $p): ?>
                <tr>
                  <td class="px-3 py-2 align-top flex items-center gap-2">
                    <?php
                      $img = '';
                      if (!empty($p['img'] ?? '')) $img = $p['img'];
                      elseif (!empty($p['image_url'] ?? '')) $img = $p['image_url'];
                    ?>
                    <?php if ($img): ?>
                      <img src="<?php echo htmlspecialchars($img); ?>" alt="" class="w-10 h-10 rounded object-cover border">
                    <?php endif; ?>
                    <div>
                      <div class="font-medium text-gray-800 max-w-xs truncate"><?php echo htmlspecialchars($p['name'] ?? ''); ?></div>
                      <div class="text-[11px] text-gray-500 flex gap-2">
                        <?php if (!empty($p['sku'] ?? '')): ?>
                          <span>SKU: <?php echo htmlspecialchars($p['sku']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($p['category_slug'] ?? '')): ?>
                          <span>Kategori: <?php echo htmlspecialchars($p['category_slug']); ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td class="px-3 py-2 align-top">
                    <?php
                      $base = (float)($p['price'] ?? 0);
                      $cmp  = isset($p['compare_price']) ? (float)$p['compare_price'] : 0;
                      $disc = isset($p['discount_price']) ? (float)$p['discount_price'] : 0;
                    ?>
                    <div class="font-semibold text-gray-900">Rp <?php echo number_format($base, 0, ',', '.'); ?></div>
                    <?php if ($cmp > 0 && $cmp > $base): ?>
                      <div class="text-[11px] text-gray-400 line-through">Rp <?php echo number_format($cmp, 0, ',', '.'); ?></div>
                    <?php endif; ?>
                    <?php if ($disc > 0 && $disc < $base): ?>
                      <div class="text-[11px] text-emerald-600">Diskon: Rp <?php echo number_format($disc, 0, ',', '.'); ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-2 align-top">
                    <div class="font-medium"><?php echo (int)($p['stock'] ?? 0); ?> pcs</div>
                    <?php if ((int)($p['stock'] ?? 0) <= 5): ?>
                      <div class="text-[11px] text-red-600">Stok menipis</div>
                    <?php endif; ?>
                  </td>
                  <td class="px-3 py-2 align-top">
                    <?php $st = $p['status'] ?? 'active'; ?>
                    <div class="mb-1">
                      <?php if ($st === 'active'): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-green-50 text-green-700 text-[11px]">Aktif</span>
                      <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 text-[11px]">Nonaktif</span>
                      <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap gap-1 text-[10px] text-gray-500">
                      <?php if (!empty($p['is_featured'] ?? 0)): ?><span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">Unggulan</span><?php endif; ?>
                      <?php if (!empty($p['is_recommended'] ?? 0)): ?><span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">Rekomendasi</span><?php endif; ?>
                      <?php if (!empty($p['is_preorder'] ?? 0)): ?><span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700">Pre-order</span><?php endif; ?>
                    </div>
                  </td>
                  <td class="px-3 py-2 align-top text-right space-x-2 whitespace-nowrap">
                    <a href="manage_products.php?edit=<?php echo (int)$p['id']; ?>" class="text-xs text-blue-600 hover:underline">Edit</a>
                    <a href="manage_products.php?toggle=<?php echo (int)$p['id']; ?>" class="text-xs text-indigo-600 hover:underline"><?php echo ($st === 'active') ? 'Nonaktifkan' : 'Aktifkan'; ?></a>
                    <a href="manage_products.php?delete=<?php echo (int)$p['id']; ?>" class="text-xs text-red-600 hover:underline" onclick="return confirm('Hapus produk ini secara permanen?');">Hapus</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <!-- Monitoring Produk -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div class="bg-white rounded-lg shadow-sm p-4">
        <h3 class="text-sm font-semibold mb-2">Produk Paling Laris</h3>
        <?php if (empty($bestProducts)): ?>
          <p class="text-xs text-gray-500">Belum ada data penjualan.</p>
        <?php else: ?>
          <ul class="text-xs text-gray-700 space-y-1">
            <?php foreach ($bestProducts as $bp): ?>
              <li class="flex justify-between">
                <span class="truncate max-w-[140px]"><?php echo htmlspecialchars($bp['name']); ?></span>
                <span class="font-semibold"><?php echo (int)$bp['total_qty']; ?>x</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <h3 class="text-sm font-semibold mb-2">Produk Jarang Dibeli</h3>
        <?php if (empty($leastProducts)): ?>
          <p class="text-xs text-gray-500">Belum ada data.</p>
        <?php else: ?>
          <ul class="text-xs text-gray-700 space-y-1">
            <?php foreach ($leastProducts as $lp): ?>
              <li class="flex justify-between">
                <span class="truncate max-w-[140px]"><?php echo htmlspecialchars($lp['name']); ?></span>
                <span class="font-semibold"><?php echo (int)$lp['total_qty']; ?>x</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <div class="bg-white rounded-lg shadow-sm p-4">
        <h3 class="text-sm font-semibold mb-2">Stok Menipis</h3>
        <?php if (empty($lowStockProducts)): ?>
          <p class="text-xs text-gray-500">Tidak ada produk dengan stok menipis.</p>
        <?php else: ?>
          <ul class="text-xs text-gray-700 space-y-1">
            <?php foreach ($lowStockProducts as $ls): ?>
              <li class="flex justify-between">
                <span class="truncate max-w-[140px]"><?php echo htmlspecialchars($ls['name']); ?></span>
                <span class="font-semibold"><?php echo (int)$ls['stock']; ?> pcs</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>
  </main>
</body>
</html>
