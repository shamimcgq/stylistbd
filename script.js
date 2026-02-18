/* =====================================
   CONFIG & PRODUCT DATA
   ===================================== */

let FREE_SHIPPING_THRESHOLD = 1000; // default fallback

async function loadThreshold() {
  try {
    const res = await fetch("/api/get-settings.php", { cache: "no-store" });
    if (!res.ok) throw new Error("Failed to fetch settings");
    const data = await res.json();

    const t = Number(data?.free_shipping_threshold);
    if (Number.isFinite(t) && t > 0) {
      FREE_SHIPPING_THRESHOLD = t;
    }
  } catch (err) {
    console.error("Could not load threshold:", err);
  }
}

/* =====================================
   UNIFIED TRACKING (BROWSER + SERVER)
   ===================================== */

function getCookie(name) {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  if (parts.length === 2) return parts.pop().split(";").shift();
  return null;
}

// Centralized tracking helper
function trackEventBothSides(eventName, payload = {}, userDataOverrides = {}, opts = {}) {
  // Stable event_id for Purchase if order_id exists
  const eventId =
    opts.event_id ||
    (eventName === "Purchase" && payload.order_id ? `purchase_${payload.order_id}` : `evt_${Date.now()}_${Math.random().toString(16).slice(2)}`);

  // 1) Browser pixel (Meta dedupe needs this eventID)
  if (typeof fbq === "function") {
    try {
      fbq("track", eventName, payload, { eventID: eventId });
    } catch (e) {}
  }

  // 2) Server CAPI forwarder (your pixel.php)
  fetch("/pixel.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    keepalive: true,
    body: JSON.stringify({
      event_name: eventName,
      event_id: eventId,
      payload,
      user_data: userDataOverrides,
      event_source_url: location.href
    })
  }).catch(() => {});
}


// page view event
(function sendPageViewOnce() {
  try {
    // avoid double firing (SPA-like or partial reload)
    const KEY = "eightShop_pageview_sent";
    if (sessionStorage.getItem(KEY)) return;
    sessionStorage.setItem(KEY, "1");
  } catch (e) {
    // if sessionStorage blocked, still send once per load
  }

  // fire PageView for both browser pixel + server CAPI
  trackEventBothSides("PageView", {
    page_url: location.href,
    page_path: location.pathname,
    page_title: document.title
  });
})();

/* =====================================
   DYNAMIC PRODUCT LIST FETCH
   - no extra caching flags; only avoids duplicate in-flight calls
   ===================================== */

let products = [];
let productsPromise = null;

async function loadProducts() {
  if (products.length) return products;

  if (!productsPromise) {
    productsPromise = fetch("/api/productslist.php", { cache: "no-store" })
      .then((r) => {
        if (!r.ok) throw new Error("Failed to fetch products");
        return r.json();
      })
      .then((list) => {
        products = Array.isArray(list) ? list : [];
        return products;
      })
      .catch((err) => {
        console.error("Could not load products:", err);
        products = [];
        return products;
      })
      .finally(() => {
        productsPromise = null;
      });
  }

  return productsPromise;
}

/* =====================================
   STATE & STORAGE
   ===================================== */

// Cart stored in sessionStorage (tab/session)
let cart = [];

// Persistent in localStorage
let favorites = [];
let previouslyChecked = [];

// Keys
const CART_KEY = "eightShop_cart_session";
const FAV_KEY = "eightShop_favs";
const PREV_KEY = "eightShop_prev";

/* =====================================
   LOAD / SAVE
   ===================================== */

function loadState() {
  try {
    const c = sessionStorage.getItem(CART_KEY);
    cart = c ? JSON.parse(c) : [];

    const f = localStorage.getItem(FAV_KEY);
    favorites = f ? JSON.parse(f) : [];

    const pc = localStorage.getItem(PREV_KEY);
    previouslyChecked = pc ? JSON.parse(pc) : [];
  } catch (e) {
    cart = [];
    favorites = [];
    previouslyChecked = [];
  }
}

