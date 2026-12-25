const modeInput = document.getElementById('modeInput');
const uploadPanel = document.getElementById('uploadPanel');
const designerPanel = document.getElementById('designerPanel');
const peopleInput = document.getElementById('peopleInput');
const livePrice = document.getElementById('livePrice');
const formMsg = document.getElementById('formMsg');
const uploadPreview = document.getElementById('uploadPreview');
const cakeImage = document.getElementById('cakeImage');
const cakePreview = document.getElementById('cakePreview');
const shapeInput = document.getElementById('shapeInput');
const layersInput = document.getElementById('layersInput');
const creamInput = document.getElementById('creamInput');
const designImageInput = document.getElementById('designImageInput');
const designSavedText = document.getElementById('designSavedText');
const layerDots = document.getElementById('layerDots');
const selectedLayerBadge = document.getElementById('selectedLayerBadge');
const layerColorPicker = document.getElementById('layerColorPicker');
const creamColorPicker = document.getElementById('creamColorPicker');

let state = {
  shape: 'circle',
  selected: 0,
  layers: [
    { cake: '#a98778', cream: '#fff4ea' }
  ]
};
let historyStack = [];
let designSaved = false;

function priceByPeople(){
  const people = Math.max(1, Number(peopleInput.value || 1));
  if(livePrice) livePrice.textContent = (35 + people * 6) + ' ILS';
}

function markUnsaved(){
  designSaved = false;
  designSavedText.textContent = 'Save the design before adding to cart.';
}

function remember(){
  historyStack.push(JSON.stringify(state));
  if(historyStack.length > 40) historyStack.shift();
  markUnsaved();
}

function syncHidden(){
  shapeInput.value = state.shape;
  layersInput.value = state.layers.map((l, i) => `Layer ${i + 1}: cake ${l.cake}, cream ${l.cream}`).join(' | ');
  creamInput.value = state.layers.map((l, i) => `Layer ${i + 1}: ${l.cream}`).join(' | ');
}

function tierWidth(index){
  if(state.shape === 'oval') return 360;
  if(state.shape === 'rectangle') return 360;
  if(state.shape === 'square') return 300;
  return 330;
}

function selectLayer(index){
  state.selected = Math.max(0, Math.min(index, state.layers.length - 1));
  const layer = state.layers[state.selected];
  layerColorPicker.value = layer.cake;
  creamColorPicker.value = layer.cream;
  selectedLayerBadge.textContent = `Layer ${state.selected + 1} selected`;
  document.querySelectorAll('.cake-tier').forEach((tier, i) => tier.classList.toggle('selected', i === state.selected));
  document.querySelectorAll('.layer-dot').forEach((dot, i) => dot.classList.toggle('active', i === state.selected));
}

function renderDesigner(){
  syncHidden();
  const cakeStage = document.querySelector('.cake-stage');
  if(cakeStage){
    const stackHeight = 72 + ((state.layers.length - 1) * 63);
    cakeStage.style.setProperty('--candle-bottom', (52 + stackHeight - 6) + 'px');
  }
  cakePreview.innerHTML = '';
  state.layers.forEach((layer, index) => {
    const tier = document.createElement('button');
    tier.type = 'button';
    tier.className = `cake-tier ${state.shape}`;
    tier.style.setProperty('--cake-color', layer.cake);
    tier.style.setProperty('--cream-color', layer.cream);
    tier.style.setProperty('--tier-width', tierWidth(index) + 'px');
    tier.style.setProperty('--fall-delay', (index * 0.22) + 's');
    tier.setAttribute('aria-label', `Select layer ${index + 1}`);
    tier.innerHTML = `
      <span class="cream-cap"></span>
      <span class="cream-drip d1"></span>
      <span class="cream-drip d2"></span>
      <span class="cream-drip d3"></span>
      <span class="shine"></span>

    `;
    tier.addEventListener('click', () => selectLayer(index));
    cakePreview.appendChild(tier);
  });

  layerDots.innerHTML = '';
  state.layers.forEach((layer, index) => {
    const dot = document.createElement('button');
    dot.type = 'button';
    dot.className = 'layer-dot';
    dot.style.background = `linear-gradient(90deg, ${layer.cake} 50%, ${layer.cream} 50%)`;
    dot.textContent = index + 1;
    dot.addEventListener('click', () => selectLayer(index));
    layerDots.appendChild(dot);
  });

  selectLayer(state.selected);
}

