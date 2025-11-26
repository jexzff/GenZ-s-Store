<?php
session_start();

$isLoggedIn = isset($_SESSION['username']);

if (!isset($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$CSRF = $_SESSION['csrf_token'];

if (!isset($_SESSION['addresses']) || !is_array($_SESSION['addresses'])) {
  $_SESSION['addresses'] = [];
}
$addresses = &$_SESSION['addresses'];

function add_notification($msg) {
  if (!isset($_SESSION['notifications']) || !is_array($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [];
  }
  $_SESSION['notifications'][] = [
    'message' => $msg,
    'time' => date('Y-m-d H:i:s')
  ];
}

function clean($s) { return trim(filter_var($s, FILTER_SANITIZE_STRING)); }

$errors = [];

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

  $action = $_POST['action'] ?? '';

  if ($action === 'add' || $action === 'edit') {
    $name          = clean($_POST['name'] ?? '');
    $phone         = clean($_POST['phone'] ?? '');
    $addressLabel  = clean($_POST['address_label'] ?? '');
    $province      = clean($_POST['province'] ?? '');
    $city          = clean($_POST['city'] ?? '');
    $district      = clean($_POST['district'] ?? '');
    $subdistrict   = clean($_POST['subdistrict'] ?? '');
    $postal        = clean($_POST['postal_code'] ?? '');
    $address       = clean($_POST['address'] ?? '');
    $locationPin   = clean($_POST['location_pin'] ?? '');
    $note          = clean($_POST['note'] ?? '');
    $setPrimary    = !empty($_POST['set_as_primary']);

    if ($name === '') $errors[] = 'Nama penerima wajib diisi';
    if ($phone === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) $errors[] = 'Nomor HP tidak valid';
    if ($address === '') $errors[] = 'Alamat lengkap wajib diisi';
    if ($postal === '' || !preg_match('/^\d{5}$/', $postal)) $errors[] = 'Kode pos harus 5 digit';

    if (empty($errors)) {
      if ($action === 'add') {
        $id = bin2hex(random_bytes(6));

        // jika set sebagai primary, matikan default lain
        if ($setPrimary && !empty($addresses)) {
          foreach ($addresses as &$a) { $a['is_default'] = false; }
          unset($a);
        }

        $addresses[$id] = [
          'id'           => $id,
          'name'         => $name,
          'phone'        => $phone,
          'label'        => $addressLabel,
          'province'     => $province,
          'city'         => $city,
          'district'     => $district,
          'subdistrict'  => $subdistrict,
          'postal_code'  => $postal,
          'address'      => $address,
          'location_pin' => $locationPin,
          'note'         => $note,
          'is_default'   => $setPrimary || empty($addresses),
        ];
        add_notification('Alamat baru berhasil ditambahkan.');
      } else {
        $id = $_POST['id'] ?? '';
        if ($id && isset($addresses[$id])) {

          if ($setPrimary) {
            foreach ($addresses as &$a) { $a['is_default'] = false; }
            unset($a);
          }

          $addresses[$id]['name']         = $name;
          $addresses[$id]['phone']        = $phone;
          $addresses[$id]['label']        = $addressLabel;
          $addresses[$id]['province']     = $province;
          $addresses[$id]['city']         = $city;
          $addresses[$id]['district']     = $district;
          $addresses[$id]['subdistrict']  = $subdistrict;
          $addresses[$id]['postal_code']  = $postal;
          $addresses[$id]['address']      = $address;
          $addresses[$id]['location_pin'] = $locationPin;
          $addresses[$id]['note']         = $note;
          if ($setPrimary) {
            $addresses[$id]['is_default'] = true;
          }
          add_notification('Alamat berhasil diperbarui.');
        }
      }
      header('Location: addresses.php');
      exit;
    }
  }

  if ($action === 'delete') {
    $id = $_POST['id'] ?? '';
    if ($id && isset($addresses[$id])) {
      $wasDefault = !empty($addresses[$id]['is_default']);
      unset($addresses[$id]);
      if ($wasDefault && !empty($addresses)) {
        // Set first as default
        $keys = array_keys($addresses);
        $addresses[$keys[0]]['is_default'] = true;
      }
      add_notification('Alamat dihapus.');
    }
    header('Location: addresses.php');
    exit;
  }

  if ($action === 'set_default') {
    $id = $_POST['id'] ?? '';
    if ($id && isset($addresses[$id])) {
      foreach ($addresses as &$a) { $a['is_default'] = false; }
      $addresses[$id]['is_default'] = true;
      unset($a);
      add_notification('Alamat default telah diperbarui.');
    }
    header('Location: addresses.php');
    exit;
  }
}

$editId = isset($_GET['edit']) ? $_GET['edit'] : '';
$editItem = ($editId && isset($addresses[$editId])) ? $addresses[$editId] : null;

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shipping Address | GenZ's Store</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800">
  <header class="bg-white border-b sticky top-0 z-40">
    <div class="container mx-auto px-4 py-3 flex items-center justify-between">
      <a href="/" class="flex items-center gap-2">
        <img src="uploads/logo.png" alt="GenZ's Store" class="h-8 w-auto" onerror="this.style.display='none'">
        <span class="font-bold text-lg text-gray-900">GenZ<span class="text-blue-600">'s</span> Store</span>
      </a>
      <?php $backToProfile = (isset($_GET['from']) && $_GET['from'] === 'profile'); ?>
      <div class="flex items-center gap-3">
        <a href="<?php echo $backToProfile ? 'profile.php' : 'index.php'; ?>" class="px-3 py-1 rounded border border-gray-300 text-gray-700 hover:bg-blue-600 hover:text-white hover:border-blue-600 text-sm transition-colors">← Kembali</a>
        <?php if ($isLoggedIn): ?>
          <a href="cart.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Lihat Keranjang</a>
        <?php else: ?>
          <a href="login.php" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm">Masuk</a>
          <a href="register.php" class="px-3 py-1 border border-gray-300 text-gray-700 rounded hover:bg-gray-50 text-sm">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">🏠 Shipping Address</h1>

    <?php if (!$isLoggedIn): ?>
      <div class="bg-white rounded-xl shadow p-6 text-center">
        <h2 class="text-xl font-semibold mb-2">Masuk untuk mengelola alamat</h2>
        <p class="text-gray-600 mb-4">Login dulu ya, supaya kamu bisa menambah, edit, dan set default alamat.</p>
        <a href="login.php" class="inline-block px-5 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Masuk</a>
      </div>
    <?php else: ?>

      <?php if (!empty($errors)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-lg p-4">
          <ul class="list-disc pl-5 text-sm">
            <?php foreach ($errors as $e): ?>
              <li><?php echo htmlspecialchars($e); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- Add New Address -->
      <section class="bg-white rounded-xl shadow p-6 mb-8">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold">Tambah Alamat Baru</h2>
        </div>
        <form method="post" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
          <input type="hidden" name="action" value="add">

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm text-gray-700 mb-1">Nama penerima</label>
              <input name="name" class="w-full border rounded px-3 py-2" required>
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Nomor HP</label>
              <input name="phone" class="w-full border rounded px-3 py-2" placeholder="0812xxxxx" required>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-sm text-gray-700 mb-1">Label alamat</label>
              <input name="address_label" class="w-full border rounded px-3 py-2" placeholder="Rumah, Kantor, dll">
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Provinsi</label>
              <input name="province" class="w-full border rounded px-3 py-2" placeholder="Provinsi">
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Kota/Kabupaten</label>
              <input name="city" class="w-full border rounded px-3 py-2" placeholder="Kota atau kabupaten">
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-sm text-gray-700 mb-1">Kecamatan</label>
              <input name="district" class="w-full border rounded px-3 py-2">
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Kelurahan</label>
              <input name="subdistrict" class="w-full border rounded px-3 py-2">
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Kode pos</label>
              <input name="postal_code" class="w-full border rounded px-3 py-2" placeholder="5 digit" required>
            </div>
          </div>

          <div>
            <label class="block text-sm text-gray-700 mb-1">Alamat lengkap</label>
            <textarea name="address" rows="3" class="w-full border rounded px-3 py-2" placeholder="Nama jalan, nomor rumah, patokan, dll" required></textarea>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm text-gray-700 mb-1">Pin lokasi <span class="text-xs text-gray-400">(opsional)</span></label>
              <input name="location_pin" class="w-full border rounded px-3 py-2" placeholder="Link Google Maps atau koordinat">
            </div>
            <div>
              <label class="block text-sm text-gray-700 mb-1">Catatan <span class="text-xs text-gray-400">(opsional)</span></label>
              <input name="note" class="w-full border rounded px-3 py-2" placeholder="Titip pesan ke kurir">
            </div>
          </div>

          <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="set_as_primary" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            <span>Set sebagai alamat utama</span>
          </label>

          <div>
            <button class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Simpan Alamat</button>
          </div>
        </form>
      </section>

      <!-- Edit Address -->
      <?php if ($editItem): ?>
        <section class="bg-white rounded-xl shadow p-6 mb-8">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold">Edit Alamat</h2>
            <a href="addresses.php" class="text-sm text-gray-600 hover:text-gray-800">Batal</a>
          </div>
          <form method="post" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($editItem['id']); ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-gray-700 mb-1">Nama penerima</label>
                <input name="name" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['name']); ?>" required>
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Nomor HP</label>
                <input name="phone" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['phone']); ?>" required>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm text-gray-700 mb-1">Label alamat</label>
                <input name="address_label" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['label'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Provinsi</label>
                <input name="province" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['province'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Kota/Kabupaten</label>
                <input name="city" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['city'] ?? ''); ?>">
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm text-gray-700 mb-1">Kecamatan</label>
                <input name="district" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['district'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Kelurahan</label>
                <input name="subdistrict" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['subdistrict'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Kode pos</label>
                <input name="postal_code" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['postal_code']); ?>" required>
              </div>
            </div>

            <div>
              <label class="block text-sm text-gray-700 mb-1">Alamat lengkap</label>
              <textarea name="address" rows="3" class="w-full border rounded px-3 py-2" required><?php echo htmlspecialchars($editItem['address']); ?></textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-gray-700 mb-1">Pin lokasi <span class="text-xs text-gray-400">(opsional)</span></label>
                <input name="location_pin" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['location_pin'] ?? ''); ?>">
              </div>
              <div>
                <label class="block text-sm text-gray-700 mb-1">Catatan <span class="text-xs text-gray-400">(opsional)</span></label>
                <input name="note" class="w-full border rounded px-3 py-2" value="<?php echo htmlspecialchars($editItem['note'] ?? ''); ?>">
              </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" name="set_as_primary" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
              <span>Set sebagai alamat utama</span>
            </label>

            <div>
              <button class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <!-- Address List -->
      <section class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-xl font-semibold">Daftar Alamat</h2>
        </div>
        <?php if (empty($addresses)): ?>
          <p class="text-gray-600">Belum ada alamat. Tambahkan alamat baru di atas.</p>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($addresses as $a): ?>
              <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-start justify-between">
                  <div>
                    <div class="flex items-center gap-2 mb-1">
                      <div class="font-semibold"><?php echo htmlspecialchars($a['name']); ?></div>
                      <?php if (!empty($a['is_default'])): ?>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-green-100 text-green-700">Default</span>
                      <?php endif; ?>
                    </div>
                    <div class="text-sm text-gray-700 mb-1"><?php echo htmlspecialchars($a['phone']); ?></div>
                    <?php if (!empty($a['label'])): ?>
                      <div class="text-xs text-gray-500 mb-1"><?php echo htmlspecialchars($a['label']); ?></div>
                    <?php endif; ?>
                    <div class="text-sm text-gray-600 mb-1"><?php echo nl2br(htmlspecialchars($a['address'])); ?></div>
                    <div class="text-xs text-gray-500 mb-1">
                      <?php if (!empty($a['district']) || !empty($a['subdistrict'])): ?>
                        <?php echo htmlspecialchars(trim(($a['subdistrict'] ?? '') . ', ' . ($a['district'] ?? ''), ' ,')); ?><br>
                      <?php endif; ?>
                      <?php if (!empty($a['city']) || !empty($a['province'])): ?>
                        <?php echo htmlspecialchars(trim(($a['city'] ?? '') . ', ' . ($a['province'] ?? ''), ' ,')); ?><br>
                      <?php endif; ?>
                      Kode pos: <?php echo htmlspecialchars($a['postal_code']); ?>
                    </div>
                    <?php if (!empty($a['note'])): ?>
                      <div class="text-xs text-gray-500 mt-1">Catatan: <?php echo htmlspecialchars($a['note']); ?></div>
                    <?php endif; ?>
                  </div>
                  <div class="text-right">
                    <div class="flex flex-col gap-2">
                      <a href="addresses.php?edit=<?php echo htmlspecialchars($a['id']); ?>" class="px-3 py-1.5 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-sm">Edit</a>
                      <form method="post" onsubmit="return confirm('Hapus alamat ini?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($a['id']); ?>">
                        <button class="w-full px-3 py-1.5 rounded bg-red-50 text-red-700 hover:bg-red-100 text-sm">Delete</button>
                      </form>
                      <?php if (empty($a['is_default'])): ?>
                        <form method="post">
                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($CSRF); ?>">
                          <input type="hidden" name="action" value="set_default">
                          <input type="hidden" name="id" value="<?php echo htmlspecialchars($a['id']); ?>">
                          <button class="w-full px-3 py-1.5 rounded bg-green-600 text-white hover:bg-green-700 text-sm">Set as Default</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

    <?php endif; ?>
  </main>

  <footer class="py-8 text-center text-sm text-gray-500">© 2025 GenZ's Store</footer>
</body>
</html>
