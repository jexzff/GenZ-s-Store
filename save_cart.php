<?php
session_start();
header('Content-Type: application/json');

// Utility: sanitize string
function clean_str($s) {
    return is_string($s) ? trim(strip_tags($s)) : '';
}

// If GET, return current cart
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['status' => 'ok', 'cart' => $_SESSION['cart'] ?? []]);
    exit;
}

$raw = file_get_contents('php://input');
if (!$raw) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'No data']);
    exit;
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Invalid JSON']);
    exit;
}

$sessionCart = &$_SESSION['cart'];
if (!is_array($sessionCart)) $sessionCart = [];

// Accept an object mapping id => item OR an array of items
foreach ($data as $key => $item) {
    if (!is_array($item)) continue;
    $id = clean_str($item['id'] ?? $key);
    if ($id === '') continue;
    $name = clean_str($item['name'] ?? '');
    $price = isset($item['price']) ? (float)$item['price'] : 0.0;
    $qty = isset($item['qty']) ? (int)$item['qty'] : 1;
    $img = isset($item['img']) ? clean_str($item['img']) : null;

    // validations / caps
    $price = max(0, $price);
    $qty = max(1, min(99, $qty));
    if (strlen($id) > 200) $id = substr($id,0,200);
    if (strlen($name) > 200) $name = substr($name,0,200);

    // merge into session cart
    // Data dari frontend dianggap sebagai state final (bukan delta),
    // jadi quantity di session harus sama persis dengan qty yang dikirim.
    if (!isset($sessionCart[$id])) {
        $sessionCart[$id] = ['id'=>$id,'name'=>$name,'price'=>$price,'qty'=>$qty,'img'=>$img];
    } else {
        // overwrite qty dengan nilai terbaru, tetap dalam batas 1-99
        $sessionCart[$id]['qty'] = $qty;
        // update field lain jika ada
        if ($name) $sessionCart[$id]['name'] = $name;
        if ($price >= 0) $sessionCart[$id]['price'] = $price;
        if ($img) $sessionCart[$id]['img'] = $img;
    }
}

echo json_encode(['status'=>'ok','cart'=>$_SESSION['cart']]);
exit;