function saveState() {
  sessionStorage.setItem(CART_KEY, JSON.stringify(cart));
  localStorage.setItem(FAV_KEY, JSON.stringify(favorites));
  localStorage.setItem(PREV_KEY, JSON.stringify(previouslyChecked));
}

/* =====================================
   NAV / HAMBURGER
   ===================================== */
const navOverlay = document.getElementById("navOverlay");
const hamburgerBtn = document.getElementById("hamburgerBtn");

if (hamburgerBtn) {
  hamburgerBtn.addEventListener("click", () => {
    navOverlay?.classList.add("active");
  });
}

if (navOverlay) {
  navOverlay.addEventListener("click", (e) => {
    if (e.target === navOverlay) closeNav();
  });
}

function closeNav() {
  navOverlay?.classList.remove("active");
}

/* =====================================
   SEARCH (only active on main page)
   ===================================== */
let searchTerm = "";

const searchInput = document.getElementById("productSearch");
const searchBtn = document.getElementById("searchBtn");

if (searchBtn) {
  searchBtn.addEventListener("click", () => {
    searchTerm = (searchInput?.value || "").trim().toLowerCase();
    applyFilters();
  });
}

if (searchInput) {
  searchInput.addEventListener("keyup", (e) => {
    if (e.key === "Enter") {
      searchTerm = (searchInput.value || "").trim().toLowerCase();
      applyFilters();
    }
  });
}

/* =====================================
   FILTER STATE (PRICE + CATEGORY)
   ===================================== */

let currentFilteredProducts = [];
let activeCategory = null; // for top-categories

/* =====================================
   PRODUCT GRID RENDERING (MAIN PAGE)
   ===================================== */

/**
 * Render product cards on the main page.
 * Each card is clickable (outside buttons/heart) to go to product.php?id=...
 * NOTE: ViewContent is NOT fired here anymore.
 */
function renderProducts(list) {
  const grid = document.getElementById("productGrid");
  if (!grid) return;
  grid.innerHTML = "";

  list.forEach((p) => {
    const card = document.createElement("div");
    card.className = "product-card";
    card.dataset.id = p.id;

    const favActive = favorites.map(String).indexOf(String(p.id)) !== -1 ? "active" : "";

    card.innerHTML =
      '<div class="product-tag">' +
      (p.tag || "") +
      "</div>" +
      '<div class="product-fav ' +
      favActive +
      '" data-id="' +
      p.id +
      '">\u2665</div>' +
      '<div class="product-img-wrap">' +
      '<img src="' +
      p.image +
      '" alt="' +
      (p.name || "") +
      '">' +
      "</div>" +
      '<div class="product-title">' +
      (p.name || "") +
      "</div>" +
      '<div class="product-meta">' +
      '<span class="product-price">' +
      (p.price || 0) +
      "\u09F3</span>" +
      "<span>Stock: In stock</span>" +
      "</div>" +
      '<div class="product-actions">' +
      '<button class="btn-sm-secondary" data-action="buy-now" data-id="' +
      p.id +
      '">Order</button>' +
      '<button class="btn-sm-primary" data-action="add-cart" data-id="' +
      p.id +
      '">Add</button>' +
      "</div>";

    grid.appendChild(card);
  });

  const productCount = document.getElementById("productCount");
  if (productCount) {
    productCount.textContent = list.length + " products";
  }
}

/* =====================================
   FILTERING LOGIC (SEARCH + PRICE + CATEGORY)
   ===================================== */

function applyFilters() {
  const activeChip = document.querySelector(".filters .chip.active");
  const segment = activeChip ? activeChip.dataset.priceSegment : null;

  currentFilteredProducts = products.filter((p) => {
    // Search term
    if (searchTerm) {
      const text = ((p.name || "") + " " + (p.tag || "")).toLowerCase();
      if (!text.includes(searchTerm)) return false;
    }

    // Category filter
    if (activeCategory && p.category && p.category !== activeCategory) {
      return false;
    }

    const price = Number(p.price || 0);

    // Price segment
    if (segment === "under200" && price >= 200) return false;
    if (segment === "under500" && price >= 500) return false;
    if (segment === "others" && price < 500) return false;

    return true;
  });

  renderProducts(currentFilteredProducts);
}

