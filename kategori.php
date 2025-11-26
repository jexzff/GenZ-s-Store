<?php
session_start();
require_once __DIR__ . '/courier_guard.php';
require_once __DIR__ . '/admin_guard.php';
$cat = $_GET['cat'] ?? 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 9;
$search = trim($_GET['q'] ?? '');

$map = [
  'all' => 'Semua Produk',
  'pakaian-pria' => 'Pakaian Pria',
  'pakaian-wanita' => 'Pakaian Wanita',
  'alas-kaki' => 'Alas Kaki',
  'elektronik' => 'Elektronik',
  'aksesoris' => 'Aksesoris',
  'hobbies' => 'Hobbies',
];
$title = $map[$cat] ?? 'Kategori';

// Try to use database.php if exists
$products = [];
$total = 0;
try {
  if (false && file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php'; // provides $pdo
    // Prepare a basic query for demo products table `products` (id, name, price, img, category_slug)
    $params = [];
    $where = '';
    if ($cat !== 'all') {
      $where = 'WHERE category_slug = :cat';
      $params[':cat'] = $cat;
    }
    // count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    if ($total > 0) {
      $offset = ($page - 1) * $perPage;
      $stmt = $pdo->prepare("SELECT id, name, price, img, category_slug FROM products $where ORDER BY id DESC LIMIT :limit OFFSET :offset");
      foreach ($params as $k => $v) $stmt->bindValue($k, $v);
      $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
      $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
      $stmt->execute();
      $products = $stmt->fetchAll();
    } else {
      // jika tabel products kosong, gunakan demo static di bawah
      $demo = [
        // pakaian pria demo
        [
          'id' => 'boxy-fit-workshirt-zipper-three-star',
          'name' => 'Boxy Fit Workshirt Zipper Three Star',
          'price' => 185000,
          'img' => 'https://p16-oec-sg.ibyteimg.com/tos-alisg-i-aphluv4xwc-sg/11de3d8e5df74f088f5ce674392a6463~tplv-aphluv4xwc-resize-webp:800:800.webp?dr=15584&t=555f072d&ps=933b5bde&shp=6ce186a1&shcp=e1be8f53&idc=my2&from=1826719393',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'vicino-leggero-work-jacket-boxy',
          'name' => 'Vicino Leggero - Work Jacket Boxy - Jaket kerja Boxy Unisex',
          'price' => 155000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7rasg-m1a0mw14irbjdf@resize_w900_nl.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'goovin-work-jacket-boxy-fit',
          'name' => 'Goovin Work Jacket Boxy Fit Genuine Art Boxy Work Jacket',
          'price' => 165000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224u-mg928wx8cefdfe.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'inbl-boxy-work-jacket-screams',
          'name' => 'INBL Boxy Work Jacket - Screams Jaket Hitam',
          'price' => 190000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-82250-mgf04tbvdjpkb1.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'hlpd-weirdworld-boxy-tee-achieve',
          'name' => 'HLPD Weirdworld 16S Heavyweight Boxy Tee - Achieve',
          'price' => 97000,
          'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7renr-m8n517syuwt3ad.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'boxy-crop-fit-oversized-clote-the-earth',
          'name' => 'Boxy Crop Fit Oversized Cotton 20s Clote The Earth Black',
          'price' => 70000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224v-mg7qmg3dn1ft84.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'elevendays-boxy-fit-oversized-deep',
          'name' => 'Elevendays Boxy Fit Kaos Oversized Tshirt Deep',
          'price' => 90000,
          'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-824j9-mfd8wqhx9gctc0.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'bosgo-accentambios-boxy-oversized-tax-white',
          'name' => 'Bosgo AccentAmbios Boxy Oversized T-Shirt Tax White Unisex',
          'price' => 68000,
          'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7rdxi-mcm83ezochwzb8.webp',
          'category_slug' => 'pakaian-pria',
        ],
        [
          'id' => 'nobody-care-white-c0496',
          'name' => 'Kaos Boxy fit Oversized Tshirt Nobody Care White Santai combed printing Streetwear C0496',
          'price' => 70000,
          'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-821ff-mgrt7nolle6kf4@resize_w900_nl.webp',
          'category_slug' => 'pakaian-pria',
        ],

        // pakaian wanita: hanya kemeja wispie
        [
          'id' => 'kemeja-wispie-pink',
          'name' => 'Kemeja Wispie Pink',
          'price' => 100000,
          'img' => 'https://media.karousell.com/media/photos/products/2025/11/10/kemeja_wispie_pink_1762748086_bf7a7ffa_progressive.jpg',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'atasan-kemeja-wispie-tali-pinggang',
          'name' => 'Atasan Kemeja Wispie Tali Pinggang Belakang Oversize',
          'price' => 50000,
          'img' => 'https://img.lazcdn.com/g/p/de867adb45e2112d2ab51a2ab09903b8.jpg_400x400q75.avif',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'kemeja-whispie-atasan-wanita-salur-stripe',
          'name' => 'Kemeja Whispie Atasan Wanita Motif Salur Garis Stripe',
          'price' => 50000,
          'img' => 'https://img.lazcdn.com/g/p/42366dcc19f91112482fc795dc375147.png_400x400q75.avif',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'polo-sport-ivory-cardigan',
          'name' => 'POLO SPORT - 70.8001.35 Ladies Cardigan - Ivory',
          'price' => 179000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-mfi47p93e3gre0@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'cardigan-polo-horse-atasan-wanita',
          'name' => 'Cardigan Polo Horse/ Atasan Wanita Cardigan',
          'price' => 80000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztg-me4locb16fbaf4@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'cardigan-polo-horse-kancing-gold',
          'name' => 'Cardigan Polo Horse Kancing Gold Bagian Depan',
          'price' => 80000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-me4locb1eupya8@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'celana-kulot-longgar-highwaist',
          'name' => 'Celana kulot longgar highwaist',
          'price' => 52000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7r990-lp2y3ixx1qvh97@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'sweetpants-abu-like-new',
          'name' => 'Sweetpants abu like new',
          'price' => 75000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224p-mh84bpponabz55@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],
        [
          'id' => 'jaket-hoodie-zipper-crop-polos-wanita',
          'name' => 'Jaket Hoodie Zipper Crop Polos Wanita',
          'price' => 70000,
          'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7ras8-m1zswhydz3oa5e@resize_w900_nl.webp',
          'category_slug' => 'pakaian-wanita',
        ],

        // alas kaki: sepatu / sandal dari beranda
        [
          'id' => 'crocs-classic-unisex-bone',
          'name' => 'Crocs Unisex Classic Clog - Black',
          'price' => 999000,
          'img' => 'https://www.crocs.co.id/media/catalog/product/cache/94b40b305aac1a23ab36b89567ee43e0/0/1/01-CROCS-FFSSDCCR0-CCR10001-001-Black.jpg',
          'category_slug' => 'alas-kaki',
        ],
        [
          'id' => 'puma-speedcat-og',
          'name' => 'Puma Speedcat OG',
          'price' => 1799000,
          'img' => 'https://images.puma.com/image/upload/f_auto,q_auto,b_rgb:fafafa,w_2000,h_2000/global/398846/02/fnd/IDN/fmt/png/Sepatu-Speedcat-OG-Unisex-Sneakers',
          'category_slug' => 'alas-kaki',
        ],
        [
          'id' => 'sepatu-samba-og',
          'name' => 'SEPATU SAMBA OG',
          'price' => 2200000,
          'img' => 'https://www.adidas.co.id/media/catalog/product/cache/da73f7d26ad11f1980ada40c1f6e78fa/B/7/B75806_SL_eCom.jpg',
          'category_slug' => 'alas-kaki',
        ],

        // aksesoris: jam tangan dari beranda (Apple Watch)
        [
          'id' => 'apple-watch-series-10',
          'name' => 'Apple Watch Series 10',
          'price' => 6899000,
          'img' => 'https://cdnpro.eraspace.com/media/catalog/product/a/p/apple_watch_series_10_42mm_gps_jet_black_aluminium_case_with_black_sport_band_1.jpg',
          'category_slug' => 'aksesoris',
        ],
        [
          'id' => 'levis-housemark-flexfit-cap',
          'name' => "Levi's Housemark Flexfit Cap",
          'price' => 349900,
          'img' => 'https://levi.co.id/cdn/shop/files/levis-housemark-flexfit-cap-d77230001_16_LE_FV_860x945_crop_center.progressive.jpg?v=1713379382',
          'category_slug' => 'aksesoris',
        ],
        [
          'id' => 'levis-mens-graphic-relaxed-dad-cap',
          'name' => "Levi's Men's Graphic Relaxed Dad Cap",
          'price' => 499900,
          'img' => 'https://levi.co.id/cdn/shop/files/004BQ0000_1_CM_DA_375d4e29-6a86-4a05-ac2c-9032400d2575_860x945_crop_center.progressive.jpg?v=1757310561',
          'category_slug' => 'aksesoris',
        ],

        // hobbies: gitar dari beranda
        [
          'id' => 'gitar-mandalika-dts-01ty',
          'name' => 'Gitar Akustik Elektrik Mandalika DTS-01TY-NS',
          'price' => 599000,
          'img' => 'https://mandalikamusic.com/cdn/shop/products/MG_2722_360x.jpg?v=1739525731',
          'category_slug' => 'hobbies',
        ],
      ];
      $all = $demo;
if ($cat === 'all') $products = $all;
else $products = array_values(array_filter($all, fn($p) => $p['category_slug'] === $cat));

// filter berdasarkan keyword search (nama produk)
if ($search !== '') {
    $needle = strtolower($search);
    $products = array_values(array_filter($products, function($p) use ($needle) {
        return strpos(strtolower($p['name']), $needle) !== false;
    }));
}

$total = count($products);

// kalau kategori = all, tampilkan semua produk dalam satu halaman
if ($cat === 'all') {
    $perPage = $total;
}

    }
  } else {
    // fallback static/demo data - disesuaikan dengan permintaan user
    $demo = [
      // pakaian pria demo
      [
        'id' => 'boxy-fit-workshirt-zipper-three-star',
        'name' => 'Boxy Fit Workshirt Zipper Three Star',
        'price' => 185000,
        'img' => 'https://p16-oec-sg.ibyteimg.com/tos-alisg-i-aphluv4xwc-sg/11de3d8e5df74f088f5ce674392a6463~tplv-aphluv4xwc-resize-webp:800:800.webp?dr=15584&t=555f072d&ps=933b5bde&shp=6ce186a1&shcp=e1be8f53&idc=my2&from=1826719393',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'vicino-leggero-work-jacket-boxy',
        'name' => 'Vicino Leggero - Work Jacket Boxy - Jaket kerja Boxy Unisex',
        'price' => 155000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7rasg-m1a0mw14irbjdf@resize_w900_nl.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'goovin-work-jacket-boxy-fit',
        'name' => 'Goovin Work Jacket Boxy Fit Genuine Art Boxy Work Jacket',
        'price' => 165000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224u-mg928wx8cefdfe.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'inbl-boxy-work-jacket-screams',
        'name' => 'INBL Boxy Work Jacket - Screams Jaket Hitam',
        'price' => 190000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-82250-mgf04tbvdjpkb1.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'hlpd-weirdworld-boxy-tee-achieve',
        'name' => 'HLPD Weirdworld 16S Heavyweight Boxy Tee - Achieve',
        'price' => 97000,
        'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7renr-m8n517syuwt3ad.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'boxy-crop-fit-oversized-clote-the-earth',
        'name' => 'Boxy Crop Fit Oversized Cotton 20s Clote The Earth Black',
        'price' => 70000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224v-mg7qmg3dn1ft84.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'elevendays-boxy-fit-oversized-deep',
        'name' => 'Elevendays Boxy Fit Kaos Oversized Tshirt Deep',
        'price' => 90000,
        'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-824j9-mfd8wqhx9gctc0.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'bosgo-accentambios-boxy-oversized-tax-white',
        'name' => 'Bosgo AccentAmbios Boxy Oversized T-Shirt Tax White Unisex',
        'price' => 68000,
        'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7rdxi-mcm83ezochwzb8.webp',
        'category_slug' => 'pakaian-pria',
      ],
      [
        'id' => 'nobody-care-white-c0496',
        'name' => 'Kaos Boxy fit Oversized Tshirt Nobody Care White Santai combed printing Streetwear C0496',
        'price' => 70000,
        'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-821ff-mgrt7nolle6kf4@resize_w900_nl.webp',
        'category_slug' => 'pakaian-pria',
      ],

      // pakaian wanita: hanya kemeja wispie
      [
        'id' => 'kemeja-wispie-pink',
        'name' => 'Kemeja Wispie Pink',
        'price' => 100000,
        'img' => 'https://media.karousell.com/media/photos/products/2025/11/10/kemeja_wispie_pink_1762748086_bf7a7ffa_progressive.jpg',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'atasan-kemeja-wispie-tali-pinggang',
        'name' => 'Atasan Kemeja Wispie Tali Pinggang Belakang Oversize',
        'price' => 50000,
        'img' => 'https://img.lazcdn.com/g/p/de867adb45e2112d2ab51a2ab09903b8.jpg_400x400q75.avif',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'kemeja-whispie-atasan-wanita-salur-stripe',
        'name' => 'Kemeja Whispie Atasan Wanita Motif Salur Garis Stripe',
        'price' => 50000,
        'img' => 'https://img.lazcdn.com/g/p/42366dcc19f91112482fc795dc375147.png_400x400q75.avif',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'polo-sport-ivory-cardigan',
        'name' => 'POLO SPORT - 70.8001.35 Ladies Cardigan - Ivory',
        'price' => 179000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-mfi47p93e3gre0@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'cardigan-polo-horse-atasan-wanita',
        'name' => 'Cardigan Polo Horse/ Atasan Wanita Cardigan',
        'price' => 80000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztg-me4locb16fbaf4@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'cardigan-polo-horse-kancing-gold',
        'name' => 'Cardigan Polo Horse Kancing Gold Bagian Depan',
        'price' => 80000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-me4locb1eupya8@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'celana-kulot-longgar-highwaist',
        'name' => 'Celana kulot longgar highwaist',
        'price' => 52000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7r990-lp2y3ixx1qvh97@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'sweetpants-abu-like-new',
        'name' => 'Sweetpants abu like new',
        'price' => 75000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224p-mh84bpponabz55@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],
      [
        'id' => 'jaket-hoodie-zipper-crop-polos-wanita',
        'name' => 'Jaket Hoodie Zipper Crop Polos Wanita',
        'price' => 70000,
        'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7ras8-m1zswhydz3oa5e@resize_w900_nl.webp',
        'category_slug' => 'pakaian-wanita',
      ],

      // alas kaki: sepatu / sandal dari beranda
      [
        'id' => 'crocs-classic-unisex-bone',
        'name' => 'Crocs Unisex Classic Clog - Black',
        'price' => 999000,
        'img' => 'https://www.crocs.co.id/media/catalog/product/cache/94b40b305aac1a23ab36b89567ee43e0/0/1/01-CROCS-FFSSDCCR0-CCR10001-001-Black.jpg',
        'category_slug' => 'alas-kaki',
      ],
      [
        'id' => 'puma-speedcat-og',
        'name' => 'Puma Speedcat OG',
        'price' => 1799000,
        'img' => 'https://images.puma.com/image/upload/f_auto,q_auto,b_rgb:fafafa,w_2000,h_2000/global/398846/02/fnd/IDN/fmt/png/Sepatu-Speedcat-OG-Unisex-Sneakers',
        'category_slug' => 'alas-kaki',
      ],
      [
        'id' => 'sepatu-samba-og',
        'name' => 'SEPATU SAMBA OG',
        'price' => 2200000,
        'img' => 'https://www.adidas.co.id/media/catalog/product/cache/da73f7d26ad11f1980ada40c1f6e78fa/B/7/B75806_SL_eCom.jpg',
        'category_slug' => 'alas-kaki',
      ],

      // aksesoris: jam tangan dari beranda (Apple Watch)
      [
        'id' => 'apple-watch-series-10',
        'name' => 'Apple Watch Series 10',
        'price' => 6899000,
        'img' => 'https://cdnpro.eraspace.com/media/catalog/product/a/p/apple_watch_series_10_42mm_gps_jet_black_aluminium_case_with_black_sport_band_1.jpg',
        'category_slug' => 'aksesoris',
      ],
      [
        'id' => 'levis-housemark-flexfit-cap',
        'name' => "Levi's Housemark Flexfit Cap",
        'price' => 349900,
        'img' => 'https://levi.co.id/cdn/shop/files/levis-housemark-flexfit-cap-d77230001_16_LE_FV_860x945_crop_center.progressive.jpg?v=1713379382',
        'category_slug' => 'aksesoris',
      ],
      [
        'id' => 'levis-mens-graphic-relaxed-dad-cap',
        'name' => "Levi's Men's Graphic Relaxed Dad Cap",
        'price' => 499900,
        'img' => 'https://levi.co.id/cdn/shop/files/004BQ0000_1_CM_DA_375d4e29-6a86-4a05-ac2c-9032400d2575_860x945_crop_center.progressive.jpg?v=1757310561',
        'category_slug' => 'aksesoris',
      ],

      // hobbies: gitar dari beranda
      [
        'id' => 'gitar-mandalika-dts-01ty',
        'name' => 'Gitar Akustik Elektrik Mandalika DTS-01TY-NS',
        'price' => 599000,
        'img' => 'https://mandalikamusic.com/cdn/shop/products/MG_2722_360x.jpg?v=1739525731',
        'category_slug' => 'hobbies',
      ],
    ];

    // filter
    $all = $demo;
    if ($cat === 'all') $products = $all;
    else $products = array_values(array_filter($all, fn($p) => $p['category_slug'] === $cat));
    $total = count($products);
    // apply pagination
    $products = array_slice($products, ($page-1)*$perPage, $perPage);
  }
} catch (Exception $e) {
  // if db errors, fallback to demo yang sama seperti di atas
  $demo = [
    // pakaian pria demo
    [
      'id' => 'boxy-fit-workshirt-zipper-three-star',
      'name' => 'Boxy Fit Workshirt Zipper Three Star',
      'price' => 185000,
      'img' => 'https://p16-oec-sg.ibyteimg.com/tos-alisg-i-aphluv4xwc-sg/11de3d8e5df74f088f5ce674392a6463~tplv-aphluv4xwc-resize-webp:800:800.webp?dr=15584&t=555f072d&ps=933b5bde&shp=6ce186a1&shcp=e1be8f53&idc=my2&from=1826719393',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'vicino-leggero-work-jacket-boxy',
      'name' => 'Vicino Leggero - Work Jacket Boxy - Jaket kerja Boxy Unisex',
      'price' => 155000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7rasg-m1a0mw14irbjdf@resize_w900_nl.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'goovin-work-jacket-boxy-fit',
      'name' => 'Goovin Work Jacket Boxy Fit Genuine Art Boxy Work Jacket',
      'price' => 165000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224u-mg928wx8cefdfe.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'inbl-boxy-work-jacket-screams',
      'name' => 'INBL Boxy Work Jacket - Screams Jaket Hitam',
      'price' => 190000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-82250-mgf04tbvdjpkb1.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'hlpd-weirdworld-boxy-tee-achieve',
      'name' => 'HLPD Weirdworld 16S Heavyweight Boxy Tee - Achieve',
      'price' => 97000,
      'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7renr-m8n517syuwt3ad.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'boxy-crop-fit-oversized-clote-the-earth',
      'name' => 'Boxy Crop Fit Oversized Cotton 20s Clote The Earth Black',
      'price' => 70000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224v-mg7qmg3dn1ft84.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'elevendays-boxy-fit-oversized-deep',
      'name' => 'Elevendays Boxy Fit Kaos Oversized Tshirt Deep',
      'price' => 90000,
      'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-824j9-mfd8wqhx9gctc0.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'bosgo-accentambios-boxy-oversized-tax-white',
      'name' => 'Bosgo AccentAmbios Boxy Oversized T-Shirt Tax White Unisex',
      'price' => 68000,
      'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-7rdxi-mcm83ezochwzb8.webp',
      'category_slug' => 'pakaian-pria',
    ],
    [
      'id' => 'nobody-care-white-c0496',
      'name' => 'Kaos Boxy fit Oversized Tshirt Nobody Care White Santai combed printing Streetwear C0496',
      'price' => 70000,
      'img' => 'https://down-id.img.susercontent.com/file/sg-11134201-821ff-mgrt7nolle6kf4@resize_w900_nl.webp',
      'category_slug' => 'pakaian-pria',
    ],

    // pakaian wanita: hanya kemeja wispie
    [
      'id' => 'kemeja-wispie-pink',
      'name' => 'Kemeja Wispie Pink',
      'price' => 100000,
      'img' => 'https://media.karousell.com/media/photos/products/2025/11/10/kemeja_wispie_pink_1762748086_bf7a7ffa_progressive.jpg',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'atasan-kemeja-wispie-tali-pinggang',
      'name' => 'Atasan Kemeja Wispie Tali Pinggang Belakang Oversize',
      'price' => 50000,
      'img' => 'https://img.lazcdn.com/g/p/de867adb45e2112d2ab51a2ab09903b8.jpg_400x400q75.avif',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'kemeja-whispie-atasan-wanita-salur-stripe',
      'name' => 'Kemeja Whispie Atasan Wanita Motif Salur Garis Stripe',
      'price' => 50000,
      'img' => 'https://img.lazcdn.com/g/p/42366dcc19f91112482fc795dc375147.png_400x400q75.avif',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'polo-sport-ivory-cardigan',
      'name' => 'POLO SPORT - 70.8001.35 Ladies Cardigan - Ivory',
      'price' => 179000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-mfi47p93e3gre0@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'cardigan-polo-horse-atasan-wanita',
      'name' => 'Cardigan Polo Horse/ Atasan Wanita Cardigan',
      'price' => 80000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztg-me4locb16fbaf4@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'cardigan-polo-horse-kancing-gold',
      'name' => 'Cardigan Polo Horse Kancing Gold Bagian Depan',
      'price' => 80000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-81ztf-me4locb1eupya8@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'celana-kulot-longgar-highwaist',
      'name' => 'Celana kulot longgar highwaist',
      'price' => 52000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7r990-lp2y3ixx1qvh97@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'sweetpants-abu-like-new',
      'name' => 'Sweetpants abu like new',
      'price' => 75000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-8224p-mh84bpponabz55@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],
    [
      'id' => 'jaket-hoodie-zipper-crop-polos-wanita',
      'name' => 'Jaket Hoodie Zipper Crop Polos Wanita',
      'price' => 70000,
      'img' => 'https://down-id.img.susercontent.com/file/id-11134207-7ras8-m1zswhydz3oa5e@resize_w900_nl.webp',
      'category_slug' => 'pakaian-wanita',
    ],

    // alas kaki: sepatu / sandal dari beranda
    [
      'id' => 'crocs-classic-unisex-bone',
      'name' => 'Crocs Unisex Classic Clog - Black',
      'price' => 999000,
      'img' => 'https://www.crocs.co.id/media/catalog/product/cache/94b40b305aac1a23ab36b89567ee43e0/0/1/01-CROCS-FFSSDCCR0-CCR10001-001-Black.jpg',
      'category_slug' => 'alas-kaki',
    ],
    [
      'id' => 'puma-speedcat-og',
      'name' => 'Puma Speedcat OG',
      'price' => 1799000,
      'img' => 'https://images.puma.com/image/upload/f_auto,q_auto,b_rgb:fafafa,w_2000,h_2000/global/398846/02/fnd/IDN/fmt/png/Sepatu-Speedcat-OG-Unisex-Sneakers',
      'category_slug' => 'alas-kaki',
    ],
    [
      'id' => 'sepatu-samba-og',
      'name' => 'SEPATU SAMBA OG',
      'price' => 2200000,
      'img' => 'https://www.adidas.co.id/media/catalog/product/cache/da73f7d26ad11f1980ada40c1f6e78fa/B/7/B75806_SL_eCom.jpg',
      'category_slug' => 'alas-kaki',
    ],

    // aksesoris: jam tangan dari beranda (Apple Watch)
    [
      'id' => 'apple-watch-series-10',
      'name' => 'Apple Watch Series 10',
      'price' => 6899000,
      'img' => 'https://cdnpro.eraspace.com/media/catalog/product/a/p/apple_watch_series_10_42mm_gps_jet_black_aluminium_case_with_black_sport_band_1.jpg',
      'category_slug' => 'aksesoris',
    ],
    [
      'id' => 'levis-housemark-flexfit-cap',
      'name' => "Levi's Housemark Flexfit Cap",
      'price' => 349900,
      'img' => 'https://levi.co.id/cdn/shop/files/levis-housemark-flexfit-cap-d77230001_16_LE_FV_860x945_crop_center.progressive.jpg?v=1713379382',
      'category_slug' => 'aksesoris',
    ],
    [
      'id' => 'levis-mens-graphic-relaxed-dad-cap',
      'name' => "Levi's Men's Graphic Relaxed Dad Cap",
      'price' => 499900,
      'img' => 'https://levi.co.id/cdn/shop/files/004BQ0000_1_CM_DA_375d4e29-6a86-4a05-ac2c-9032400d2575_860x945_crop_center.progressive.jpg?v=1757310561',
      'category_slug' => 'aksesoris',
    ],

    // hobbies: gitar dari beranda
    [
      'id' => 'gitar-mandalika-dts-01ty',
      'name' => 'Gitar Akustik Elektrik Mandalika DTS-01TY-NS',
      'price' => 599000,
      'img' => 'https://mandalikamusic.com/cdn/shop/products/MG_2722_360x.jpg?v=1739525731',
      'category_slug' => 'hobbies',
    ],
  ];

  $all = $demo;
}

