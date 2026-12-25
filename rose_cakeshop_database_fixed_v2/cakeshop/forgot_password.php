<?php
include 'config.php';
require 'smtp_mailer.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    $stmt = $conn->prepare("SELECT full_name, email FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) {
        $error = "This email is not registered.";
    } else {
        $code = (string) random_int(100000, 999999);

        $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $stmt = $conn->prepare("
            INSERT INTO password_resets (email, code, expires_at, used, created_at)
            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0, NOW())
        ");
        $stmt->bind_param("ss", $email, $code);
        $stmt->execute();

        try {
            send_reset_code_email($email, $user['full_name'], $code);

            $_SESSION['reset_email'] = $email;

            header("Location: verify_reset_code.php?sent=1");
            exit;
        } catch (Throwable $e) {
            $error = "Email was not sent. Check smtp_config.php. Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rosé - Forgot Password</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="main.css">
<link rel="stylesheet" href="shop.css">

<style>
.hint {
    font-size: 14px;
    color: #777;
    line-height: 1.7;
    margin-bottom: 18px;
}
.msg {
    padding: 12px;
    border-radius: 12px;
    margin-bottom: 15px;
}
.err {
    color: #b83761;
    background: #fff0f5;
}
.ok {
    color: #2c7a2c;
    background: #eef9ee;
}
</style>
</head>

<body>

<nav>
    <a href="P.HTML" class="logo" style="text-decoration:none;">Rosé</a>

    <ul>
        <li><a href="welcome.php">Home</a></li>
        <li><a href="categories.php">Shop</a></li>
        <li><a href="about.php">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>

    <div class="nav-right">
        <?php if (current_user()): ?>
            <a href="logout.php" class="login-btn">Logout</a>
        <?php else: ?>
            <a href="login.php" class="login-btn">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="breadcrumb">
    <a href="welcome.php">Home</a> / <span>Forgot Password</span>
</div>

<section class="login-section">
    <form class="login-form" method="post">
        <h2 style="color:#d94b78;text-align:center;margin-bottom:15px;">Forgot Password</h2>

        <p class="hint">
            Enter your account email. Rosé will send a real 6-digit confirmation code to this email.
        </p>

        <?php if ($error): ?>
            <p class="msg err"><?= e($error) ?></p>
        <?php endif; ?>

        <label>Email Address</label>
        <input type="email" name="email" placeholder="Enter your registered email" required>

        <div class="action-row">
            <button type="submit" class="login-btn">Send Code</button>
            <a href="login.php">Back To Login</a>
        </div>
    </form>
</section>

<footer>
    <div class="footer-column">
        <h3>SERVICES</h3>
        <ul>
            <li>Wishlist</li>
            <li>How To Order</li>
            <li>Our Story</li>
            <li>Privacy Policy</li>
            <li>Terms And Conditions</li>
        </ul>
    </div>

    <div class="footer-column">
        <h3>SUPPORT</h3>
        <ul>
            <li>Contact</li>
            <li>Our Branches</li>
            <li>About</li>
            <li>Careers</li>
        </ul>
    </div>

    <div class="footer-column">
        <h3>PAYMENT METHODS</h3>
        <div class="payments">
            <span class="mastercard">MasterCard</span>
            <span class="paypal">PayPal</span>
        </div>
    </div>
</footer>

</body>
</html>