<?php
require_once __DIR__ . "/../config/helpers.php";
tsa_start_secure_session();

if (empty($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
if (($_SESSION["user_role"] ?? "") !== "admin") {
    http_response_code(403);
}
$csrfToken = tsa_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken); ?>">
  <title>TSA Admin</title>
  <style>
    :root { --bg:#0b0d0c; --panel:#141714; --line:#30362f; --gold:#d4b783; --text:#f4f0e8; --muted:#aaa294; --danger:#df8b7d; --green:#aeca8a; }
    * { box-sizing:border-box; }
    body { margin:0; background:var(--bg); color:var(--text); font-family:Segoe UI,sans-serif; }
    a { color:inherit; text-decoration:none; }
    button,input,select,textarea { font:inherit; }
    .topbar { height:68px; display:flex; align-items:center; justify-content:space-between; padding:0 28px; border-bottom:1px solid var(--line); }
    .brand { font-size:22px; font-weight:800; } .brand span { color:var(--gold); }
    .top-actions { display:flex; gap:10px; }
    .top-actions a { padding:9px 12px; border:1px solid var(--line); border-radius:8px; }
    main { max-width:1380px; margin:0 auto; padding:28px; }
    .tabs { display:flex; gap:8px; margin-bottom:18px; }
    .tab { min-height:40px; padding:0 14px; border:1px solid var(--line); border-radius:8px; background:transparent; color:var(--text); }
    .tab.active { background:var(--gold); color:#17150f; font-weight:800; }
    .stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    .stat { min-height:112px; padding:18px; border:1px solid var(--line); border-radius:12px; background:var(--panel); }
    .stat span { color:var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.08em; }
    .stat strong { display:block; margin-top:12px; font-size:28px; }
    .panel { border:1px solid var(--line); border-radius:12px; background:var(--panel); overflow:hidden; }
    .panel-head { min-height:64px; display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 16px; border-bottom:1px solid var(--line); }
    .panel-head h2 { margin:0; }
    .toolbar { display:flex; gap:8px; }
    .toolbar input { min-width:220px; }
    input,select,textarea { border:1px solid var(--line); border-radius:8px; background:#0e110f; color:var(--text); padding:10px 12px; }
    textarea { min-height:90px; resize:vertical; }
    .primary,.secondary,.danger { min-height:40px; border-radius:8px; padding:0 12px; font-weight:800; }
    .primary { background:var(--gold); color:#17150f; } .secondary { border:1px solid var(--line); background:transparent; color:var(--text); } .danger { border:1px solid var(--danger); background:transparent; color:var(--danger); }
    table { width:100%; border-collapse:collapse; }
    th,td { padding:12px; border-bottom:1px solid var(--line); text-align:left; vertical-align:middle; }
    th { color:var(--muted); font-size:12px; text-transform:uppercase; }
    td img { width:52px; height:52px; border-radius:8px; object-fit:cover; background:#222; }
    .status { color:var(--green); } .status.inactive { color:var(--danger); }
    .actions { display:flex; gap:6px; }
    .actions button { min-height:34px; }
    .view { display:none; } .view.active { display:block; }
    .form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .form-grid label { display:grid; gap:6px; color:var(--muted); font-size:13px; }
    .form-grid .wide { grid-column:1/-1; }
    .modal { display:none; position:fixed; inset:0; z-index:50; background:rgba(0,0,0,.72); align-items:center; justify-content:center; padding:20px; }
    .modal.open { display:flex; }
    .modal-card { width:min(680px,100%); max-height:90vh; overflow:auto; border:1px solid var(--line); border-radius:14px; background:var(--panel); padding:18px; }
    .modal-card h2 { margin-top:0; }
    .modal-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; }
    .message { min-height:42px; display:flex; align-items:center; color:var(--muted); padding:12px 16px; }
    .message.error { color:var(--danger); }
    @media(max-width:900px){ .stats{grid-template-columns:repeat(2,minmax(0,1fr));} table{display:block;overflow-x:auto;} }
    @media(max-width:560px){ main{padding:16px 12px}.stats{grid-template-columns:1fr}.toolbar{width:100%}.toolbar input{min-width:0;width:100%}.panel-head{align-items:flex-start;flex-direction:column}.form-grid{grid-template-columns:1fr}.topbar{padding:0 12px}.top-actions a:first-child{display:none} }
  </style>
</head>
<body>
  <?php if (($_SESSION["user_role"] ?? "") !== "admin"): ?>
    <main><div class="panel"><div class="message error">Administrator access required.</div></main>
  <?php else: ?>
  <header class="topbar">
    <a class="brand" href="../index.php">TSA<span>.</span> Admin</a>
    <div class="top-actions"><a href="../index.php">View Store</a><a href="../auth/logout.php">Logout</a></div>
  </header>
  <main>
    <div class="tabs">
      <button class="tab active" type="button" data-view="overview">Overview</button>
      <button class="tab" type="button" data-view="products">Products</button>
      <button class="tab" type="button" data-view="orders">Orders</button>
    </div>

    <section class="view active" id="overview">
      <div class="stats">
        <div class="stat"><span>Gross sales</span><strong id="statSales">₹0</strong></div>
        <div class="stat"><span>Total orders</span><strong id="statOrders">0</strong></div>
        <div class="stat"><span>Active products</span><strong id="statProducts">0</strong></div>
        <div class="stat"><span>Low stock</span><strong id="statLowStock">0</strong></div>
      </div>
      <div class="panel"><div class="panel-head"><h2>Admin Summary</h2></div><div id="analyticsMessage" class="message">Loading analytics...</div></div>
    </section>

    <section class="view" id="products">
      <div class="panel">
        <div class="panel-head">
          <h2>Products</h2>
          <div class="toolbar"><input id="productSearch" type="search" placeholder="Search products"><button class="primary" id="addProduct" type="button">Add Product</button></div>
        </div>
        <table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody id="productRows"><tr><td colspan="6" class="message">Loading products...</td></tr></tbody></table>
      </div>
    </section>

    <section class="view" id="orders">
      <div class="panel">
        <div class="panel-head"><h2>Orders</h2></div>
        <table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead><tbody id="orderRows"><tr><td colspan="6" class="message">Loading orders...</td></tr></tbody></table>
      </div>
    </section>
  </main>

  <div class="modal" id="productModal">
    <div class="modal-card">
      <h2 id="productModalTitle">Add Product</h2>
      <form id="productForm">
        <input type="hidden" id="productId">
        <div class="form-grid">
          <label>Name<input id="productName" required></label>
          <label>Brand<input id="productBrand" value="TSA"></label>
          <label>Category<select id="productCategory" required></select></label>
          <label>Status<select id="productStatus"><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
          <label>Price<input id="productPrice" type="number" min="0" step="0.01" required></label>
          <label>MRP<input id="productMrp" type="number" min="0" step="0.01" required></label>
          <label>Discount<input id="productDiscount" type="number" min="0" max="100" value="0"></label>
          <label>Stock<input id="productStock" type="number" min="0" step="1" required></label>
          <label>Rating<input id="productRating" type="number" min="0" max="5" step="0.1" value="0"></label>
          <label>Image URL<input id="productImage"></label>
          <label class="wide">Description<textarea id="productDescription"></textarea></label>
        </div>
        <div class="modal-actions"><button class="secondary" id="closeProductModal" type="button">Cancel</button><button class="primary" type="submit">Save Product</button></div>
      </form>
    </div>
  </div>

  <script src="admin.js"></script>
  <?php endif; ?>
</body>
</html>
