<?php

session_start();
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

function custom_json($data): void {
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    custom_json([
        'ok' => false,
        'success' => false,
        'error' => 'Invalid request',
        'message' => 'Invalid request'
    ]);
}

if (!current_user()) {
    custom_json([
        'ok' => false,
        'success' => false,
        'login' => true,
        'error' => 'Login required',
        'message' => 'Login required'
    ]);
}

$uid = (int)$_SESSION['user']['id'];

$mode     = trim($_POST['mode'] ?? 'upload');
$flavor   = trim($_POST['flavor'] ?? ($_POST['cake_type'] ?? 'Custom Cake'));
$filling  = trim($_POST['filling'] ?? '');
$size     = trim($_POST['size'] ?? 'Custom Size');
$notes    = trim($_POST['notes'] ?? '');
$shape    = trim($_POST['shape'] ?? '');
$layers   = trim($_POST['layers'] ?? '');
$cream    = trim($_POST['cream'] ?? '');
$qty      = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$persons  = isset($_POST['people']) ? (int)$_POST['people'] : (isset($_POST['persons']) ? (int)$_POST['persons'] : 1);

if ($qty <= 0) {
    $qty = 1;
}

if ($persons <= 0) {
    $persons = 1;
}

$basePrice = 35;
$extraPerPerson = 6;
$price = $basePrice + ($persons * $extraPerPerson);

$image = '';
$uploadDir = __DIR__ . '/uploads/custom_cakes/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

function save_design_image(string $data, string $uploadDir): string {

    if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $data)) {
        return '';
    }

    $data = preg_replace('/^data:image\/(png|jpeg|jpg|webp);base64,/', '', $data);
    $data = str_replace(' ', '+', $data);
    $decoded = base64_decode($data);

    if ($decoded === false) {
        return '';
    }

    $fileName = 'custom_design_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.png';
    $serverPath = $uploadDir . $fileName;
    $dbPath = 'uploads/custom_cakes/' . $fileName;

    return file_put_contents($serverPath, $decoded) !== false ? $dbPath : '';
}

function save_uploaded_image(array $file, string $uploadDir): string {

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return '';
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    if (!in_array($ext, $allowed, true)) {
        custom_json([
            'ok' => false,
            'success' => false,
            'error' => 'Only image files are allowed',
            'message' => 'Only image files are allowed'
        ]);
    }

    $fileName = 'custom_upload_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $serverPath = $uploadDir . $fileName;
    $dbPath = 'uploads/custom_cakes/' . $fileName;

    return move_uploaded_file($file['tmp_name'], $serverPath) ? $dbPath : '';
}


if ($mode === 'designer' && !empty($_POST['design_image'])) {
    $image = save_design_image($_POST['design_image'], $uploadDir);
}

if ($image === '' && isset($_FILES['cake_image'])) {
    $image = save_uploaded_image($_FILES['cake_image'], $uploadDir);
}

if ($image === '' && !empty($_POST['design_image'])) {
    $image = save_design_image($_POST['design_image'], $uploadDir);
}

if ($image === '') {
    $image = 'imeges/logocake.png';
}

$cakeType = 'Custom Cake - ' . $flavor;

$itemNotes = "CUSTOM CAKE ORDER\n";
$itemNotes .= "Mode: " . $mode . "\n";
$itemNotes .= "Persons: " . $persons . "\n";
$itemNotes .= "Flavor: " . $flavor . "\n";
$itemNotes .= "Filling: " . $filling . "\n";
$itemNotes .= "Shape: " . $shape . "\n";
$itemNotes .= "Layers: " . $layers . "\n";
$itemNotes .= "Cream: " . $cream . "\n";
$itemNotes .= "Price: " . $price . " ILS\n";
$itemNotes .= "Custom Image: " . $image . "\n";
$itemNotes .= "Design Notes: " . $notes;


$catId = 0;
$stmt = $conn->prepare("SELECT id FROM categories WHERE slug = 'custom' LIMIT 1");
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $catId = (int)$row['id'];
} else {
    $stmt = $conn->prepare("INSERT INTO categories (slug, name, image) VALUES ('custom', 'Custom Cake', 'imeges/logocake.png')");
    if (!$stmt->execute()) {
        custom_json([
            'ok' => false,
            'success' => false,
            'error' => 'Could not create hidden custom category: ' . $stmt->error,
            'message' => 'Could not create hidden custom category'
        ]);
    }
    $catId = (int)$conn->insert_id;
}

$itemId = 0;
$stmt = $conn->prepare("SELECT id FROM items WHERE name = 'Custom Cake Order' AND category_id = ? LIMIT 1");
$stmt->bind_param('i', $catId);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $itemId = (int)$row['id'];
} else {
    $hiddenName = 'Custom Cake Order';
    $hiddenDesc = 'Hidden item for custom cake orders only';
    $hiddenPrice = 0;
    $hiddenImage = 'imeges/logocake.png';
    $discount = 0;
    $active = 0;

    $stmt = $conn->prepare("INSERT INTO items (category_id, name, description, price, image, discount_percent, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('issdsdi', $catId, $hiddenName, $hiddenDesc, $hiddenPrice, $hiddenImage, $discount, $active);

    if (!$stmt->execute()) {
        custom_json([
            'ok' => false,
            'success' => false,
            'error' => 'Could not create hidden custom item: ' . $stmt->error,
            'message' => 'Could not create hidden custom item'
        ]);
    }

    $itemId = (int)$conn->insert_id;
}

$stmt = $conn->prepare("INSERT INTO cart_items (user_id, item_id, quantity, cake_type, filling, size, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    custom_json([
        'ok' => false,
        'success' => false,
        'error' => 'Prepare failed: ' . $conn->error,
        'message' => 'Prepare failed: ' . $conn->error
    ]);
}

$stmt->bind_param('iiissss', $uid, $itemId, $qty, $cakeType, $filling, $size, $itemNotes);

if (!$stmt->execute()) {
    custom_json([
        'ok' => false,
        'success' => false,
        'error' => 'Add custom cake failed: ' . $stmt->error,
        'message' => 'Add custom cake failed: ' . $stmt->error
    ]);
}

custom_json([
    'ok' => true,
    'success' => true,
    'message' => 'Custom cake added successfully',
    'price' => $price,
    'image' => $image
]);

?>
