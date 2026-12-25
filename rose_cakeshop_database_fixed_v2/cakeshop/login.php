<?php
include 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id, full_name, email, password, phone, location, role FROM users WHERE email=? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $remember = isset($_POST['remember']);
        login_user($user, $remember);
        header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'welcome.php'));
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rosé - Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="shop.css">
</head>
<body>
    <div class="cart-overlay" id="cartOverlay"></div>
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-header">
            <h2>My Cart</h2>
            <span class="close-cart" onclick="closeCart()">×</span>
        </div>
        <div class="cart-body" id="cartItems">
            <p>Cart is empty</p>
        </div>
    </div>

    <nav>
        <a href="P.html" class="logo" style="text-decoration:none;">Rosé</a>
        <ul>
            <li><a href="welcome.php">Home</a></li>
            <li><a href="categories.php">Shop</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
        <div class="nav-right">
            <a href="login.php" class="login-btn">Login</a>
            <a href="#" class="cart-icon" onclick="openCart()">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="cart-count">0</span>
            </a>
        </div>
    </nav>

    <div class="breadcrumb">
        <a href="welcome.php">Home</a> / <span>Login</span>
    </div>

    <section class="login-section">
        <form class="login-form" method="post">
            <?php if (isset($_GET['registered'])): ?>
                <p style="color:#2c7a2c;background:#eef9ee;padding:10px;border-radius:10px;">Account created. Please login.</p>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])): ?>
                <p style="color:#2c7a2c;background:#eef9ee;padding:10px;border-radius:10px;">Password changed successfully. Please login.</p>
            <?php endif; ?>

            <?php if ($error): ?>
                <p style="color:#b83761;background:#fff0f5;padding:10px;border-radius:10px;"><?= e($error) ?></p>
            <?php endif; ?>

            <label>Email Address</label>
            <input type="email" name="email" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <div class="remember">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember">Remember Me</label>
            </div>

            <div class="action-row">
                <button type="submit" class="login-btn">Login</button>
                <a href="register.php">Register</a>
                <a href="forgot_password.php">Forgot Your Password?</a>
            </div>

            <div class="social-login">
                <a href="google_login.php" class="google-btn" style="display:inline-block;text-align:center;text-decoration:none;">G Login With Google</a>
                <a href="facebook_login.php" class="facebook-btn" style="display:inline-block;text-align:center;text-decoration:none;">f Login With Facebook</a>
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

    <script src="cart.js"></script>
</body>
</html>
