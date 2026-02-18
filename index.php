<?php include 'header.php'; ?>

<main class="container" id="top">
    
   
        
    <!-- BANNER (SLIDESHOW) -->
    <section class="banner-card">
        <a href="/" class="banner-img-link">
            <div class="banner-img-wrap">
                <img
                    id="bannerImage"
                    src="https://eightbd.com/ims/cover_eight_shop.png"
                    alt="Offers Banner"
                >
            </div>
        </a>

        <div class="banner-card-footer">
            <div class="pill primary">
                <span class="icon">🚚</span>
                <span>Free shipping ≥ 1500৳</span>
            </div>

            <button class="banner-cta" onclick="scrollToProducts()">Shop now</button>
        </div>
    </section>

    <!-- Gap between banner and filters -->
    <div class="section-gap"></div>

    
    <!-- TOP CATEGORIES STRIP -->
    <section class="top-categories">
        <h3 class="top-categories-title">Top Categories</h3>
        <div class="top-categories-scroll">
            <button class="top-cat-card" data-category="lights">
                <span class="top-cat-emoji">💡</span>
                <span class="top-cat-label">LED & Lights</span>
            </button>
            <button class="top-cat-card" data-category="kids">
                <span class="top-cat-emoji">🧸</span>
                <span class="top-cat-label">Kids & Toys</span>
            </button>
            <button class="top-cat-card" data-category="home">
                <span class="top-cat-emoji">🏠</span>
                <span class="top-cat-label">Home & Decor</span>
            </button>
            <button class="top-cat-card" data-category="gadgets">
                <span class="top-cat-emoji">📱</span>
                <span class="top-cat-label">Gadgets</span>
            </button>
        </div>
    </section>
    
    <!-- FILTER LINE (no min/max/apply/reset) -->
    <section class="filters">
        <small>Price:</small>

        <button class="chip" data-price-segment="under200">Under 200৳</button>
        <button class="chip" data-price-segment="under500">Under 500৳</button>
        <button class="chip" data-price-segment="others">Others</button>
    </section>


 <!-- Search bar row -->
        <div class="search-bar-wrap">
            <div class="search-bar">
                <div class="search-input-wrap">
                    <span>🔍</span>
                    <input id="productSearch" type="text" placeholder="Search products by name..." />
                </div>
                <button class="search-btn" id="searchBtn">Search</button>
            </div>
        </div>
        
    <!-- PRODUCTS GRID -->
    <section id="products">
        <div class="section-heading">
            <h2>Special Products</h2>
            <span id="productCount"></span>
        </div>
        <div id="productGrid" class="product-grid"></div>
    </section>

    <!-- SIMPLE HELP TEXT -->
    <section id="contact">
        Need help? Message us on Facebook or WhatsApp with your order number and we&apos;ll assist you.
    </section>
</main>

<!-- CART PROGRESS WIDGET (BOTTOM FIXED) -->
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
            Add items to unlock free shipping at ${FREE_SHIPPING_THRESHOLD}৳.
        </div>
    </div>
</div>

<!-- CART MODAL -->
<div class="modal-backdrop" id="cartModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">Your Cart</div>
            <button class="modal-close" onclick="closeCartModal()">&times;</button>
        </div>

        <!-- Scrollable cart items list -->
        <div class="cart-items" id="cartItems"></div>

        <!-- Cart summary + CTA -->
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

<!-- CHECKOUT MODAL -->
<div class="modal-backdrop" id="checkoutModal">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-title">Checkout</div>
            <button class="modal-close" onclick="closeCheckoutModal()">&times;</button>
        </div>

        <!-- ORDER SUMMARY -->
        <div class="order-summary-box">
            <strong>Order summary</strong>
            <div>Items: <span id="summaryItemsCount">0</span></div>
            <div>Subtotal: <span id="summarySubtotal">৳0</span></div>
            <div>Shipping: <span id="summaryShipping">To be selected</span></div>
            <div><strong>Total: <span id="summaryTotal">৳0</span></strong></div>

            <!-- Shipping options (hidden if free-shipping achieved) -->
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

        <!-- RECOMMENDED PRODUCTS (SHORT + SCROLLABLE LIST) -->
        <!--<div class="recommend-box" id="recommendedBox"></div>-->

        <!-- CHECKOUT FORM -->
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

<!-- TOAST MESSAGE -->
<div class="toast" id="toast">Order submitted. We&apos;ll call you to confirm.</div>

<!-- FOOTER -->
<footer>
    <div class="footer-inner">
        <div>© <span id="yearSpan"></span> The Eight Shop. All rights reserved.</div>
        <div>Need help? <a href="https://wa.me/8801711590717" target="_blank" rel="noopener">WhatsApp us</a></div>
    </div>
</footer>

</body>
</html>
