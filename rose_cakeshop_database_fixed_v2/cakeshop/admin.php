<?php
include 'config.php';
require_admin();

if (!is_dir('uploads')) {
  mkdir('uploads', 0777, true);
}

$msg = '';

function upload_image($field, $old = '') {
  if (empty($_FILES[$field]['name'])) {
    return $old;
  }
  $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
  $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
  if (!in_array($ext, $allowed)) {
    return $old;
  }
  $name = 'uploads/item_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
  move_uploaded_file($_FILES[$field]['tmp_name'], $name);
  return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  if ($action === 'add_item') {
    $img = upload_image('image', 'imeges/logocake.png');
    $stmt = $conn->prepare(
      'INSERT INTO items (category_id, name, description, price, image, discount_percent, is_active) 
       VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $cat = (int)$_POST['category_id'];
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $disc = (float)$_POST['discount_percent'];
    $active = isset($_POST['is_active']) ? 1 : 0;
    $stmt->bind_param('issdsdi', $cat, $name, $desc, $price, $img, $disc, $active);
    $stmt->execute();
    $msg = 'Item added successfully.';
  }

  if ($action === 'update_item') {
    $id = (int)$_POST['id'];
    $old = $_POST['old_image'] ?? '';
    $img = upload_image('image', $old);
    $stmt = $conn->prepare(
      'UPDATE items SET category_id = ?, name = ?, description = ?, price = ?, image = ?, discount_percent = ?, is_active = ? 
       WHERE id = ?'
    );
    $cat = (int)$_POST['category_id'];
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $disc = (float)$_POST['discount_percent'];
    $active = isset($_POST['is_active']) ? 1 : 0;
    $stmt->bind_param('issdsdii', $cat, $name, $desc, $price, $img, $disc, $active, $id);
    $stmt->execute();
    $msg = 'Item updated successfully.';
  }

  if ($action === 'delete_item') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare('DELETE FROM items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $msg = 'Item deleted.';
  }

  if ($action === 'order_status') {
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $stmt = $conn->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    $msg = 'Order status updated.';
  }

  if ($action === 'message_read') {
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("UPDATE contact_messages SET status = 'Read' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $msg = 'Message marked as read.';
  }
}

$cats = $conn->query('SELECT * FROM categories ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$items = $conn->query(
  'SELECT i.*, c.name category_name 
   FROM items i 
   JOIN categories c ON i.category_id = c.id 
   ORDER BY i.created_at DESC'
)->fetch_all(MYSQLI_ASSOC);
$orders = $conn->query('SELECT * FROM orders ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
$messages = $conn->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
$revenue = (float)$conn->query('SELECT COALESCE(SUM(total), 0) t FROM orders')->fetch_assoc()['t'];
$today = (float)$conn->query("SELECT COALESCE(SUM(total), 0) t FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['t'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Premium Cake Shop Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #fbc2eb, white);
      min-height: 100vh;
    }

    header {
      background: #d94b78;
      padding: 20px;
      text-align: center;
      font-size: 26px;
      font-weight: 700;
      color: white;
      letter-spacing: 1px;
    }

    .container {
      display: flex;
      padding: 30px;
      gap: 25px;
    }

    .sidebar {
      width: 260px;
      background: rgba(255, 255, 255, 0.45);
      backdrop-filter: blur(15px);
      border-radius: 20px;
      padding: 25px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    }

    .sidebar button,
    .sidebar a {
      display: block;
      text-align: center;
      text-decoration: none;
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: none;
      border-radius: 12px;
      background: linear-gradient(90deg, #d94b78, #f1b8c9);
      color: white;
      font-weight: 600;
      cursor: pointer;
      transition: 0.3s;
      box-sizing: border-box;
    }

    .sidebar button:hover {
      transform: translateY(-3px);
    }

    .content {
      flex: 1;
      background: rgba(255, 255, 255, 0.55);
      backdrop-filter: blur(15px);
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12);
      animation: fadeIn 0.6s ease;
    }

    .stats {
      display: flex;
      gap: 20px;
      margin-bottom: 30px;
    }

    .card {
      flex: 1;
      padding: 25px;
      border-radius: 18px;
      background: white;
      text-align: center;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    .card h3 {
      margin: 0;
      color: #d94b78;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      background: white;
      border-radius: 15px;
      overflow: hidden;
      margin-top: 15px;
    }

    th,
    td {
      padding: 12px;
      text-align: center;
      vertical-align: middle;
    }

    th {
      background: #d94b78;
      color: white;
    }

    tr:hover {
      background: #ffe3ec;
    }

    input,
    select,
    textarea {
      padding: 8px;
      border-radius: 8px;
      border: 1px solid #ddd;
      margin: 5px;
    }

    button.primary {
      padding: 8px 14px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      background: #ff4f81;
      color: white;
    }

    .formbox {
      background: white;
      padding: 18px;
      border-radius: 15px;
      margin: 15px 0;
    }

    .item-img {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 8px;
    }

    .msg {
      background: #fff;
      color: #d94b78;
      padding: 12px;
      border-radius: 12px;
      margin-bottom: 15px;
    }

    .edit-form {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 4px;
      align-items: center;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @media (max-width: 900px) {
      .container {
        flex-direction: column;
      }
      .sidebar {
        width: auto;
      }
      .stats {
        flex-direction: column;
      }
      .edit-form {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <header>🍰 Admin page</header>

  <div class="container">
    <div class="sidebar">
      <button onclick="showSection('dashboard')">Dashboard</button>
      <button onclick="showSection('items')">Manage Items</button>
      <button onclick="showSection('orders')">All Orders</button>
      <button onclick="showSection('messages')">Contact Messages</button>
      <button onclick="showSection('analytics')">Sales Analytics</button>
      <a href="categories.php">Open Shop</a>
      <a href="logout.php">Logout</a>
    </div>

    <div class="content">
      <div id="dashboard" class="section">
        <?php if ($msg): ?>
          <div class="msg"><?= e($msg) ?></div>
        <?php endif; ?>

        <div class="stats">
          <div class="card">
            <h3><?= count($items) ?></h3>
            Items
          </div>
          <div class="card">
            <h3><?= count($orders) ?></h3>
            Orders
          </div>
          <div class="card">
            <h3><?= count($messages) ?></h3>
            Messages
          </div>
          <div class="card">
            <h3><?= e($revenue) ?> ILS</h3>
            Total Revenue
          </div>
          <div class="card">
            <h3><?= e($today) ?> ILS</h3>
            Today Sales
          </div>
        </div>

        <h2>Welcome, Admin</h2>
        <p>Use this page to add items with images, choose their category, update/delete items, and follow customer orders by day.</p>
      </div>

      <div id="items" class="section" style="display: none">
        <h2>Manage Items</h2>

        <div class="formbox">
          <h3>Add New Item</h3>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_item">
            <input name="name" placeholder="Item name" required>
            <select name="category_id" required>
              <?php foreach ($cats as $c): ?>
                <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <input name="price" type="number" step="0.01" placeholder="Price" required>
            <input name="discount_percent" type="number" step="0.01" value="0" placeholder="Discount %">
            <input type="file" name="image" accept="image/*" required>
            <label>
              <input type="checkbox" name="is_active" checked> Active
            </label>
            <br>
            <textarea name="description" placeholder="Description" rows="2" style="width: 95%"></textarea>
            <button class="primary">Add Item</button>
          </form>
        </div>

        <table>
          <tr>
            <th>Pic</th>
            <th>Update Item</th>
            <th>Delete</th>
          </tr>
          <?php foreach ($items as $it): ?>
            <tr>
              <td>
                <img class="item-img" src="<?= e($it['image']) ?>">
                <br>
                <?= e($it['category_name']) ?>
              </td>
              <td>
                <form class="edit-form" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="action" value="update_item">
                  <input type="hidden" name="id" value="<?= e($it['id']) ?>">
                  <input type="hidden" name="old_image" value="<?= e($it['image']) ?>">
                  <input name="name" value="<?= e($it['name']) ?>">
                  <select name="category_id">
                    <?php foreach ($cats as $c): ?>
                      <option value="<?= e($c['id']) ?>" <?= $c['id'] == $it['category_id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <input name="price" type="number" step="0.01" value="<?= e($it['price']) ?>">
                  <input name="discount_percent" type="number" step="0.01" value="<?= e($it['discount_percent']) ?>">
                  <input type="file" name="image" accept="image/*">
                  <label>
                    <input type="checkbox" name="is_active" <?= $it['is_active'] ? 'checked' : '' ?>> Active
                  </label>
                  <textarea name="description"><?= e($it['description']) ?></textarea>
                  <button class="primary">Update</button>
                </form>
              </td>
              <td>
                <form method="post" onsubmit="return confirm('Delete this item?')">
                  <input type="hidden" name="action" value="delete_item">
                  <input type="hidden" name="id" value="<?= e($it['id']) ?>">
                  <button class="primary" style="background: #d33">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <div id="orders" class="section" style="display: none">
        <h2>All Orders</h2>
        <table>
          <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Phone</th>
            <th>Address</th>
            <th>Date</th>
            <th>Total</th>
            <th>Status</th>
            <th>Items</th>
          </tr>
          <?php foreach ($orders as $o): ?>
            <?php
            $st = $conn->prepare('SELECT * FROM order_items WHERE order_id = ?');
            $st->bind_param('i', $o['id']);
            $st->execute();
            $ois = $st->get_result()->fetch_all(MYSQLI_ASSOC);
            ?>
            <tr>
              <td>#<?= e($o['id']) ?></td>
              <td>
                <?= e($o['customer_name']) ?><br>
                <?= e($o['email']) ?>
              </td>
              <td><?= e($o['phone']) ?></td>
              <td>
                <?= e($o['city']) ?> - <?= e($o['address']) ?>
              </td>
              <td><?= e($o['created_at']) ?></td>
              <td><?= e($o['total']) ?> ILS</td>
              <td>
                <form method="post">
                  <input type="hidden" name="action" value="order_status">
                  <input type="hidden" name="id" value="<?= e($o['id']) ?>">
                  <select name="status" onchange="this.form.submit()">
                    <option <?= $o['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option <?= $o['status'] == 'Processing' ? 'selected' : '' ?>>Processing</option>
                    <option <?= $o['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option <?= $o['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                  </select>
                </form>
              </td>
              <td>
                <?php foreach ($ois as $oi): ?>
                  <?= e($oi['quantity']) ?> × <?= e($oi['item_name']) ?><br>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <div id="messages" class="section" style="display: none">
        <h2>Contact Messages</h2>
        <table>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Message</th>
            <th>Date</th>
            <th>Status</th>
          </tr>
          <?php foreach ($messages as $m): ?>
            <tr>
              <td>#<?= e($m['id']) ?></td>
              <td><?= e($m['name']) ?></td>
              <td><?= e($m['email']) ?></td>
              <td><?= e($m['phone']) ?></td>
              <td style="max-width: 320px; text-align: left">
                <?= nl2br(e($m['message'])) ?>
              </td>
              <td><?= e($m['created_at']) ?></td>
              <td>
                <?php if ($m['status'] === 'New'): ?>
                  <form method="post">
                    <input type="hidden" name="action" value="message_read">
                    <input type="hidden" name="id" value="<?= e($m['id']) ?>">
                    <button class="primary">Mark Read</button>
                  </form>
                <?php else: ?>
                  Read
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <div id="analytics" class="section" style="display: none">
        <h2>Sales Analytics</h2>
        <canvas id="salesChart" style="background: white; border-radius: 15px; padding: 20px; max-height: 380px"></canvas>
      </div>
    </div>
  </div>

  <script>
    function showSection(id) {
      document.querySelectorAll('.section').forEach(s => s.style.display = 'none');
      document.getElementById(id).style.display = 'block';
      if (id === 'analytics') {
        drawChart();
      }
    }

    let chartDone = false;

    function drawChart() {
      if (chartDone) {
        return;
      }
      chartDone = true;

      new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
          labels: [
            <?php
            $days = $conn->query(
              "SELECT DATE(created_at) d, SUM(total) t 
               FROM orders 
               GROUP BY DATE(created_at) 
               ORDER BY d DESC 
               LIMIT 7"
            )->fetch_all(MYSQLI_ASSOC);
            $days = array_reverse($days);
            echo implode(',', array_map(fn($d) => json_encode($d['d']), $days));
            ?>
          ],
          datasets: [{
            label: 'Sales ILS',
            data: [
              <?= implode(',', array_map(fn($d) => (float)$d['t'], $days)) ?>
            ]
          }]
        },
        options: {
          responsive: true,
          scales: {
            y: {
              beginAtZero: true
            }
          }
        }
      });
    }
  </script>
</body>
</html>