function clearFilters() {
  searchTerm = "";
  if (searchInput) searchInput.value = "";

  document.querySelectorAll(".filters .chip").forEach((c) => c.classList.remove("active"));

  activeCategory = null;
  currentFilteredProducts = products.slice();
  renderProducts(currentFilteredProducts);
}

// Segment chip clicks
document.querySelectorAll(".filters .chip").forEach((chip) => {
  chip.addEventListener("click", () => {
    document.querySelectorAll(".filters .chip").forEach((c) => c.classList.remove("active"));
    chip.classList.add("active");

    const segment = chip.getAttribute("data-price-segment") || "";
    trackEventBothSides("PriceFilterClicked", { segment });

    applyFilters();
  });
});

/* =====================================
   TOP CATEGORIES (HORIZONTAL STRIP)
   ===================================== */

const topCatCards = document.querySelectorAll(".top-cat-card");
if (topCatCards.length) {
  topCatCards.forEach((card) => {
    card.addEventListener("click", () => {
      const category = card.getAttribute("data-category");
      if (!category) return;

      activeCategory = category;

      topCatCards.forEach((c) => c.classList.remove("active"));
      card.classList.add("active");

      trackEventBothSides("TopCategoryClicked", { category });

      applyFilters();
    });
  });
}

/* =====================================
   SCROLL TO PRODUCTS
   ===================================== */

function scrollToProducts() {
  const section = document.getElementById("products");
  section?.scrollIntoView({ behavior: "smooth" });
}

/* =====================================
   CART CALCULATIONS & UI
   ===================================== */

function calculateSubtotal() {
  return cart.reduce((sum, item) => {
    const p = products.find((x) => String(x.id) === String(item.id));
    return p ? sum + Number(p.price || 0) * Number(item.qty || 0) : sum;
  }, 0);
}

function calculateItemCount() {
  return cart.reduce((sum, item) => sum + Number(item.qty || 0), 0);
}

function updateCartWidget() {
  const subtotal = calculateSubtotal();
  const count = calculateItemCount();
  const progress = FREE_SHIPPING_THRESHOLD > 0 ? Math.min(subtotal / FREE_SHIPPING_THRESHOLD, 1) : 0;

  const cartTotal = document.getElementById("cartTotal");
  const cartSubtotalText = document.getElementById("cartSubtotalText");
  const cartCount = document.getElementById("cartCount");
  const progressFill = document.getElementById("cartProgressFill");
  const cartIcon = document.getElementById("cartIcon");
  const msgEl = document.getElementById("cartMessage");
  const badge = document.getElementById("cartStatusBadge");

  if (cartTotal) cartTotal.textContent = "৳" + subtotal;
  if (cartSubtotalText) cartSubtotalText.textContent = "৳" + subtotal;
  if (cartCount) cartCount.textContent = count;

  if (progressFill) progressFill.style.width = progress * 100 + "%";
  if (cartIcon) cartIcon.style.left = 4 + progress * 92 + "%";

  if (msgEl && badge) {
    if (subtotal >= FREE_SHIPPING_THRESHOLD && FREE_SHIPPING_THRESHOLD > 0) {
      msgEl.textContent = `🎉 Congrats! Free shipping unlocked (order ≥ ${FREE_SHIPPING_THRESHOLD} ৳).`;
      badge.style.display = "inline-block";
    } else if (subtotal === 0) {
      msgEl.textContent = "Your cart is empty. Add something you like.";
      badge.style.display = "none";
    } else {
      const remaining = FREE_SHIPPING_THRESHOLD - subtotal;
      msgEl.textContent = "Add items worth " + remaining + "৳ more to unlock free shipping.";
      badge.style.display = "none";
    }
  }
}

