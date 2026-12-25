let cart = [];

async function apiCart(data) {
  try {
    const res = await fetch('cart_api.php', {
      method: 'POST',
      body: new URLSearchParams(data)
    });
    return await res.json();
  } catch (e) {
    return {
      ok: false,
      items: JSON.parse(localStorage.getItem('cart') || '[]')
    };
  }
}

async function loadCart() {
  const data = await apiCart({ action: 'list' });
  if (data.ok) {
    cart = data.items;
  } else {
    cart = JSON.parse(localStorage.getItem('cart') || '[]');
  }
  renderCart();
  updateCartCount();
}

async function addCartItem(item) {
  const data = await apiCart({
    action: 'add',
    item_id: item.item_id,
    qty: item.qty,
    cake_type: item.cake_type || '',
    filling: item.filling || '',
    size: item.size || '',
    notes: item.notes || ''
  });
  if (data.ok) {
    cart = data.items;
  } else {
    cart.push(item);
    localStorage.setItem('cart', JSON.stringify(cart));
  }
  renderCart();
  updateCartCount();
}

function openCart() {
  loadCart();
  document.getElementById('cartSidebar')?.classList.add('active');
  document.getElementById('cartOverlay')?.classList.add('active');
}

function closeCart() {
  document.getElementById('cartSidebar')?.classList.remove('active');
  document.getElementById('cartOverlay')?.classList.remove('active');
}

function renderCart() {
  const container = document.getElementById('cartItems') || document.querySelector('.cart-body');
  if (!container) return;

  if (!cart.length) {
    container.innerHTML = `<div class="empty-cart" style="text-align:center;padding:50px 20px;">
      <img src="imeges/logocake.png" style="width:100px;opacity:.5">
      <p>Your cart is empty</p>
    </div>`;
    return;
  }

  let total = 0, html = '';
  cart.forEach((item, index) => {
    total += Number(item.price) * Number(item.qty);
    html += `<div class="cart-item" style="display:flex;align-items:center;justify-content:space-between;padding:15px;border-bottom:1px solid #eee;">
      <img src="${item.image}" class="cart-img" style="width:60px;height:60px;object-fit:cover;border-radius:8px;">
      <div class="cart-details" style="flex:1;margin-left:15px;">
        <h4 style="margin:0;font-size:14px;">${item.name}</h4>
        <small>${item.size || ''} ${item.filling || ''}</small>
        <div style="display:flex;align-items:center;gap:10px;margin-top:5px;">
          <button onclick="updateQuantity(${index}, -1)" style="width:25px;height:25px;background:#d94b78;color:white;border:none;border-radius:4px;cursor:pointer;">-</button>
          <span style="font-weight:bold;">${item.qty}</span>
          <button onclick="updateQuantity(${index}, 1)" style="width:25px;height:25px;background:#d94b78;color:white;border:none;border-radius:4px;cursor:pointer;">+</button>
        </div>
        <p style="margin:5px 0 0 0;font-size:13px;color:#d94b78;font-weight:bold;">${Number(item.price) * Number(item.qty)} ILS</p>
      </div>
      <button onclick="removeItem(${index})" style="background:none;border:none;color:#ff4d4d;font-size:20px;cursor:pointer;">×</button>
    </div>`;
  });

  html += `<div class="cart-total" style="padding:20px;text-align:center;border-top:2px solid #eee;">
    <h3 style="margin-bottom:15px;">Total: ${total} ILS</h3>
    <a href="order.php" class="order-btn" style="display:block;background:#d94b78;color:white;padding:12px;text-decoration:none;border-radius:8px;font-weight:bold;">Order Now</a>
  </div>`;

  container.innerHTML = html;
}

async function updateQuantity(index, change) {
  let it = cart[index];
  let q = Number(it.qty) + change;
  if (it.id) {
    let d = await apiCart({ action: 'update', id: it.id, qty: q });
    if (d.ok) cart = d.items;
  } else {
    if (q <= 0) cart.splice(index, 1);
    else it.qty = q;
    localStorage.setItem('cart', JSON.stringify(cart));
  }
  renderCart();
  updateCartCount();
}

async function removeItem(index) {
  let it = cart[index];
  if (it.id) {
    let d = await apiCart({ action: 'remove', id: it.id });
    if (d.ok) cart = d.items;
  } else {
    cart.splice(index, 1);
    localStorage.setItem('cart', JSON.stringify(cart));
  }
  renderCart();
  updateCartCount();
}

function updateCartCount() {
  const count = document.querySelector('.cart-count');
  if (count) count.innerText = cart.reduce((s, i) => s + Number(i.qty || 1), 0);
}

function toggleDarkMode() {
  document.body.classList.toggle('dark-mode');
  localStorage.setItem('darkMode', document.body.classList.contains('dark-mode') ? 'enabled' : 'disabled');
}

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('cartOverlay')?.addEventListener('click', closeCart);
  if (localStorage.getItem('darkMode') === 'enabled') document.body.classList.add('dark-mode');
  loadCart();
});