// ===========================================
// FINAL FILTERING: kategori + search + halaman
// ===========================================
if ($cat === 'all') {
    $products = $all;
} else {
    $products = array_values(array_filter($all, fn($p) => $p['category_slug'] === $cat));
}

// filter berdasarkan keyword search (nama produk)
if ($search !== '') {
    $needle = strtolower($search);
    $products = array_values(array_filter($products, function($p) use ($needle) {
        return strpos(strtolower($p['name']), $needle) !== false;
    }));
}

$total = count($products);

// TAMPILKAN SEMUA DALAM SATU HALAMAN
$perPage = $total;
$page = 1;
$pages = 1;

function formatRupiah($n) { return 'Rp ' . number_format($n,0,',','.'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>GenZ's Store - <?php echo htmlspecialchars($title); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Hover & transition effect for category product cards, disamakan dengan beranda (#belanja) */
    #kategori-grid .category-card {
      transition: transform 220ms cubic-bezier(.2,.9,.2,1), box-shadow 220ms cubic-bezier(.2,.9,.2,1);
      will-change: transform, box-shadow;
      transform-origin: center bottom;
    }

    #kategori-grid .category-card:hover,
    #kategori-grid .category-card:focus-within {
      transform: translateY(-6px) scale(1.02);
      box-shadow: 0 12px 30px rgba(16,24,40,0.12), 0 4px 8px rgba(16,24,40,0.06);
      z-index: 10;
    }

    /* Outline hanya untuk focus-within (aksesibilitas keyboard), sama seperti di beranda */
    #kategori-grid .category-card:focus-within {
      outline: 3px solid rgba(59,130,246,0.18);
      outline-offset: 4px;
    }
      
    /* Pastikan gambar di dalam card tidak overflow saat scaling */
    #kategori-grid .category-card img {
      transition: transform 220ms ease, object-fit 220ms ease;
      object-fit: contain;
      height: 14rem;
    }

    #kategori-grid .category-card:hover img,
    #kategori-grid .category-card:focus-within img {
      object-fit: contain;
      transform: none;
    }
    /* tombol Add to Cart & View di kategori */