function renderCartModal() {
  const container = document.getElementById("cartItems");
  if (!container) return;

  container.innerHTML = "";

  if (!cart.length) {
    container.innerHTML =
      '<p style="font-size:0.85rem;color:var(--muted);">Your cart is empty.</p>';
    return;
  }

  cart.forEach((item) => {
    const p = products.find((x) => String(x.id) === String(item.id));
    if (!p) return;

    const row = document.createElement("div");
    row.className = "cart-item-row";

    row.innerHTML =
      "<div>" +
      '<div class="cart-item-title">' +
      (p.name || "") +
      "</div>" +
      '<div style="font-size:0.74rem;color:var(--muted);">৳' +
      (p.price || 0) +
      " x " +
      (item.qty || 0) +
      "</div>" +
      "</div>" +
      '<div class="cart-item-qty">' +
      '<button data-action="decrease" data-id="' +
      item.id +
      '">-</button>' +
      "<span>" +
      (item.qty || 0) +
      "</span>" +
      '<button data-action="increase" data-id="' +
      item.id +
      '">+</button>' +
      "</div>" +
      '<div style="text-align:right;font-weight:600;">৳' +
      Number(p.price || 0) * Number(item.qty || 0) +
      "</div>" +
      '<div style="text-align:right;">' +
      '<button class="cart-remove-btn" data-action="remove" data-id="' +
      item.id +
      '">&times;</button>' +
      "</div>";

    container.appendChild(row);
  });
}

/* =====================================
   CART OPERATIONS
   ===================================== */

function addToCart(productId, directCheckout) {
  productId = String(productId);

  const existing = cart.find((x) => String(x.id) === productId);
  if (existing) existing.qty += 1;
  else cart.push({ id: productId, qty: 1 });

  // Track in previously checked for future recommendations
  if (!previouslyChecked.find((x) => String(x.id) === productId)) {
    previouslyChecked.push({ id: productId });
  }

  const p = products.find((x) => String(x.id) === productId);
  if (p) {
    trackEventBothSides("AddToCart", {
      content_ids: [productId],
      content_name: p.name,
      content_type: "product",
      value: Number(p.price || 0),
      currency: "BDT"
    });
  }

  saveState();
  updateCartWidget();
  renderCartModal();

  if (directCheckout) openCartModal();
}

function toggleFavorite(productId) {
  const pid = String(productId);
  const favsAsStr = favorites.map(String);
  const idx = favsAsStr.indexOf(pid);

  const p = products.find((x) => String(x.id) === pid);

  if (idx === -1) {
    favorites.push(pid);
    saveState();

    // ✅ Meta standard: AddToWishlist
    if (p) {
      trackEventBothSides("AddToWishlist", {
        content_ids: [pid],
        content_name: p.name,
        content_type: "product",
        value: Number(p.price || 0),
        currency: "BDT"
      });
    } else {
      trackEventBothSides("AddToWishlist", { content_ids: [pid], content_type: "product" });
    }
  } else {
    // remove
    favorites = favorites.filter((id) => String(id) !== pid);
    saveState();

    // Optional: custom removal event
    trackEventBothSides("RemoveFromWishlist", { content_ids: [pid], content_type: "product" });
  }

  if (document.getElementById("productGrid")) {
    renderProducts(currentFilteredProducts);
  }
}

function changeCartQty(productId, delta) {
  productId = String(productId);

  const item = cart.find((x) => String(x.id) === productId);
  if (!item) return;

  item.qty = Number(item.qty || 0) + Number(delta || 0);

  if (item.qty <= 0) {
    cart = cart.filter((x) => String(x.id) !== productId);
  }

  saveState();
  updateCartWidget();
  renderCartModal();
}

function removeFromCart(productId) {
  productId = String(productId);

  cart = cart.filter((x) => String(x.id) !== productId);
  saveState();
  updateCartWidget();
  renderCartModal();
}

