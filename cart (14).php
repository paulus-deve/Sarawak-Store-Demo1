<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.html"); exit; }
$uid = $_SESSION['user_id'];

// --- ADD TO CART ---
if (isset($_POST['add_to_cart'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['qty']);

    // Check stock first
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id=?");
    $stmt->execute([$pid]);
    $stock = $stmt->fetchColumn();

    if ($stock >= $qty) {
        $stmt = $pdo->prepare("SELECT id, qty FROM cart WHERE user_id=? AND product_id=?");
        $stmt->execute([$uid, $pid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $newQty = $row['qty'] + $qty;
            if ($newQty <= $stock) {
                $pdo->prepare("UPDATE cart SET qty=? WHERE id=?")->execute([$newQty, $row['id']]);
            } else {
                echo "<script>alert('Not enough stock!'); window.location='index.php';</script>"; exit;
            }
        } else {
            $pdo->prepare("INSERT INTO cart (user_id, product_id, qty) VALUES (?,?,?)")->execute([$uid, $pid, $qty]);
        }
    } else {
        echo "<script>alert('Not enough stock!'); window.location='index.php';</script>"; exit;
    }
    header("Location: cart.php");
    exit;
}

// --- UPDATE QTY ---
if (isset($_POST['update_qty'])) {
    $cid = (int)$_POST['cart_id'];
    $qty = max(1, (int)$_POST['qty']);
    $pdo->prepare("UPDATE cart SET qty=? WHERE id=? AND user_id=?")->execute([$qty, $cid, $uid]);
    header("Location: cart.php");
    exit;
}

// --- REMOVE ITEM ---
if (isset($_POST['remove_item'])) {
    $pdo->prepare("DELETE FROM cart WHERE id=? AND user_id=?")->execute([(int)$_POST['cart_id'], $uid]);
    header("Location: cart.php");
    exit;
}

// --- GET CART ITEMS ---
$stmt = $pdo->prepare("
  SELECT c.id AS cart_id, c.qty, p.id AS product_id, p.name, p.price, p.stock
  FROM cart c JOIN products p ON c.product_id = p.id
  WHERE c.user_id = ?
");
$stmt->execute([$uid]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
foreach ($items as &$it) {
  $it['line_total'] = $it['price'] * $it['qty'];
  $total += $it['line_total'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Cart</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar">
    <div class="container">
        <h1>Sarawak Craft</h1>
        <div>
            <a href="index.php">Shop</a>
            <a href="cart.php">Cart 🛒</a>
            <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
            <a href="logout.php" style="color:#e74c3c;">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <h2>Your Cart</h2><br>
    <?php if (empty($items)): ?>
        <p>Your cart is empty. <a href="index.php">Go shop!</a></p>
    <?php else: ?>
    <table>
        <tr>
            <th>Product</th>
            <th>Price</th>
            <th>Qty</th>
            <th>Line Total</th>
            <th>Action</th>
        </tr>
        <?php foreach ($items as $it): ?>
        <tr>
            <td><?= htmlspecialchars($it['name']) ?></td>
            <td>RM <?= number_format($it['price'],2) ?></td>
            <td>
                <form method="post" style="display:flex; gap:5px;">
                    <input type="hidden" name="cart_id" value="<?= $it['cart_id'] ?>">
                    <input type="number" name="qty" value="<?= $it['qty'] ?>" min="1">
                    <button name="update_qty" class="btn">Update</button>
                </form>
            </td>
            <td>RM <?= number_format($it['line_total'],2) ?></td>
            <td>
                <form method="post">
                    <input type="hidden" name="cart_id" value="<?= $it['cart_id'] ?>">
                    <button name="remove_item" class="btn btn-danger">Remove</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3" class="text-right"><b>Total:</b></td>
            <td colspan="2"><b>RM <?= number_format($total,2) ?></b></td>
        </tr>
    </table>
    
    <div class="text-right" style="margin-top:15px;">
        <a href="checkout.php" class="btn btn-success" style="font-size:16px; padding:12px 25px;">Proceed to Checkout</a>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
