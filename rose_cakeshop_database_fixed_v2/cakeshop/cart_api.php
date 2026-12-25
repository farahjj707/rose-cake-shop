<?php
include 'config.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if (!current_user()) {
  echo json_encode(['ok' => false, 'login' => true, 'items' => []]);
  exit;
}

$uid = (int)$_SESSION['user']['id'];

try {
  if ($action === 'add') {
    $item_id = (int)$_POST['item_id'];
    $qty = max(1, (int)$_POST['qty']);
    $cake = $_POST['cake_type'] ?? '';
    $fill = $_POST['filling'] ?? '';
    $size = $_POST['size'] ?? '';
    $notes = $_POST['notes'] ?? '';

    $stmt = $conn->prepare(
      'INSERT INTO cart_items (user_id, item_id, quantity, cake_type, filling, size, notes) 
       VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('iiissss', $uid, $item_id, $qty, $cake, $fill, $size, $notes);
    $stmt->execute();
  }

  if ($action === 'update') {
    $id = (int)$_POST['id'];
    $qty = (int)$_POST['qty'];

    if ($qty <= 0) {
      $stmt = $conn->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
      $stmt->bind_param('ii', $id, $uid);
    } else {
      $stmt = $conn->prepare('UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?');
      $stmt->bind_param('iii', $qty, $id, $uid);
    }
    $stmt->execute();
  }

  if ($action === 'remove') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $uid);
    $stmt->execute();
  }

  if ($action === 'clear') {
    $stmt = $conn->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
  }

  $sql = 'SELECT c.id, c.quantity, c.cake_type, c.filling, c.size, c.notes, i.name, i.image, i.price, i.discount_percent 
          FROM cart_items c 
          JOIN items i ON c.item_id = i.id 
          WHERE c.user_id = ? 
          ORDER BY c.id DESC';

  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $res = $stmt->get_result();
  $items = [];

  while ($r = $res->fetch_assoc()) {
    $r['qty'] = (int)$r['quantity'];
    $r['price'] = item_final_price($r);
    $items[] = $r;
  }

  echo json_encode(['ok' => true, 'items' => $items]);

} catch (Throwable $e) {
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
?>