function drawRoundedRect(ctx, x, y, w, h, r){
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.lineTo(x + w - r, y);
  ctx.quadraticCurveTo(x + w, y, x + w, y + r);
  ctx.lineTo(x + w, y + h - r);
  ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
  ctx.lineTo(x + r, y + h);
  ctx.quadraticCurveTo(x, y + h, x, y + h - r);
  ctx.lineTo(x, y + r);
  ctx.quadraticCurveTo(x, y, x + r, y);
  ctx.closePath();
}

function drawDrips(ctx, x, y, w, cream){
  ctx.fillStyle = cream;
  ctx.beginPath();
  ctx.ellipse(x + w / 2, y, w / 2, 18, 0, 0, Math.PI * 2);
  ctx.fill();
  [0.23, 0.48, 0.72].forEach((p, i) => {
    const dx = x + w * p;
    const len = [30, 42, 26][i];
    ctx.beginPath();
    ctx.roundRect ? ctx.roundRect(dx - 10, y - 2, 20, len, 10) : drawRoundedRect(ctx, dx - 10, y - 2, 20, len, 10);
    ctx.fill();
    ctx.beginPath();
    ctx.ellipse(dx, y + len, 10, 8, 0, 0, Math.PI * 2);
    ctx.fill();
  });
}

function renderCanvasImage(){
  const canvas = document.getElementById('cakeCanvas');
  const ctx = canvas.getContext('2d');
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  const grad = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
  grad.addColorStop(0, '#fff7fb');
  grad.addColorStop(0.55, '#fff');
  grad.addColorStop(1, '#ffe1ec');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, canvas.width, canvas.height);

  ctx.fillStyle = '#d94b78';
  ctx.font = '800 34px Poppins, Arial';
  ctx.fillText('Rosé Custom Cake', 36, 60);
  ctx.font = '16px Poppins, Arial';
  ctx.fillStyle = '#7a5864';
  ctx.fillText('Shape: ' + state.shape + ' | People: ' + Math.max(1, peopleInput.value || 1), 36, 88);

  ctx.fillStyle = '#fff4f7';
  ctx.beginPath();
  ctx.ellipse(canvas.width / 2, 486, 240, 28, 0, 0, Math.PI * 2);
  ctx.fill();
  ctx.strokeStyle = '#f3b8ca';
  ctx.lineWidth = 3;
  ctx.stroke();

  const layerH = 64;
  const baseY = 430;
  [...state.layers].reverse().forEach((layer, revIndex) => {
    const originalIndex = state.layers.length - 1 - revIndex;
    const w = tierWidth(originalIndex) * 1.25;
    const x = (canvas.width - w) / 2;
    const y = baseY - revIndex * 62;
    ctx.fillStyle = layer.cake;
    ctx.strokeStyle = layer.cream;
    ctx.lineWidth = 5;
    if(state.shape === 'circle' || state.shape === 'oval'){
      ctx.beginPath();
      ctx.ellipse(canvas.width / 2, y, w / 2, state.shape === 'oval' ? 30 : 24, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
      ctx.fillRect(x, y, w, layerH);
      ctx.strokeRect(x, y, w, layerH);
      ctx.beginPath();
      ctx.ellipse(canvas.width / 2, y + layerH, w / 2, state.shape === 'oval' ? 30 : 24, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.stroke();
    } else {
      const rectW = state.shape === 'square' ? Math.min(w, 355) : w;
      const rx = (canvas.width - rectW) / 2;
      ctx.roundRect ? ctx.roundRect(rx, y, rectW, layerH, state.shape === 'square' ? 20 : 26) : drawRoundedRect(ctx, rx, y, rectW, layerH, 24);
      ctx.fill();
      ctx.stroke();
    }
    drawDrips(ctx, x, y, w, layer.cream);
  });

  const candleX = canvas.width / 2 - 7;
  const stackHeight = layerH + ((state.layers.length - 1) * 62);
  const candleY = baseY - stackHeight - 54;
  ctx.fillStyle = '#fff';
  ctx.fillRect(candleX, candleY, 14, 52);
  ctx.fillStyle = '#f17aa0';
  ctx.fillRect(candleX, candleY + 12, 14, 6);
  ctx.fillRect(candleX, candleY + 30, 14, 6);
  ctx.fillStyle = '#ffb347';
  ctx.beginPath();
  ctx.ellipse(candleX + 7, candleY - 12, 8, 15, 0, 0, Math.PI * 2);
  ctx.fill();

  return canvas.toDataURL('image/png');
}

peopleInput.addEventListener('input', priceByPeople);
priceByPeople();

document.querySelectorAll('.choice-card').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.choice-card').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    modeInput.value = btn.dataset.mode;
    uploadPanel.classList.toggle('hidden', btn.dataset.mode !== 'upload');
    designerPanel.classList.toggle('hidden', btn.dataset.mode !== 'designer');

    if(btn.dataset.mode === 'designer'){
      /* uploaded image is only reference; do not let old file replace the made cake */
      cakeImage.value = '';
      uploadPreview.src = 'imeges/logocake.png';
      designImageInput.value = renderCanvasImage();
      designSaved = true;
      renderDesigner();
    }
  });
});

