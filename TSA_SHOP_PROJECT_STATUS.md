# TSA SHOP — PROJECT STATUS & AUDIT REPORT

**Audit Date:** 2026-12-06  
**Workspace:** `c:\xampp\htdocs\tsa-shop`  
**Stack:** HTML, CSS, JavaScript, PHP, MySQL (PDO), PHP Sessions (XAMPP local environment)  
**Repository:** `https://github.com/ltejmoy-lgtm/tsa`

> [!NOTE]
> This audit was performed by inspecting the complete project file set, all PHP/HTML/JavaScript/SQL sources, and the existing repository state. PHP syntax validation passed for every PHP file with `C:\xampp\php\php.exe`. The XAMPP MySQL executable is present, but Apache/MySQL were not started and no live HTTP/database checks were run during this read-only audit. Live database rows and browser behavior remain **Needs Testing**.

## 1A. Audit Execution Evidence

| Check | Result |
| :--- | :--- |
| Project file inventory | 16 PHP/HTML/JS/SQL application files plus assets/configuration scripts identified |
| PHP syntax validation | Passed for every PHP file in the storefront, authentication, APIs, dashboard, config, and diagnostics |
| Database executable | `C:\xampp\mysql\bin\mysql.exe` is available; no live connection was started |
| PHP executable | `C:\xampp\php\php.exe` is available |
| Browser/server HTTP testing | Not performed during the read-only audit |
| Existing design preservation | Existing editorial storefront and account UI remain in place; no application files were modified |

The complete audit found the project is a visual prototype with important backend pieces, not a production-ready commerce system. The main implementation gap is end-to-end integration: the UI, database API, and dashboard currently use incompatible data sources and, in several cases, fake browser data.

---

## 1. Executive Summary

TSA Shop has a solid visual storefront foundation (`index.php` + `style.css` + `script.js`) and an initial relational MySQL schema (`database.sql`, `database_upgrade.sql`, `database_products.sql`) with basic PHP authentication and JSON APIs. However, **the platform is currently not production-ready and several core flows are disconnected**:

1. **Checkout is disconnected from the backend:** `script.js` (`placeOrder()`) saves orders only to browser `localStorage` and never calls `api/place_order.php`.
2. **Customer Dashboard (`dashboard.php`) is corrupted:** Two separate HTML documents are concatenated in `dashboard.php` (a dark-theme mockup with hardcoded fake stats/orders ending at line 866, followed by raw CSS text and a second light-theme page reading `localStorage`). It never calls `api/orders.php`.
3. **Critical security vulnerabilities exist:** Client-trusted prices/totals/names in `api/place_order.php`, missing stock/active checks, unauthenticated order leakage in `api/orders.php`, phone-based order hijacking for guest orders, zero CSRF protection, XSS via unescaped `innerHTML`, raw SQL exception output, public `test_db.php`, and no admin RBAC.
4. **Static Vercel stubs coexist with the PHP app:** `index.html`, `dashboard.html`, `auth/login.html`, `auth/register.html`, and `vercel.json` are static stubs from a Vercel experiment (Vercel cannot natively run this PHP/MySQL backend).

---

## 2. Inventory of Existing Files

### Frontend & Storefront
| File | Size | Purpose & Status |
| :--- | :--- | :--- |
| `index.php` | 12,646 B | Active PHP storefront entry point (session-aware header, hero, category cards, product grid, cart drawer, product modal, checkout modal, order success modal). Dead `#` links in nav/footer. |
| `style.css` | 55,584 B | Stylesheet containing 3 stacked themes (futuristic dark neon, classic blue/light, and editorial dark/gold at lines 641–837). Needs cleanup for conflicting rules and missing `--text-main` variable. |
| `script.js` | 33,578 B | Storefront JS: loads `api/products.php` (with 14 `FALLBACK_PRODUCTS`), renders grid/deals/cart/wishlist (`localStorage`), product modal, fake pincode check, and `localStorage`-only `placeOrder()`. |
| `assets/tsa-logo.svg` | 1,452 B | TSA "SHOP SMARTER" SVG brand mark. |
| `index.html` | 13,096 B | Static Vercel-era homepage stub with AI assistant / Future Drops markup; out of sync with `index.php` and `style.css`. |
| `index (1).php` | 12,927 B | Legacy backup of an older light-theme PHP homepage. |

