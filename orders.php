<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.html"); exit; }

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY id DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>
<nav class="navbar">
    <div class="container">
        <h1>Sarawak Craft</h1>
        <div>
            <a href="index.php">Shop</a>
            <a href="cart.php">Cart 🛒</a>
            <a href="orders.php">My Orders</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php" style="color:#e74c3c;">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <h2>My Orders</h2>

    <?php if (!$orders): ?>
        <p>No orders yet.</p>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($orders as $o): ?>
        <div class="card" style="text-align:left;">
            <h3>Order #<?= (int)$o['id'] ?></h3>
            <p>RM <?= number_format($o['total_amount'], 2) ?></p>
            <div class="stock" style="margin-bottom:10px;">
                Status: <strong><?= htmlspecialchars($o['status']) ?></strong><br>
                Date: <?= htmlspecialchars($o['created_at']) ?>
            </div>
            <div style="font-size:13px; color:#555; line-height:1.5; margin-bottom:12px;">
                <strong>Deliver to:</strong><br>
                <?= htmlspecialchars($o['name'] ?? '') ?><br>
                <?= htmlspecialchars($o['phone'] ?? '') ?><br>
                <?= htmlspecialchars($o['address'] ?? '') ?><br>
                <?= htmlspecialchars($o['city'] ?? '') ?> <?= htmlspecialchars($o['postcode'] ?? '') ?>
            </div>
            <a href="receipt.php?id=<?= (int)$o['id'] ?>" class="btn" style="display:block; text-align:center; background:#174638;">View Receipt</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
</body>
</html>