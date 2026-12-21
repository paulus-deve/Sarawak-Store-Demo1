<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.html"); exit; }

$user_id = $_SESSION['user_id'];

// Load user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Load cart items
$stmt = $pdo->prepare(
    "SELECT c.product_id, c.qty, p.name, p.price
     FROM cart c JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?"
);
$stmt->execute([$user_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$items) {
    die("Your cart is empty. <a href='index.php'>Go shopping</a>");
}

$total = 0;
foreach ($items as $it) { $total += $it['price'] * $it['qty']; }

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Take delivery info from the logged-in user's profile (read-only)
    $name     = trim($user['name']     ?? '');
    $phone    = trim($user['phone']    ?? '');
    $address  = trim($user['address']  ?? '');
    $city     = trim($user['city']     ?? '');
    $postcode = trim($user['postcode'] ?? '');

    if ($name === '' || $address === '') {
        $msg = 'Please complete your name and address in your Profile before ordering.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO orders (user_id, name, phone, address, city, postcode, total_amount, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
            );
            $stmt->execute([$user_id, $name, $phone, $address, $city, $postcode, $total]);
            $order_id = $pdo->lastInsertId();

            // ✅ FIXED: unit_price instead of price
            $insItem = $pdo->prepare(
                "INSERT INTO order_items (order_id, product_id, name, unit_price, qty)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $updStock = $pdo->prepare(
                "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?"
            );
            foreach ($items as $it) {
                $insItem->execute([$order_id, $it['product_id'], $it['name'], $it['price'], $it['qty']]);
                $updStock->execute([$it['qty'], $it['product_id'], $it['qty']]);
            }

            $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$user_id]);

            $pdo->commit();
            header("Location: orders.php");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = 'Order failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout</title>
    <link rel="stylesheet" href="style.css">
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
    <h2>Checkout</h2>

    <?php if ($msg): ?>
        <p style="color:red;"><?= htmlspecialchars($msg) ?></p>
    <?php endif; ?>

    <h3>Order Summary</h3>
    <table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse; margin-bottom:20px;">
        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= htmlspecialchars($it['name']) ?></td>
                <td>RM <?= number_format($it['price'], 2) ?></td>
                <td><?= (int)$it['qty'] ?></td>
                <td>RM <?= number_format($it['price'] * $it['qty'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr><td colspan="3" align="right"><strong>Total</strong></td>
            <td><strong>RM <?= number_format($total, 2) ?></strong></td></tr>
    </table>

    <h3>Delivery Details</h3>
    <div style="max-width:500px; margin-bottom:20px; padding:12px; border:1px solid #ccc; border-radius:6px; background:#fafafa;">
        <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? '-') ?></p>
        <p><strong>Address:</strong> <?= htmlspecialchars($user['address'] ?? '-') ?></p>
        <p><strong>City:</strong> <?= htmlspecialchars($user['city'] ?? '-') ?></p>
        <p><strong>Postcode:</strong> <?= htmlspecialchars($user['postcode'] ?? '-') ?></p>
        <p style="font-size:13px; color:#666; margin-top:10px;">
            Need to change these? <a href="profile.php">Edit your profile</a>.
        </p>
    </div>

    <form method="post" action="checkout.php">
        <button type="submit" class="btn">Place Order</button>
    </form>
</div>
</body>
</html>
