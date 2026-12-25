const products = [
    {
        id: 1,
        name: "Barbie Cake",
        price: 80,
        image: "imeges/g1.png",
        description: "Beautiful girl cake",
        type: "boy"
    },
    {
        id: 2,
        name: "Unicorn Cake",
        price: 75,
        image: "imeges/g1.png",
        description: "Unicorn theme cake",
        type: "girl"
    }
];

let filtered = [];
let currentProduct = null;

let cart = JSON.parse(localStorage.getItem("cart")) || [];
updateCartCount();
renderCart();


const params = new URLSearchParams(window.location.search);
const type = params.get("type");

document.getElementById("categoryTitle").innerText = type + " Cake";
document.getElementById("breadcrumbType").innerText = type;

filtered = products.filter(p => p.type === type);
renderProducts();
function renderProducts() {
    const grid = document.getElementById("productsGrid");
    grid.innerHTML = "";

    filtered.forEach(p => {
        grid.innerHTML += `
            <div class="product-card" onclick="openDetails(${p.id})">
                <img src="${p.image}">
                <h3>${p.name}</h3>
                <p>${p.price} ILS</p>
            </div>
        `;
    });
}


function openDetails(id) {
    currentProduct = filtered.find(p => p.id === id);

    document.getElementById("detailsImage").src = currentProduct.image;
    document.getElementById("detailsTitle").innerText = currentProduct.name;
    document.getElementById("detailsDescription").innerText = currentProduct.description;

    document.getElementById("qty").value = 1;

    updatePrice(1);

    document.getElementById("detailsModal").style.display = "flex";

    document.getElementById("cakeSize").onchange = () => {
        updatePrice(parseInt(document.getElementById("qty").value));
    };
}


function closeDetails() {
    document.getElementById("detailsModal").style.display = "none";
}


document.getElementById("detailsModal").addEventListener("click", function(e) {
    if (e.target.id === "detailsModal") {
        closeDetails();
    }
});


function increase() {
    let qty = document.getElementById("qty");
    qty.value++;
    updatePrice(qty.value);
}

function decrease() {
    let qty = document.getElementById("qty");
    if (qty.value > 1) {
        qty.value--;
        updatePrice(qty.value);
    }
}


function updatePrice(qty) {
    const size = document.getElementById("cakeSize").value;

    let extra = 0;
    if (size === "Medium") extra = 10;
    if (size === "Large") extra = 20;

    const total = (currentProduct.price + extra) * qty;

    document.getElementById("detailsPrice").innerText = total + " ILS";
}


function addToCart() {
    const item = {
        name: currentProduct.name,
        price: currentProduct.price,
        image: currentProduct.image,
        qty: parseInt(document.getElementById("qty").value)
    };

    cart.push(item);
    localStorage.setItem("cart", JSON.stringify(cart));

    updateCartCount();
    renderCart();

    alert("Added to cart ✅");
    closeDetails();
}


function updateCartCount() {
    document.querySelector(".cart-count").innerText = cart.length;
}




// هون حدثت ال fun , يعني غيري فقط الفكشن القديم في الجديد هاد 

function renderCart() {
    const sidebar = document.getElementById("cartSidebar");
    let total = 0;

    let html = `
        <div class="cart-header" style="padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin:0; font-size: 20px; color: #333;">My Cart</h2>
            <span onclick="closeCart()" style="cursor:pointer; font-size:28px; color: #888;">&times;</span>
        </div>
        <div class="cart-body" style="max-height: 60vh; overflow-y: auto; padding: 15px;">
    `;

    
    if (cart.length === 0) {
        html += `
            <div style="text-align:center; padding:40px 20px;">
                <img src="imeges/logocake.png" alt="Logo" style="width:120px; margin-bottom:15px; opacity:0.5;">
                <p style="color:#999; font-style: italic; font-size:16px;">Your cart is empty</p>
            </div>
        `;
    } else {
        
        cart.forEach((item, index) => {
            total += item.price * item.qty;
            html += `
                <div style="display:flex; gap:12px; margin-bottom:15px; border-bottom:1px solid #f9f9f9; padding-bottom:12px; align-items:center;">
                    <img src="${item.image}" width="65" height="65" style="border-radius:10px; object-fit:cover; border: 1px solid #eee;">
                    <div style="flex:1;">
                        <h4 style="margin:0; font-size:15px; color:#333; font-weight: 600;">${item.name}</h4>
                        <p style="margin:4px 0; color:#d94b78; font-weight:700; font-size: 14px;">${item.qty} x ${item.price} ILS</p>
                    </div>
                    <span onclick="removeItem(${index})" style="cursor:pointer; color:#ff4d4d; font-weight:bold; font-size:18px;">&times;</span>
                </div>
            `;
        });
    }

    html += `</div>`; 

    
    if (cart.length > 0) {
        html += `
            <div class="cart-footer" style="padding: 20px; border-top: 1px solid #eee; text-align: center; background: #fff;">
                
                <div style="margin-bottom: 18px; font-weight: 700; font-size: 22px; color: #333;">
                    Total: ${total} ILS
                </div>
                
                <a href="order.php" class="order-now-btn" 
                   style="display: inline-block; 
                          background-color: #d94b78; 
                          color: #ffffff; 
                          text-align: center; 
                          padding: 14px 40px; 
                          text-decoration: none; 
                          border-radius: 12px; 
                          font-weight: 700; 
                          font-size: 18px; 
                          border: none; 
                          cursor: pointer; 
                          transition: 0.3s ease;
                          box-shadow: 0 4px 12px rgba(217, 75, 120, 0.2);
                          width: 85%;">
                    Order Now
                </a>
            </div>
        `;
    }

    sidebar.innerHTML = html;

    
    const btn = sidebar.querySelector('.order-now-btn');
    if(btn) {
        btn.onmouseover = () => {
            btn.style.backgroundColor = '#ff5d8f';
            btn.style.transform = 'scale(1.03)';
        };
        btn.onmouseout = () => {
            btn.style.backgroundColor = '#d94b78';
            btn.style.transform = 'scale(1)';
        };
    }
}

function openCart(){
    document.getElementById("cartSidebar").classList.add("active");
    document.getElementById("cartOverlay").classList.add("active");
}

function closeCart(){
    document.getElementById("cartSidebar").classList.remove("active");
    document.getElementById("cartOverlay").classList.remove("active");
}

document.getElementById("cartOverlay").onclick = closeCart;


function toggleDarkMode() {

    document.body.classList.toggle("dark-mode");

    if (document.body.classList.contains("dark-mode")) {
        localStorage.setItem("darkMode", "enabled");
    } else {
        localStorage.setItem("darkMode", "disabled");
    }

}

window.onload = function () {

    if (localStorage.getItem("darkMode") === "enabled") {
        document.body.classList.add("dark-mode");
    }

};