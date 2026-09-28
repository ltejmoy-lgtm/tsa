<?php
session_start();
$isLoggedIn = isset($_SESSION["user_id"]);
$userName = $isLoggedIn ? $_SESSION["user_name"] : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TSA | Timeless Essentials</title>
  <meta name="description" content="Discover timeless essentials across fashion, home, electronics, and everyday living at TSA.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css?v=7">
</head>
<body>
  <header class="topbar">
    <div class="nav">
      <a class="logo" href="index.php" aria-label="TSA Shop">
        <img src="assets/tsa-logo.svg" alt="TSA Shop Smarter" width="145" height="62">
      </a>

      <nav class="editorial-links" aria-label="Main navigation">
        <a class="is-active" href="#home">Home</a>
        <a href="#productsSection">Shop</a>
        <a href="#categorySection">Collections</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>
      </nav>

      <div class="search-wrap">
        <input id="searchInput" type="search" placeholder="Search for products, brands and more" autocomplete="off">
        <button id="searchBtn" type="button" aria-label="Search">⌕</button>
      </div>

      <div class="header-actions">
        <?php if ($isLoggedIn): ?>
          <a class="login-btn" id="accountBtn" href="dashboard.php"><?php echo htmlspecialchars($userName); ?></a>
          <a class="nav-link" href="auth/logout.php">Logout</a>
        <?php else: ?>
          <a class="login-btn" id="loginBtn" href="auth/login.php">Login</a>
          <a class="nav-link" href="auth/register.php">Register</a>
        <?php endif; ?>

        <button class="wishlist-btn icon-action" id="wishlistBtn" type="button" aria-label="View wishlist" title="Wishlist">
          <span aria-hidden="true">♡</span><span>Wishlist</span>
        </button>

        <button class="cart-btn icon-action" id="cartBtn" type="button" aria-label="View Cart" title="Shopping bag">
          <span aria-hidden="true">♧</span><b id="cartCount">0</b>
        </button>
      </div>
    </div>
  </header>

  <nav class="categories" aria-label="Product categories">
    <div class="category-inner" id="categoryBar"></div>
  </nav>

  <main>
    <section class="editorial-hero" id="home" aria-label="TSA new collection">
      <img class="editorial-hero-image" src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=2200&q=88" alt="Model wearing a contemporary neutral-toned outfit" fetchpriority="high">
      <div class="editorial-hero-copy">
        <span class="eyebrow">New collection</span>
        <h1>Timeless<br>by nature.</h1>
        <p>Thoughtful essentials for everyday living.</p>
        <button class="hero-shop-button" type="button" onclick="filterCat('Fashion'); scrollToProducts()">Shop collection <span aria-hidden="true">→</span></button>
      </div>
      <div class="hero-pagination" aria-label="Collection slide 1 of 3"><span class="active"></span><span></span><span></span></div>
    </section>

    <div class="promise-strip" aria-label="TSA service highlights">
      <div><span class="promise-icon" aria-hidden="true">✦</span><span><b>Thoughtful quality</b><small>Made for everyday use</small></span></div>
      <div><span class="promise-icon" aria-hidden="true">◇</span><span><b>Timeless design</b><small>Easy to wear, easy to live with</small></span></div>
      <div><span class="promise-icon" aria-hidden="true">□</span><span><b>Delivery across India</b><small>Carefully packed for you</small></span></div>
    </div>

    <section class="editorial-categories" id="categorySection">
      <div class="editorial-section-heading">
        <span class="eyebrow">Explore the edit</span>
        <h2>Shop by category</h2>
      </div>
      <div class="category-cards" id="categoryCards"></div>
    </section>

    <section class="section" id="productsSection">
      <div class="section-head">
        <div>
          <span class="eyebrow">The latest from TSA</span>
          <h2>New arrivals</h2>
        </div>
        <button class="arrivals-link" type="button" onclick="showAll()">View all <span aria-hidden="true">→</span></button>
      </div>
      <div class="product-grid" id="productGrid"></div>
    </section>
  </main>

  <footer>
    <div class="footer-main">
      <div>
        <div class="footer-logo"><img src="assets/tsa-logo.svg" alt="TSA Shop Smarter" width="130" height="55"></div>
        <p>Everyday products for your home, work, and life.</p>
      </div>
      <div>
        <h4>About</h4>
        <a href="#about">About TSA</a>
        <a href="#contact">Contact</a>
        <a href="#careers">Careers</a>
        <a href="#press">Press</a>
      </div>
      <div>
        <h4>Support</h4>
        <a href="#payments">Payments</a>
        <a href="#shipping">Shipping</a>
        <a href="#returns">Returns</a>
        <a href="#faq">FAQ</a>
      </div>
      <div>
        <h4>Legal</h4>
        <a href="#terms">Terms</a>
        <a href="#privacy">Privacy</a>
        <a href="#security">Security</a>
        <a href="#compliance">Compliance</a>
      </div>
      <div>
        <h4>Connect</h4>
        <a href="#instagram">Instagram</a>
        <a href="#facebook">Facebook</a>
        <a href="#x">X / Twitter</a>
        <a href="#youtube">YouTube</a>
      </div>
    </div>
    <div class="footer-bottom">© 2026 TSA. All rights reserved.</div>
  </footer>

  <div class="overlay" id="overlay"></div>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>

  <aside class="cart-drawer" id="cartDrawer" aria-label="Shopping cart">
    <div class="drawer-head">
      <h2>Your Cart</h2>
      <button id="closeCart" type="button" aria-label="Close cart">✕</button>
    </div>
    <div id="cartItems"></div>
    <div class="cart-total">
      <span>Total</span>
      <strong id="cartTotal">₹0</strong>
    </div>
    <button class="checkout" type="button">Proceed to Checkout</button>
  </aside>

  <div class="product-modal" id="productModal" role="dialog" aria-modal="true">
    <button class="modal-close" onclick="closeProduct()" type="button" aria-label="Close details">✕</button>
    <div class="product-detail">
      <div class="detail-gallery">
        <img id="detailImage" src="" alt="Product view" onerror="this.src='https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80'">
      </div>
      <div class="detail-content">
        <div class="product-cat" id="detailCat"></div>
        <h2 id="detailName"></h2>
        <span class="rating" id="detailRating"></span>
        <div id="detailPrice"></div>
        <div class="detail-offer" id="detailOffer"></div>
        <p id="detailDescription"></p>
        <div class="delivery-box">
          <b>Delivery Availability</b>
          <div class="delivery-row">
            <input id="pincodeInput" maxlength="6" placeholder="Enter 6-digit pincode" pattern="[0-9]*">
            <button type="button" onclick="checkDelivery()">Check</button>
          </div>
          <div id="deliveryMessage">Enter your pincode to check estimated delivery date.</div>
        </div>
        <div class="detail-actions">
          <button class="add detail-add" id="detailAdd" type="button">Add to Cart</button>
          <button class="buy-now" id="detailBuy" type="button">Buy Now</button>
        </div>
      </div>
    </div>
  </div>

  <div class="checkout-modal" id="checkoutModal" role="dialog" aria-modal="true">
    <button class="modal-close" onclick="closeCheckout()" type="button" aria-label="Close checkout">✕</button>
    <div class="checkout-grid">
      <div>
        <div class="checkout-title">TSA Fast Checkout</div>
        <div class="stepper">
          <span class="active">01 Address</span>
          <span>02 Delivery</span>
          <span>03 Payment</span>
          <span>04 Review</span>
        </div>

        <h3>Delivery Address</h3>
        <div class="form-grid">
          <input id="customerName" aria-label="Full name" placeholder="Full name" value="<?php echo htmlspecialchars($userName); ?>" required>
          <input id="customerPhone" aria-label="10-digit mobile number" placeholder="10-digit mobile number" maxlength="10" required>
          <input id="customerPin" aria-label="6-digit pincode" placeholder="6-digit pincode" maxlength="6" required>
          <input id="customerCity" aria-label="City" placeholder="City" required>
          <input id="customerState" aria-label="State" placeholder="State" required>
          <input id="customerHouse" aria-label="House or building number" placeholder="House / Flat / Building No." required>
          <textarea id="customerAddress" aria-label="Full delivery address" placeholder="Area, colony, street, landmark" required></textarea>
        </div>

        <h3>Delivery Options</h3>
        <label class="delivery-option">
          <input type="radio" name="delivery" id="standardDelivery" value="standard" checked onchange="renderCheckout()">
          <span><b>Standard Delivery</b><small>Free on orders ₹499+ • 4–7 business days</small></span>
        </label>
        <label class="delivery-option">
          <input type="radio" name="delivery" id="fastDelivery" value="fast" onchange="renderCheckout()">
          <span><b>Express Delivery</b><small>₹99 • 1–3 business days priority shipping</small></span>
        </label>

        <h3>Payment Method</h3>
        <label class="payment-option">
          <input type="radio" name="payment" value="Cash on Delivery" checked>
          <span><b>Cash on Delivery</b><small>Pay securely at your doorstep</small></span>
        </label>
        <label class="payment-option">
          <input type="radio" name="payment" value="UPI">
          <span><b>UPI (Google Pay / PhonePe / Paytm)</b><small>Instant zero-fee payment</small></span>
        </label>
        <label class="payment-option">
          <input type="radio" name="payment" value="Credit / Debit Card">
          <span><b>Credit / Debit Card / Net Banking</b><small>All major Indian banks accepted</small></span>
        </label>

        <button class="place-order" type="button" onclick="placeOrder()">Place Order <span aria-hidden="true">→</span></button>
      </div>

      <div class="checkout-summary">
        <h3>Order Summary</h3>
        <div id="checkoutItems"></div>
        <div class="summary-line"><span>Subtotal</span><b id="checkoutSubtotal">₹0</b></div>
        <div class="summary-line"><span>Delivery</span><b id="checkoutDelivery">FREE</b></div>
        <div class="summary-line total"><span>Total Payable</span><b id="checkoutTotal">₹0</b></div>
        <div class="secure-note">
          256-bit SSL encrypted checkout<br>
          TSA 100% Buyer Protection Guarantee<br>
          7-day hassle-free replacement or refund
        </div>
      </div>
    </div>
  </div>

  <div class="order-success" id="orderSuccess" role="dialog" aria-modal="true">
    <div class="success-icon">✓</div>
    <h2>Order Placed Successfully!</h2>
    <p>Thank you for shopping with TSA Shop. Your order is confirmed.</p>
    <div class="success-card">
      <div><span>Order ID</span><b id="successOrderId">TSA-000000</b></div>
      <div><span>Payment Method</span><b id="successPayment">Cash on Delivery</b></div>
      <div><span>Total Amount</span><b id="successTotal">₹0</b></div>
      <div><span>Estimated Delivery</span><b id="successDelivery">Within 5 days</b></div>
    </div>
    <div class="tracking">
      <div class="track active"><i>✓</i><span>Confirmed</span></div>
      <div class="track"><i>2</i><span>Packed</span></div>
      <div class="track"><i>3</i><span>Shipped</span></div>
      <div class="track"><i>4</i><span>Delivered</span></div>
    </div>
    <div style="display:flex;gap:12px;justify-content:center;margin-top:20px;">
      <button class="continue-shopping" type="button" onclick="continueShopping()">Continue Shopping</button>
      <?php if ($isLoggedIn): ?>
        <a href="dashboard.php" class="continue-shopping" style="background:#0f172a;text-decoration:none;display:inline-block;">View in Dashboard</a>
      <?php endif; ?>
    </div>
  </div>

  <script src="script.js?v=4"></script>
</body>
</html>
