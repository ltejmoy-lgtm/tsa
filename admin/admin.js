const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || "";
let products = [];
let categories = [];

function escapeHtml(value) {
  const div = document.createElement("div");
  div.textContent = value == null ? "" : String(value);
  return div.innerHTML;
}

function money(value) {
  return "₹" + Number(value || 0).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

async function jsonFetch(url, options = {}) {
  const response = await fetch(url, {
    credentials: "same-origin",
    cache: "no-store",
    ...options
  });
  const result = await response.json();
  if (!response.ok || !result.success) throw new Error(result.message || "Request failed.");
  return result;
}

async function loadAnalytics() {
  try {
    const result = await jsonFetch("api/analytics.php");
    const summary = result.summary;
    document.getElementById("statSales").textContent = money(summary.gross_sales);
    document.getElementById("statOrders").textContent = summary.total_orders;
    document.getElementById("statProducts").textContent = summary.active_products;
    document.getElementById("statLowStock").textContent = summary.low_stock;
    document.getElementById("analyticsMessage").textContent =
      `${summary.delivered_orders} delivered, ${summary.cancelled_orders} cancelled, ${summary.customers} customers`;
  } catch (error) {
    document.getElementById("analyticsMessage").textContent = error.message;
  }
}

async function loadCategories() {
  const response = await fetch("../api/categories.php", { credentials: "same-origin", cache: "no-store" });
  const result = await response.json();
  categories = Array.isArray(result.categories) ? result.categories : [];
  document.getElementById("productCategory").innerHTML = categories.map(category =>
    `<option value="${escapeHtml(category.id)}">${escapeHtml(category.name)}</option>`
  ).join("");
}

async function loadProducts(search = "") {
  try {
    const query = search ? `?search=${encodeURIComponent(search)}` : "";
    const result = await jsonFetch(`api/products.php${query}`);
    products = Array.isArray(result.products) ? result.products : [];
    const rows = document.getElementById("productRows");
    rows.innerHTML = products.length ? products.map(product => `
      <tr>
        <td><strong>${escapeHtml(product.name)}</strong></td>
        <td>${escapeHtml(product.category_name || "-")}</td>
        <td>${money(product.price)}</td>
        <td>${escapeHtml(product.stock)}</td>
        <td><span class="status ${product.status === "inactive" ? "inactive" : ""}">${escapeHtml(product.status)}</span></td>
        <td><div class="actions">
          <button class="secondary" type="button" data-edit="${escapeHtml(product.id)}">Edit</button>
          ${product.status === "inactive" ? "" : `<button class="danger" type="button" data-archive="${escapeHtml(product.id)}">Archive</button>`}
        </div></td>
      </tr>
    `).join("") : `<tr><td colspan="6" class="message">No products found.</td></tr>`;

    rows.querySelectorAll("[data-edit]").forEach(button => button.addEventListener("click", () => openProduct(button.dataset.edit)));
    rows.querySelectorAll("[data-archive]").forEach(button => button.addEventListener("click", () => archiveProduct(button.dataset.archive)));
  } catch (error) {
    document.getElementById("productRows").innerHTML = `<tr><td colspan="6" class="message error">${escapeHtml(error.message)}</td></tr>`;
  }
}

async function loadOrders() {
  try {
    const result = await jsonFetch("api/orders.php");
    const rows = document.getElementById("orderRows");
    rows.innerHTML = result.orders.length ? result.orders.map(order => `
      <tr>
        <td><strong>#${escapeHtml(order.order_number || order.id)}</strong><br><small>${escapeHtml(order.created_at)}</small></td>
        <td>${escapeHtml(order.customer_name || "Guest")}<br><small>${escapeHtml(order.customer_phone || "")}</small></td>
        <td>${money(order.total_amount)}</td>
        <td>
          <select data-payment="${escapeHtml(order.id)}">
            ${["pending","paid","failed","refund_pending","refunded"].map(value => `<option ${value === order.payment_status ? "selected" : ""}>${value}</option>`).join("")}
          </select>
        </td>
        <td>
          <select data-order-status="${escapeHtml(order.id)}">
            ${["pending","confirmed","processing","packed","shipped","out_for_delivery","delivered","cancelled","return_requested","returned","refund_processing","refunded"].map(value => `<option ${value === order.order_status ? "selected" : ""}>${value}</option>`).join("")}
          </select>
        </td>
        <td><div class="actions">
          <button class="secondary" type="button" data-save-order="${escapeHtml(order.id)}">Save</button>
          ${order.payment_status === "paid" || order.payment_status === "refund_pending" ? `<button class="danger" type="button" data-refund-order="${escapeHtml(order.id)}">Refund</button>` : ""}
          <button class="secondary" type="button" data-create-shipment="${escapeHtml(order.id)}">Ship</button>
        </div></td>
      </tr>
    `).join("") : `<tr><td colspan="6" class="message">No orders found.</td></tr>`;

    rows.querySelectorAll("[data-save-order]").forEach(button => button.addEventListener("click", () => saveOrderStatus(button.dataset.saveOrder)));
    rows.querySelectorAll("[data-refund-order]").forEach(button => button.addEventListener("click", () => refundOrder(button.dataset.refundOrder)));
    rows.querySelectorAll("[data-create-shipment]").forEach(button => button.addEventListener("click", () => createShipment(button.dataset.createShipment)));
  } catch (error) {
    document.getElementById("orderRows").innerHTML = `<tr><td colspan="6" class="message error">${escapeHtml(error.message)}</td></tr>`;
  }

  async function refundOrder(orderId) {
    const amountInput = window.prompt("Refund amount in INR (leave blank for the full remaining amount):");
    if (amountInput === null) return;
    const payload = { order_id: Number(orderId) };
    if (amountInput.trim() !== "") payload.amount = Number(amountInput);
    try {
      await jsonFetch("api/refunds.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
        body: JSON.stringify(payload)
      });
      alert("Refund requested.");
      await loadOrders();
      await loadAnalytics();
    } catch (error) {
      alert(error.message);
    }
  }
}

