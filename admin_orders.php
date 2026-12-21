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
$message = "";
$messageType = "success";

$allowedStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $orderId   = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';

    if (!$orderId || !in_array($newStatus, $allowedStatuses, true)) {
        $message = "Invalid order or status.";
        $messageType = "error";
    } else {
        try {
            $checkStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM orders o
                INNER JOIN order_items oi ON oi.order_id = o.id
                INNER JOIN products p     ON oi.product_id = p.id
                WHERE o.id = ? AND p.admin_id = ?
            ");
            $checkStmt->execute([$orderId, $adminId]);

            if ($checkStmt->fetchColumn() == 0) {
                $message = "You can only update orders containing your own products.";
                $messageType = "error";
            } else {
                // Ambil status lama
                $oldStmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
                $oldStmt->execute([$orderId]);
                $oldStatus = $oldStmt->fetchColumn();

                $updateStmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $updateStmt->execute([$newStatus, $orderId]);
                $message = "Order status updated successfully.";

                // Log hanya kalau status betul-betul berubah
                if ($oldStatus !== $newStatus) {
                    $pdo->prepare("
                        INSERT INTO audit_logs (admin_id, action, order_id, details)
                        VALUES (?, 'ORDER_STATUS_CHANGE', ?, ?)
                    ")->execute([
                        $adminId,
                        $orderId,
                        "Order #$orderId status: $oldStatus → $newStatus"
                    ]);
                }
            }
        } catch (PDOException $e) {
            $message = "Unable to update order status.";
            $messageType = "error";
        }
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT
            o.id, o.user_id, o.total_amount, o.status, o.created_at,
            o.name AS order_name, o.phone, o.city, o.postcode,
            u.name AS customer_name, u.email AS customer_email,
            (
                SELECT GROUP_CONCAT(CONCAT(oi.name, ' (x', oi.qty, ')') SEPARATOR ', ')
                FROM order_items oi
                INNER JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = o.id AND p.admin_id = ?
            ) AS products
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE EXISTS (
            SELECT 1
            FROM order_items oi
            INNER JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = o.id AND p.admin_id = ?
        )
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$adminId, $adminId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalOrders = count($orders);
    $completedOrders = 0;
    $processingOrders = 0;
    $pendingOrders = 0;
    foreach ($orders as $order) {
        if ($order['status'] === 'Completed')  $completedOrders++;
        if ($order['status'] === 'Processing') $processingOrders++;
        if ($order['status'] === 'Pending')    $pendingOrders++;
    }

} catch (PDOException $e) {
    die("Orders Error: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Sarawak Crafts</title>
    <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, sans-serif; background: #f4f5f9; color: #1a1a1a; }
    .dashboard-container { display: flex; min-height: 100vh; }
    .sidebar {
        width: 240px; background: #174638; color: #fff;
        padding: 24px 18px; display: flex; flex-direction: column;
    }
    .sidebar .logo h2 { margin: 0; font-size: 1.2rem; }
    .sidebar .logo p { margin: 4px 0 20px; font-size: .8rem; color: #b8d0c6; }
    .sidebar nav { display: flex; flex-direction: column; gap: 6px; }
    .sidebar nav a {
        color: #fff; text-decoration: none; padding: 10px 12px;
        border-radius: 8px; font-size: .95rem;
    }
    .sidebar nav a:hover, .sidebar nav a.active { background: #205b49; }
    .sidebar-bottom { margin-top: auto; }
    .sidebar-bottom a {
        display: block; text-align: center; padding: 10px;
        background: #e74c3c; color: #fff; text-decoration: none;
        border-radius: 8px; font-weight: 600;
    }
    .main-content { flex: 1; padding: 28px; min-width: 0; }
    .topbar {
        display: flex; justify-content: space-between;
        align-items: center; margin-bottom: 24px;
    }
    .topbar h1 { margin: 0; color: #174638; }
    .topbar p { margin: 4px 0 0; color: #777; font-size: .9rem; }
    .admin-profile {
        background: #fff; padding: 8px 14px; border-radius: 8px;
        font-size: .9rem; border: 1px solid #e5e7eb;
    }
    .stats-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 18px; margin-bottom: 22px;
    }
    .stat-card {
        background: #fff; padding: 20px; border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,.05);
    }
    .stat-card p { margin: 0 0 6px; color: #777; font-size: .85rem; }
    .stat-card h2 { margin: 0 0 6px; color: #174638; font-size: 1.5rem; }
    .stat-card span { font-size: .8rem; color: #999; }
    .content-card {
        background: #fff; padding: 20px; border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,.05); margin-bottom: 22px;
        overflow-x: auto;
    }
    .content-card h2 { margin: 0 0 14px; font-size: 1.05rem; color: #174638; }
    .section-heading {
        display: flex; justify-content: space-between;
        align-items: baseline; margin-bottom: 14px;
    }
    .section-heading h2 { margin: 0; }
    .section-heading span { font-size: .85rem; color: #777; }
    table { width: 100%; border-collapse: collapse; }
    th, td {
        text-align: left; padding: 10px 8px;
        border-bottom: 1px solid #eee; font-size: .92rem; vertical-align: top;
    }
    th { color: #555; font-weight: 600; }
    .status-form { display: flex; flex-direction: column; gap: 8px; min-width: 130px; }
    .status-form select {
        padding: 8px; border: 1px solid #d8dfdb; border-radius: 6px; font-size: 13px;
    }
    .status-form button {
        padding: 8px; background: #174638; color: white;
        border: none; border-radius: 6px; cursor: pointer; font-size: 13px;
    }
    .status-form button:hover { background: #245c49; }
    .message { padding: 14px; margin-bottom: 20px; border-radius: 8px; font-size: 14px; }
    .message.success { background: #e4f5e9; color: #236b3b; }
    .message.error { background: #ffe8e8; color: #b52d2d; }
    .badge {
        display: inline-block; padding: 4px 10px; border-radius: 20px;
        font-size: 12px; font-weight: 600;
    }
    .badge.Completed  { background: #e4f5e9; color: #236b3b; }
    .badge.Processing { background: #fff0d9; color: #a66b10; }
    .badge.Pending    { background: #e8eef9; color: #2c4f9e; }
    .badge.Cancelled  { background: #ffe8e8; color: #b52d2d; }

    @media (max-width: 900px) {
        .dashboard-container { flex-direction: column; }
        .sidebar { width: 100%; padding: 14px 16px; }
        .sidebar .logo { display: none; }
        .sidebar nav { flex-direction: row; flex-wrap: wrap; gap: 6px; }
        .sidebar nav a { padding: 8px 12px; font-size: .88rem; }
        .sidebar-bottom { margin-top: 10px; }
        .sidebar-bottom a { padding: 8px; font-size: .88rem; }
        .main-content { padding: 18px; }
        .topbar { flex-direction: column; align-items: flex-start; gap: 10px; }
        .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .stat-card { padding: 14px; }
        .stat-card h2 { font-size: 1.25rem; }
        .content-card { padding: 14px; }
        .section-heading { flex-direction: column; align-items: flex-start; gap: 4px; }
    }
    @media (max-width: 768px) {
        table, thead, tbody, th, td, tr { display: block; width: 100%; }
        thead { display: none; }
        tr {
            background: #fff; border: 1px solid #e5e7eb;
            border-radius: 10px; padding: 12px; margin-bottom: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }
        td {
            border: none; padding: 6px 0; display: flex;
            justify-content: space-between; gap: 12px;
            font-size: .92rem; text-align: right;
        }
        td::before {
            content: attr(data-label); font-weight: 600;
            color: #555; text-align: left; flex-shrink: 0;
        }
        td[colspan] { display: block; text-align: center; }
        td[colspan]::before { content: none; }
        .status-form { flex-direction: row; width: 100%; min-width: 0; }
        .status-form select, .status-form button { flex: 1; }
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
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_products.php">Products</a>
            <a href="admin_members.php">Members</a>
            <a href="admin_orders.php" class="active">Orders</a>
            <a href="audit_logs.php">Audit Logs</a>
        </nav>
        <div class="sidebar-bottom">
            <a href="logout.php">Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Orders</h1>
                <p>Orders containing your products</p>
            </div>
            <div class="admin-profile"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></div>
        </header>

        <?php if ($message !== ""): ?>
            <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <p>Total Orders</p>
                <h2><?= (int)$totalOrders ?></h2>
                <span>Orders with your products</span>
            </div>
            <div class="stat-card">
                <p>Completed Orders</p>
                <h2><?= (int)$completedOrders ?></h2>
                <span>Successfully completed</span>
            </div>
            <div class="stat-card">
                <p>Processing Orders</p>
                <h2><?= (int)$processingOrders ?></h2>
                <span>Orders being processed</span>
            </div>
            <div class="stat-card">
                <p>Pending Orders</p>
                <h2><?= (int)$pendingOrders ?></h2>
                <span>Awaiting action</span>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Customer Orders</h2>
                <span>View and update order status</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Order ID</th><th>Customer</th><th>Your Products</th>
                        <th>Date</th><th>Total</th><th>Status</th><th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td data-label="Order ID"><strong>#<?= (int)$order['id'] ?></strong></td>
                        <td data-label="Customer">
                            <?= htmlspecialchars($order['customer_name'] ?? $order['order_name'] ?? 'Unknown') ?>
                            <small style="color:#777;"><?= htmlspecialchars($order['customer_email'] ?? '') ?></small>
                        </td>
                        <td data-label="Your Products"><?= htmlspecialchars($order['products'] ?? 'No products') ?></td>
                        <td data-label="Date"><?= htmlspecialchars($order['created_at']) ?></td>
                        <td data-label="Total"><strong>RM <?= number_format((float)$order['total_amount'], 2) ?></strong></td>
                        <td data-label="Status">
                            <span class="badge <?= htmlspecialchars($order['status']) ?>">
                                <?= htmlspecialchars($order['status']) ?>
                            </span>
                        </td>
                        <td data-label="Update Status">
                            <form method="POST" class="status-form">
                                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                                <select name="status">
                                    <?php foreach ($allowedStatuses as $status): ?>
                                        <option value="<?= htmlspecialchars($status) ?>"
                                            <?= $order['status'] === $status ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No orders found for your products yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>