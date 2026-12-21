<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.html"); exit; }

$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$id, $uid]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) { die("Receipt not found."); }

$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$stmt->execute([$id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= (int)$order['id'] ?></title>
    <link rel="stylesheet" href="style.css?v=8">
    <style>
        .receipt-box {
            background: #fff;
            max-width: 600px;
            margin: 30px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,.08);
        }
        .receipt-box h2 { color: #174638; text-align: center; margin-bottom: 4px; }
        .receipt-sub { text-align: center; color: #777; font-size: 13px; margin-bottom: 20px; }
        .receipt-info { width: 100%; border-collapse: collapse; }
        .receipt-info td { padding: 4px 0; font-size: 14px; vertical-align: top; }
        .receipt-info td:first-child { color: #777; width: 120px; }
        .receipt-table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        .receipt-table th, .receipt-table td {
            padding: 8px 6px; border-bottom: 1px solid #eee;
            font-size: 13px; text-align: left;
        }
        .receipt-table th { background: #f1f5f9; color: #555; }
        .receipt-total {
            text-align: right; font-size: 16px;
            font-weight: bold; color: #174638; margin-top: 8px;
        }
        .receipt-actions { text-align: center; margin-top: 20px; }

        /* Phone */
        @media (max-width: 600px) {
            .receipt-box { margin: 16px auto; padding: 20px 16px; }
            .receipt-info td:first-child { width: 90px; }
            .receipt-table th, .receipt-table td { padding: 6px 4px; font-size: 12px; }
        }

        /* Print */
        @media print {
            .navbar, .receipt-actions, .no-print { display: none !important; }
            .receipt-box { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
<nav class="navbar no-print">
    <div class="container">
        <h1>Sarawak Craft</h1>
        <div>
            <a href="index.php">Shop</a>
            <a href="orders.php">My Orders</a>
            <a href="logout.php" style="color:#e74c3c;">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="receipt-box">
        <h2>Sarawak Craft</h2>
        <div class="receipt-sub">Official Receipt</div>

        <table class="receipt-info">
            <tr><td>Receipt No</td><td><strong>#<?= (int)$order['id'] ?></strong></td></tr>
            <tr><td>Date</td><td><?= htmlspecialchars($order['created_at']) ?></td></tr>
            <tr><td>Status</td><td><?= htmlspecialchars($order['status']) ?></td></tr>
            <tr><td>Customer</td><td><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></td></tr>
            <tr><td>Deliver to</td><td>
                <?= htmlspecialchars($order['name'] ?? '') ?><br>
                <?= htmlspecialchars($order['phone'] ?? '') ?><br>
                <?= htmlspecialchars($order['address'] ?? '') ?><br>
                <?= htmlspecialchars($order['city'] ?? '') ?> <?= htmlspecialchars($order['postcode'] ?? '') ?>
            </td></tr>
        </table>

        <table class="receipt-table">
            <thead>
                <tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= htmlspecialchars($it['name']) ?></td>
                    <td><?= (int)$it['qty'] ?></td>
                    <td>RM <?= number_format($it['unit_price'], 2) ?></td>
                    <td>RM <?= number_format($it['unit_price'] * $it['qty'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="receipt-total">
            Total: RM <?= number_format($order['total_amount'], 2) ?>
        </div>

        <div class="receipt-actions no-print">
            <button onclick="window.print()" class="btn" style="background:#174638;">Print / Save as PDF</button>
            <a href="orders.php" class="btn" style="background:#888;">Back</a>
        </div>
    </div>
</div>
</body>
</html>