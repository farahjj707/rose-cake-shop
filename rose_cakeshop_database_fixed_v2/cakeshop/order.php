<?php
include 'config.php';
require_login();

$uid = (int)$_SESSION['user']['id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $city = trim($_POST['city'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $pay = $_POST['pay'] ?? 'cod';
  $notes = trim($_POST['notes'] ?? '');

  $stmt = $conn->prepare(
    'SELECT c.*, i.name, i.price, i.discount_percent, i.image 
     FROM cart_items c 
     JOIN items i ON c.item_id = i.id 
     WHERE c.user_id = ?'
  );
  $stmt->bind_param('i', $uid);
  $stmt->execute();
  $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

  if (!$rows) {
    $msg = 'Your cart is empty.';
  } elseif (!$name || !$phone || !$city || !$address) {
    $msg = 'Please fill all billing fields.';
  } else {
    $subtotal = 0;
    foreach ($rows as $r) {
      $subtotal += item_final_price($r) * (int)$r['quantity'];
    }
    $shipping = 5;
    $total = $subtotal + $shipping;
    $email = $_SESSION['user']['email'];

    $stmt = $conn->prepare(
      'INSERT INTO orders (user_id, customer_name, email, phone, city, address, payment_method, notes, subtotal, shipping, total) 
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('issssssdddd', $uid, $name, $email, $phone, $city, $address, $pay, $notes, $subtotal, $shipping, $total);
    $stmt->execute();
    $oid = $conn->insert_id;

    $ins = $conn->prepare(
      'INSERT INTO order_items (order_id, item_id, item_name, price, quantity, cake_type, filling, size, notes, image) 
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($rows as $r) {
      $price = item_final_price($r);
      $q = (int)$r['quantity'];
      $ins->bind_param('iisdisssss', $oid, $r['item_id'], $r['name'], $price, $q, $r['cake_type'], $r['filling'], $r['size'], $r['notes'], $r['image']);
      $ins->execute();
    }

    $stmt = $conn->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();

    header('Location: order.php?success=' . $oid);
    exit;
  }
}

$stmt = $conn->prepare(
  'SELECT c.id, c.quantity, c.cake_type, c.filling, c.size, c.notes, i.name, i.image, i.price, i.discount_percent 
   FROM cart_items c 
   JOIN items i ON c.item_id = i.id 
   WHERE c.user_id = ?'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$cartRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$subtotal = 0;
foreach ($cartRows as $r) {
  $subtotal += item_final_price($r) * (int)$r['quantity'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout - Rosé</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa;
      color: #333;
    }

    .checkout-wrapper {
      max-width: 1100px;
      margin: 50px auto;
      display: flex;
      gap: 30px;
      padding: 20px;
    }

    .billing-section {
      flex: 1.8;
      background: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
    }

    .billing-section h2 {
      font-size: 22px;
      margin-bottom: 25px;
      border-bottom: 2px solid #fde4ec;
      padding-bottom: 10px;
      color: #d94b78;
    }

    .input-row {
      display: flex;
      gap: 20px;
      margin-bottom: 20px;
    }

    .input-group {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .input-group label {
      font-weight: 600;
      font-size: 14px;
    }

    .input-group input,
    select,
    textarea {
      padding: 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      outline: none;
      transition: 0.3s;
    }

    .payment-options {
      display: flex;
      gap: 25px;
      margin-bottom: 20px;
      background: #fffcfd;
      padding: 15px;
      border-radius: 8px;
    }

    .summary-section {
      flex: 1.2;
      background: #fff;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
      height: fit-content;
      position: sticky;
      top: 20px;
    }

    .item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 0;
      border-bottom: 1px solid #f1f1f1;
    }

    .item img {
      width: 50px;
      height: 50px;
      border-radius: 8px;
      object-fit: cover;
    }

    .item-info {
      flex: 1;
      margin-left: 15px;
    }

    .price-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 10px;
      font-size: 15px;
    }

    .grand-total {
      font-weight: 700;
      font-size: 19px;
      color: #d94b78;
      border-top: 2px solid #eee;
      padding-top: 15px;
      margin-top: 15px;
    }

    .order-btn {
      width: 100%;
      padding: 16px;
      background: #d94b78;
      color: white;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
      margin-top: 20px;
    }

    .msg {
      max-width: 900px;
      margin: 30px auto;
      background: #fff;
      padding: 25px;
      border-radius: 12px;
      text-align: center;
      color: #d94b78;
    }

    .birthday-popup {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.45);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
    }

    .birthday-box {
      width: min(350px, 85vw);
      background: #fff;
      border-radius: 22px;
      box-shadow: 0 20px 70px rgba(0, 0, 0, 0.25);
      padding: 15px;
      text-align: center;
      position: relative;
    }

    .birthday-box iframe {
      width: 100%;
      height: 400px;
      border: 0;
      border-radius: 18px;
      overflow: hidden;
    }

    .popup-close {
      position: absolute;
      top: 10px;
      right: 14px;
      width: 34px;
      height: 34px;
      border: 0;
      border-radius: 50%;
      background: #d94b78;
      color: #fff;
      font-size: 22px;
      cursor: pointer;
      z-index: 2;
    }

    .continue-btn {
      display: inline-block;
      margin: 10px auto 5px;
      background: #d94b78;
      color: #fff;
      text-decoration: none;
      padding: 12px 22px;
      border-radius: 25px;
      font-weight: 600;
    }

    @media (max-width: 900px) {
      .checkout-wrapper {
        flex-direction: column;
      }

      .input-row {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>

<?php if (isset($_GET['success'])): ?>
<div class="birthday-popup" id="birthdayPopup">
  <div class="birthday-box">
    <button class="popup-close" onclick="document.getElementById('birthdayPopup').style.display='none'">×</button>
    <iframe src="birthday-cake.html" title="Order received"></iframe>
    <a class="continue-btn" href="welcome.php">Continue Shopping</a>
  </div>
</div>
<?php else: ?>

<form method="post" class="checkout-wrapper">
  <div class="billing-section">
    <h2>Billing Address</h2>

    <?php if ($msg): ?>
      <p style="color: #b83761; background: #fff0f5; padding: 10px; border-radius: 10px;">
        <?= e($msg) ?>
      </p>
    <?php endif; ?>

    <div class="input-row">
      <div class="input-group">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= e($_SESSION['user']['full_name']) ?>" required>
      </div>
      <div class="input-group">
        <label>Phone Number</label>
        <input type="text" name="phone" value="<?= e($_SESSION['user']['phone']) ?>" required>
      </div>
    </div>

    <div class="input-row">
      <div class="input-group">
        <label>City</label>
        <select name="city">
          <option>Nablus</option>
          <option>Ramallah</option>
          <option>Jenin</option>
          <option>Hebron</option>
        </select>
      </div>
      <div class="input-group">
        <label>Address</label>
        <input type="text" name="address" value="<?= e($_SESSION['user']['location']) ?>" required>
      </div>
    </div>

    <h2>Payment Method</h2>
    <div class="payment-options">
      <label>
        <input type="radio" name="pay" value="cod" checked onchange="toggleCardDetails()">
        Cash On Delivery
      </label>
      <label>
        <input type="radio" name="pay" value="card" onchange="toggleCardDetails()">
        Credit Card
      </label>
    </div>

    <div id="card-details" style="display: none; background: #fff5f8; padding: 20px; border-radius: 12px; border: 1px dashed #d94b78;">
      <input placeholder="Card Number"><br><br>
      <input placeholder="MM / YY"><br><br>
      <input placeholder="CVV">
    </div>
  </div>

  <div class="summary-section">
    <h3>Order Summary</h3>

    <div id="orderItems">
      <?php if (!$cartRows): ?>
        <p>Your cart is empty.</p>
      <?php endif; ?>

      <?php foreach ($cartRows as $item): ?>
        <?php $price = item_final_price($item); ?>
        <div class="item">
          <img src="<?= e($item['image']) ?>">
          <div class="item-info">
            <p><strong><?= e($item['name']) ?></strong></p>
            <p><?= e($item['quantity']) ?> × <?= e($price) ?> ILS</p>
            <small><?= e($item['size']) ?> <?= e($item['filling']) ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="price-details">
      <div class="price-row">
        <span>Sub Total</span>
        <span><?= e($subtotal) ?> ILS</span>
      </div>
      <div class="price-row">
        <span>Shipping Fee</span>
        <span>5 ILS</span>
      </div>
      <div class="price-row grand-total">
        <span>Grand Total</span>
        <span><?= e($subtotal + 5) ?> ILS</span>
      </div>
    </div>

    <div class="input-group" style="margin-top: 15px;">
      <label>Order Notes</label>
      <textarea name="notes" rows="2"></textarea>
    </div>

    <button class="order-btn" type="submit">Complete The Request</button>
  </div>
</form>

<?php endif; ?>

<script>
  function toggleCardDetails() {
    const cardDetails = document.getElementById('card-details');
    const paymentMethod = document.querySelector('input[name="pay"]:checked')?.value;
    cardDetails.style.display = (paymentMethod === 'card') ? 'block' : 'none';
  }
</script>

</body>
</html>