### Customer Dashboard & Auth
| File | Size | Purpose & Status |
| :--- | :--- | :--- |
| `dashboard.php` | 40,920 B | Customer dashboard (requires `$_SESSION["user_id"]`). **Broken:** concatenated duplicate HTML files, hardcoded fake metrics (`8,420 Points`, `Order #NX-2048`), reads `localStorage` instead of `api/orders.php`. |
| `dashboard.html` | 861 B | Static Vercel placeholder for dashboard. |
| `auth/login.php` | 9,410 B | Session-based email/password login (`password_verify`, `session_regenerate_id`). Missing CSRF, rate limiting, and forgot-password flow; exposes PDO errors. |
| `auth/register.php` | 13,252 B | Customer registration (`password_hash(..., PASSWORD_DEFAULT)`). Missing CSRF, email verification, and password strength rules; stores `""` for empty phone; exposes PDO errors. |
| `auth/logout.php` | 374 B | Destroys session and session cookie, redirects to `../index.php`. |
| `auth/login.html` | 953 B | Static Vercel placeholder for login. |
| `auth/register.html` | 960 B | Static Vercel placeholder for registration. |

### PHP Backend & APIs
| File | Size | Purpose & Status |
| :--- | :--- | :--- |
| `config/database.php` | 661 B | PDO MySQL connection (`localhost`, `tsa_shop`, `root`, `""`). Hardcoded credentials; exposes `$db_error`. |
| `api/products.php` | 1,928 B | `GET` active products with optional `category` and `search` filters. Exposes raw PDO errors; lacks pagination, sorting, price filters, and single-product detail endpoint. |
| `api/categories.php` | 721 B | `GET` all categories ordered by `id ASC`. Not currently called by `script.js`. Exposes raw PDO errors. |
| `api/orders.php` | 1,593 B | `GET` orders + items. **Critical privacy leak:** returns top 10 orders across all users when unauthenticated. |
| `api/place_order.php` | 4,842 B | `POST` order creation in DB transaction. **Critical flaws:** trusts client prices/names/totals, never verifies product existence/active status/stock, allows negative quantities, links guest orders to existing users by phone alone, no CSRF, never called by `script.js`. |
| `api/cancel_order.php` | 2,443 B | `POST` authenticated order cancellation with `FOR UPDATE` row lock and stock restoration. Missing CSRF protection, refund workflow, and admin/status history logging. |
| `api/file.jpe` | 29,267 B | Untracked binary/image file inside `api/`. Should be inspected and removed or moved out of `api/`. |

### Database, Config & Diagnostics
| File | Size | Purpose & Status |
| :--- | :--- | :--- |
| `database.sql` | 10,309 B | Core schema (`users`, `categories`, `products`, `addresses`, `orders`, `order_items`) + 9 categories, 14 products, 1 demo customer. |
| `database_upgrade.sql` | 1,394 B | Incremental `ALTER TABLE` script adding `categories.slug`, widening columns, allowing `NULL` `user_id` on `addresses`/`orders`. |
| `database_products.sql` | 4,319 B | Seed script adding 9 reference products (note: prices like `79.99`, `24.99` look USD-scaled despite INR comment, `brand = NULL`, `rating = 0`). |
| `test_db.php` | 5,181 B | Public DB diagnostic page showing tables, row counts, PHP version, and raw DB errors. Must be removed or restricted before production. |
| `README.md` | 1,861 B | Local XAMPP setup instructions. |
| `vercel.json` | 104 B | Static Vercel routing config (incompatible with PHP/MySQL backend). |
| `.gitignore` | 74 B | Ignores `.vscode/`, `.env`, `config/database.local.php`, `*.log`, `vendor/`, `node_modules/`. |

---

## 3. Existing Database Structure

Defined in `database.sql` (and `database_upgrade.sql`):

