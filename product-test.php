<?php
include 'header.php';
?>

<style>
.product-detail { width:100%; }
.product-detail-main{
  display:grid;
  grid-template-columns: 1fr 1fr;
  gap: 22px;
  align-items:start;
}
@media (max-width: 900px){
  .product-detail-main{ grid-template-columns: 1fr; }
}

.product-detail-tag{
  display:inline-block;
  background: rgba(37,99,235,0.08);
  border: 1px solid rgba(37,99,235,0.25);
  color:#1d4ed8;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 0.85rem;
  font-weight: 700;
  margin-bottom: 10px;
}
.product-detail-title{
  margin: 0 0 10px;
  font-size: 1.45rem;
  line-height: 1.25;
  font-weight: 900;
  color:#111827;
}
.product-detail-price-row{
  display:flex;
  align-items:baseline;
  gap: 12px;
  margin-bottom: 14px;
}
.product-detail-price{
  font-size: 1.35rem;
  font-weight: 900;
  color:#111827;
}
.product-detail-stock{
  font-size: 0.95rem;
  font-weight: 800;
  color:#047857;
}
.product-detail-actions{
  display:flex;
  gap: 10px;
  flex-wrap:wrap;
  margin: 14px 0 16px;
}
.btn-detail-primary,
.btn-detail-secondary{
  border: none;
  border-radius: 12px;
  padding: 12px 16px;
  font-weight: 900;
  cursor:pointer;
}
.btn-detail-primary{ background:#111827; color:#fff; }
.btn-detail-secondary{
  background:#f3f4f6;
  border:1px solid #e5e7eb;
  color:#111827;
}
.btn-detail-primary:hover{ opacity: 0.92; }
.btn-detail-secondary:hover{ background:#e5e7eb; }

.product-detail-description{
  margin-top: 12px;
  color:#374151;
  font-size: 0.98rem;
  line-height: 1.6;
}

/* ✅ Highlight pills */
.product-detail-highlights{
  list-style:none;
  padding-left:0;
  margin:14px 0 0;
  display:flex;
  flex-wrap:wrap;
  gap:10px;
}
.product-detail-highlights li{
  margin:0;
  padding:8px 12px;
  border-radius:999px;
  background: rgba(16,185,129,0.10);
  border: 1px solid rgba(16,185,129,0.35);
  color:#065f46;
  font-weight:900;
  font-size:0.9rem;
}

/* =======================
   SLIDER
   ======================= */
.pd-slider{ position:relative; }
.pd-main{
  width:100%;
  border-radius:14px;
  overflow:hidden;
  border:1px solid rgba(0,0,0,0.10);
  background:#fff;
}
.pd-main img{
  width:100%;
  height:420px;
  object-fit:cover;
  display:block;
}
@media (max-width:768px){
  .pd-main img{ height:320px; }
}
.pd-nav{
  position:absolute;
  top:45%;
  transform:translateY(-50%);
  width:42px; height:42px;
  border-radius:999px;
  border:1px solid rgba(0,0,0,0.14);
  background: rgba(255,255,255,0.92);
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:28px;
  line-height:1;
  user-select:none;
  z-index:5;
}
.pd-nav.prev{ left:10px; }
.pd-nav.next{ right:10px; }

.pd-thumbs{
  display:flex;
  gap:10px;
  margin-top:10px;
  overflow-x:auto;
  padding-bottom:4px;
}
.pd-thumbs button{
  padding:0;
  border:2px solid transparent;
  border-radius:12px;
  background:transparent;
  cursor:pointer;
  flex:0 0 auto;
}
.pd-thumbs img{
  width:64px; height:64px;
  border-radius:10px;
  object-fit:cover;
  border:1px solid rgba(0,0,0,0.12);
  background:#fff;
  display:block;
}
.pd-thumbs button.active{ border-color:#2563eb; }

/* =======================
   DESCRIPTION IMAGES GRID
   ======================= */
.desc-img-grid{
  display:grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap:10px;
  margin-top:12px;
}
@media (max-width:520px){
  .desc-img-grid{ grid-template-columns: 1fr; }
}
.desc-img-grid img{
  width:100%;
  height:230px;
  object-fit:cover;
  border-radius:12px;
  border:1px solid rgba(0,0,0,0.10);
  background:#fff;
}

/* =======================
   ✅ Recommended horizontal scroll (like before)
   ======================= */
.detail-recommend{ margin-top:26px; }
.section-heading h2{
  margin:0 0 12px;
  font-size:1.15rem;
  font-weight:900;
  color:#111827;
}
#detailRecommendGrid{
  display:flex !important;
  gap:12px;
  overflow-x:auto;
  padding-bottom:6px;
  scroll-snap-type:x mandatory;
}
#detailRecommendGrid > *{
  flex:0 0 auto;
  width:220px; /* adjust if your old cards were bigger */
  scroll-snap-align:start;
}
</style>

<main class="container" id="productDetailPage" style="margin-top:18px;margin-bottom:24px;">

  <section class="product-detail">
    <div class="product-detail-main">

      <!-- LEFT: slider -->
      <div class="product-detail-image">
        <div class="pd-slider" id="pdSlider" aria-label="Product image slider">
          <button class="pd-nav prev" type="button" aria-label="Previous image">‹</button>

          <div class="pd-main">
            <img id="pdMainImg" src="/ims/placeholder.png" alt="Product image">
          </div>

          <button class="pd-nav next" type="button" aria-label="Next image">›</button>

          <div class="pd-thumbs" id="pdThumbs" aria-label="Thumbnails"></div>
        </div>
      </div>

      <!-- RIGHT: info -->
      <div class="product-detail-info">
        <div class="product-detail-tag" id="detailTag" style="display:none;"></div>
        <h1 class="product-detail-title" id="detailTitle">Loading...</h1>

        <div class="product-detail-price-row">
          <span class="product-detail-price" id="detailPrice">৳0</span>
          <span class="product-detail-stock" id="detailStock">—</span>
        </div>

        <div class="product-detail-actions">
          <button class="btn-detail-primary" id="detailOrderBtn" type="button">Order now</button>
          <button class="btn-detail-secondary" id="detailAddBtn" type="button">Add to cart</button>
        </div>

        <div class="product-detail-description" id="detailDescription"></div>
        <ul class="product-detail-highlights" id="detailHighlights"></ul>
      </div>

    </div>
  </section>

  <section class="detail-recommend" id="recommendSection">
    <div class="section-heading">
      <h2>Recommended for you</h2>
    </div>
    <div id="detailRecommendGrid">
      <!-- your existing script.js should fill this (same as before) -->
    </div>
  </section>
</main>

<!-- ✅ Keep these blocks exactly (script.js needs these IDs) -->
<div class="mini-cart" id="miniCart" tabindex="0" role="button" aria-label="Open cart summary">
  <div class="mini-cart-left">
    <div class="cart-track">
      <div class="cart-track-line">
        <div class="cart-progress-fill" id="cartProgressFill"></div>
      </div>
      <div class="cart-icon" id="cartIcon">
        <div class="cart-count" id="cartCount">0</div>
      </div>
    </div>
  </div>
  <div class="mini-cart-right">
    <div class="mini-cart-title">
      <div>Cart progress</div>
      <div class="mini-cart-total" id="cartTotal">৳0</div>
    </div>
    <div class="mini-cart-message" id="cartMessage">
      Add items to unlock free shipping at 1000৳.
    </div>
  </div>
</div>

<div class="modal-backdrop" id="cartModal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title">Your Cart</div>
      <button class="modal-close" onclick="closeCartModal()">&times;</button>
    </div>

    <div class="cart-items" id="cartItems"></div>

    <div class="cart-summary">
      <div class="cart-summary-row">
        <span>Subtotal</span>
        <span id="cartSubtotalText">৳0</span>
      </div>
      <div class="cart-summary-row">
        <span>Shipping</span>
        <span id="cartShippingText">Choose at checkout</span>
      </div>
      <div class="cart-summary-row">
        <span>Status</span>
        <span id="cartStatusBadge" class="badge-free" style="display:none;">Free shipping unlocked</span>
      </div>
      <button class="btn-full" onclick="openCheckoutModal()">Checkout</button>
    </div>
  </div>
</div>

<div class="modal-backdrop" id="checkoutModal">
  <div class="modal-card">
    <div class="modal-header">
      <div class="modal-title">Checkout</div>
      <button class="modal-close" onclick="closeCheckoutModal()">&times;</button>
    </div>

    <div class="order-summary-box">
      <strong>Order summary</strong>
      <div>Items: <span id="summaryItemsCount">0</span></div>
      <div>Subtotal: <span id="summarySubtotal">৳0</span></div>
      <div>Shipping: <span id="summaryShipping">To be selected</span></div>
      <div><strong>Total: <span id="summaryTotal">৳0</span></strong></div>

      <div class="shipping-options" id="shippingOptions">
        <div><strong>Select shipping:</strong></div>
        <label>
          <input type="radio" name="shipping" value="inside" checked>
          Inside Dhaka – 70৳
        </label>
        <label>
          <input type="radio" name="shipping" value="outside">
          Outside Dhaka – 130৳
        </label>
      </div>
    </div>

    <form id="checkoutForm" onsubmit="submitOrder(event)">
      <div class="form-group">
        <label for="custName">Name</label>
        <input id="custName" name="name" required>
      </div>

      <div class="form-group">
        <label for="custPhone">Phone (11 digits, starts with 01)</label>
        <input id="custPhone" name="phone" required>
        <div class="error-text" id="phoneError"></div>
      </div>

      <div class="form-group">
        <label for="custAddress">Full Address</label>
        <textarea id="custAddress" name="address" required></textarea>
      </div>

      <p class="form-note">
        We will call you to confirm the order. Cash on delivery is available in most areas.
      </p>

      <button type="submit" class="btn-full">Submit order</button>
    </form>
  </div>
</div>

<div class="toast" id="toast">Order submitted. We&apos;ll call you to confirm.</div>

<footer>
  <div class="footer-inner">
    <div>© <span id="yearSpan"></span> The Eight Shop. All rights reserved.</div>
    <div>Need help? <a href="https://wa.me/8801761252150" target="_blank" rel="noopener">WhatsApp us</a></div>
  </div>
</footer>

<script>
(function(){
  // ---------- helpers ----------
  function getParam(name){ return new URL(location.href).searchParams.get(name); }
  function moneyBDT(n){
    const v = Number(n||0);
    try { return '৳' + v.toLocaleString('en-US', {maximumFractionDigits:0}); }
    catch(e){ return '৳' + v; }
  }
  function normalizeDescText(descText){
    let raw = String(descText||'');
    raw = raw.replace(/\\n/g, "\n");          // handles "\\n" from backend
    raw = raw.replace(/<br\s*\/?>/gi, "\n");
    raw = raw.replace(/\r\n/g, "\n").trim();
    return raw;
  }
  function ensureArray(x){
    if (!x) return [];
    if (Array.isArray(x)) return x;
    if (typeof x === 'string'){
      const s = x.trim();
      if (!s) return [];
      try { const j = JSON.parse(s); if (Array.isArray(j)) return j; } catch(e){}
      return s.split(',').map(t=>t.trim()).filter(Boolean);
    }
    return [];
  }

  // ---------- bind-once guard (prevents 2-3x add) ----------
  function bindOnce(el, key, fn){
    if (!el) return;
    if (el.dataset[key] === '1') return;
    el.dataset[key] = '1';
    el.addEventListener('click', fn);
  }

  // ---------- slider ----------
  let PD_IMAGES = [];
  let PD_INDEX  = 0;

  function pdSetActive(i){
    if (!PD_IMAGES.length) return;
    PD_INDEX = (i + PD_IMAGES.length) % PD_IMAGES.length;
    const main = document.getElementById('pdMainImg');
    main.src = PD_IMAGES[PD_INDEX] || '/ims/placeholder.png';
    document.querySelectorAll('#pdThumbs button').forEach((b, bi)=>{
      b.classList.toggle('active', bi === PD_INDEX);
    });
  }

  function pdBuildSlider(images){
    const prevBtn = document.querySelector('#pdSlider .pd-nav.prev');
    const nextBtn = document.querySelector('#pdSlider .pd-nav.next');
    const thumbs  = document.getElementById('pdThumbs');
    const main    = document.getElementById('pdMainImg');

    PD_IMAGES = ensureArray(images).filter(Boolean);
    PD_INDEX  = 0;
    thumbs.innerHTML = '';

    if (!PD_IMAGES.length){
      main.src = '/ims/placeholder.png';
      prevBtn.style.display = 'none';
      nextBtn.style.display = 'none';
      return;
    }

    main.src = PD_IMAGES[0];

    PD_IMAGES.forEach((src, i)=>{
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = (i===0) ? 'active' : '';
      btn.innerHTML = `<img src="${src}" alt="thumb">`;
      btn.addEventListener('click', ()=> pdSetActive(i));
      thumbs.appendChild(btn);
    });

    const showNav = PD_IMAGES.length > 1;
    prevBtn.style.display = showNav ? '' : 'none';
    nextBtn.style.display = showNav ? '' : 'none';
    prevBtn.onclick = ()=> pdSetActive(PD_INDEX - 1);
    nextBtn.onclick = ()=> pdSetActive(PD_INDEX + 1);
  }

  // ---------- description + images ----------
  function renderDescription(descText, descImages){
    const el = document.getElementById('detailDescription');
    el.innerHTML = '';

    const raw = normalizeDescText(descText);

    if (raw){
      let paras = raw.split(/\n\s*\n/g).map(p=>p.trim()).filter(Boolean);
      if (paras.length <= 1 && raw.includes('\n')){
        paras = raw.split(/\n+/g).map(p=>p.trim()).filter(Boolean);
      }

      paras.forEach(p=>{
        const pEl = document.createElement('p');
        pEl.style.margin = '0 0 10px';
        pEl.style.whiteSpace = 'pre-wrap';
        pEl.textContent = p;
        el.appendChild(pEl);
      });
    }

    const imgs = ensureArray(descImages).filter(Boolean);
    if (imgs.length){
      const grid = document.createElement('div');
      grid.className = 'desc-img-grid';
      imgs.forEach(src=>{
        const im = document.createElement('img');
        im.src = src;
        im.alt = 'Description image';
        im.loading = 'lazy';
        grid.appendChild(im);
      });
      el.appendChild(grid);
    }
  }

  // ---------- highlights ----------
  function renderHighlights(list){
    const ul = document.getElementById('detailHighlights');
    ul.innerHTML = '';
    ensureArray(list).map(x=>String(x||'').trim()).filter(Boolean).forEach(t=>{
      const li = document.createElement('li');
      li.textContent = t;
      ul.appendChild(li);
    });
  }

  // ---------- init ----------
  const yearSpan = document.getElementById('yearSpan');
  if (yearSpan) yearSpan.textContent = new Date().getFullYear();

  // let your script.js refresh cart UI
  if (typeof window.updateMiniCartUI === 'function') window.updateMiniCartUI();

  const productKey = (getParam('id') || '').trim(); // supports product_code
  if (!productKey){
    document.getElementById('detailTitle').textContent = 'Product not found';
    pdBuildSlider([]);
    return;
  }

  fetch(`/api/product-get.php?id=${encodeURIComponent(productKey)}`)
    .then(r=>r.json())
    .then(j=>{
      if (!j || !j.success || !j.product) throw new Error('notfound');
      const p = j.product;

      document.getElementById('detailTitle').textContent = p.name || 'Product';
      document.getElementById('detailPrice').textContent = moneyBDT(p.price || 0);

      const tagEl = document.getElementById('detailTag');
      if (p.tag && String(p.tag).trim() !== ''){
        tagEl.textContent = p.tag;
        tagEl.style.display = 'inline-block';
      } else tagEl.style.display = 'none';

      const stockEl = document.getElementById('detailStock');
      const qty = Number(p.stock_qty || 0);
      if (qty > 0){ stockEl.textContent = `In stock (${qty})`; stockEl.style.color='#047857'; }
      else { stockEl.textContent = 'Out of stock'; stockEl.style.color='#b91c1c'; }

      const sliderImgs = ensureArray(p.images).length ? p.images : (p.image_url ? [p.image_url] : []);
      pdBuildSlider(sliderImgs);

      renderDescription(p.description || '', p.desc_images || []);
      renderHighlights(p.highlights || []);

      // ✅ use ONE stable id for cart merge to avoid duplicates
      const cartItem = {
        id: p.product_code || p.id,
        name: p.name,
        price: Number(p.price || 0),
        image: (sliderImgs[0] || p.image_url || '/ims/placeholder.png'),
        qty: 1
      };

      const addBtn = document.getElementById('detailAddBtn');
      const orderBtn = document.getElementById('detailOrderBtn');

      // ✅ bind once (avoid 2-3 adds)
      bindOnce(addBtn, 'boundAdd', function(){
        if (typeof window.addToCart === 'function') window.addToCart(cartItem);
        if (typeof window.updateMiniCartUI === 'function') window.updateMiniCartUI();
        if (typeof window.showToast === 'function') window.showToast('✅ Added to cart');
      });

      bindOnce(orderBtn, 'boundOrder', function(){
        if (typeof window.addToCart === 'function') window.addToCart(cartItem);
        if (typeof window.updateMiniCartUI === 'function') window.updateMiniCartUI();

        if (typeof window.openCheckoutModal === 'function') window.openCheckoutModal();
        else if (typeof window.openCartModal === 'function') window.openCartModal();
      });

      // ✅ Recommended: call your existing loader if present
      if (typeof window.loadRecommendedProducts === 'function') {
        window.loadRecommendedProducts(cartItem.id);
      } else if (typeof window.loadRecommendedForDetail === 'function') {
        window.loadRecommendedForDetail(cartItem.id);
      }
    })
    .catch(()=>{
      document.getElementById('detailTitle').textContent = 'Product not found';
      document.getElementById('detailDescription').textContent = 'This product is unavailable.';
      pdBuildSlider([]);
      renderHighlights([]);
      const sec = document.getElementById('recommendSection');
      if (sec) sec.style.display = 'none';
    });

})();
</script>

</body>
</html>
