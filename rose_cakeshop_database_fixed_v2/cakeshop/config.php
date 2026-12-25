<?php
date_default_timezone_set('Asia/Hebron');
if (session_status() === PHP_SESSION_NONE) session_start();

$DB_HOST = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$DB_USER = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$DB_PASS = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$DB_NAME = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'cakeshop_db';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {

    if (!preg_match('/^[A-Za-z0-9_]+$/', $DB_NAME)) throw new RuntimeException('Invalid DB_NAME');
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, '', (int)(getenv('DB_PORT') ?: 3306));
    $conn->set_charset('utf8mb4');
    $conn->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    $conn->select_db($DB_NAME);
    initialize_database($conn);

}
catch (Throwable $e) {

    die('Database connection error: ' . htmlspecialchars($e->getMessage()));

}

function initialize_database(mysqli $conn): void {

    $conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    location VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    foreach ([
    "ALTER TABLE users ADD COLUMN remember_token VARCHAR(255) NULL",
    "ALTER TABLE users ADD COLUMN reset_code VARCHAR(10) NULL",
    "ALTER TABLE users ADD COLUMN reset_expires DATETIME NULL",
    "ALTER TABLE users ADD COLUMN oauth_provider VARCHAR(30) NULL",
    "ALTER TABLE users ADD COLUMN oauth_id VARCHAR(120) NULL",
    "ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL"
    ] as $sql) {
        try {
            $conn->query($sql);
        }
    catch (Throwable $e) {

    }

}

$conn->query("CREATE TABLE IF NOT EXISTS password_resets (
id INT AUTO_INCREMENT PRIMARY KEY,
email VARCHAR(160) NOT NULL,
code VARCHAR(10) NOT NULL,
expires_at DATETIME NOT NULL,
used TINYINT(1) NOT NULL DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS categories (
id INT AUTO_INCREMENT PRIMARY KEY,
slug VARCHAR(80) NOT NULL UNIQUE,
name VARCHAR(120) NOT NULL,
image VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS items (
id INT AUTO_INCREMENT PRIMARY KEY,
category_id INT NOT NULL,
name VARCHAR(160) NOT NULL,
description TEXT,
price DECIMAL(10,2) NOT NULL DEFAULT 0,
image VARCHAR(255) NOT NULL,
discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
is_active TINYINT(1) NOT NULL DEFAULT 1,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS cart_items (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
item_id INT DEFAULT NULL,
quantity INT NOT NULL DEFAULT 1,
cake_type VARCHAR(80) DEFAULT NULL,
filling VARCHAR(80) DEFAULT NULL,
size VARCHAR(80) DEFAULT NULL,
notes TEXT DEFAULT NULL,
is_custom TINYINT(1) NOT NULL DEFAULT 0,
custom_name VARCHAR(160) DEFAULT NULL,
custom_price DECIMAL(10,2) DEFAULT NULL,
custom_image VARCHAR(255) DEFAULT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS orders (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT DEFAULT NULL,
customer_name VARCHAR(120) NOT NULL,
email VARCHAR(160) DEFAULT NULL,
phone VARCHAR(40) NOT NULL,
city VARCHAR(80) NOT NULL,
address VARCHAR(255) NOT NULL,
payment_method VARCHAR(40) NOT NULL,
notes TEXT,
subtotal DECIMAL(10,2) NOT NULL,
shipping DECIMAL(10,2) NOT NULL DEFAULT 5,
total DECIMAL(10,2) NOT NULL,
status ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT DEFAULT NULL,
name VARCHAR(120) NOT NULL,
email VARCHAR(160) NOT NULL,
phone VARCHAR(40) NOT NULL,
message TEXT NOT NULL,
status ENUM('New','Read') NOT NULL DEFAULT 'New',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS order_items (
id INT AUTO_INCREMENT PRIMARY KEY,
order_id INT NOT NULL,
item_id INT DEFAULT NULL,
item_name VARCHAR(160) NOT NULL,
price DECIMAL(10,2) NOT NULL,
quantity INT NOT NULL,
cake_type VARCHAR(80) DEFAULT NULL,
filling VARCHAR(80) DEFAULT NULL,
size VARCHAR(80) DEFAULT NULL,
notes TEXT DEFAULT NULL,
image VARCHAR(255) DEFAULT NULL,
is_custom TINYINT(1) NOT NULL DEFAULT 0,
FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

foreach ([
    "ALTER TABLE cart_items MODIFY item_id INT DEFAULT NULL",
    "ALTER TABLE cart_items MODIFY notes TEXT DEFAULT NULL",
    "ALTER TABLE cart_items ADD COLUMN is_custom TINYINT(1) NOT NULL DEFAULT 0",
    "ALTER TABLE cart_items ADD COLUMN custom_name VARCHAR(160) DEFAULT NULL",
    "ALTER TABLE cart_items ADD COLUMN custom_price DECIMAL(10,2) DEFAULT NULL",
    "ALTER TABLE cart_items ADD COLUMN custom_image VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE order_items MODIFY notes TEXT DEFAULT NULL",
    "ALTER TABLE order_items ADD COLUMN is_custom TINYINT(1) NOT NULL DEFAULT 0"
] as $sql) {
    try {
        $conn->query($sql);
    } catch (Throwable $e) {
    }
}


$cats = [
['ready','Ready Cake','imeges/p1.png'], ['girl','Girl Cake','imeges/g1.png'], ['boy','Boy Cake','imeges/b1.jpg'],
['wedding','Wedding Cake','imeges/w1.png'], ['graduation','Graduation Cake','imeges/gr1.png'], ['other','Other Cake','imeges/o1.jpg'],
['other-desserts','Other Desserts','imeges/ss.png']
];
$stmt = $conn->prepare('INSERT IGNORE INTO categories (slug,name,image) VALUES (?,?,?)');
foreach ($cats as $c) {
    $stmt->bind_param('sss', $c[0], $c[1], $c[2]); $stmt->execute();
}

$stmt->close();
    $adminEmail = getenv('ADMIN_EMAIL');
    $adminPassword = getenv('ADMIN_PASSWORD');
    if ($adminEmail && $adminPassword) {
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPassword) < 12)
            throw new RuntimeException('Administrator email and a password of at least 12 characters are required.');
        $adminPass = password_hash($adminPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT IGNORE INTO users (full_name,email,password,phone,location,role) VALUES ('Administrator', ?, ?, '', '', 'admin')");
        $stmt->bind_param('ss', $adminEmail, $adminPass); $stmt->execute(); $stmt->close();
    }

}

function login_user(array $user, bool $remember = false): void {

    unset($user['password']);
    $_SESSION['user'] = $user;
    if ($remember) {

        global $conn;
        $token = bin2hex(random_bytes(32));
        $hash = password_hash($token, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET remember_token=? WHERE id=?');
        $stmt->bind_param('si', $hash, $user['id']);
        $stmt->execute();
        setcookie('rose_remember', $user['id'] . ':' . $token, time() + (86400 * 30), '/', '', false, true);

    }

}

function remember_login_if_needed(mysqli $conn): void {

    if (isset($_SESSION['user']) || empty($_COOKIE['rose_remember'])) return;
    $parts = explode(':', $_COOKIE['rose_remember'], 2);
    if (count($parts) !== 2) return;
    [$id, $token] = $parts;
    if (!ctype_digit($id)) return;
    $stmt = $conn->prepare('SELECT id, full_name, email, password, phone, location, role, remember_token FROM users WHERE id=? LIMIT 1');
    $uid = (int)$id;
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && !empty($user['remember_token']) && password_verify($token, $user['remember_token'])) {

        unset($user['password'], $user['remember_token']);
        $_SESSION['user'] = $user;

    }

}

function upsert_oauth_user(string $provider, string $oauthId, string $name, string $email, string $avatar = ''): array {

    global $conn;
    $stmt = $conn->prepare('SELECT id, full_name, email, password, phone, location, role FROM users WHERE (oauth_provider=? AND oauth_id=?) OR email=? LIMIT 1');
    $stmt->bind_param('sss', $provider, $oauthId, $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user) {

        $stmt = $conn->prepare('UPDATE users SET oauth_provider=?, oauth_id=?, avatar=? WHERE id=?');
        $stmt->bind_param('sssi', $provider, $oauthId, $avatar, $user['id']);
        $stmt->execute();
        return $user;

    }

$randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
$phone = '';
$location = '';
$role = 'customer';
$stmt = $conn->prepare('INSERT INTO users (full_name,email,password,phone,location,role,oauth_provider,oauth_id,avatar) VALUES (?,?,?,?,?,?,?,?,?)');
$stmt->bind_param('sssssssss', $name, $email, $randomPass, $phone, $location, $role, $provider, $oauthId, $avatar);
$stmt->execute();
$id = $conn->insert_id;
return ['id'=>$id,'full_name'=>$name,'email'=>$email,'phone'=>$phone,'location'=>$location,'role'=>$role];

}

remember_login_if_needed($conn);

function current_user(): ?array {

    return $_SESSION['user'] ?? null;

}

function is_admin(): bool {

    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';

}

function require_login(): void {

    if (!isset($_SESSION['user'])) {
        header('Location: login.php'); exit;
    }

}

function require_admin(): void {

    if (!is_admin()) {
        header('Location: login.php'); exit;
    }

}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function item_final_price(array $item): float {

    $price = (float)$item['price'];
    $discount = (float)($item['discount_percent'] ?? 0);
    return round($price - ($price * $discount / 100), 2);

}

?>
