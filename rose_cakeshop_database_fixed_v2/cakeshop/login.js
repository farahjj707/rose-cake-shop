let users = JSON.parse(localStorage.getItem("users")) || [
    { email: "admin@test.com", password: "1234", role: "admin" },
    { email: "user@test.com", password: "1234", role: "user" }
];

function saveUsers() {
    localStorage.setItem("users", JSON.stringify(users));
}

const loginForm = document.querySelector('.login-form');

if (loginForm && document.getElementById("password")) {

    loginForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const email = document.getElementById("email").value.trim();
        const password = document.getElementById("password").value.trim();

        const user = users.find(u => u.email === email && u.password === password);

        if (user) {
            if (user.role === "admin") {
                window.location.href = "admin.php";
            } else {
                window.location.href = "welcome.php";
            }
        } else {
            alert("❌ Invalid email or password");
        }
    });
}



const resendBtn = document.getElementById("resendBtn");
const verifyForm = document.getElementById("verifyForm");

if (resendBtn && verifyForm) {

    let countdown = 60;
    let timerActive = true;
    const correctCode = "1234";

    startTimer();

    function startTimer() {
        resendBtn.style.pointerEvents = "none";

        let interval = setInterval(() => {
            countdown--;
            resendBtn.textContent = `Send again (${countdown})`;

            if (countdown <= 0) {
                clearInterval(interval);
                resendBtn.textContent = "Send again";
                resendBtn.style.pointerEvents = "auto";
                timerActive = false;
            }
        }, 1000);
    }

    resendBtn.addEventListener("click", function (e) {
        e.preventDefault();

        if (timerActive) return;

        alert("✅ Code sent again!");
        countdown = 60;
        timerActive = true;
        startTimer();
    });

    verifyForm.addEventListener("submit", function (e) {
        e.preventDefault();

        const code = document.getElementById("vn").value.trim();

        if (code === correctCode) {
            alert("✅ Correct code!");
            window.location.href = "newpass.html";
        } else {
            alert("❌ Wrong code");
        }
    });
}

const resetForm = document.getElementById("resetForm");

if (resetForm) {

    resetForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const email = document.getElementById("email").value.trim();
        const newPass = document.getElementById("newPassword").value.trim();
        const confirmPass = document.getElementById("confirmPassword").value.trim();

        if (!email || !newPass || !confirmPass) {
            alert("❌ Fill all fields");
            return;
        }

        if (newPass !== confirmPass) {
            alert("❌ Passwords do not match");
            return;
        }

        const user = users.find(u => u.email === email);

        if (!user) {
            alert("❌ Email not found");
            return;
        }

        user.password = newPass;
        saveUsers();

        alert("✅ Password updated!");

        window.location.href = "login.php";
    });
}
function toggleDarkMode() {
    document.body.classList.toggle("dark-mode");

    if (document.body.classList.contains("dark-mode")) {
        localStorage.setItem("darkMode", "enabled");
    } else {
        localStorage.setItem("darkMode", "disabled");
    }
}

window.addEventListener("load", function () {
    if (localStorage.getItem("darkMode") === "enabled") {
        document.body.classList.add("dark-mode");
    }
});






// جديدددددددددددددددددددد


let cart = JSON.parse(localStorage.getItem("cart")) || [];


window.addEventListener('DOMContentLoaded', () => {
    updateCartCount();
    renderCart();
    
    
    if (localStorage.getItem("darkMode") === "enabled") {
        document.body.classList.add("dark-mode");
    }
});


function updateCartCount() {
    const cartCountElement = document.querySelector(".cart-count");
    if (cartCountElement) {
        cartCountElement.innerText = cart.length;
    }
}


function openCart() {
    document.getElementById("cartSidebar").classList.add("active");
    document.getElementById("cartOverlay").classList.add("active");
}

function closeCart() {
    document.getElementById("cartSidebar").classList.remove("active");
    document.getElementById("cartOverlay").classList.remove("active");
}


function renderCart() {
    const sidebar = document.getElementById("cartSidebar");
    if (!sidebar) return; 

    let total = 0;
    let html = `
        <div class="cart-header" style="padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
            <h2 style="margin:0; font-size: 20px; color: #333;">My Cart</h2>
            <span onclick="closeCart()" style="cursor:pointer; font-size:28px; color: #888;">&times;</span>
        </div>
        <div class="cart-body" style="max-height: 60vh; overflow-y: auto; padding: 15px;">
    `;

    if (cart.length === 0) {
        html += `<p style="text-align:center; padding:20px; color:#999;">Your cart is empty</p>`;
    } else {
        cart.forEach(item => {
            total += item.price * item.qty;
            html += `
                <div style="display:flex; gap:12px; margin-bottom:15px; border-bottom:1px solid #f9f9f9; padding-bottom:12px; align-items:center;">
                    <img src="${item.image}" width="60" height="60" style="border-radius:10px; object-fit:cover;">
                    <div style="flex:1;">
                        <h4 style="margin:0; font-size:14px; color:#333;">${item.name}</h4>
                        <p style="margin:4px 0; color:#d94b78; font-weight:700;">${item.qty} x ${item.price} ILS</p>
                    </div>
                </div>
            `;
        });
    }

    html += `</div>`; 

    if (cart.length > 0) {
        html += `
            <div class="cart-footer" style="padding: 20px; border-top: 1px solid #eee; text-align: center;">
                <div style="margin-bottom: 15px; font-weight: 700; font-size: 22px; color: #333;">
                    Total: ${total} ILS
                </div>
                <a href="order.php" class="order-now-btn" 
                   style="display: inline-block; background-color: #d94b78; color: white; padding: 12px 35px; text-decoration: none; border-radius: 12px; font-weight: 700; font-size: 18px; transition: 0.3s;">
                    Order Now
                </a>
            </div>
        `;
    }

    sidebar.innerHTML = html;
}


const overlay = document.getElementById("cartOverlay");
if (overlay) {
    overlay.onclick = closeCart;
}