#kategori-grid .add-to-cart,
#kategori-grid .btn-view {
  transition: transform 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
}

#kategori-grid .add-to-cart:hover,
#kategori-grid .add-to-cart:focus-visible {
  background-color: #2563eb;
  box-shadow: 0 6px 14px rgba(37,99,235,0.35);
  transform: translateY(-2px);
}

#kategori-grid .btn-view:hover,
#kategori-grid .btn-view:focus-visible {
  background-color: #e5e7eb;
  box-shadow: 0 4px 10px rgba(15,23,42,0.18);
  transform: translateY(-2px);
}
  </style>
</head>

<body class="bg-gray-50 font-inter">
  <header class="py-4 bg-white shadow">
    <div class="container mx-auto px-4 flex items-center justify-between">
      <a href="/" class="font-bold text-xl">GenZ's Store</a>
      <a href="index.php" class="px-4 py-2 rounded bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">Kembali</a>
    </div>
  </header>

    <main class="container mx-auto px-4 py-8">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-bold"><?php echo htmlspecialchars($title); ?></h1>
    </div>

    <?php if (empty($products)) : ?>
      <?php if ($search !== ''): ?>
        <p class="text-gray-600">
          Produk dengan kata kunci
          "<span class="font-semibold"><?php echo htmlspecialchars($search); ?></span>"
          tidak ditemukan.
        </p>
      <?php else: ?>
        <p class="text-gray-600">Belum ada produk untuk kategori ini.</p>
      <?php endif; ?>
    <?php else: ?>
      <div id="kategori-grid" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($products as $p): ?>
          <div class="category-card bg-white rounded shadow-md p-4 flex flex-col items-stretch">
            <div class="w-full h-64 bg-white flex items-center justify-center mb-3 overflow-hidden">
              <img src="<?php echo htmlspecialchars(($p['img'] ?? $p['image_url'] ?? 'https://via.placeholder.com/600x400')); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>" class="max-h-full w-auto object-contain">
            </div>
            <div class="flex-1">
              <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($p['name']); ?></h3>
              <p class="text-red-600 font-bold mb-3">Rp <?php echo number_format((float)$p['price'], 0, ',', '.'); ?></p>
            </div>
            <div class="flex gap-2 mt-auto">
              <button
                class="add-to-cart px-4 py-2 rounded bg-blue-500 text-white font-medium 
                       shadow-sm hover:bg-blue-600 hover:-translate-y-0.5 hover:shadow-md
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400
                       transition-transform transition-shadow transition-colors duration-150"
                data-name="<?php echo htmlspecialchars($p['name']); ?>"
                data-price="<?php echo (int)$p['price']; ?>"
                data-id="<?php echo htmlspecialchars($p['id']); ?>"
              >
                Add to Cart
              </button>
              <a
                href="product.php?id=<?php echo urlencode($p['id']); ?>"
                class="btn-view px-4 py-2 rounded bg-gray-200 text-sm text-gray-800 
                       hover:bg-gray-300 hover:-translate-y-0.5 hover:shadow-sm
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300
                       transition-transform transition-shadow transition-colors duration-150 inline-flex items-center justify-center"
              >
                View
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- pagination -->
      <?php if ($pages > 1): ?>
        <div class="mt-6 flex justify-center gap-2">
          <?php for ($i=1;$i<=$pages;$i++): ?>
            <a href="kategori.php?cat=<?php echo urlencode($cat); ?>&page=<?php echo $i; ?>" class="px-3 py-1 rounded <?php echo $i===$page? 'bg-blue-500 text-white':''; ?>"><?php echo $i; ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>

    <?php endif; ?>
  </main>

  <!-- cart modal (reused small) -->
  <div id="cart-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
    <div class="bg-white p-6 rounded-lg w-11/12 md:w-1/2 max-h-3/4 overflow-y-auto">
      <h3 class="text-2xl font-bold mb-4">Keranjangmu</h3>
      <ul id="cart-items" class="mb-4"></ul>
      <p id="total-price" class="text-xl font-semibold">Total: Rp 0</p>
      <div class="mt-4 flex space-x-4">
        <button id="close-cart-btn" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">Close</button>
        <a href="checkout.php" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Checkout</a>
      </div>
    </div>
  </div>

  <!-- simple toast -->
  <div id="toast" class="fixed right-6 bottom-6 bg-gray-900 text-white px-4 py-2 rounded hidden z-60"></div>

  <script>
    function showToast(msg, timeout=2000) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.classList.remove('hidden');
      setTimeout(() => t.classList.add('hidden'), timeout);
    }

    async function persistCart(cart) {
      try {
        await fetch('save_cart.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(cart) });
      } catch(e) { /* ignore */ }
    }

    (function(){
      // read server cart snapshot (if any)
      const serverCart = <?php echo json_encode($_SESSION['cart'] ?? [], JSON_HEX_TAG); ?>;
      const cart = {};
      Object.assign(cart, serverCart);

      function formatPrice(v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); }

      function renderCart() {
        const ul = document.getElementById('cart-items');
        const totalEl = document.getElementById('total-price');
        if (!ul || !totalEl) return;
        ul.innerHTML = '';
        let total = 0;
        let count = 0;
        Object.values(cart).forEach(ci => {
          const li = document.createElement('li');
          li.className = 'flex justify-between items-center py-2 border-b';
          const thumb = ci.img ? `<img src="${ci.img}" class="w-12 h-12 object-cover rounded mr-3" alt="${ci.name}">` : '';
          li.innerHTML = `<div class="flex items-center">${thumb}<div><div class="font-semibold">${ci.name}</div><div class="text-sm text-gray-600">${formatPrice(ci.price)} x ${ci.qty}</div></div></div><div class="text-right"><div class="font-semibold">${formatPrice(ci.price * ci.qty)}</div></div>`;
          ul.appendChild(li);
          total += ci.price * ci.qty;
          count += ci.qty;
        });
        totalEl.textContent = 'Total: ' + formatPrice(total);
        const cartCount = document.getElementById('cart-count-top');
        if (cartCount) cartCount.textContent = String(Object.values(cart).reduce((s,c)=>s+(c.qty||0),0));
        persistCart(cart);
      }

      document.querySelectorAll('.add-to-cart').forEach(btn => {
        btn.addEventListener('click', (e) => {
          const name = btn.getAttribute('data-name') || 'Product';
          const price = Number(btn.getAttribute('data-price')) || 0;
          const id = btn.getAttribute('data-id') || `grid-${name.replace(/\s+/g,'-').toLowerCase()}`;
          let img = null;
          const card = btn.closest('.bg-white');
          if (card) {
            const imgEl = card.querySelector('img');
            if (imgEl) img = imgEl.src;
          }
          if (!cart[id]) cart[id] = { id, name, price, img, qty: 1 };
          else cart[id].qty += 1;
          renderCart();
          // open cart modal
          const modal = document.getElementById('cart-modal');
          if (modal) modal.classList.remove('hidden');
          showToast('Added to cart: ' + name, 1800);
        });
      });

      const closeCartBtn = document.getElementById('close-cart-btn');
      if (closeCartBtn) closeCartBtn.addEventListener('click', () => document.getElementById('cart-modal').classList.add('hidden'));

      renderCart();
    })();
  </script>
</body>
</html>