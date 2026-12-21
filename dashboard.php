<?php
session_start();

// Protect admin dashboard
if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['admin_role']) ||
    $_SESSION['admin_role'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Dashboard filters
$dateRange = $_GET['date_range'] ?? '6months';

$allowedDateRanges = ['30days', '6months', '12months', 'all'];

if (!in_array($dateRange, $allowedDateRanges, true)) {
    $dateRange = '6months';
}

$orderStatus = $_GET['order_status'] ?? 'all';

$allowedStatuses = ['all', 'Processing', 'Completed'];

if (!in_array($orderStatus, $allowedStatuses, true)) {
    $orderStatus = 'all';
}

// Date filter
$dateCondition = '';

switch ($dateRange) {
    case '30days':
        $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;

    case '6months':
        $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
        break;

    case '12months':
        $dateCondition = " AND o.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)";
        break;

    case 'all':
        $dateCondition = '';
        break;
}

// Order status filter
$statusCondition = '';

if ($orderStatus !== 'all') {
    $statusCondition = ' AND o.status = ' . $pdo->quote($orderStatus);
}

try {

    // Total paid sales
    $totalSales = $pdo->query("
        SELECT COALESCE(SUM(p.amount_paid), 0)
        FROM payments p
        INNER JOIN orders o ON o.order_id = p.order_id
        WHERE p.payment_status = 'Paid'
        $dateCondition
        $statusCondition
    ")->fetchColumn();

    // Total transactions
    $totalOrders = $pdo->query("
        SELECT COUNT(*)
        FROM orders o
        WHERE 1 = 1
        $dateCondition
        $statusCondition
    ")->fetchColumn();

    // Total registered members (exclude admins)
    $totalMembers = $pdo->query("
        SELECT COUNT(*)
        FROM users
        WHERE role = 'member'
    ")->fetchColumn();

    // Total products (available and unavailable)
    $totalProducts = $pdo->query("
        SELECT COUNT(*)
        FROM products
    ")->fetchColumn();

    // Low stock products
    $lowStock = $pdo->query("
        SELECT
            p.name AS product_name,
            c.name AS category_name,
            p.stock
        FROM products p
        LEFT JOIN categories c
            ON p.category_id = c.category_id
        WHERE p.stock <= 5
        AND p.is_available = 1
        ORDER BY p.stock ASC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Sales overview
    $salesData = $pdo->query("
        SELECT
            DATE_FORMAT(o.created_at, '%Y-%m') AS month_key,
            DATE_FORMAT(o.created_at, '%b %Y') AS month_label,
            SUM(p.amount_paid) AS total_sales
        FROM orders o
        INNER JOIN payments p
            ON o.order_id = p.order_id
        WHERE p.payment_status = 'Paid'
        $dateCondition
        $statusCondition
        GROUP BY month_key, month_label
        ORDER BY month_key ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Sales by category
    $categoryData = $pdo->query("
        SELECT
            c.name AS category_name,
            SUM(oi.line_total) AS total_sales
        FROM order_items oi
        INNER JOIN orders o
            ON oi.order_id = o.order_id
        INNER JOIN products p
            ON oi.product_id = p.product_id
        INNER JOIN categories c
            ON p.category_id = c.category_id
        WHERE 1 = 1
        $dateCondition
        $statusCondition
        GROUP BY c.category_id, c.name
        ORDER BY total_sales DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Orders by status
    $orderStatusData = $pdo->query("
        SELECT
            o.status,
            COUNT(*) AS total
        FROM orders o
        WHERE 1 = 1
        $dateCondition
        $statusCondition
        GROUP BY o.status
        ORDER BY o.status ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Prepare chart data
    $dashboardData = [
        'sales' => $salesData,
        'categories' => $categoryData,
        'orders' => $orderStatusData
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

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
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

        .dashboard-filters label {
            font-size: 13px;
            font-weight: 600;
            color: #34443d;
        }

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

        .dashboard-filters .reset-filter {
            background: #e9eeeb;
            color: #34443d;
        }

        .filter-note {
            margin: -8px 0 18px;
            color: #69766f;
            font-size: 13px;
        }

        .chart-empty {
            color: #7a8580;
            text-align: center;
            padding: 20px 8px;
            font-size: 14px;
        }
    </style>
</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="logo">
            <h2>Sarawak Crafts</h2>
            <p>Administration Panel</p>
        </div>

        <nav>
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="products.php">Products</a>
            <a href="members.php">Members</a>
            <a href="orders.php">Orders</a>
            <a href="audit-logs.php">Audit Logs</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php">Logout</a>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <header class="topbar">

            <div>
                <h1>Dashboard</h1>
                <p>Welcome to Sarawak Crafts Administration</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>

        </header>

        <!-- Dashboard Filters -->
        <form method="GET" action="dashboard.php" class="dashboard-filters">

            <div class="filter-group">
                <label for="date_range">Date Range</label>

                <select name="date_range" id="date_range">

                    <option value="30days"
                        <?= $dateRange === '30days' ? 'selected' : '' ?>>
                        Last 30 Days
                    </option>

                    <option value="6months"
                        <?= $dateRange === '6months' ? 'selected' : '' ?>>
                        Last 6 Months
                    </option>

                    <option value="12months"
                        <?= $dateRange === '12months' ? 'selected' : '' ?>>
                        Last 12 Months
                    </option>

                    <option value="all"
                        <?= $dateRange === 'all' ? 'selected' : '' ?>>
                        All Time
                    </option>

                </select>
            </div>

            <div class="filter-group">
                <label for="order_status">Order Status</label>

                <select name="order_status" id="order_status">

                    <option value="all"
                        <?= $orderStatus === 'all' ? 'selected' : '' ?>>
                        All Statuses
                    </option>

                    <option value="Processing"
                        <?= $orderStatus === 'Processing' ? 'selected' : '' ?>>
                        Processing
                    </option>

                    <option value="Completed"
                        <?= $orderStatus === 'Completed' ? 'selected' : '' ?>>
                        Completed
                    </option>

                </select>
            </div>

            <button type="submit">Apply Filters</button>

            <a href="dashboard.php" class="reset-filter">
                Reset
            </a>

        </form>

        <p class="filter-note">
            Date range and order status filters apply to sales,
            transactions and charts. Member, product and low-stock
            totals show current account and inventory information.
        </p>

        <!-- Statistics Cards -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Sales</p>
                <h2>RM <?= number_format((float)$totalSales, 2) ?></h2>
                <span>Paid revenue for selected filters</span>
            </div>

            <div class="stat-card">
                <p>Transactions</p>
                <h2><?= (int)$totalOrders ?></h2>
                <span>Orders matching selected filters</span>
            </div>

            <div class="stat-card">
                <p>Total Members</p>
                <h2><?= (int)$totalMembers ?></h2>
                <span>Registered member accounts</span>
            </div>

            <div class="stat-card">
                <p>Total Products</p>
                <h2><?= (int)$totalProducts ?></h2>
                <span>All registered products</span>
            </div>

        </section>

        <!-- Low Stock -->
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
                                <td>
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                                </td>

                                <td>
                                    <?= (int)$product['stock'] ?>
                                </td>

                                <td>
                                    <span class="status low">
                                        Low Stock
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">
                                No low stock products found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

        <!-- Three Dashboard Charts -->
        <section class="charts-grid">

            <div class="content-card">
                <h2>Sales Overview</h2>
                <canvas id="salesChart"></canvas>
                <p id="salesChartEmpty" class="chart-empty" hidden>
                    No sales data for the selected filters.
                </p>
            </div>

            <div class="content-card">
                <h2>Sales by Category</h2>
                <canvas id="categoryChart"></canvas>
                <p id="categoryChartEmpty" class="chart-empty" hidden>
                    No category data for the selected filters.
                </p>
            </div>

            <div class="content-card">
                <h2>Orders by Status</h2>
                <canvas id="ordersChart"></canvas>
                <p id="ordersChartEmpty" class="chart-empty" hidden>
                    No order data for the selected filters.
                </p>
            </div>

        </section>

    </main>

</div>

<!-- Pass PHP data to JavaScript -->
<script>
    window.dashboardData = <?= json_encode(
        $dashboardData,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;
</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../assets/js/dashboard.js"></script>

</body>
</html>