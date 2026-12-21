
<?php
session_start();

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['admin_role']) ||
    $_SESSION['admin_role'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/audit-helper.php';

// Allowed order statuses
$allowedStatuses = ['Processing', 'Completed'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $message = "Invalid request. Please try again.";
    } elseif (!$orderId || !in_array($newStatus, $allowedStatuses, true)) {
        $message = "Invalid order or status.";
    } else {
        try {
            // Check whether the order exists
            $checkStmt = $pdo->prepare("
                SELECT order_id
                FROM orders
                WHERE order_id = ?
            ");
            $checkStmt->execute([$orderId]);

            if (!$checkStmt->fetch()) {
                $message = "Order not found.";
            } else {
                // Get the previous order status
                $oldStmt = $pdo->prepare("
                SELECT status
                FROM orders
                WHERE order_id = ?
            ");

            $oldStmt->execute([$orderId]);
            $oldStatus = $oldStmt->fetchColumn();

            // Update order status
            $updateStmt = $pdo->prepare("
            UPDATE orders
            SET status = ?
            WHERE order_id = ?
            ");

            $updateStmt->execute([$newStatus, $orderId]);

            // Record the admin action if the status changed
            if ($oldStatus !== $newStatus) {

            auditLog(
                $pdo,
                (int)$_SESSION['admin_id'],
                'UPDATE',
                'orders',
                (int)$orderId,
                $oldStatus,
                $newStatus,
                "Updated order status for order ID: " . $orderId
            );
}

$message = "Order status updated successfully.";
            }

        } catch (PDOException $e) {
            $message = "Unable to update order status.";
        }
    }
}

try {

    // Retrieve all customer orders
    $stmt = $pdo->query("
        SELECT
            o.order_id,
            o.order_number,
            o.user_id,
            o.status,
            o.subtotal_amount,
            o.shipping_fee,
            o.total_amount,
            o.created_at,
            u.full_name,

            (
                SELECT GROUP_CONCAT(
                    CONCAT(
                        oi.product_name_snapshot,
                        ' (x',
                        oi.quantity,
                        ')'
                    )
                    SEPARATOR ', '
                )
                FROM order_items oi
                WHERE oi.order_id = o.order_id
            ) AS products,

            (
                SELECT p.payment_method
                FROM payments p
                WHERE p.order_id = o.order_id
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_method,

            (
                SELECT p.payment_status
                FROM payments p
                WHERE p.order_id = o.order_id
                ORDER BY p.payment_id DESC
                LIMIT 1
            ) AS payment_status

        FROM orders o

        LEFT JOIN users u
            ON o.user_id = u.user_id

        ORDER BY o.created_at DESC
    ");

    $orders = $stmt->fetchAll();

    // Calculate order statistics
    $totalOrders = count($orders);
    $completedOrders = 0;
    $processingOrders = 0;

    foreach ($orders as $order) {

        if ($order['status'] === 'Completed') {
            $completedOrders++;
        }

        if ($order['status'] === 'Processing') {
            $processingOrders++;
        }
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

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .status-form {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 130px;
        }

        .status-form select {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .status-form button {
            padding: 8px;
            background: #173d32;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .status-form button:hover {
            background: #245c49;
        }

        .status-message {
            padding: 12px 15px;
            margin-bottom: 20px;
            background: #e6f4ea;
            color: #216e39;
            border-radius: 6px;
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
            <a href="dashboard.php">Dashboard</a>
            <a href="members.php">Members</a>
            <a href="products.php">Products</a>
            <a href="orders.php" class="active">Orders</a>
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
                <h1>Orders</h1>
                <p>Monitor and manage customer orders</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>

        </header>

        <!-- Success / Error Message -->
        <?php if ($message !== ""): ?>
            <div class="status-message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Order Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Orders</p>
                <h2><?= (int)$totalOrders ?></h2>
                <span>All customer orders</span>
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

        </section>

        <!-- Orders Table -->
        <section class="content-card">

            <div class="section-heading">
                <h2>Customer Orders</h2>
                <span>View and update order information</span>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Products</th>
                        <th>Order Date</th>
                        <th>Subtotal</th>
                        <th>Shipping</th>
                        <th>Total</th>
                        <th>Order Status</th>
                        <th>Payment</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($orders)): ?>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($order['order_number']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($order['full_name'] ?? 'Unknown Member') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($order['products'] ?? 'No products') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($order['created_at']) ?>
                                </td>

                                <td>
                                    RM <?= number_format((float)$order['subtotal_amount'], 2) ?>
                                </td>

                                <td>
                                    RM <?= number_format((float)$order['shipping_fee'], 2) ?>
                                </td>

                                <td>
                                    <strong>
                                        RM <?= number_format((float)$order['total_amount'], 2) ?>
                                    </strong>
                                </td>

                                <td>

                                    <form method="POST" class="status-form">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?= (int)$order['order_id'] ?>"
                                        >

                                        <select name="status">

                                            <?php foreach ($allowedStatuses as $status): ?>

                                                <option
                                                    value="<?= htmlspecialchars($status) ?>"
                                                    <?= $order['status'] === $status ? 'selected' : '' ?>
                                                >
                                                    <?= htmlspecialchars($status) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button type="submit" name="update_status">
                                            Update
                                        </button>

                                    </form>

                                </td>

                                <td>
                                    <?= htmlspecialchars($order['payment_status'] ?? 'Not Paid') ?>

                                    <br>

                                    <small>
                                        <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?>
                                    </small>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9">
                                No customer orders found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>