/* =====================================
   CART & CHECKOUT MODALS
   ===================================== */

const cartModal = document.getElementById("cartModal");
const checkoutModal = document.getElementById("checkoutModal");

function openCartModal() {
  if (!cartModal) return;
  cartModal.classList.add("active");
  renderCartModal();
}

function closeCartModal() {
  cartModal?.classList.remove("active");
}

function openCheckoutModal() {
  if (!cart.length) {
    alert("Please add at least one product to cart.");
    return;
  }
  if (!checkoutModal) return;

  checkoutModal.classList.add("active");

  prepareCheckoutSummary();
  renderRecommended();

  const subtotal = calculateSubtotal();
  trackEventBothSides("InitiateCheckout", { value: subtotal, currency: "BDT" });
}

function closeCheckoutModal() {
  checkoutModal?.classList.remove("active");
}

// Close modals by clicking backdrop
if (cartModal) {
  cartModal.addEventListener("click", (e) => {
    if (e.target === cartModal) closeCartModal();
  });
}

if (checkoutModal) {
  checkoutModal.addEventListener("click", (e) => {
    if (e.target === checkoutModal) closeCheckoutModal();
  });
}

/* =====================================
   MINI CART INTERACTION + TRACKING
   ===================================== */
const miniCart = document.getElementById("miniCart");
if (miniCart) {
  miniCart.addEventListener("click", () => {
    openCartModal();

    const totalText = document.getElementById("cartTotal")?.textContent || "৳0";
    trackEventBothSides("CartDetailsViewed", { cart_total: totalText });
  });

  miniCart.addEventListener("keydown", (e) => {
    if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      openCartModal();

      const totalText = document.getElementById("cartTotal")?.textContent || "৳0";
      trackEventBothSides("CartDetailsViewed", { cart_total: totalText });
    }
  });
}

/* =====================================
   PRODUCT GRID CLICK HANDLING (MAIN PAGE)
   - heart
   - Add / Order buttons
   - card click -> product detail
   - ViewContent fires ONLY on card click
   ===================================== */
const productGrid = document.getElementById("productGrid");
if (productGrid) {
  productGrid.addEventListener("click", (e) => {
    const target = e.target;

    // Favorite heart
    if (target.classList.contains("product-fav")) {
      const id = target.getAttribute("data-id");
      if (id != null) toggleFavorite(id);
      return;
    }

    // Buttons (Order / Add)
    const action = target.getAttribute("data-action");
    const id = target.getAttribute("data-id");
    if (action && id) {
      if (action === "add-cart") addToCart(id, false);
      if (action === "buy-now") addToCart(id, true);
      return;
    }

    // Card click (non-button area) -> product detail
    const cardEl = target.closest(".product-card");
    if (cardEl) {
      const pid = cardEl.getAttribute("data-id");
      if (pid) {
        const p = products.find((x) => String(x.id) === String(pid));
        if (p) {
          trackEventBothSides("ViewContent", {
            content_ids: [String(p.id)],
            content_name: p.name,
            content_type: "product",
            value: Number(p.price || 0),
            currency: "BDT"
          });
        }

        window.location.href = "product.php?id=" + encodeURIComponent(pid);
      }
    }
  });
}

/* =====================================
   CART MODAL: QTY & REMOVE
   ===================================== */
const cartItemsDiv = document.getElementById("cartItems");
if (cartItemsDiv) {
  cartItemsDiv.addEventListener("click", (e) => {
    const btn = e.target;
    const action = btn.getAttribute("data-action");
    const id = btn.getAttribute("data-id");
    if (!action || !id) return;

    if (action === "increase") changeCartQty(id, 1);
    if (action === "decrease") changeCartQty(id, -1);
    if (action === "remove") removeFromCart(id);
  });
}

/* =====================================
   RECOMMENDED (CHECKOUT & DETAIL)
   ===================================== */

function shuffleArray(arr) {
  for (let i = arr.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [arr[i], arr[j]] = [arr[j], arr[i]];
  }
}

