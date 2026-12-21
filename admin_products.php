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

$categoryOptions = [
    'Pua Kumbu & Textiles',
    'Beadwork & Jewellery',
    'Woven Baskets & Rattan',
    'Wood Carvings & Pottery',
    'Heritage Souvenirs & Keepsakes',
    'Local Food'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add' || $action === 'update') {

            $name        = trim($_POST['name'] ?? '');
            $category    = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price       = (float)($_POST['price'] ?? 0);
            $stock       = (int)($_POST['stock'] ?? 0);

            if ($name === '' || $category === '') {
                throw new Exception("Name and category are required.");
            }
            if (!in_array($category, $categoryOptions, true)) {
                throw new Exception("Please select a valid category from the list.");
            }

            $imageName = null;
            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    if (!is_dir(__DIR__ . '/uploads')) {
                        mkdir(__DIR__ . '/uploads', 0755, true);
                    }
                    $imageName = uniqid('prod_', true) . '.' . $ext;
                    move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $imageName);
                } else {
                    throw new Exception("Only JPG, PNG, WEBP or GIF images are allowed.");
                }
            }

            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO products (name, category, price, stock, description, image, admin_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $category, $price, $stock, $description, $imageName, $adminId]);
                $newId = (int)$pdo->lastInsertId();
                $message = "Product added successfully!";

                $pdo->prepare("
                    INSERT INTO audit_logs (admin_id, action, product_id, details)
                    VALUES (?, 'PRODUCT_CREATED', ?, ?)
                ")->execute([
                    $adminId,
                    $newId,
                    "Created product: $name (Price RM $price, Stock $stock)"
                ]);
            } else {
                $productId = (int)($_POST['product_id'] ?? 0);

                $check = $pdo->prepare("SELECT name, price, stock, image, admin_id FROM products WHERE id = ?");
                $check->execute([$productId]);
                $existing = $check->fetch();

                if (!$existing || (int)$existing['admin_id'] !== $adminId) {
                    throw new Exception("You can only edit your own products.");
                }

                $oldPrice = (float)$existing['price'];
                $oldStock = (int)$existing['stock'];

                if ($imageName === null) {
                    $imageName = $existing['image'];
                }

                $stmt = $pdo->prepare("
                    UPDATE products
                    SET name = ?, category = ?, price = ?, stock = ?, description = ?, image = ?
                    WHERE id = ? AND admin_id = ?
                ");
                $stmt->execute([$name, $category, $price, $stock, $description, $imageName, $productId, $adminId]);
                $message = "Product updated successfully!";

                if ((float)$price !== $oldPrice) {
                    $pdo->prepare("
                        INSERT INTO audit_logs (admin_id, action, product_id, details)
                        VALUES (?, 'PRICE_CHANGE', ?, ?)
                    ")->execute([
                        $adminId,
                        $productId,
                        "Price: RM " . number_format($oldPrice, 2) . " → RM " . number_format($price, 2) . " ($name)"
                    ]);
                }

                if ((int)$stock !== $oldStock) {
                    $pdo->prepare("
                        INSERT INTO audit_logs (admin_id, action, product_id, details)
                        VALUES (?, 'STOCK_CHANGE', ?, ?)
                    ")->execute([
                        $adminId,
                        $productId,
                        "Stock: $oldStock → $stock ($name)"
                    ]);
                }
            }
        }

        elseif ($action === 'delete') {
            $productId = (int)($_POST['product_id'] ?? 0);

            $check = $pdo->prepare("SELECT admin_id FROM products WHERE id = ?");
            $check->execute([$productId]);
            $existing = $check->fetch();

            if (!$existing || (int)$existing['admin_id'] !== $adminId) {
                throw new Exception("You can only delete your own products.");
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND admin_id = ?");
            $stmt->execute([$productId, $adminId]);
            $message = "Product deleted successfully!";

            $pdo->prepare("
                INSERT INTO audit_logs (admin_id, action, product_id, details)
                VALUES (?, 'PRODUCT_DELETED', ?, ?)
            ")->execute([
                $adminId,
                $productId,
                "Deleted product ID $productId"
            ]);
        }

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = "error";
    } catch (PDOException $e) {
        $message = "Database operation failed. Please check the product information.";
        $messageType = "error";
    }
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND admin_id = ?");
    $stmt->execute([$editId, $adminId]);
    $editProduct = $stmt->fetch();
}

