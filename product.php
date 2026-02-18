<?php
// product.php
// Expected URL: product.php?id=some_product_id
// Uses shared header.php (with Pixel + top bar + header + search)
include 'header.php';
?>

<main class="container" id="productDetailPage" style="margin-top:18px;margin-bottom:24px;">
    <!-- Breadcrumb -->
    <!--<nav style="font-size:0.8rem;color:#8a6c4a;margin-bottom:8px;">-->
    <!--    <a href="index.php" style="text-decoration:none;color:#8a6c4a;">Home</a>-->
    <!--    <span> / </span>-->
    <!--    <a href="index.php#products" style="text-decoration:none;color:#8a6c4a;">Products</a>-->
    <!--    <span> / </span>-->
    <!--    <span id="detailBreadcrumbName">Product</span>-->
    <!--</nav>-->

    <section class="product-detail">
        <div class="product-detail-main">
            <!-- LEFT: Product image -->
            <div class="product-detail-image">
                <img id="detailImage" src="" alt="Product image">
            </div>

            <!-- RIGHT: Product info -->
            <div class="product-detail-info">
                <div class="product-detail-tag" id="detailTag"></div>
                <h1 class="product-detail-title" id="detailTitle"></h1>

                <div class="product-detail-price-row">
                    <span class="product-detail-price" id="detailPrice"></span>
                    <span class="product-detail-stock">In stock</span>
                </div>
    
                <!-- Action buttons -->
                <div class="product-detail-actions">
                    <button class="btn-detail-primary" id="detailOrderBtn">Order now</button>
                    <button class="btn-detail-secondary" id="detailAddBtn">Add to cart</button>
                </div>

                <!-- Description block -->
                <div class="product-detail-description" id="detailDescription"></div>

                <!-- Highlights -->
                <ul class="product-detail-highlights" id="detailHighlights">
                    <!-- JS will insert <li> -->
                </ul>

                
            </div>
        </div>
    </section>

    <!-- RECOMMENDED PRODUCTS ON DETAIL PAGE -->
    <section class="detail-recommend">
        <div class="section-heading">
            <h2>Recommended for you</h2>
        </div>
        <div class="recommend-grid" id="detailRecommendGrid">
            <!-- cards inserted by script.js -->
        </div>
    </section>
</main>

<!-- CART PROGRESS WIDGET (same structure as index.php) -->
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

<!-- CART MODAL (same as index.php) -->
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

<!-- CHECKOUT MODAL (same as index.php, with horizontal recommended) -->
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

        <!-- RECOMMENDED PRODUCTS (horizontal scroll, filled by JS) -->
        <!--<div class="recommend-box" id="recommendedBox">-->
            <!-- Title + .recommend-grid inserted by JS -->
        <!--</div>-->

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
        <div>Need help? <a href="https://wa.me/8801761252150" target="_blank" rel="noopener">WhatsApp us</a></div>
    </div>
</footer>

</body>
</html>