function getRecommendedProducts(excludeId) {
  excludeId = excludeId != null ? String(excludeId) : null;

  const used = new Set();
  const rec = [];

  const prevProducts = previouslyChecked
    .map((item) => products.find((p) => String(p.id) === String(item.id)))
    .filter(Boolean);

  shuffleArray(prevProducts);

  for (const p of prevProducts) {
    if (rec.length >= 5) break;
    if (excludeId && String(p.id) === excludeId) continue;
    if (!used.has(String(p.id))) {
      rec.push(p);
      used.add(String(p.id));
    }
  }

  const remaining = products.filter((p) => !used.has(String(p.id)) && String(p.id) !== excludeId);
  shuffleArray(remaining);

  for (const p of remaining) {
    if (rec.length >= 5) break;
    rec.push(p);
    used.add(String(p.id));
  }

  return rec;
}

function renderRecommended() {
  const box = document.getElementById("recommendedBox");
  if (!box) return;
  box.innerHTML = "";

  const rec = getRecommendedProducts();
  if (!rec.length) {
    box.style.display = "none";
    return;
  }
  box.style.display = "block";

  const title = document.createElement("div");
  title.className = "recommend-title";
  title.textContent = "Recommended for you";

  const grid = document.createElement("div");
  grid.className = "recommend-grid";

  rec.forEach((p) => {
    const card = document.createElement("div");
    card.className = "recommend-card";
    card.innerHTML =
      '<div class="rec-img-wrap">' +
      '<img src="' +
      p.image +
      '" alt="' +
      (p.name || "") +
      '">' +
      "</div>" +
      '<div class="rec-name">' +
      (p.name || "") +
      "</div>" +
      '<div class="rec-bottom">' +
      '<span class="rec-price">৳' +
      (p.price || 0) +
      "</span>" +
      '<button type="button" class="rec-add-btn" data-id="' +
      p.id +
      '">Add</button>' +
      "</div>";

    grid.appendChild(card);
  });

  box.appendChild(title);
  box.appendChild(grid);
}

// Add-from-recommended in checkout
const recommendedBox = document.getElementById("recommendedBox");
if (recommendedBox) {
  recommendedBox.addEventListener("click", (e) => {
    if (e.target.classList.contains("rec-add-btn")) {
      const id = e.target.getAttribute("data-id");
      if (!id) return;

      addToCart(id, false);
      prepareCheckoutSummary();
      renderCartModal();
    }
  });
}

function renderDetailRecommendations(currentId) {
  const detailGrid = document.getElementById("detailRecommendGrid");
  if (!detailGrid) return;

  const rec = getRecommendedProducts(currentId);
  detailGrid.innerHTML = "";

  rec.forEach((p) => {
    const card = document.createElement("a");
    card.className = "recommend-card";
    card.href = "product.php?id=" + encodeURIComponent(p.id);
    card.innerHTML =
      '<div class="rec-img-wrap">' +
      '<img src="' +
      p.image +
      '" alt="' +
      (p.name || "") +
      '">' +
      "</div>" +
      '<div class="rec-name">' +
      (p.name || "") +
      "</div>" +
      '<div class="rec-bottom">' +
      '<span class="rec-price">৳' +
      (p.price || 0) +
      "</span>" +
      "</div>";
    detailGrid.appendChild(card);
  });
}

/* =====================================
   CHECKOUT SUMMARY & SHIPPING
   ===================================== */

