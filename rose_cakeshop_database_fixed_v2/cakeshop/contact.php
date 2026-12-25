<?php include 'config.php';
$sent = false; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = current_user()['id'] ?? null;
    if ($name === '' || $email === '' || $phone === '' || $message === '') {
        $error = 'Please fill all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } else {
        $stmt = $conn->prepare('INSERT INTO contact_messages (user_id,name,email,phone,message) VALUES (?,?,?,?,?)');
        $stmt->bind_param('issss', $user_id, $name, $email, $phone, $message);
        $stmt->execute();
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rosé - Contact</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="main.css"><link rel="stylesheet" href="shop.css">
<style>.form-alert{padding:12px;border-radius:12px;margin-bottom:15px;font-weight:600}.ok{background:#e9fff0;color:#237a3b}.bad{background:#fff0f5;color:#b83761}</style>
</head><body>
<div class="cart-overlay" id="cartOverlay"></div><div class="cart-sidebar" id="cartSidebar"><div class="cart-header"><h2>My Cart</h2><span class="close-cart" onclick="closeCart()">×</span></div><div class="cart-body" id="cartItems"><p>Cart is empty</p></div></div>
<nav><a href="P.html" class="logo" style="text-decoration: none;">Rosé</a><ul><li><a href="welcome.php">Home</a></li><li><a href="categories.php">Shop</a></li><li><a href="about.php">About</a></li><li><a href="contact.php" class="active">Contact</a></li></ul><div class="nav-right"><?php if(current_user()): ?><a href="logout.php" class="login-btn">Logout</a><?php else: ?><a href="login.php" class="login-btn">Login</a><?php endif; ?><a href="#" class="cart-icon" onclick="openCart()"><i class="fa-solid fa-cart-shopping"></i><span class="cart-count">0</span></a><button id="darkModeToggle" class="dark-mode-btn" onclick="toggleDarkMode()">🌙</button></div></nav>
<div class="breadcrumb"><a href="welcome.php">Home</a> / <span>Contact Us</span></div>
<section class="contact-section"><div class="contact-container"><form class="contact-form" method="post"><h3>Say Something ...</h3><?php if($sent): ?><div class="form-alert ok">Message sent successfully. Admin can see it now.</div><?php endif; ?><?php if($error): ?><div class="form-alert bad"><?=e($error)?></div><?php endif; ?><label>Name *</label><input type="text" name="name" placeholder="Name" value="<?=e(current_user()['full_name'] ?? '')?>" required><label>Your Email *</label><input type="email" name="email" placeholder="Your Email" value="<?=e(current_user()['email'] ?? '')?>" required><label>Phone *</label><input type="text" name="phone" placeholder="Phone" value="<?=e(current_user()['phone'] ?? '')?>" required><label>Message *</label><textarea name="message" placeholder="Message" rows="5" required></textarea><button type="submit" class="send-btn">Send Message</button></form><div class="contact-info"><h3>Get In Touch</h3><p>We would love to hear from you. Our team is ready to answer your questions.</p><div class="info-item">📍 Nablus, Palestine</div><div class="info-item">📞 +970 59 000 0000</div><div class="info-item">✉ info@yourstore.com</div></div></div></section>
<footer><div class="footer-column"><h3>SERVICES</h3><ul><li>Wishlist</li><li>How To Order</li><li>Our Story</li><li>Privacy Policy</li><li>Terms And Conditions</li></ul></div><div class="footer-column"><h3>SUPPORT</h3><ul><li>Contact</li><li>Our Branches</li><li>About</li><li>Careers</li></ul></div><div class="footer-column"><h3 style="color: #ec0e58;">PAYMENT METHODS</h3><div class="payments"><span class="pay-btn mastercard">MasterCard</span><span class="pay-btn paypal">PayPal</span></div></div></footer><script src="cart.js"></script></body></html>