cakeImage.addEventListener('change', () => {
  const file = cakeImage.files[0];
  if(file) uploadPreview.src = URL.createObjectURL(file);
});

document.querySelectorAll('.shape-card').forEach(btn => {
  btn.addEventListener('click', () => {
    remember();
    document.querySelectorAll('.shape-card').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    state.shape = btn.dataset.shape;
    state.selected = Math.min(state.selected, state.layers.length - 1);
    renderDesigner();
  });
});

layerColorPicker.addEventListener('input', e => {
  remember();
  state.layers[state.selected].cake = e.target.value;
  renderDesigner();
});

creamColorPicker.addEventListener('input', e => {
  remember();
  state.layers[state.selected].cream = e.target.value;
  renderDesigner();
});

document.getElementById('addLayerBtn').addEventListener('click', () => {
  if(state.layers.length >= 5) return;
  remember();
  state.layers.push({ cake: '#a98778', cream: '#fff4ea' });
  state.selected = state.layers.length - 1;
  renderDesigner();
});

document.getElementById('removeLayerBtn').addEventListener('click', () => {
  if(state.layers.length <= 1) return;
  remember();
  state.layers.splice(state.selected, 1);
  state.selected = Math.max(0, state.selected - 1);
  renderDesigner();
});

document.getElementById('undoBtn').addEventListener('click', () => {
  const prev = historyStack.pop();
  if(!prev) return;
  state = JSON.parse(prev);
  document.querySelectorAll('.shape-card').forEach(b => b.classList.toggle('active', b.dataset.shape === state.shape));
  renderDesigner();
  markUnsaved();
});

document.getElementById('resetBtn').addEventListener('click', () => {
  remember();
  state = {
    shape: 'circle',
    selected: 0,
    layers: [
      { cake: '#a98778', cream: '#fff4ea' }
    ]
  };
  document.querySelectorAll('.shape-card').forEach(b => b.classList.toggle('active', b.dataset.shape === state.shape));
  renderDesigner();
});

document.getElementById('saveDesignBtn').addEventListener('click', () => {
  designImageInput.value = renderCanvasImage();
  designSaved = true;
  designSavedText.textContent = 'Design picture saved. You can add it to cart now.';
});

document.getElementById('customCakeForm').addEventListener('submit', async e => {
  e.preventDefault();
  formMsg.textContent = 'Adding your custom cake...';
  if(modeInput.value === 'designer' && !designSaved){
    designImageInput.value = renderCanvasImage();
    designSaved = true;
  }
  const fd = new FormData(e.currentTarget);

  if(modeInput.value === 'designer'){
    fd.delete('cake_image');
    fd.set('design_image', renderCanvasImage());
  }

  try{
    const res = await fetch('custom_cake_api.php', { method:'POST', body: fd });
    const data = await res.json();
    if(!data.ok){
      formMsg.textContent = data.error || 'Could not add custom cake.';
      return;
    }
    formMsg.textContent = 'Added to cart. Price: ' + data.price + ' ILS';
    if(typeof loadCart === 'function') await loadCart();
    if(typeof openCart === 'function') openCart();
  }catch(err){
    formMsg.textContent = 'Connection error. Please try again.';
  }
});

renderDesigner();