function prepareCheckoutSummary() {
  const itemsCount = calculateItemCount();
  const subtotal = calculateSubtotal();

  const sumItems = document.getElementById("summaryItemsCount");
  const sumSub = document.getElementById("summarySubtotal");
  const sumShip = document.getElementById("summaryShipping");
  const sumTotal = document.getElementById("summaryTotal");
  const shippingOptions = document.getElementById("shippingOptions");

  if (sumItems) sumItems.textContent = itemsCount;
  if (sumSub) sumSub.textContent = "৳" + subtotal;

  let shipping = 0;

  if (subtotal >= FREE_SHIPPING_THRESHOLD) {
    if (shippingOptions) shippingOptions.style.display = "none";
    if (sumShip) sumShip.textContent = "Free";
  } else {
    if (shippingOptions) shippingOptions.style.display = "block";
    const selected = document.querySelector('input[name="shipping"]:checked');
    const value = selected ? selected.value : "inside";
    shipping = value === "inside" ? 70 : 130;
    if (sumShip) {
      sumShip.textContent =
        (value === "inside" ? "Inside Dhaka" : "Outside Dhaka") + " – ৳" + shipping;
    }
  }

  const total = subtotal + shipping;
  if (sumTotal) sumTotal.textContent = "৳" + total;
}

// update summary when shipping changes
const shippingOptionsDiv = document.getElementById("shippingOptions");
if (shippingOptionsDiv) {
  shippingOptionsDiv.addEventListener("change", prepareCheckoutSummary);
}

/* =====================================
   CHECKOUT FORM SUBMIT -> BACKEND
   ===================================== */

async function submitOrder(e) {
  e.preventDefault();

  const name = document.getElementById("custName")?.value.trim();
  const phone = document.getElementById("custPhone")?.value.trim();
  const address = document.getElementById("custAddress")?.value.trim();
  const phoneError = document.getElementById("phoneError");

  if (phoneError) phoneError.textContent = "";

  const phonePattern = /^01[0-9]{9}$/;
  if (!phonePattern.test(phone)) {
    if (phoneError) {
      phoneError.textContent =
        "ফোন নম্বর ০১ দিয়ে শুরু হতে হবে এবং মোট ১১টি ডিজিট হতে হবে (কোন +৮৮ নয়)।";
    }
    document.getElementById("custPhone")?.focus();
    return;
  }

  const subtotal = calculateSubtotal();
  let shipping = 0;
  let shippingLabel = "Free";

  if (subtotal < FREE_SHIPPING_THRESHOLD) {
    const selected = document.querySelector('input[name="shipping"]:checked');
    const value = selected ? selected.value : "inside";
    shipping = value === "inside" ? 70 : 130;
    shippingLabel = value === "inside" ? "Inside Dhaka" : "Outside Dhaka";
  }

  const total = subtotal + shipping;

  const payload = {
    name,
    phone,
    address,
    items: cart.map((item) => ({ id: item.id, qty: item.qty })),
    subtotal,
    shipping,
    shippingLabel,
    total
  };

  const submitBtn = document.querySelector("#checkoutForm button[type='submit']");
  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = "Submitting...";
  }

  const endpoint = "/api/submit-order.php";

  try {
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10000);

    const response = await fetch(endpoint, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
      signal: controller.signal
    });

    clearTimeout(timeoutId);

    if (!response.ok) throw new Error("Network error");

    const data = await response.json();
    if (!data || !data.success) throw new Error("Server returned error");

    // ✅ Purchase tracking only on success
    const orderId = data.order_id;
    const orderCode = data.order_code;
    
    const eventId = `purchase_${orderId}`;
    
    // fire-once guard (prevents double submit / accidental re-call)
    if (!sessionStorage.getItem(eventId)) {
      sessionStorage.setItem(eventId, "1");
    
      trackEventBothSides(
        "Purchase",
        { value: total, currency: "BDT", order_id: orderId, order_code: orderCode },
        { phone },
        { event_id: eventId }
      );
    }

    // Clear cart
    cart = [];
    sessionStorage.removeItem(CART_KEY);
    saveState();
    updateCartWidget();
    renderCartModal();

    closeCheckoutModal();
    closeCartModal();

    showToast("Order submitted. Our team will call you to confirm.", 5000);

    document.getElementById("checkoutForm")?.reset();
  } catch (err) {
    console.error("Order submit failed:", err);
    showToast("Server is busy. Please try again.");
  } finally {
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.textContent = "Submit order";
    }
  }
}