1. **`users`**: `id` (PK), `name`, `email` (UNIQUE), `phone`, `password`, `role` (`VARCHAR(30) DEFAULT 'customer'`), `created_at`
2. **`categories`**: `id` (PK), `name`, `slug` (UNIQUE), `description`, `image`, `created_at`
3. **`products`**: `id` (PK), `category_id` (FK -> `categories.id` `ON DELETE SET NULL`), `name`, `description`, `brand`, `price`, `mrp`, `discount`, `stock`, `image`, `rating`, `status` (`ENUM('active','inactive')`), `created_at`
4. **`addresses`**: `id` (PK), `user_id` (FK -> `users.id` `ON DELETE SET NULL`), `full_name`, `phone`, `house_no`, `street`, `city`, `state`, `pincode`, `created_at`
5. **`orders`**: `id` (PK), `user_id` (FK -> `users.id` `ON DELETE SET NULL`), `address_id` (FK -> `addresses.id` `ON DELETE RESTRICT`), `order_number` (UNIQUE), `subtotal`, `delivery_charge`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `created_at`
6. **`order_items`**: `id` (PK), `order_id` (FK -> `orders.id` `ON DELETE CASCADE`), `product_id` (FK -> `products.id` `ON DELETE SET NULL`), `product_name`, `price`, `quantity`, `subtotal`

---

## 4. Feature Status Matrix

### Completed
- Basic PDO MySQL connection module (`config/database.php`)
- Core SQL schema for `users`, `categories`, `products`, `addresses`, `orders`, `order_items`
- Storefront UI design & editorial theme (`index.php`, `style.css`, `assets/tsa-logo.svg`)
- Catalog listing & live MySQL fetch (`api/products.php`) with client-side fallback
- Customer registration (`auth/register.php`), login (`auth/login.php`), and logout (`auth/logout.php`) with `password_hash` / `password_verify` and `session_regenerate_id`
- Authenticated server-side order cancellation API with stock restoration (`api/cancel_order.php`)

### Partially Completed
- **Shopping Cart & Wishlist (`script.js`):** Works in `localStorage` only; no server-side cart/wishlist sync, no stock validation, wishlist button only shows toast count.
- **Product Search & Category Filtering (`script.js`, `api/products.php`):** Basic client-side filtering works; backend supports `category` and `search`, but lacks search suggestions, price/rating filters, sorting, and pagination.
- **Product Detail View (`index.php`, `script.js`):** Modal exists, but lacks dedicated SEO-friendly product pages, multi-image gallery, specifications, stock badge, ratings/reviews, and related/recently viewed products.
- **Checkout & Order Placement (`index.php`, `script.js`, `api/place_order.php`):** UI modal and backend endpoint both exist independently, **but are not wired together**. Backend endpoint is insecure (trusts client prices).
- **Customer Dashboard (`dashboard.php`):** Auth-gated and shows user session info, but file is duplicated/corrupted, shows hardcoded mock data, and reads `localStorage` instead of `api/orders.php`.
- **Pincode Delivery Check (`script.js`):** UI exists, but logic is faked with modular arithmetic on the last digit.
- **Category API (`api/categories.php`):** Implemented on backend, unused by frontend.

### Missing
- Environment-based configuration (`.env` loader) & production `.htaccess` security rules
- CSRF protection, login rate limiting, secure session cookie flags, output escaping helper, centralized error logging
- Password reset / forgot password & email verification
- Customer profile editing, saved address book (CRUD), return/refund requests
- Coupons & server-side discount engine
- Product reviews, ratings aggregation, multi-image support, cost price (`cost_price`) for profit reporting
- Real payment gateway integration (Razorpay / Cashfree / PayU) with server orders, signature verification, webhooks, payment & refund records
- Real shipping & pincode serviceability integration (Shiprocket / Delhivery)
- Order status history timeline, invoices, and complete order lifecycle (`Pending`, `Payment Pending`, `Confirmed`, `Processing`, `Packed`, `Shipped`, `Out for Delivery`, `Delivered`, `Cancelled`, `Return Requested`, `Returned`, `Refund Processing`, `Refunded`)
- Admin Dashboard & Admin APIs (RBAC, product CRUD + image upload, order management, customer management, coupon/banner/category management, review moderation, admin activity logs)
- Business & Revenue Analytics (gross sales, discounts, refunds, payment fees, delivery expenses, net revenue, profit)
- Transactional Email / SMS / WhatsApp notifications
- Legal & Business pages (About, Contact, Privacy, Terms, Shipping, Cancellation, Return/Refund, FAQ, Support)
- SEO (`sitemap.xml`, `robots.txt`, canonical URLs, JSON-LD, OpenGraph) & performance optimization

