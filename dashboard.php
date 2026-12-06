<?php
require_once __DIR__ . "/config/helpers.php";
tsa_start_secure_session();

if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$userName = (string)($_SESSION["user_name"] ?? "Customer");
$userEmail = (string)($_SESSION["user_email"] ?? "");
$userRole = (string)($_SESSION["user_role"] ?? "customer");
$csrfToken = tsa_csrf_token();

$initials = "U";
$nameParts = preg_split('/\s+/', trim($userName));
if (is_array($nameParts) && $nameParts) {
    $initials = strtoupper(substr((string)$nameParts[0], 0, 1));
    if (isset($nameParts[1])) {
        $initials .= strtoupper(substr((string)$nameParts[1], 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
  <title>TSA - My Account</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #090a0a;
      --panel: #10100f;
      --panel-2: #151511;
      --line: rgba(212, 183, 131, 0.18);
      --gold: #d4b783;
      --text: #f4f0e8;
      --muted: #aaa294;
      --success: #aeca8a;
      --danger: #df8b7d;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      background: var(--bg);
      color: var(--text);
      font-family: "DM Sans", sans-serif;
    }
    a { color: inherit; text-decoration: none; }
    button { font: inherit; }
    .topbar {
      position: sticky;
      top: 0;
      z-index: 20;
      border-bottom: 1px solid var(--line);
      background: rgba(9, 10, 10, 0.94);
      backdrop-filter: blur(18px);
    }
    .nav {
      max-width: 1240px;
      min-height: 76px;
      margin: 0 auto;
      padding: 0 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .brand {
      font-family: "Cormorant Garamond", serif;
      font-size: 28px;
      font-weight: 700;
      letter-spacing: 0.08em;
    }
    .brand span { color: var(--gold); }
    .nav-actions { display: flex; align-items: center; gap: 10px; }
    .nav-button {
      min-height: 42px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0 16px;
      border: 1px solid var(--line);
      border-radius: 12px;
      background: transparent;
      color: var(--text);
      font-weight: 700;
    }
    .nav-button:hover { border-color: var(--gold); }
    main {
      max-width: 1240px;
      margin: 0 auto;
      padding: 36px 24px 64px;
    }
    .dashboard {
      display: grid;
      grid-template-columns: 280px minmax(0, 1fr);
      gap: 22px;
    }
    .panel {
      border: 1px solid var(--line);
      border-radius: 18px;
      background: var(--panel);
    }
    .profile {
      align-self: start;
      padding: 26px;
      text-align: center;
    }
    .avatar {
      width: 78px;
      height: 78px;
      margin: 0 auto 16px;
      display: grid;
      place-items: center;
      border: 1px solid var(--line);
      border-radius: 50%;
      background: linear-gradient(135deg, #262419, #171713);
      color: var(--gold);
      font-size: 24px;
      font-weight: 800;
    }
    .profile h1 {
      margin: 0;
      font-family: "Cormorant Garamond", serif;
      font-size: 26px;
    }
    .email { color: var(--muted); font-size: 14px; margin: 6px 0 14px; overflow-wrap: anywhere; }
    .role {
      display: inline-block;
      padding: 6px 10px;
      border: 1px solid var(--line);
      border-radius: 999px;
      color: var(--gold);
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }
    .profile-meta {
      margin-top: 22px;
      padding-top: 18px;
      border-top: 1px solid var(--line);
      text-align: left;
    }
    .profile-meta div {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      margin: 9px 0;
      color: var(--muted);
      font-size: 13px;
    }
    .profile-meta strong { color: var(--text); }
    .orders-panel { padding: 24px; }
    .orders-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 18px;
    }
    .orders-head h2 {
      margin: 0;
      font-family: "Cormorant Garamond", serif;
      font-size: 30px;
    }
    .count {
      color: var(--muted);
      font-size: 13px;
      font-weight: 700;
    }
    .loading, .empty {
      min-height: 280px;
      display: grid;
      place-items: center;
      text-align: center;
      color: var(--muted);
    }
    .empty h3 { color: var(--text); margin: 8px 0; }
    .empty a {
      display: inline-flex;
      min-height: 44px;
      align-items: center;
      margin-top: 12px;
      padding: 0 18px;
      border-radius: 10px;
      background: var(--gold);
      color: #17150f;
      font-weight: 800;
    }
    .order-card {
      margin-bottom: 14px;
      border: 1px solid var(--line);
      border-radius: 14px;
      background: var(--panel-2);
      overflow: hidden;
    }
    .order-head, .order-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 16px 18px;
    }
    .order-head { border-bottom: 1px solid var(--line); }
    .order-number { font-weight: 800; }
    .order-date { margin-top: 4px; color: var(--muted); font-size: 12px; }
    .status {
      padding: 6px 9px;
      border: 1px solid var(--line);
      border-radius: 999px;
      color: var(--gold);
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }
    .status.cancelled { color: var(--danger); }
    .order-items { padding: 8px 18px; }
    .order-item {
      display: grid;
      grid-template-columns: 54px minmax(0, 1fr) auto;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
    }
    .order-item img {
      width: 54px;
      height: 54px;
      border-radius: 8px;
      object-fit: cover;
      background: #222;
    }
    .item-name { font-weight: 700; }
    .item-meta { margin-top: 4px; color: var(--muted); font-size: 12px; }
    .item-total { font-weight: 800; }
    .order-footer { border-top: 1px dashed var(--line); color: var(--muted); font-size: 13px; }
    .order-total { color: var(--text); font-size: 16px; font-weight: 800; }
    .cancel-button {
      min-height: 38px;
      margin: 0 18px 16px auto;
      display: block;
      border: 1px solid rgba(223, 139, 125, 0.55);
      border-radius: 9px;
      background: transparent;
      color: var(--danger);
      padding: 0 12px;
      font-weight: 800;
    }
    .cancel-button:disabled { opacity: 0.55; cursor: wait; }
    .error-message { color: var(--danger); }
    @media (max-width: 820px) {
      .dashboard { grid-template-columns: 1fr; }
      .profile { text-align: left; }
      .avatar { margin-left: 0; }
    }
    @media (max-width: 520px) {
      .nav { padding: 0 16px; }
      main { padding: 20px 12px 44px; }
      .orders-panel { padding: 16px 12px; }
      .order-item { grid-template-columns: 48px minmax(0, 1fr); }
      .order-item img { width: 48px; height: 48px; }
      .item-total { grid-column: 2; }
      .order-head, .order-footer { align-items: flex-start; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <div class="nav">
      <a class="brand" href="index.php">TSA<span>.</span></a>
      <div class="nav-actions">
        <a class="nav-button" href="index.php">Shop</a>
        <?php if ($userRole === "admin"): ?>
          <a class="nav-button" href="admin/index.php">Admin</a>
        <?php endif; ?>
        <a class="nav-button" href="auth/logout.php">Logout</a>
      </div>
    </div>
  </header>

  <main>
    <div class="dashboard">
      <aside class="panel profile">
        <div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
        <h1><?php echo htmlspecialchars($userName); ?></h1>
        <div class="email"><?php echo htmlspecialchars($userEmail); ?></div>
        <span class="role"><?php echo htmlspecialchars($userRole); ?></span>
        <div class="profile-meta">
          <div><span>Account ID</span><strong>#<?php echo $userId; ?></strong></div>
          <div><span>Security</span><strong>Password Protected</strong></div>
          <div><span>Status</span><strong>Active</strong></div>
        </div>
      </aside>

      <section class="panel orders-panel">
        <div class="orders-head">
          <h2>My Orders</h2>
          <span class="count" id="orderCount">Loading...</span>
        </div>
        <div id="ordersContainer" class="loading">Loading your orders...</div>
      </section>
    </div>
  </main>

  <script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";

    function escapeHtml(value) {
      const div = document.createElement("div");
      div.textContent = value == null ? "" : String(value);
      return div.innerHTML;
    }

    function formatMoney(value) {
      return "₹" + Number(value || 0).toLocaleString("en-IN", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function formatDate(value) {
      if (!value) return "";
      const date = new Date(value);
      return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString("en-IN", {
        day: "numeric",
        month: "short",
        year: "numeric"
      });
    }

    async function loadOrders() {
      const container = document.getElementById("ordersContainer");
      const count = document.getElementById("orderCount");

      try {
        const response = await fetch("api/orders.php", {
          credentials: "same-origin",
          cache: "no-store"
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "Orders could not be loaded.");
        }

        const orders = Array.isArray(result.orders) ? result.orders : [];
        count.textContent = `${orders.length} Order${orders.length === 1 ? "" : "s"}`;

        if (!orders.length) {
          container.className = "empty";
          container.innerHTML = `
            <div>
              <h3>No orders found</h3>
              <p>Your placed orders will appear here.</p>
              <a href="index.php">Start shopping</a>
            </div>
          `;
          return;
        }

        container.className = "";
        container.innerHTML = orders.map(order => {
          const status = String(order.order_status || "confirmed").toLowerCase();
          const canCancel = ["pending", "confirmed", "processing"].includes(status);
          const items = Array.isArray(order.items) ? order.items : [];
          const itemsHtml = items.length ? items.map(item => {
            const quantity = Number(item.quantity || 1);
            const price = Number(item.price || 0);
            return `
              <div class="order-item">
                <img src="${escapeHtml(item.image || "")}" alt="${escapeHtml(item.product_name || "Product")}"
                     onerror="this.src='https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=120&q=80'">
                <div>
                  <div class="item-name">${escapeHtml(item.product_name || "Product")}</div>
                  <div class="item-meta">Qty: ${quantity} × ${formatMoney(price)}</div>
                </div>
                <div class="item-total">${formatMoney(price * quantity)}</div>
              </div>
            `;
          }).join("") : '<div class="item-meta">Order details unavailable</div>';

          return `
            <article class="order-card" data-order-id="${escapeHtml(order.id)}">
              <div class="order-head">
                <div>
                  <div class="order-number">Order #${escapeHtml(order.order_number || order.id)}</div>
                  <div class="order-date">Placed ${escapeHtml(formatDate(order.created_at))}</div>
                </div>
                <span class="status ${status === "cancelled" ? "cancelled" : ""}">
                  ${escapeHtml(status)}
                </span>
              </div>
              <div class="order-items">${itemsHtml}</div>
              <div class="order-footer">
                <span>Payment: <strong>${escapeHtml(order.payment_method || "Cash on Delivery")}</strong></span>
                <span class="order-total">${formatMoney(order.total_amount)}</span>
              </div>
              ${canCancel ? `<button class="cancel-button" type="button" data-cancel-order="${escapeHtml(order.id)}">Cancel Order</button>` : ""}
            </article>
          `;
        }).join("");

        container.querySelectorAll("[data-cancel-order]").forEach(button => {
          button.addEventListener("click", () => cancelOrder(button));
        });
      } catch (error) {
        count.textContent = "Unavailable";
        container.className = "";
        container.innerHTML = `<div class="error-message">${escapeHtml(error.message || "Orders could not be loaded.")}</div>`;
      }
    }

    async function cancelOrder(button) {
      const orderId = Number(button.dataset.cancelOrder);
      if (!Number.isInteger(orderId) || !window.confirm("Cancel this order?")) return;

      button.disabled = true;
      button.textContent = "Cancelling...";
      try {
        const response = await fetch("api/cancel_order.php", {
          method: "POST",
          credentials: "same-origin",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken
          },
          body: JSON.stringify({ order_id: orderId })
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "Cancellation failed.");
        }
        await loadOrders();
      } catch (error) {
        window.alert(error.message || "Unable to cancel this order.");
        button.disabled = false;
        button.textContent = "Cancel Order";
      }
    }

    document.addEventListener("DOMContentLoaded", loadOrders);
  </script>
</body>
</html>
