<?php
session_start();
require 'db.php';

if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_role'] ?? '') !== 'admin'
) {
    header("Location: admin_login.html");
    exit();
}

$adminId = (int)$_SESSION['admin_id'];

$dateRange = $_GET['date_range'] ?? '6months';
$allowedDateRanges = ['30days', '6months', '12months', 'all'];
if (!in_array($dateRange, $allowedDateRanges, true)) $dateRange = '6months';

$orderStatus = $_GET['order_status'] ?? 'all';
$allowedStatuses = ['all', 'Pending', 'Processing', 'Completed', 'Cancelled'];
if (!in_array($orderStatus, $allowedStatuses, true)) $orderStatus = 'all';

$dateCondition = '';
switch ($dateRange) {
    case '30days':   $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"; break;
    case '6months':  $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)"; break;
    case '12months': $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)"; break;
    case 'all':      $dateCondition = ''; break;
}

$statusCondition = ($orderStatus !== 'all')
    ? " AND o.status = " . $pdo->quote($orderStatus)
    : '';

try {
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(oi.qty * oi.unit_price), 0)
        FROM order_items oi
        INNER JOIN orders o   ON oi.order_id = o.id
        INNER JOIN products p ON oi.product_id = p.id
        WHERE p.admin_id = ?
        $dateCondition
        $statusCondition
    ");
    $stmt->execute([$adminId]);
    $totalSales = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT o.id)
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        INNER JOIN products p     ON oi.product_id = p.id
        WHERE p.admin_id = ?
        $dateCondition
        $statusCondition
    ");
    $stmt->execute([$adminId]);
    $totalOrders = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT u.id)
        FROM users u
        INNER JOIN orders o       ON o.user_id = u.id
        INNER JOIN order_items oi ON oi.order_id = o.id
        INNER JOIN products p     ON oi.product_id = p.id
        WHERE u.role = 'customer' AND p.admin_id = ?
    ");
    $stmt->execute([$adminId]);
    $totalMembers = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE admin_id = ?");
    $stmt->execute([$adminId]);
    $totalProducts = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT name AS product_name, category AS category_name, stock
        FROM products
        WHERE stock <= 5 AND admin_id = ?
        ORDER BY stock ASC
        LIMIT 10
    ");
    $stmt->execute([$adminId]);
    $lowStock = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(o.created_at, '%Y-%m') AS month_key,
            DATE_FORMAT(o.created_at, '%b %Y') AS month_label,
            SUM(oi.qty * oi.unit_price) AS total_sales
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        INNER JOIN products p     ON oi.product_id = p.id
        WHERE p.admin_id = ?
        $dateCondition
        $statusCondition
        GROUP BY month_key, month_label
        ORDER BY month_key ASC
    ");
    $stmt->execute([$adminId]);
    $salesData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(p.category, 'Uncategorized') AS category_name,
            SUM(oi.qty * oi.unit_price) AS total_sales
        FROM order_items oi
        INNER JOIN orders o   ON oi.order_id = o.id
        INNER JOIN products p ON oi.product_id = p.id
        WHERE p.admin_id = ?
        $dateCondition
        $statusCondition
        GROUP BY p.category
        ORDER BY total_sales DESC
    ");
    $stmt->execute([$adminId]);
    $categoryData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT o.status, COUNT(DISTINCT o.id) AS total
        FROM orders o
        INNER JOIN order_items oi ON oi.order_id = o.id
        INNER JOIN products p     ON oi.product_id = p.id
        WHERE p.admin_id = ?
        $dateCondition
        $statusCondition
        GROUP BY o.status
        ORDER BY o.status ASC
    ");
    $stmt->execute([$adminId]);
    $orderStatusData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $dashboardData = [
        'sales'      => $salesData,
        'categories' => $categoryData,
        'orders'     => $orderStatusData
    ];

} catch (PDOException $e) {
    die("Dashboard Error: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Sarawak Crafts</title>

    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f5f9;
            color: #1a1a1a;
        }
        .dashboard-container { display: flex; min-height: 100vh; }

        .sidebar {
            width: 240px;
            background: #174638;
            color: #fff;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
        }
        .sidebar .logo h2 { margin: 0; font-size: 1.2rem; }
        .sidebar .logo p { margin: 4px 0 20px; font-size: .8rem; color: #b8d0c6; }
        .sidebar nav { display: flex; flex-direction: column; gap: 6px; }
        .sidebar nav a {
            color: #fff;
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: .95rem;
        }
        .sidebar nav a:hover, .sidebar nav a.active { background: #205b49; }
        .sidebar-bottom { margin-top: auto; }
        .sidebar-bottom a {
            display: block;
            text-align: center;
            padding: 10px;
            background: #e74c3c;
            color: #fff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }

        .main-content { flex: 1; padding: 28px; min-width: 0; }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .topbar h1 { margin: 0; color: #174638; }
        .topbar p  { margin: 4px 0 0; color: #777; font-size: .9rem; }
        .admin-profile {
            background: #fff;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: .9rem;
            border: 1px solid #e5e7eb;
        }

        .dashboard-filters {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 22px;
            padding: 18px;
            background: #fff;
            border-radius: 10px;
        }
        .dashboard-filters .filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 190px;
        }
        .dashboard-filters label { font-size: 13px; font-weight: 600; color: #34443d; }
        .dashboard-filters select {
            padding: 10px 12px;
            border: 1px solid #d8dfdb;
            border-radius: 7px;
            background: #fff;
            font-size: 14px;
        }
        .dashboard-filters button,
        .dashboard-filters .reset-filter {
            display: inline-block;
            padding: 10px 16px;
            border: 0;
            border-radius: 7px;
            background: #286c55;
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }
        .dashboard-filters .reset-filter { background: #e9eeeb; color: #34443d; }
        .filter-note { margin: -8px 0 18px; color: #69766f; font-size: 13px; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 22px;
        }
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }
        .stat-card p { margin: 0 0 6px; color: #777; font-size: .85rem; }
        .stat-card h2 { margin: 0 0 6px; color: #174638; font-size: 1.5rem; }
        .stat-card span { font-size: .8rem; color: #999; }

        .content-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
            margin-bottom: 22px;
            overflow-x: auto;
        }
        .content-card h2 { margin: 0 0 14px; font-size: 1.05rem; color: #174638; }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 14px;
        }
        .section-heading h2 { margin: 0; }
        .section-heading span { font-size: .85rem; color: #777; }

        table { width: 100%; border-collapse: collapse; }
        th, td {
            text-align: left;
            padding: 10px 8px;
            border-bottom: 1px solid #eee;
            font-size: .92rem;
        }
        th { color: #555; font-weight: 600; }

        .status.low {
            display: inline-block;
            background: #ffe5e5;
            color: #b00020;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: .78rem;
            font-weight: 600;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
        }
        .chart-empty { color: #7a8580; text-align: center; padding: 20px 8px; font-size: 14px; }

        /* =========================================
           MOBILE VIEW — SAMA SEPERTI admin_orders
           Sidebar jadi barisan atas (horizontal)
           ========================================= */
        @media (max-width: 900px) {
            .dashboard-container { flex-direction: column; }
            .sidebar { width: 100%; padding: 14px 16px; }
            .sidebar .logo { display: none; }

            .sidebar nav {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 6px;
            }
            .sidebar nav a {
                padding: 8px 12px;
                font-size: .88rem;
            }

            .sidebar-bottom { margin-top: 10px; }
            .sidebar-bottom a { padding: 8px; font-size: .88rem; }

            .main-content { padding: 18px; }

            .topbar { flex-direction: column; align-items: flex-start; gap: 10px; }

            .dashboard-filters { padding: 14px; }
            .dashboard-filters .filter-group { min-width: 100%; }

            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 14px; }
            .stat-card h2 { font-size: 1.25rem; }

            .content-card { padding: 14px; }
            .section-heading { flex-direction: column; align-items: flex-start; gap: 4px; }

            .charts-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="logo">
            <h2>Sarawak Crafts</h2>
            <p>Administration Panel</p>
        </div>
        <nav>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="admin_products.php">Products</a>
            <a href="admin_members.php">Members</a>
            <a href="admin_orders.php">Orders</a>
            <a href="audit_logs.php">Audit Logs</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="logout.php">Logout</a>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Welcome, <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></p>
            </div>
            <div class="admin-profile">Administrator</div>
        </header>

        <form method="GET" action="admin_dashboard.php" class="dashboard-filters">
            <div class="filter-group">
                <label for="date_range">Date Range</label>
                <select name="date_range" id="date_range">
                    <option value="30days"   <?= $dateRange === '30days'   ? 'selected' : '' ?>>Last 30 Days</option>
                    <option value="6months"  <?= $dateRange === '6months'  ? 'selected' : '' ?>>Last 6 Months</option>
                    <option value="12months" <?= $dateRange === '12months' ? 'selected' : '' ?>>Last 12 Months</option>
                    <option value="all"      <?= $dateRange === 'all'      ? 'selected' : '' ?>>All Time</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="order_status">Order Status</label>
                <select name="order_status" id="order_status">
                    <option value="all"        <?= $orderStatus === 'all'        ? 'selected' : '' ?>>All Statuses</option>
                    <option value="Pending"    <?= $orderStatus === 'Pending'    ? 'selected' : '' ?>>Pending</option>
                    <option value="Processing" <?= $orderStatus === 'Processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="Completed"  <?= $orderStatus === 'Completed'  ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled"  <?= $orderStatus === 'Cancelled'  ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>

            <button type="submit">Apply Filters</button>
            <a href="admin_dashboard.php" class="reset-filter">Reset</a>
        </form>

        <p class="filter-note">
            Date range and order status filters apply to sales, transactions and charts.
            Member and product totals show current account and inventory information.
        </p>

        <section class="stats-grid">
            <div class="stat-card">
                <p>Total Sales</p>
                <h2>RM <?= number_format($totalSales, 2) ?></h2>
                <span>Order totals for selected filters</span>
            </div>
            <div class="stat-card">
                <p>Transactions</p>
                <h2><?= (int)$totalOrders ?></h2>
                <span>Orders matching selected filters</span>
            </div>
            <div class="stat-card">
                <p>Total Members</p>
                <h2><?= (int)$totalMembers ?></h2>
                <span>Registered customer accounts</span>
            </div>
            <div class="stat-card">
                <p>Total Products</p>
                <h2><?= (int)$totalProducts ?></h2>
                <span>All registered products</span>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Low Stock Products</h2>
                <span>Inventory monitoring (5 or fewer)</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Remaining Stock</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($lowStock) > 0): ?>
                    <?php foreach ($lowStock as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['product_name']) ?></td>
                        <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></td>
                        <td><?= (int)$product['stock'] ?></td>
                        <td><span class="status low">Low Stock</span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">No low stock products found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="charts-grid">
            <div class="content-card">
                <h2>Sales Overview</h2>
                <canvas id="salesChart"></canvas>
                <p id="salesChartEmpty" class="chart-empty" hidden>No sales data for the selected filters.</p>
            </div>
            <div class="content-card">
                <h2>Sales by Category</h2>
                <canvas id="categoryChart"></canvas>
                <p id="categoryChartEmpty" class="chart-empty" hidden>No category data for the selected filters.</p>
            </div>
            <div class="content-card">
                <h2>Orders by Status</h2>
                <canvas id="ordersChart"></canvas>
                <p id="ordersChartEmpty" class="chart-empty" hidden>No order data for the selected filters.</p>
            </div>
        </section>

    </main>
</div>

<script>
window.dashboardData = <?= json_encode($dashboardData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const data = window.dashboardData || { sales: [], categories: [], orders: [] };

    const salesCanvas = document.getElementById('salesChart');
    if (data.sales.length) {
        new Chart(salesCanvas, {
            type: 'line',
            data: {
                labels: data.sales.map(r => r.month_label),
                datasets: [{
                    label: 'Sales (RM)',
                    data: data.sales.map(r => Number(r.total_sales)),
                    borderColor: '#205b49',
                    backgroundColor: 'rgba(32,91,73,.15)',
                    fill: true,
                    tension: .3
                }]
            },
            options: { plugins: { legend: { display: false } } }
        });
    } else {
        salesCanvas.hidden = true;
        document.getElementById('salesChartEmpty').hidden = false;
    }

    const catCanvas = document.getElementById('categoryChart');
    if (data.categories.length) {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: data.categories.map(r => r.category_name),
                datasets: [{
                    data: data.categories.map(r => Number(r.total_sales)),
                    backgroundColor: ['#205b49', '#4b8f76', '#7fc4a5', '#b7e0ce', '#e2f3eb']
                }]
            }
        });
    } else {
        catCanvas.hidden = true;
        document.getElementById('categoryChartEmpty').hidden = false;
    }

    const ordCanvas = document.getElementById('ordersChart');
    if (data.orders.length) {
        new Chart(ordCanvas, {
            type: 'bar',
            data: {
                labels: data.orders.map(r => r.status),
                datasets: [{
                    label: 'Orders',
                    data: data.orders.map(r => Number(r.total)),
                    backgroundColor: '#205b49'
                }]
            },
            options: { plugins: { legend: { display: false } } }
        });
    } else {
        ordCanvas.hidden = true;
        document.getElementById('ordersChartEmpty').hidden = false;
    }
})();
</script>

</body>
</html>