async function createShipment(orderId) {
  if (!window.confirm("Create a Shiprocket shipment for this order?")) return;
  try {
    await jsonFetch("api/shipments.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ order_id: Number(orderId) })
    });
    alert("Shipment created.");
    await loadOrders();
  } catch (error) {
    alert(error.message);
  }
}

async function saveOrderStatus(orderId) {
  const status = document.querySelector(`[data-order-status="${orderId}"]`).value;
  const payment = document.querySelector(`[data-payment="${orderId}"]`).value;
  try {
    await jsonFetch("api/orders.php", {
      method: "PATCH",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ id: Number(orderId), order_status: status, payment_status: payment })
    });
    await loadAnalytics();
  } catch (error) {
    alert(error.message);
  }
}

function openProduct(productId) {
  const modal = document.getElementById("productModal");
  const product = productId ? products.find(item => String(item.id) === String(productId)) : null;
  document.getElementById("productModalTitle").textContent = product ? "Edit Product" : "Add Product";
  document.getElementById("productId").value = product?.id || "";
  document.getElementById("productName").value = product?.name || "";
  document.getElementById("productBrand").value = product?.brand || "TSA";
  document.getElementById("productCategory").value = product?.category_id || categories[0]?.id || "";
  document.getElementById("productStatus").value = product?.status || "active";
  document.getElementById("productPrice").value = product?.price || "";
  document.getElementById("productMrp").value = product?.mrp || "";
  document.getElementById("productDiscount").value = product?.discount || 0;
  document.getElementById("productStock").value = product?.stock || 0;
  document.getElementById("productRating").value = product?.rating || 0;
  document.getElementById("productImage").value = product?.image || "";
  document.getElementById("productDescription").value = product?.description || "";
  modal.classList.add("open");
}

async function archiveProduct(productId) {
  if (!window.confirm("Archive this product?")) return;
  try {
    await jsonFetch("api/products.php", {
      method: "DELETE",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
      body: JSON.stringify({ id: Number(productId) })
    });
    await loadProducts(document.getElementById("productSearch").value.trim());
    await loadAnalytics();
  } catch (error) {
    alert(error.message);
  }
}

document.querySelectorAll(".tab").forEach(tab => tab.addEventListener("click", () => {
  document.querySelectorAll(".tab").forEach(item => item.classList.remove("active"));
  document.querySelectorAll(".view").forEach(item => item.classList.remove("active"));
  tab.classList.add("active");
  document.getElementById(tab.dataset.view).classList.add("active");
}));

document.getElementById("addProduct").addEventListener("click", () => openProduct(""));
document.getElementById("closeProductModal").addEventListener("click", () => document.getElementById("productModal").classList.remove("open"));
document.getElementById("productSearch").addEventListener("input", event => loadProducts(event.target.value.trim()));

document.getElementById("productForm").addEventListener("submit", async event => {
  event.preventEventDefault?.();
  event.preventDefault();
  const productId = document.getElementById("productId").value;
  const payload = {
    id: productId ? Number(productId) : undefined,
    name: document.getElementById("productName").value,
    brand: document.getElementById("productBrand").value,
    category_id: Number(document.getElementById("productCategory").value),
    status: document.getElementById("productStatus").value,
    price: Number(document.getElementById("productPrice").value),
    mrp: Number(document.getElementById("productMrp").value),
    discount: Number(document.getElementById("productDiscount").value),
    stock: Number(document.getElementById("productStock").value),
    rating: Number(document.getElementById("productRating").value),
    image: document.getElementById("productImage").value,
    description: document.getElementById("productDescription").value
  };
  try {
    await jsonFetch("api/products.php", {
      method: productId ? "PUT" : "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
      body: JSON.stringify(payload)
    });
    document.getElementById("productModal").classList.remove("open");
    await loadProducts(document.getElementById("productSearch").value.trim());
    await loadAnalytics();
  } catch (error) {
    alert(error.message);
  }
});

document.addEventListener("DOMContentLoaded", async () => {
  await loadCategories();
  await loadAnalytics();
  await loadProducts();
  await loadOrders();
});
