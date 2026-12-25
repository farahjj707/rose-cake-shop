<?php include 'config.php';
$bestSellers = $conn->query("
    SELECT i.id, i.name, i.image, i.price, i.discount_percent, c.slug, COALESCE(SUM(oi.quantity),0) AS sold_qty
    FROM items i
    JOIN categories c ON c.id = i.category_id
    JOIN order_items oi ON oi.item_id = i.id
    JOIN orders o ON o.id = oi.order_id
    WHERE i.is_active = 1 AND o.status <> 'Cancelled'
    GROUP BY i.id, i.name, i.image, i.price, i.discount_percent, c.slug
    ORDER BY sold_qty DESC
    LIMIT 4
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rosé</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="welcome.css">


<style>
.best-sellers{padding:70px 8%;background:linear-gradient(135deg,#fff,#fff1f6);text-align:center}.best-sellers .section-title{color:#d94b78;margin-bottom:10px}.best-subtitle{color:#8b6a60;margin-bottom:35px}.best-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:25px}.best-card{background:white;border-radius:28px;padding:20px;text-decoration:none;color:#333;box-shadow:0 18px 35px rgba(217,75,120,.15);transition:.35s;position:relative;overflow:hidden}.best-card:hover{transform:translateY(-10px);box-shadow:0 25px 45px rgba(217,75,120,.25)}.best-card img{width:100%;height:180px;object-fit:cover;border-radius:22px;background:#fff5f8}.best-rank{position:absolute;top:18px;left:18px;background:#d94b78;color:white;border-radius:50%;width:42px;height:42px;display:flex;align-items:center;justify-content:center;font-weight:700}.best-card h3{margin:15px 0 7px;color:#d94b78}.best-card p{font-weight:700;color:#333}.best-card span{font-size:13px;color:#8b6a60}.best-empty{max-width:700px;margin:0 auto;background:white;border-radius:22px;padding:25px;color:#8b6a60;box-shadow:0 12px 25px rgba(217,75,120,.12)}
</style>
</head>

<body>

<div class="cart-overlay" id="cartOverlay"></div>

<div class="cart-sidebar" id="cartSidebar">
    
    <div class="cart-header">
        <h2>My Cart</h2>
        <span class="close-cart" onclick="closeCart()">×</span>
    </div>

    <div class="cart-body" id="cartItems">
    <div class="empty-cart">
        <img src="imeges/logocake.png" class="cart-logo">
        <p>Your cart is empty</p>
    </div>
</div>

</div>

<nav>
   <a href="P.html" class="logo" style="text-decoration: none;">Rosé</a>

    <ul>
        <li><a href="welcome.php">Home</a></li>
        <li><a href="categories.php">Shop</a></li>
        <li><a href="about.php">About</a></li>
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
    <div class="hero-content">
        <h1>Baked for Your Special Moments</h1>
        <a href="categories.php" class="hero-btn">Check Our Menu</a>
    </div>

    <div class="wave">
        <svg viewBox="0 0 1440 320" preserveAspectRatio="none">
            <path d="M0,200 
                     C300,280 600,120 900,200 
                     C1150,260 1300,300 1440,240 
                     L1440,320 
                     L0,320 
                     Z">
            </path>
        </svg>
    </div>
</section>

<section class="services">
    <h2 class="section-title">Our Service</h2>

    <div class="service-container">
        
        <div class="service-image slide-left">
            <img src="imeges/caken.png" alt="Cake">
        </div>

        <div class="service-text slide-right">
            <h3>Cake</h3>
            <p>
                Discover the art of cake-making with our stunning and delicious creations, crafted to perfection for any occasion. From birthdays to weddings, our cakes are masterpieces of flavor and design, tailored to your unique preferences. Using only premium ingredients, we ensure each cake is as delightful to taste as it is to behold. Make your celebrations truly extraordinary with our signature cakes, where elegance and taste come together in perfect harmony.
            </p>
            <a href="categories.php" class="shop-btn">Shop Now</a>




        </div>

    </div>

    <div class="service-container reverse">
        
        <div class="service-image slide-right">
            <img src="imeges/coki.png" alt="Other Desserts">
        </div>

        <div class="service-text slide-left">
            <h3>Other Desserts</h3>
            <p>
                Indulge in the sweet symphony of our bakery’s exquisite desserts, each crafted with passion and precision to delight every sense. From flaky pastries to rich tarts, creamy mousses to decadent brownies, our creations turn everyday treats into unforgettable experiences. We use only the finest ingredients to ensure every bite bursts with flavor and quality. Perfect for gifting, sharing, or simply savoring, our desserts bring joy, elegance, and a touch of magic to every moment. Let our bakery transform your cravings into moments of pure indulgence
            </p>
            <a href="category.php?type=other-desserts" class="shop-btn">Shop Now</a>
        </div>

    </div>

</section>

<section class="best-sellers">
    <h2 class="section-title">Best Sellers</h2>
    <p class="best-subtitle">Most ordered cakes by Rosé customers</p>
    <?php if($bestSellers): ?>
    <div class="best-grid">
        <?php foreach($bestSellers as $index => $item): $fp = item_final_price($item); ?>
        <a class="best-card" href="category.php?type=<?=e($item['slug'])?>">
            <div class="best-rank">#<?= $index + 1 ?></div>
            <img src="<?=e($item['image'])?>" alt="<?=e($item['name'])?>">
            <h3><?=e($item['name'])?></h3>
            <p><?=e($fp)?> ILS</p>
            <span><?=e($item['sold_qty'])?> sold</span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="best-empty">Best sellers will appear automatically after customers complete orders.</div>
    <?php endif; ?>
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
    <h3 style="color: #ec0e58;">PAYMENT METHODS</h3>
    <div class="payments">
        <span class="pay-btn mastercard">MasterCard</span>
        <span class="pay-btn paypal">PayPal</span>
    </div>
</div>
</footer>
<a href="search.html" class="shop-circle">Shop</a>

<script>
function openCart(){
    document.getElementById("cartSidebar").classList.add("active");
    document.getElementById("cartOverlay").classList.add("active");
}

function closeCart(){
    document.getElementById("cartSidebar").classList.remove("active");
    document.getElementById("cartOverlay").classList.remove("active");
}

document.getElementById("cartOverlay").addEventListener("click", closeCart);
</script>

<script src="script.js"></script>
<script src="cart.js"></script>


<a href="ai-chat.html" class="floating-ai-button">
   AI Chat 
</a>


</body>
</html>