function showToast(message) {
  const t = document.getElementById("toast");
  if (!t) return;
  t.textContent = message;
  t.classList.add("show");
  setTimeout(() => t.classList.remove("show"), 3000);
}

/* =====================================
   BANNER SLIDESHOW (MAIN PAGE)
   ===================================== */
const bannerImages = [
  "https://eightbd.com/ims/cover_eight_shop.png",
  "https://eightbd.com/ims/cover_eight_shop.png"
];
let bannerIndex = 0;

function startBannerSlideshow() {
  const imgEl = document.getElementById("bannerImage");
  if (!imgEl) return;
  setInterval(() => {
    bannerIndex = (bannerIndex + 1) % bannerImages.length;
    imgEl.src = bannerImages[bannerIndex];
  }, 4500);
}

/* =====================================
   PRODUCT DETAIL PAGE INIT
   ===================================== */

function getProductIdFromUrl() {
  const params = new URLSearchParams(window.location.search);
  return params.get("id") || params.get("pid");
}

async function initProductDetailPage() {
  const detailPage = document.getElementById("productDetailPage");
  if (!detailPage) return;

  // Products already loaded in init(), but safe to ensure:
  await loadProducts();

  const pid = getProductIdFromUrl();
  if (!pid) {
    detailPage.innerHTML = '<p style="margin:20px 0;font-size:0.9rem;">Product not found.</p>';
    return;
  }

  const product = products.find((p) => String(p.id) === String(pid));

  if (!product) {
    detailPage.innerHTML = '<p style="margin:20px 0;font-size:0.9rem;">Product not found.</p>';
    return;
  }

  const imgEl = document.getElementById("detailImage");
  const tagEl = document.getElementById("detailTag");
  const titleEl = document.getElementById("detailTitle");
  const priceEl = document.getElementById("detailPrice");
  const descEl = document.getElementById("detailDescription");
  const hlList = document.getElementById("detailHighlights");

  if (imgEl) {
    imgEl.src = product.image || "";
    imgEl.alt = product.name || "";
  }
  if (tagEl) tagEl.textContent = product.tag || "";
  if (titleEl) titleEl.textContent = product.name || "";
  if (priceEl) priceEl.textContent = (product.price || 0) + "৳";
  if (descEl) descEl.textContent = product.description || "";

  if (hlList) {
    hlList.innerHTML = "";
    (product.highlights || []).forEach((h) => {
      const li = document.createElement("li");
      li.textContent = h;
      hlList.appendChild(li);
    });
  }

  const orderBtn = document.getElementById("detailOrderBtn");
  const addBtn = document.getElementById("detailAddBtn");

  if (orderBtn) orderBtn.addEventListener("click", () => addToCart(String(product.id), true));
  if (addBtn) addBtn.addEventListener("click", () => addToCart(String(product.id), false));

  renderDetailRecommendations(String(product.id));

  // ✅ Detail page view counts as real ViewContent
  trackEventBothSides("ViewContent", {
    content_ids: [String(product.id)],
    content_name: product.name,
    content_type: "product",
    value: Number(product.price || 0),
    currency: "BDT"
  });
}

/* =====================================
   INIT (RUN ONCE)
   ===================================== */

(async function init() {
  // Load storage state first
  loadState();

  // Footer year
  const yearSpan = document.getElementById("yearSpan");
  if (yearSpan) yearSpan.textContent = new Date().getFullYear();

  const isMainPage = !!document.getElementById("productGrid");
  const isDetailPage = !!document.getElementById("productDetailPage");

  // Load settings + products (deterministic order)
  await loadThreshold();
  await loadProducts();

  // Now cart can calculate correctly (needs products prices and threshold)
  updateCartWidget();

  if (isMainPage) {
    currentFilteredProducts = products.slice();
    applyFilters();
    if (typeof startBannerSlideshow === "function") startBannerSlideshow();
  }

  if (isDetailPage) {
    await initProductDetailPage();
  }
})();
