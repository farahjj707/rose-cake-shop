<?php include 'config.php'; ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About - The Cake Shop</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="about.css">

</head>

<body>

<div class="cart-overlay" id="cartOverlay"></div>

<div class="cart-sidebar" id="cartSidebar">
    <div class="cart-header">
        <h2>My Cart</h2>
        <span class="close-cart" onclick="closeCart()">×</span>
    </div>

    <div class="cart-body" id="cartItems">
        <p style="padding:20px;">Cart is empty</p>
    </div>
</div>

<nav>
    <a href="P.html" class="logo" style="text-decoration: none;">Rosé</a>

    <ul>
        <li><a href="welcome.php">Home</a></li>
        <li><a href="categories.php">Shop</a></li>
        <li><a href="about.php" class="active">About</a></li>
        <li><a href="contact.php">Contact</a></li>
    </ul>

    <div class="nav-right">
        <?php if(current_user()): ?><a href="logout.php" class="login-btn">Logout</a><?php else: ?><a href="login.php" class="login-btn">Login</a><?php endif; ?>

        <a href="#" class="cart-icon" onclick="openCart()">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="cart-count">0</span>
        </a>
        <button id="darkModeToggle" class="dark-mode-btn" onclick="toggleDarkMode()">
    🌙
</button>
    </div>
</nav>

<section class="hero">
    <video autoplay muted loop playsinline class="hero-video">
        <source src="imeges/cakeV.mp4.mp4" type="video/mp4">
    </video>

    <div class="hero-content">
        <h1>About Us</h1>
        <a href="welcome.php" class="hero-btn">Home</a>
    </div>

    <div class="wave">
        <svg viewBox="0 0 1440 320" preserveAspectRatio="none">
            <path d="M0,200 C300,280 600,120 900,200 C1150,260 1300,300 1440,240 L1440,320 L0,320 Z"></path>
        </svg>
    </div>

</section>

<section class="services">
    <p class="service-text">
        The Cake Shop specializes in cake decoration and all other kinds of desserts.
        It provides a casual dining experience focused on quality, service, and excellence.
    </p>
</section>


<script src="cart.js"></script>
 <script src="category.js"></script> 

<script>
document.addEventListener("DOMContentLoaded", () => {
    const text = document.querySelector(".service-text");

    function handleScroll(){
        if(!text) return;

        const rect = text.getBoundingClientRect();

        if(rect.top < window.innerHeight - 100){
            text.classList.add("show");
        }
    }

    window.addEventListener("scroll", handleScroll);
    handleScroll();
});
</script>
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
    <h3 style="color: #ec0e58;">PAYMENT METHODS</h3>
    <div class="payments">
        <span class="pay-btn mastercard">MasterCard</span>
        <span class="pay-btn paypal">PayPal</span>
    </div>
</div>
</footer>
</body>
</html>