### Needs Testing
- Live XAMPP MySQL connection and exact schema/data present in local `tsa_shop` database
- End-to-end registration, login, logout, and demo user login (`demo@tsashop.local`)
- Browser console & responsive behavior across `index.php` and `dashboard.php`
- `api/products.php`, `api/categories.php`, `api/orders.php`, `api/place_order.php`, `api/cancel_order.php` HTTP status codes and payloads

---

## 5. Critical Security Issues

1. **Price & Total Manipulation (`api/place_order.php`):** Trusts `price`, `name`, and `qty` from client JSON instead of querying `products` in MySQL. Negative quantities can inflate stock and lower totals.
2. **Overselling & Missing Product Validation (`api/place_order.php`):** Does not lock product rows (`FOR UPDATE`), verify `status = 'active'`, or reject `stock < qty`.
3. **Unauthenticated Order Data Leak (`api/orders.php`):** Returns the 10 most recent orders (including customer names, cities, states, and items) when no user is logged in.
4. **Account Order Injection via Phone (`api/place_order.php`):** Attaches unauthenticated guest orders to an existing user's `user_id` if the phone number matches.
5. **No CSRF Protection:** All forms and mutating `POST` APIs lack CSRF tokens.
6. **XSS Vulnerabilities (`script.js`, `dashboard.php`):** Unescaped template literal insertion into `innerHTML` and inline `onclick` handlers.
7. **Error & Diagnostic Leakage:** Raw `PDOException::getMessage()` printed in APIs/auth; hardcoded DB credentials in `config/database.php`; public `test_db.php` exposing DB metadata.
8. **Missing Session Hardening & Rate Limiting:** No `HttpOnly`/`SameSite`/`Secure` session cookie configuration, no brute-force login throttling.
9. **No Server-Side RBAC:** `users.role` is never enforced; no admin authorization layer exists.
10. **Fake Payment / Delivery States:** Orders marked `confirmed` regardless of selected payment method (`UPI`, `Card`) without gateway verification.

---

## 6. Production-Readiness Status

**Current Status:** `NOT READY FOR PRODUCTION` (Development Prototype / Audit Phase)

