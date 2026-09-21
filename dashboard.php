<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: auth/login.php");
    exit;
}

$userId = $_SESSION["user_id"];
$userName = $_SESSION["user_name"] ?? "Customer";
$userEmail = $_SESSION["user_email"] ?? "";
$userRole = $_SESSION["user_role"] ?? "customer";

$initials = "U";
if (!empty($userName)) {
    $parts = preg_split('/\s+/', trim($userName));
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (isset($parts[1])) {
        $initials .= strtoupper(substr($parts[1], 0, 1));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TSA — Personal Command Center</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #050816;
            --bg-2: #0b1120;
            --panel: rgba(15, 23, 42, 0.7);
            --panel-soft: rgba(10, 14, 25, 0.58);
            --line: rgba(148, 163, 184, 0.16);
            --primary: #66a6ff;
            --primary-2: #7c5cff;
            --accent: #3dd9c4;
            --text: #f8fafc;
            --text-soft: #c7d2e6;
            --muted: #9aaed0;
            --success: #31d0aa;
            --shadow: 0 22px 48px rgba(3, 7, 18, 0.28);
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(102, 166, 255, 0.18), transparent 20%),
                radial-gradient(circle at 80% 18%, rgba(124, 92, 255, 0.18), transparent 22%),
                linear-gradient(180deg, var(--bg) 0%, var(--bg-2) 100%);
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(10, 14, 25, 0.72);
            backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--line);
        }

        .nav-container {
            max-width: 1360px;
            margin: 0 auto;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -0.06em;
        }

        .logo-mark {
            width: 34px;
            height: 34px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(102,166,255,0.2), rgba(124,92,255,0.18));
            border: 1px solid rgba(102,166,255,0.38);
            color: #fff;
            font-weight: 900;
        }

        .logo-mark b { color: #fff; }
        .logo-mark i { color: #f8d87d; font-style: normal; }
        .logo-word span { color: #f8d87d; }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-btn {
            min-height: 42px;
            padding: 0 16px;
            border-radius: 14px;
            border: 1px solid var(--line);
            background: rgba(15, 23, 42, 0.56);
            color: var(--text);
            font-weight: 600;
            transition: transform 0.18s ease;
        }

        .nav-btn:hover { transform: translateY(-1px); }
        .nav-btn-logout {
            background: rgba(255, 94, 125, 0.12);
            border-color: rgba(255, 94, 125, 0.28);
        }

        .content-wrap {
            max-width: 1360px;
            margin: 36px auto;
            padding: 0 24px 60px;
        }

        .dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 22px;
        }

        .dashboard-header h1 {
            margin: 0;
            font-size: clamp(2.2rem, 4vw, 4rem);
            line-height: 1;
            letter-spacing: -0.06em;
        }

        .dashboard-header p {
            margin: 10px 0 0;
            color: var(--text-soft);
        }

        .profile-chip {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 18px;
            border-radius: 18px;
            background: rgba(15, 23, 42, 0.7);
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
        }

        .profile-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--primary), var(--primary-2));
            font-weight: 800;
            box-shadow: 0 0 26px rgba(102, 166, 255, 0.4);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 310px 1fr;
            gap: 22px;
        }

        .card {
            background: rgba(15, 23, 42, 0.66);
            border: 1px solid var(--line);
            border-radius: 24px;
            box-shadow: var(--shadow);
        }

        .profile-card {
            padding: 22px;
            overflow: hidden;
            position: relative;
        }

        .profile-card::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at top, rgba(102,166,255,0.18), transparent 35%);
            pointer-events: none;
        }

        .avatar-ring {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            margin: 0 auto 18px;
            background: conic-gradient(from 0deg, rgba(102,166,255,0.5), rgba(124,92,255,0.5), rgba(61,217,196,0.5), rgba(102,166,255,0.5));
            animation: spin 8s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .avatar-core {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, var(--primary), var(--primary-2));
            font-size: 1.7rem;
            font-weight: 900;
        }

        .user-name {
            text-align: center;
            margin: 0;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .user-email {
            margin-top: 8px;
            text-align: center;
            color: var(--text-soft);
            font-size: 0.85rem;
        }

        .role-badge {
            margin-top: 12px;
            display: inline-flex;
            justify-content: center;
            width: 100%;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(61,217,196,0.12);
            border: 1px solid rgba(61,217,196,0.2);
            color: #aaf7e8;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .profile-meta {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid rgba(148,163,184,0.12);
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            margin-top: 12px;
            color: var(--text-soft);
            font-size: 0.82rem;
        }

        .meta-row strong { color: var(--text); }

        .main-panel {
            display: grid;
            gap: 22px;
        }

        .overview-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .stat-card {
            padding: 22px 18px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: "";
            position: absolute;
            inset: -30% auto auto -10%;
            width: 120px;
            height: 120px;
            background: radial-gradient(circle, rgba(102,166,255,0.22), transparent 65%);
        }

        .stat-card h3 {
            margin: 0;
            font-size: 0.74rem;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .stat-card .value {
            margin-top: 16px;
            font-size: clamp(1.8rem, 2vw, 2.6rem);
            font-weight: 800;
            letter-spacing: -0.06em;
        }

        .stat-card .hint {
            margin-top: 8px;
            font-size: 0.8rem;
            color: var(--text-soft);
        }

        .panel-card {
            padding: 22px 20px;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.2rem;
            letter-spacing: -0.04em;
        }

        .section-header a {
            color: #9ed6ff;
            font-size: 0.8rem;
            font-weight: 700;
        }

        .timeline {
            display: grid;
            gap: 16px;
            margin-top: 8px;
        }

        .timeline-item {
            display: grid;
            grid-template-columns: 18px 1fr auto;
            gap: 12px;
            align-items: center;
            padding: 8px 0;
            color: #dfe9ff;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: linear-gradient(135deg, #61d0cf, #66a6ff);
            box-shadow: 0 0 12px rgba(102,166,255,0.55);
        }

        .timeline-item.pending .dot {
            background: rgba(148,163,184,0.2);
            box-shadow: none;
        }

        .timeline-body strong { display: block; }
        .timeline-body small { color: var(--muted); }

        .status-pill {
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(61,217,196,0.12);
            border: 1px solid rgba(61,217,196,0.18);
            color: #aaf7e8;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .recommendations {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 16px;
        }

        .mini-product {
            display: flex;
            gap: 12px;
            padding: 12px;
            border-radius: 18px;
            border: 1px solid rgba(148,163,184,0.12);
            background: rgba(10,14,25,0.38);
        }

        .mini-product img {
            width: 88px;
            height: 88px;
            object-fit: cover;
            border-radius: 14px;
        }

        .mini-product h4 {
            margin: 0 0 8px;
            font-size: 1rem;
        }

        .mini-product p {
            margin: 0;
            color: var(--text-soft);
            font-size: 0.82rem;
        }

        .mini-product .meta {
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .mini-product .price {
            color: var(--text);
            font-weight: 800;
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 16px;
        }

        .chart-box {
            height: 220px;
            border-radius: 18px;
            display: flex;
            align-items: end;
            gap: 16px;
            padding: 18px 18px 8px;
            border: 1px solid rgba(148,163,184,0.12);
            background: linear-gradient(180deg, rgba(15,23,42,0.55), rgba(10,14,25,0.7));
        }

        .bar {
            flex: 1;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(180deg, #66a6ff, #7c5cff);
            box-shadow: 0 10px 26px rgba(102,166,255,0.26);
        }

        .spend-metrics {
            display: grid;
            gap: 12px;
        }

        .metric {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(10,14,25,0.38);
            border: 1px solid rgba(148,163,184,0.12);
        }

        .metric small { color: var(--muted); }
        .metric strong { font-size: 1rem; }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            gap: 16px;
        }

        .wishlist-item {
            padding: 12px;
            border: 1px solid rgba(148,163,184,0.12);
            border-radius: 18px;
            background: rgba(10,14,25,0.38);
        }

        .wishlist-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 14px;
        }

        .wishlist-item h4 {
            margin: 12px 0 8px;
            font-size: 1rem;
        }

        .wishlist-item .cta-row {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .wishlist-item button {
            flex: 1;
            min-height: 38px;
            border-radius: 12px;
            background: rgba(102,166,255,0.12);
            color: #fff;
            font-weight: 700;
            border: 0;
        }

        .rewards-box {
            display: grid;
            grid-template-columns: 170px 1fr;
            gap: 18px;
            align-items: center;
        }

        .progress-ring {
            width: 170px;
            height: 170px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: conic-gradient(#66a6ff 0 76%, rgba(148,163,184,0.12) 76% 100%);
            position: relative;
        }

        .progress-ring::before {
            content: "";
            position: absolute;
            inset: 16px;
            border-radius: 50%;
            background: rgba(10,14,25,0.9);
        }

        .progress-ring strong {
            position: relative;
            z-index: 1;
            font-size: 1.7rem;
            letter-spacing: -0.06em;
        }

        .reward-copy h2 {
            margin: 0 0 10px;
            font-size: clamp(2rem, 2.2vw, 2.8rem);
            letter-spacing: -0.06em;
        }

        .reward-copy p {
            margin: 0;
            color: var(--text-soft);
        }

        @media (max-width: 1100px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .overview-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .analytics-grid { grid-template-columns: 1fr; }
            .wishlist-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
        }

        @media (max-width: 760px) {
            .nav-container { flex-wrap: wrap; }
            .nav-links { margin-left: auto; }
            .dashboard-header { flex-direction: column; align-items: flex-start; }
            .overview-grid, .recommendations, .wishlist-grid { grid-template-columns: 1fr; }
            .rewards-box { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="nav-container">
            <a class="logo" href="index.php" aria-label="TSA home">
                <span class="logo-mark"><b>T</b><i>S</i></span>
                <span class="logo-word">TSA<span>.</span></span>
            </a>
            <div class="nav-links">
                <a class="nav-btn" href="index.php">Store</a>
                <a class="nav-btn" href="#orders">Orders</a>
                <a class="nav-btn" href="#wishlist">Wishlist</a>
                <a class="nav-btn nav-btn-logout" href="auth/logout.php">Logout</a>
            </div>
        </div>
    </header>

    <div class="content-wrap">
        <div class="dashboard-header">
            <div>
                <h1>Good evening, <?php echo htmlspecialchars($userName); ?>.</h1>
                <p>Here’s what’s happening with your shopping world.</p>
            </div>
            <div class="profile-chip">
                <div class="profile-avatar"><?php echo htmlspecialchars($initials); ?></div>
                <div>
                    <div style="font-weight:800;">Premium Access</div>
                    <div style="color:#c7d2e6; font-size:0.8rem;">Member since 2025</div>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <aside class="card profile-card">
                <div class="avatar-ring"><div class="avatar-core"><?php echo htmlspecialchars($initials); ?></div></div>
                <h2 class="user-name"><?php echo htmlspecialchars($userName); ?></h2>
                <div class="user-email"><?php echo htmlspecialchars($userEmail ?: 'alex@tsa.future'); ?></div>
                <div class="role-badge"><?php echo htmlspecialchars(strtoupper($userRole)); ?></div>

                <div class="profile-meta">
                    <div class="meta-row"><span>Orders</span><strong>12 Active</strong></div>
                    <div class="meta-row"><span>Wishlist</span><strong>24 Items</strong></div>
                    <div class="meta-row"><span>Rewards</span><strong>8,420 Points</strong></div>
                    <div class="meta-row"><span>Saved</span><strong>₹12,450</strong></div>
                </div>
            </aside>

            <div class="main-panel">
                <div class="overview-grid">
                    <div class="card stat-card">
                        <h3>Orders</h3>
                        <div class="value">12</div>
                        <div class="hint">Active orders</div>
                    </div>
                    <div class="card stat-card">
                        <h3>Wishlist</h3>
                        <div class="value">24</div>
                        <div class="hint">Saved products</div>
                    </div>
                    <div class="card stat-card">
                        <h3>Rewards</h3>
                        <div class="value">8,420</div>
                        <div class="hint">Current points</div>
                    </div>
                    <div class="card stat-card">
                        <h3>Saved</h3>
                        <div class="value">₹12.4K</div>
                        <div class="hint">This year</div>
                    </div>
                </div>

                <div class="card panel-card" id="orders">
                    <div class="section-header">
                        <h2>Recent Orders</h2>
                        <a href="index.php">Track all</a>
                    </div>
                    <div class="timeline">
                        <div class="timeline-item">
                            <span class="dot"></span>
                            <div class="timeline-body">
                                <strong>Order #NX-2048</strong>
                                <small>Order Confirmed</small>
                            </div>
                            <span class="status-pill">Packed</span>
                        </div>
                        <div class="timeline-item">
                            <span class="dot"></span>
                            <div class="timeline-body">
                                <strong>Order #NX-1889</strong>
                                <small>Out for Delivery</small>
                            </div>
                            <span class="status-pill">ETA 2h</span>
                        </div>
                        <div class="timeline-item pending">
                            <span class="dot"></span>
                            <div class="timeline-body">
                                <strong>Order #NX-1764</strong>
                                <small>Delivered</small>
                            </div>
                            <span class="status-pill">Done</span>
                        </div>
                    </div>
                </div>

                <div class="card panel-card">
                    <div class="section-header">
                        <h2>Picked for You</h2>
                        <a href="index.php">Explore AI</a>
                    </div>
                    <div class="recommendations">
                        <article class="mini-product">
                            <img src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80" alt="Minimal sneaker">
                            <div style="flex:1;">
                                <h4>Minimal Runner X</h4>
                                <p>Because you viewed minimalist sneakers.</p>
                                <div class="meta">
                                    <span class="price">₹4,499</span>
                                    <span>4.9 ★</span>
                                </div>
                            </div>
                        </article>
                        <article class="mini-product">
                            <img src="https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=800&q=80" alt="Smart device">
                            <div style="flex:1;">
                                <h4>Halo Mini Pro</h4>
                                <p>For your premium home desk setup.</p>
                                <div class="meta">
                                    <span class="price">₹79,999</span>
                                    <span>4.8 ★</span>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>

                <div class="card panel-card">
                    <div class="section-header">
                        <h2>Personal Analytics</h2>
                        <a href="#">This month</a>
                    </div>
                    <div class="analytics-grid">
                        <div class="chart-box">
                            <div class="bar" style="height:44%;"></div>
                            <div class="bar" style="height:58%;"></div>
                            <div class="bar" style="height:76%;"></div>
                            <div class="bar" style="height:68%;"></div>
                            <div class="bar" style="height:88%;"></div>
                            <div class="bar" style="height:96%;"></div>
                        </div>
                        <div class="spend-metrics">
                            <div class="metric"><small>Monthly spend</small><strong>₹24.6K</strong></div>
                            <div class="metric"><small>Top categories</small><strong>Tech, Style</strong></div>
                            <div class="metric"><small>Saved</small><strong>₹8.2K</strong></div>
                            <div class="metric"><small>Purchase rhythm</small><strong>Every 11 days</strong></div>
                        </div>
                    </div>
                </div>

                <div class="card panel-card" id="wishlist">
                    <div class="section-header">
                        <h2>Wishlist</h2>
                        <a href="index.php">Manage</a>
                    </div>
                    <div class="wishlist-grid">
                        <article class="wishlist-item">
                            <img src="https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80" alt="Sneakers">
                            <h4>Velocity Runner</h4>
                            <div class="meta"><span>4.9 ★</span><span class="price">₹4,299</span></div>
                            <div class="cta-row"><button>Add to cart</button><button style="background:rgba(148,163,184,0.08);">Remove</button></div>
                        </article>
                        <article class="wishlist-item">
                            <img src="https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=800&q=80" alt="Desk setup">
                            <h4>Studio Set</h4>
                            <div class="meta"><span>4.8 ★</span><span class="price">₹18,999</span></div>
                            <div class="cta-row"><button>Add to cart</button><button style="background:rgba(148,163,184,0.08);">Remove</button></div>
                        </article>
                        <article class="wishlist-item">
                            <img src="https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=800&q=80" alt="smartphone">
                            <h4>Nova X</h4>
                            <div class="meta"><span>4.9 ★</span><span class="price">₹49,999</span></div>
                            <div class="cta-row"><button>Add to cart</button><button style="background:rgba(148,163,184,0.08);">Remove</button></div>
                        </article>
                    </div>
                </div>

                <div class="card panel-card">
                    <div class="section-header">
                        <h2>Rewards</h2>
                        <a href="#">Claim next reward</a>
                    </div>
                    <div class="rewards-box">
                        <div class="progress-ring"><strong>84%</strong></div>
                        <div class="reward-copy">
                            <h2>8,420 POINTS</h2>
                            <p>1,580 points until your next reward.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
        .order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            font-size: 13px;
        }
        .order-total { font-size: 15px; font-weight: 800; color: #0f172a; }
        .cancel-order {
            margin-top: 14px;
            min-height: 40px;
            padding: 8px 14px;
            border: 1px solid #b42318;
            background: transparent;
            color: #b42318;
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease, color .2s ease;
        }
        .cancel-order:hover { background: #b42318; color: #fff; }
        .cancel-order:disabled { opacity: .6; cursor: wait; }

        .empty-orders {
            text-align: center;
            padding: 48px 20px;
            color: #64748b;
        }
        .empty-icon {
            font-size: 44px;
            margin-bottom: 12px;
        }
        .btn-shop {
            display: inline-block;
            background: #2874f0;
            color: white;
            text-decoration: none;
            padding: 10px 22px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            margin-top: 16px;
            transition: background 0.2s ease;
        }
        .btn-shop:hover { background: #1c5ecc; }

        /* Footer */
        footer {
            background: #1e293b;
            color: #94a3b8;
            text-align: center;
            padding: 20px;
            font-size: 12px;
            margin-top: auto;
        }

        @media (max-width: 860px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="nav-container">
            <a href="index.php" class="logo">TSA<span>.</span><small>Shop</small></a>
            <div class="nav-links">
                <a href="index.php" class="nav-btn">🛒 Storefront</a>
                <a href="auth/logout.php" class="nav-btn nav-btn-logout">Logout</a>
            </div>
        </div>
    </header>

    <main class="content-wrap">
        <div class="dashboard-grid">
            <!-- Sidebar: User Profile -->
            <div class="card profile-card">
                <div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
                <h2 class="user-name"><?php echo htmlspecialchars($userName); ?></h2>
                <div class="user-email"><?php echo htmlspecialchars($userEmail); ?></div>
                <span class="role-badge"><?php echo htmlspecialchars($userRole); ?></span>

                <div class="profile-meta">
                    <div class="meta-row">
                        <span class="meta-label">Account ID:</span>
                        <span class="meta-val">#<?php echo htmlspecialchars($userId); ?></span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Security:</span>
                        <span class="meta-val" style="color:#16a34a;">Password Protected</span>
                    </div>
                    <div class="meta-row">
                        <span class="meta-label">Status:</span>
                        <span class="meta-val">Active Customer</span>
                    </div>
                </div>

                <a href="index.php" class="btn-shop" style="display:block;margin-top:20px;">Explore Store Deals</a>
            </div>

            <!-- Main: Recent Orders -->
            <div class="card">
                <div class="section-header">
                    <h3 class="section-title">My Orders & Purchases</h3>
                    <span id="orderCountBadge" style="font-size:12px;font-weight:600;color:#64748b;">Loading...</span>
                </div>

                <div id="ordersContainer">
                    <div class="empty-orders">
                        <div class="empty-icon">📦</div>
                        <h3>Scanning for recent orders...</h3>
                        <p>Orders placed during your session will appear right here.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        © 2026 TSA Shop — Customer Account Center
    </footer>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const container = document.getElementById("ordersContainer");
            const countBadge = document.getElementById("orderCountBadge");

            // Retrieve order list from localStorage
            let orders = [];
            try {
                // First check array of orders
                const savedOrders = JSON.parse(localStorage.getItem("tsa_orders") || "[]");
                if (Array.isArray(savedOrders) && savedOrders.length > 0) {
                    orders = savedOrders;
                } else {
                    // Fallback to single tsaLastOrder if present
                    const single = JSON.parse(localStorage.getItem("tsaLastOrder") || "null");
                    if (single && single.id) {
                        orders = [single];
                    }
                }
            } catch(e) {
                orders = [];
            }

            if (!orders.length) {
                countBadge.textContent = "0 Orders";
                container.innerHTML = `
                    <div class="empty-orders">
                        <div class="empty-icon">🛍️</div>
                        <h3>No orders found</h3>
                        <p>You haven't placed any orders yet. Discover our top deals and exclusive offers!</p>
                        <a href="index.php" class="btn-shop">Start Shopping Now</a>
                    </div>
                `;
                return;
            }

            countBadge.textContent = `${orders.length} Order${orders.length > 1 ? 's' : ''}`;

            // Render orders reverse-chronologically
            const reversed = [...orders].reverse();
            container.innerHTML = reversed.map(order => {
                const itemsHtml = Array.isArray(order.items) ? order.items.map(item => `
                    <div class="order-item-row">
                        <img src="${item.img || ''}" alt="${item.name || 'Product'}" class="order-item-img" onerror="this.src='https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=120&q=80'">
                        <div class="order-item-details">
                            <div class="order-item-name">${item.name || 'Item'}</div>
                            <div class="order-item-qty">Qty: ${item.qty || 1} • ₹${Number(item.price || 0).toLocaleString('en-IN')} each</div>
                        </div>
                        <div class="order-item-price">₹${(Number(item.price || 0) * Number(item.qty || 1)).toLocaleString('en-IN')}</div>
                    </div>
                `).join('') : '<p style="font-size:12px;color:#64748b;">Order details recorded</p>';

                const status = String(order.status || order.order_status || 'confirmed').toLowerCase();
                const canCancel = ['pending', 'confirmed', 'processing'].includes(status);
                const statusLabel = status === 'cancelled' ? 'Cancelled' : status === 'delivered' ? 'Delivered' : 'Confirmed';

                return `
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-id">Order #${order.id || 'TSA-ORDER'}</span>
                                <div class="order-date">Expected Delivery: ${order.date || '3-5 business days'}</div>
                            </div>
                            <div>
                                <span class="order-status ${status === 'cancelled' ? 'cancelled' : ''}">${statusLabel}</span>
                            </div>
                        </div>
                        <div class="order-items">
                            ${itemsHtml}
                        </div>
                        <div class="order-footer">
                            <span>Payment: <b>${order.payment || 'Cash on Delivery'}</b></span>
                            <span class="order-total">Total: ₹${Number(order.total || 0).toLocaleString('en-IN')}</span>
                        </div>
                        ${canCancel ? `<button class="cancel-order" type="button" data-order-id="${order.id || ''}">Cancel Order</button>` : ''}
                    </div>
                `;
            }).join('');

            container.querySelectorAll('.cancel-order').forEach(button => {
                button.addEventListener('click', () => cancelOrder(button.dataset.orderId));
            });

            async function cancelOrder(orderId) {
                const order = orders.find(item => String(item.id) === String(orderId));
                if (!order || !window.confirm('Cancel this order?')) return;

                buttonState(orderId, true);
                try {
                    if (Number.isInteger(Number(orderId))) {
                        const response = await fetch('api/cancel_order.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({order_id: Number(orderId)})
                        });
                        const result = await response.json();
                        if (!result.success) throw new Error(result.message || 'Cancellation failed.');
                    }

                    order.status = 'cancelled';
                    order.order_status = 'cancelled';
                    localStorage.setItem('tsa_orders', JSON.stringify(orders));
                    localStorage.setItem('tsaLastOrder', JSON.stringify(order));
                    location.reload();
                } catch (error) {
                    buttonState(orderId, false);
                    window.alert(error.message || 'Unable to cancel this order.');
                }
            }

            function buttonState(orderId, disabled) {
                const button = container.querySelector(`[data-order-id="${CSS.escape(String(orderId))}"]`);
                if (button) {
                    button.disabled = disabled;
                    button.textContent = disabled ? 'Cancelling...' : 'Cancel Order';
                }
            }
        });
    </script>
</body>
</html>