<?php
require 'db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html><head><title>Products</title></head><body>
<h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>
<p>
  <a href="cart.php">View Cart</a> |
  <a href="order_history.php">My Orders</a> |
  <a href="logout.php">Logout</a>
</p>
<table border="1" cellpadding="8">
<tr><th>Product</th><th>Price (RM)</th><th>Stock</th><th>Add to Cart</th></tr>
<?php foreach ($products as $p): ?>
<tr>
  <td><?= htmlspecialchars($p['name']) ?></td>
  <td><?= number_format($p['price'], 2) ?></td>
  <td><?= $p['stock'] ?></td>
  <td>
    <form method="post" action="cart.php" style="margin:0">
      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <input type="number" name="qty" value="1" min="1" style="width:50px">
      <button name="add_to_cart" type="submit">Add</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</table>
</body></html>