$stmt = $pdo->prepare("
    SELECT * FROM products
    WHERE admin_id = ?
    ORDER BY id DESC
");
$stmt->execute([$adminId]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProducts = count($products);
$lowStockProducts = 0;
foreach ($products as $product) {
    if ((int)$product['stock'] <= 5) $lowStockProducts++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management | Sarawak Crafts</title>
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
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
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
        .product-form { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full { grid-column: span 2; }
        .form-group label { font-weight: bold; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea {
            padding: 12px; border: 1px solid #ddd; border-radius: 7px;
            font-size: 14px; font-family: Arial, sans-serif; width: 100%;
        }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .form-actions {
            grid-column: span 2; display: flex; gap: 10px; align-items: center;
        }
        .btn {
            display: inline-block; padding: 10px 16px; border: none;
            border-radius: 7px; cursor: pointer; text-decoration: none;
            font-size: 13px; font-weight: bold;
        }
        .btn-primary { background: #20604c; color: white; }
        .btn-secondary { background: #e8ece9; color: #333; }
        .btn-edit { background: #e5f0eb; color: #20604c; }
        .btn-delete { background: #ffe8e8; color: #c0392b; }
        .message { padding: 14px; margin-bottom: 20px; border-radius: 8px; font-size: 14px; }
        .message.success { background: #e4f5e9; color: #236b3b; }
        .message.error { background: #ffe8e8; color: #b52d2d; }
        .product-image {
            width: 55px; height: 55px; object-fit: cover;
            border-radius: 7px; background: #eee;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            text-align: left; padding: 10px 8px;
            border-bottom: 1px solid #eee; font-size: .92rem; vertical-align: top;
        }
        th { color: #555; font-weight: 600; }
        .status.low {
            display: inline-block; background: #ffe5e5; color: #b00020;
            padding: 3px 10px; border-radius: 20px;
            font-size: .78rem; font-weight: 600;
        }
        .table-actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .table-actions form { display: inline; }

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
            .product-form { grid-template-columns: 1fr; }
            .form-group.full, .form-actions { grid-column: span 1; }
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
            .table-actions { width: 100%; justify-content: flex-end; }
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
            <a href="admin_products.php" class="active">Products</a>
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
                <h1>Product Management</h1>
                <p>Manage your own Sarawak Crafts products</p>
            </div>
            <div class="admin-profile"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></div>
        </header>

        <?php if ($message !== ""): ?>
            <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <p>My Products</p>
                <h2><?= $totalProducts ?></h2>
                <span>Products you added</span>
            </div>
            <div class="stat-card">
                <p>Low Stock</p>
                <h2><?= $lowStockProducts ?></h2>
                <span>Stock of 5 or below</span>
            </div>
        </section>

        <section class="content-card">
            <h2><?= $editProduct ? 'Edit Product' : 'Add New Product' ?></h2>
            <form method="POST" enctype="multipart/form-data" class="product-form">
                <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'add' ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="product_id" value="<?= (int)$editProduct['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" required
                           value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>"
                           placeholder="Enter product name">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" required>
                        <option value="" disabled <?= empty($editProduct['category']) ? 'selected' : '' ?>>Select category</option>
                        <?php foreach ($categoryOptions as $option): ?>
                            <option value="<?= htmlspecialchars($option) ?>"
                                <?= (($editProduct['category'] ?? '') === $option) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (RM)</label>
                    <input type="number" name="price" min="0" step="0.01" required
                           value="<?= htmlspecialchars((string)($editProduct['price'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" min="0" step="1" required
                           value="<?= htmlspecialchars((string)($editProduct['stock'] ?? '0')) ?>">
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe the product"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group full">
                    <label>Product Image</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif,image/*">
                    <small>Accepted formats: JPG, PNG, WEBP, GIF. Saved to <code>uploads/</code>.</small>
                    <?php if (!empty($editProduct['image'])): ?>
                        <p>Current image:</p>
                        <img src="uploads/<?= htmlspecialchars($editProduct['image']) ?>"
                             class="product-image" alt="Current product image">
                    <?php endif; ?>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $editProduct ? 'Update Product' : 'Add Product' ?>
                    </button>
                    <?php if ($editProduct): ?>
                        <a href="admin_products.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>My Product List</h2>
                <span><?= $totalProducts ?> product(s)</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th><th>Image</th><th>Product Name</th><th>Category</th>
                        <th>Price</th><th>Stock</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td data-label="ID"><?= (int)$product['id'] ?></td>
                        <td data-label="Image">
                            <?php if (!empty($product['image'])): ?>
                                <img src="uploads/<?= htmlspecialchars($product['image']) ?>"
                                     class="product-image" alt="Product image">
                            <?php else: ?>
                                No Image
                            <?php endif; ?>
                        </td>
                        <td data-label="Product Name"><?= htmlspecialchars($product['name']) ?></td>
                        <td data-label="Category"><?= htmlspecialchars($product['category'] ?? 'Uncategorized') ?></td>
                        <td data-label="Price">RM <?= number_format((float)$product['price'], 2) ?></td>
                        <td data-label="Stock">
                            <?= (int)$product['stock'] ?>
                            <?php if ((int)$product['stock'] <= 5): ?>
                                <span class="status low">Low</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Actions">
                            <div class="table-actions">
                                <a href="admin_products.php?edit=<?= (int)$product['id'] ?>"
                                   class="btn btn-edit">Edit</a>
                                <form method="POST" onsubmit="return confirm('Delete this product?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <button type="submit" class="btn btn-delete">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No products found. Add your first product above.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>
