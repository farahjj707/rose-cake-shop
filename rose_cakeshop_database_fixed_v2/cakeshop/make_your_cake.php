<?php include 'config.php'; require_login(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Make Your Cake - Rosé</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="welcome.css">
<link rel="stylesheet" href="make_your_cake.css">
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
  <a href="welcome.php" class="logo" style="text-decoration:none">Rosé</a>
  <ul>
    <li><a href="welcome.php">Home</a></li>
    <li><a href="categories.php">Shop</a></li>
    <li><a href="make_your_cake.php" class="active-link">Make Your Cake</a></li>
    <li><a href="about.php">About</a></li>
    <li><a href="contact.php">Contact</a></li>
  </ul>
  <div class="nav-right">
    <a href="logout.php" class="login-btn">Logout</a>
    <a href="#" class="cart-icon" onclick="openCart()"><i class="fa-solid fa-cart-shopping">
      
    </i><span class="cart-count">0</span></a>
    <button id="darkModeToggle" class="dark-mode-btn" onclick="toggleDarkMode()">🌙</button>
  </div>
</nav>

<main class="maker-page">
  <section class="maker-hero simple-dream-hero">
    <div class="dream-title-wrap">
      <span class="dream-kicker"><i class="fa-solid fa-wand-magic-sparkles"></i> Rosé Studio</span>
      <h1>Make Your Dream Cake</h1>
      <p>Choose your way, upload a picture or create your cake layer by layer.</p>
      <div class="dream-sparkles"><span></span><span></span><span></span></div>
    </div>
  </section>

  <section class="choice-switch" id="choiceGrid" aria-label="Choose custom cake method">
    <button class="choice-card active" data-mode="upload" type="button">
      <i class="fa-solid fa-image"></i> Upload Picture
    </button>
    <button class="choice-card" data-mode="designer" type="button">
      <i class="fa-solid fa-cake-candles"></i> Make It Yourself
    </button>
  </section>

  <form id="customCakeForm" class="maker-layout" enctype="multipart/form-data">
    <input type="hidden" name="mode" id="modeInput" value="upload">
    <input type="hidden" name="design_image" id="designImageInput">
    <input type="hidden" name="shape" id="shapeInput" value="circle">
    <input type="hidden" name="layers" id="layersInput">
    <input type="hidden" name="cream" id="creamInput">

    <div class="studio-card upload-panel" id="uploadPanel">
      <h2>Upload Your Cake Picture</h2>
      <label class="drop-zone" for="cakeImage">
        <input type="file" name="cake_image" id="cakeImage" accept="image/*">
        <img id="uploadPreview" src="imeges/logocake.png" alt="Preview">
        <strong>Click to upload picture</strong>
        <span>JPG, PNG, WEBP up to 6MB</span>
      </label>
    </div>

    <div class="studio-card designer-panel hidden" id="designerPanel">
      <div class="designer-top">
        <div>
          <h2>Design Your Cake</h2>
          <p>Choose a shape, click a layer, then change its cake color and cream color.</p>
        </div>
        <div class="designer-actions">
          <button type="button" id="undoBtn"><i class="fa-solid fa-rotate-left"></i> Undo</button>
          <button type="button" id="resetBtn"><i class="fa-solid fa-trash-can"></i> Reset</button>
        </div>
      </div>

      <div class="shape-picker simple-shapes" aria-label="Choose cake shape">
        <button type="button" class="shape-card active" data-shape="circle">
          <span class="shape-icon circle-icon"></span> Circle</button>
        <button type="button" class="shape-card" data-shape="oval">
          <span class="shape-icon oval-icon">
          </span> Oval
        </button>
        <button type="button" class="shape-card" data-shape="square">
          <span class="shape-icon square-icon"></span> Square
        </button>
        <button type="button" class="shape-card" data-shape="rectangle">
          <span class="shape-icon rectangle-icon"></span> Rectangle
        </button>
      </div>

      <div class="design-workspace">
        <div class="cake-preview-wrap">
          <div class="sparkle s1">✦</div><div class="sparkle s2">✧</div><div class="sparkle s3">✦</div>
          <div class="cake-stage">
            <div class="cake-candle"><span></span><span></span><span></span><span></span><span></span></div>
            <div class="cake-preview" id="cakePreview"></div>
            <div class="cake-plate"></div>
          </div>
          <canvas id="cakeCanvas" width="760" height="560" class="hidden"></canvas>
        </div>

        <div class="layer-controls">
          <div class="selected-layer-card">
            <span id="selectedLayerBadge">Layer 1 selected</span>
            <strong>Paint this layer</strong>
          </div>

          <label class="pretty-color">Cake Color
            <input type="color" id="layerColorPicker" value="#ffc1d6">
          </label>
          <label class="pretty-color">Cream Color
            <input type="color" id="creamColorPicker" value="#fff2f7">
          </label>

          <div class="layer-toolbar">
            <button type="button" class="mini-add" id="addLayerBtn"><i class="fa-solid fa-plus"></i> Add Layer</button>
            <button type="button" class="mini-remove" id="removeLayerBtn"><i class="fa-solid fa-minus"></i> Remove Selected</button>
          </div>

          <div class="layer-dots" id="layerDots"></div>

          <button type="button" class="save-design" id="saveDesignBtn"><i class="fa-solid fa-camera"></i> Save Design Picture</button>
          <small id="designSavedText">Save the design before adding to cart.</small>
        </div>
      </div>
    </div>

    <aside class="studio-card details-panel">
      <h2>Cake Details</h2>
      <label>Number of People
        <input type="number" name="people" id="peopleInput" min="1" value="1" required>
      </label>
      <label>Flavor
        <select name="flavor" required>
          <option value="Vanilla">Vanilla</option>
          <option value="Chocolate">Chocolate</option>
          <option value="Strawberry">Strawberry</option>
          <option value="Red Velvet">Red Velvet</option>
          <option value="Mix Flavor">Mix Flavor</option>
        </select>
      </label>
      <label>Filling
        <select name="filling" required>
          <option value="Vanilla Cream">Vanilla Cream</option>
          <option value="Chocolate Cream">Chocolate Cream</option>
          <option value="Strawberry Cream">Strawberry Cream</option>
          <option value="Lotus">Lotus</option>
          <option value="Kinder">Kinder</option>
        </select>
      </label>
      <label>Notes
        <textarea name="notes" rows="4" placeholder="Write colors, name on cake, delivery details, allergy notes..."></textarea>
      </label>
      <button type="submit" class="add-custom-btn"><i class="fa-solid fa-cart-plus">

      </i> Add Custom Cake To Cart</button>
      <p class="form-msg" id="formMsg"></p>
    </aside>
  </form>
</main>

<script src="cart.js"></script>
<script src="make_your_cake.js"></script>
</body>
</html>