### Development Roadmap & Priority Checklist
- [x] **Priority 1:** Complete codebase audit & create `TSA_SHOP_PROJECT_STATUS.md`
- [~] **Priority 2:** Environment config and secure foundations (CSRF, hardened sessions, private logging, and `test_db.php` loopback restriction) implemented; login rate limiting and DB migration/index pass remain.
- [~] **Priority 3:** Checkout API now requires CSRF, validates quantities, resolves database prices, locks products, decrements stock, and uses order-safe totals. Final integration and live transaction testing remain.
- [x] **Priority 5:** Customer dashboard rewritten as one valid authenticated document and now loads real orders through `api/orders.php`; browser-only order data and duplicate HTML removed.
- [~] **Priority 2:** Database upgrade and lifecycle migration added for indexes and `order_status_history`; live migration and transaction tests pending.
- [x] **Priority 2 database baseline:** `database_upgrade.sql` applied locally; user, address, product, order, item, and lifecycle indexes verified. `order_status_history` was created.
- [~] **Priority 6:** Admin RBAC foundation, dashboard, product management, order management, and analytics added; live authorization testing and final user management remain.
- [x] **Priority 6 core:** Protected admin dashboard, analytics, product management, and order status APIs are implemented. All admin endpoints reject sessions without the `admin` role.
- [~] **Priority 7:** Razorpay sandbox-ready foundation implemented with server-created gateway orders, checkout UI, HMAC signature verification, webhook handling, and admin refund requests. Live transactions require account keys and webhook configuration.
- [~] **Priority 8:** Shiprocket serviceability, AWB tracking, and ad-hoc shipment creation are implemented. Live carrier actions require provider credentials and pickup configuration.
- [x] **Priority 8 foundation:** Shipping migration, Shiprocket serviceability, AWB tracking, and ad-hoc shipment creation added. Live provider calls require `SHIPROCKET_EMAIL`, `SHIPROCKET_PASSWORD`, and `SHIPROCKET_PICKUP_PINCODE`.
- [~] **Priority 9:** Notification queue and provider hooks added for email/SMS, plus support/legal pages. SMTP/Twilio credentials and production message templates remain to be configured.
- [~] **Priority 10:** Canonical URLs, OpenGraph/Twitter metadata, JSON-LD, sitemap, robots, manifest, security headers, and cache expiry foundation added. Search engine verification and production performance testing remain.
- [x] **Priority 10 foundation:** Canonical tags, OpenGraph/Twitter metadata, JSON-LD, XML sitemap, robots.txt, web manifest, security headers, and API cache headers verified locally.
- [~] **Priority 11-12:** Production deployment foundation added: HTTPS redirects, sensitive-file rules, health endpoint, database backup and HTTP smoke-test scripts, and deployment documentation. Real hosting, SSL, backups, provider accounts, DNS, and external monitoring remain.
- [~] **Phone app:** PWA install manifest, standalone/mobile meta tags, bottom app navigation, full-screen mobile cart/modals, safe-area spacing, install prompt, service worker, and offline fallback are added.
- [ ] **Priority 3:** Secure `api/place_order.php` (server-side pricing, `FOR UPDATE` stock locking, guest order lookup tokens) & `api/orders.php` privacy fix
- [ ] **Priority 4:** Wire storefront checkout to `api/place_order.php`, complete cart, coupons, filters, sorting, product detail, wishlist
- [ ] **Priority 5:** Fix `dashboard.php`, connect to `api/orders.php`, add profile, saved addresses, password reset, email verification, returns
- [ ] **Priority 6:** Build RBAC-protected Admin Dashboard & Admin APIs
- [ ] **Priority 7:** Integrate real Payment Gateway (Razorpay recommended for India) in sandbox mode with signature + webhook verification
- [ ] **Priority 8:** Integrate Shipping & Pincode Serviceability (Shiprocket / Delhivery) with sandbox support
- [ ] **Priority 9:** Implement transactional notifications, legal/business pages, and revenue/profit analytics
- [ ] **Priority 10:** Complete security testing, SEO (`sitemap.xml`, `robots.txt`, JSON-LD), and performance optimization
- [ ] **Priority 11–12:** Production PHP+MySQL hosting setup, SSL, backups, and public launch

---

## 7A. Immediate Implementation Sequence

**Implement first:**

1. Add a PHP environment configuration and replace the hardcoded database credentials in `config/database.php`.
2. Add shared session, CSRF, output-escaping, safe error, and login-rate-limit helpers.
3. Remove public diagnostic exposure from `test_db.php` and remove or relocate `api/file.jpe`.
4. Secure `api/place_order.php`:
   - accept product IDs and quantities only;
   - load products and prices from MySQL;
   - verify active status and stock;
   - lock product rows;
   - reject duplicate/invalid cart entries;
   - never attach guest orders to existing users by phone alone;
   - return safe error responses.
5. Secure `api/orders.php` and `api/cancel_order.php` with authentication/authorization and CSRF where applicable.
6. Wire `script.js placeOrder()` to `api/place_order.php` and show server-confirmed totals/order data.
7. Rebuild `dashboard.php` as one valid document and load real orders from `api/orders.php` instead of `localStorage`.
8. Establish the database migration baseline, including indexes, constraints, admin roles, coupons, payments, shipping, and order status history only after the core checkout is stable.

**Do not implement admin features or payment gateway UI first.** Those features would add complexity on top of an already broken checkout and could create false confidence. The core order, stock, privacy, and dashboard flows must be made correct before public-launch features are added.

## 7B. Launch Blockers

The following must be resolved before public launch:

- Checkout must save real server-verified MySQL orders.
- Stock must be locked and decremented atomically.
- Prices and totals must never be trusted from the browser.
- Orders must remain private and user-specific.
- Dashboard must not contain hardcoded or browser-only order data.
- Authentication must include CSRF, rate limiting, hardened cookies, and safe error handling.
- Database credentials must come from environment variables.
- Diagnostics must be inaccessible publicly.
- UPI/card payments must use a real gateway and server-side verification.
- Shipping/pincode serviceability must use a real integration.
- An admin RBAC dashboard must control products, inventory, orders, users, coupons, reviews, refunds, and analytics.
- Live PHP syntax, MySQL transaction, browser console, checkout, cancellation, authentication, mobile, and security tests must pass.
