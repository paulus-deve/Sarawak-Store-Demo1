<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.html"); exit; }

$msg = '';
$msgType = 'success';
$uid = (int)$_SESSION['user_id'];

// ---- DELETE ACCOUNT ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    try {
        $pdo->beginTransaction();

        // Delete cart items first
        $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$uid]);

        // Get all order IDs for this user
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE user_id = ?");
        $stmt->execute([$uid]);
        $orderIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($orderIds)) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            // Delete order_items belonging to those orders
            $pdo->prepare("DELETE FROM order_items WHERE order_id IN ($placeholders)")->execute($orderIds);
            // Delete the orders
            $pdo->prepare("DELETE FROM orders WHERE user_id = ?")->execute([$uid]);
        }

        // Delete the user account
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);

        $pdo->commit();

        // Destroy session and redirect
        session_unset();
        session_destroy();
        header("Location: login.html");
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $msg = 'Failed to delete account: ' . $e->getMessage();
        $msgType = 'error';
    }
}

// ---- UPDATE PROFILE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_account'])) {
    $name     = trim($_POST['name']     ?? '');
    $phone    = trim($_POST['phone']    ?? '');
    $address  = trim($_POST['address']  ?? '');
    $city     = trim($_POST['city']     ?? '');
    $postcode = trim($_POST['postcode'] ?? '');

    if ($name === '') {
        $msg = 'Name is required.';
        $msgType = 'error';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET name=?, phone=?, address=?, city=?, postcode=? WHERE id=?"
        );
        $stmt->execute([$name, $phone, $address, $city, $postcode, $uid]);
        $_SESSION['user_name'] = $name;
        $msg = 'Profile updated.';
    }
}

// ---- LOAD CURRENT USER ----
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Sarawak Craft</title>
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
    <h2>My Profile</h2>

    <div class="auth-box" style="margin: 20px 0 40px; text-align: left; width: 100%; max-width: 520px;">
        <?php if ($msg): ?>
            <p style="color: <?= $msgType === 'error' ? '#b00020' : 'green' ?>; font-weight: bold; margin-bottom: 15px; text-align: center;">
                <?= htmlspecialchars($msg) ?>
            </p>
        <?php endif; ?>

        <form method="post" action="profile.php">
            <label style="font-size: 14px; font-weight: bold;">Email (cannot change)</label>
            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>

            <label style="font-size: 14px; font-weight: bold;">Full Name</label>
            <input type="text" name="name" required
                   value="<?= htmlspecialchars($user['name']) ?>">

            <label style="font-size: 14px; font-weight: bold;">Phone</label>
            <input type="text" name="phone"
                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">

            <label style="font-size: 14px; font-weight: bold;">Address</label>
            <textarea name="address" rows="2"
                      style="width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px;"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>

            <label style="font-size: 14px; font-weight: bold;">City</label>
            <input type="text" name="city"
                   value="<?= htmlspecialchars($user['city'] ?? '') ?>">

            <label style="font-size: 14px; font-weight: bold;">Postcode</label>
            <input type="text" name="postcode"
                   value="<?= htmlspecialchars($user['postcode'] ?? '') ?>">

            <button type="submit" class="btn">Save Changes</button>
        </form>

        <!-- DELETE ACCOUNT FORM -->
        <form method="post" action="profile.php" style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 20px;"
              onsubmit="return confirm('Are you sure you want to delete your account?\n\nThis will permanently remove your profile, orders, cart, and order history. This action cannot be undone.');">
            <input type="hidden" name="delete_account" value="1">
            <button type="submit" class="btn btn-danger" style="width: 100%;">Delete My Account</button>
        </form>

    </div>
</div>

</body>
</html>