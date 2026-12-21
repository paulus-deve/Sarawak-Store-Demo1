<?php
session_start();

// Protect admin page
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

$message = "";
$messageType = "success";

// Retrieve success message after redirect
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Generate product slug
function createSlug($name) {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

// Handle image upload
function uploadProductImage($file) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Image upload failed.");
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Image must not exceed 5MB.");
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($file['tmp_name']);

    if (!isset($allowedTypes[$mime])) {
        throw new Exception("Only JPG, PNG and WEBP images are allowed.");
    }

    $directory = __DIR__ . '/../assets/images/products/';

    if (!is_dir($directory) &&
        !mkdir($directory, 0755, true)) {
        throw new Exception("Unable to create image directory.");
    }

    $filename = bin2hex(random_bytes(16))
        . '.' . $allowedTypes[$mime];

    if (!move_uploaded_file(
        $file['tmp_name'],
        $directory . $filename
    )) {
        throw new Exception("Unable to save uploaded image.");
    }

    return 'assets/images/products/' . $filename;
}

function redirectProducts($message = "") {
    if ($message !== "") {
        $_SESSION['flash_message'] = $message;
    }

    header("Location: products.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token']
            )
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $action = $_POST['action'] ?? '';

        // ADD PRODUCT
        if ($action === 'add' || $action === 'update') {

            $name = trim($_POST['name'] ?? '');
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $price = filter_var(
                $_POST['price'] ?? '',
                FILTER_VALIDATE_FLOAT
            );
            $stock = filter_var(
                $_POST['stock'] ?? '',
                FILTER_VALIDATE_INT
            );

            $isAvailable = isset($_POST['is_available']) ? 1 : 0;

            if ($name === '' || strlen($name) > 100) {
                throw new Exception("Enter a valid product name (maximum 100 characters).");
            }

            if (
                $categoryId <= 0 ||
                !is_string($description) ||
                strlen($description) > 1000 ||
                $price === false ||
                $price < 0 ||
                $stock === false ||
                $stock < 0
            ) {
                throw new Exception("Please check your product information.");
            }

            // Check category exists
            $checkCategory = $pdo->prepare(
                "SELECT category_id FROM categories WHERE category_id = ?"
            );
            $checkCategory->execute([$categoryId]);

            if (!$checkCategory->fetch()) {
                throw new Exception("Selected category does not exist.");
            }

            $slug = createSlug($name);

            if ($slug === '') {
                throw new Exception("Product name must contain letters or numbers.");
            }

            $editId = (int)($_POST['product_id'] ?? 0);

            // Ensure slug is unique
            $slugQuery = $pdo->prepare(
                "SELECT product_id FROM products
                 WHERE slug = ? AND product_id != ?"
            );
            $slugQuery->execute([$slug, $editId]);

            if ($slugQuery->fetch()) {
                $slug .= '-' . substr(bin2hex(random_bytes(4)), 0, 8);
            }

            $imagePath = null;

            if ($action === 'update') {
                $existingQuery = $pdo->prepare(
                    "SELECT * FROM products WHERE product_id = ?"
                );
                $existingQuery->execute([$editId]);
                $existingProduct = $existingQuery->fetch();

                if (!$existingProduct) {
                    throw new Exception("Product not found.");
                }

                $imagePath = $existingProduct['image_path'];
            }

            $newImage = uploadProductImage($_FILES['image'] ?? null);

            if ($newImage !== null) {
                $imagePath = $newImage;
            }

            if ($action === 'add') {

                $stmt = $pdo->prepare("
                    INSERT INTO products
                    (category_id, name, slug, description,
                     price, stock, image_path, is_available)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $categoryId,
                    $name,
                    $slug,
                    $description,
                    $price,
                    $stock,
                    $imagePath,
                    $isAvailable
                ]);

                // Record product creation in audit logs
                $newProductId = (int)$pdo->lastInsertId();

                auditLog(
                    $pdo,
                    (int)$_SESSION['admin_id'],
                    'PRODUCT_CREATE',
                    'products',
                    $newProductId,
                    null,
                    json_encode([
                        'name' => $name,
                        'price' => $price,
                        'stock' => $stock,
                        'category_id' => $categoryId
                    ]),
                    "Added new product: " . $name
                );

                $message = "Product added successfully!";

            } else {

                $stmt = $pdo->prepare("
                    UPDATE products
                    SET category_id = ?,
                        name = ?,
                        slug = ?,
                        description = ?,
                        price = ?,
                        stock = ?,
                        image_path = ?,
                        is_available = ?
                    WHERE product_id = ?
                ");

                $stmt->execute([
                    $categoryId,
                    $name,
                    $slug,
                    $description,
                    $price,
                    $stock,
                    $imagePath,
                    $isAvailable,
                    $editId
                ]);

                // Record product update in audit logs
                auditLog(
                    $pdo,
                    (int)$_SESSION['admin_id'],
                    'PRODUCT_UPDATE',
                    'products',
                    $editId,
                    json_encode($existingProduct),
                    json_encode([
                        'name' => $name,
                        'category_id' => $categoryId,
                        'price' => $price,
                        'stock' => $stock,
                        'image_path' => $imagePath,
                        'is_available' => $isAvailable
                    ]),
                    "Updated product: " . $name
                );

                $message = "Product updated successfully!";
            }

            redirectProducts($message);
        }

        // DELETE PRODUCT
        elseif ($action === 'delete') {

            $productId = (int)($_POST['product_id'] ?? 0);

            // Retrieve product information before deletion
            $productQuery = $pdo->prepare(
                "SELECT * FROM products WHERE product_id = ?"
            );
            $productQuery->execute([$productId]);
            $deletedProduct = $productQuery->fetch();

            if (!$deletedProduct) {
                throw new Exception("Product not found.");
            }

            // Prevent deleting products used in previous orders
            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM order_items WHERE product_id = ?"
            );
            $check->execute([$productId]);

            if ($check->fetchColumn() > 0) {
                throw new Exception(
                    "This product has existing order records. Disable its availability instead."
                );
            }

            $stmt = $pdo->prepare(
                "DELETE FROM products WHERE product_id = ?"
            );
            $stmt->execute([$productId]);

            // Record product deletion in audit logs
            auditLog(
                $pdo,
                (int)$_SESSION['admin_id'],
                'PRODUCT_DELETE',
                'products',
                $productId,
                json_encode($deletedProduct),
                null,
                "Deleted product: " . $deletedProduct['name']
            );

            $message = "Product deleted successfully!";

            redirectProducts($message);
        }

        // TOGGLE AVAILABILITY
        elseif ($action === 'toggle') {

            $productId = (int)($_POST['product_id'] ?? 0);

            // Retrieve current product availability
            $productQuery = $pdo->prepare("
                SELECT name, is_available
                FROM products
                WHERE product_id = ?
            ");
            $productQuery->execute([$productId]);
            $product = $productQuery->fetch();

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $oldAvailability = (int)$product['is_available'];
            $newAvailability = $oldAvailability === 1 ? 0 : 1;

            // Update product availability
            $stmt = $pdo->prepare("
                UPDATE products
                SET is_available = ?
                WHERE product_id = ?
            ");
            $stmt->execute([$newAvailability, $productId]);

            // Record availability change in audit logs
            auditLog(
                $pdo,
                (int)$_SESSION['admin_id'],
                'PRODUCT_UPDATE',
                'products',
                $productId,
                $oldAvailability ? 'Available' : 'Unavailable',
                $newAvailability ? 'Available' : 'Unavailable',
                "Changed availability for product: " . $product['name']
            );

            $message = "Product availability updated successfully!";
            redirectProducts($message);
        }

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = "error";
    } catch (PDOException $e) {
        $message = "Database operation failed. Please check the product information.";
        $messageType = "error";
    }
}

// Load categories
$categories = $pdo->query("
    SELECT category_id, name
    FROM categories
    ORDER BY name ASC
")->fetchAll();

// Load selected product for editing
$editProduct = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT * FROM products WHERE product_id = ?"
    );
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch();
}

// Load products
$products = $pdo->query("
    SELECT
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.category_id
    ORDER BY p.created_at DESC
")->fetchAll();

// Statistics
$totalProducts = count($products);
$availableProducts = 0;
$lowStockProducts = 0;

foreach ($products as $product) {
    if ($product['is_available']) {
        $availableProducts++;
    }

    if ($product['stock'] <= 5) {
        $lowStockProducts++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Management | Sarawak Crafts</title>

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .product-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: span 2;
        }

        .form-group label {
            font-weight: bold;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            width: 100%;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2d6752;
        }

        .form-actions {
            grid-column: span 2;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-primary {
            background: #20604c;
            color: white;
        }

        .btn-secondary {
            background: #e8ece9;
            color: #333;
        }

        .btn-edit {
            background: #e5f0eb;
            color: #20604c;
        }

        .btn-delete {
            background: #ffe8e8;
            color: #c0392b;
        }

        .btn-toggle {
            background: #fff0d9;
            color: #a66b10;
        }

        .message {
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 14px;
        }

        .message.success {
            background: #e4f5e9;
            color: #236b3b;
        }

        .message.error {
            background: #ffe8e8;
            color: #b52d2d;
        }

        .product-image {
            width: 55px;
            height: 55px;
            object-fit: cover;
            border-radius: 7px;
            background: #eee;
        }

        .status.available {
            color: #267548;
            background: #e4f5e9;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .status.unavailable {
            color: #b52d2d;
            background: #ffe8e8;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .table-actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .table-actions form {
            display: inline;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-group input {
            width: auto;
        }

        @media(max-width: 700px) {
            .product-form {
                grid-template-columns: 1fr;
            }

            .form-group.full,
            .form-actions {
                grid-column: span 1;
            }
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
            <a href="products.php" class="active">Products</a>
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
                <h1>Product Management</h1>
                <p>Manage Sarawak Crafts products and inventory</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>
        </header>

        <?php if ($message !== ""): ?>
            <div class="message <?= $messageType ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Products</p>
                <h2><?= $totalProducts ?></h2>
                <span>All registered products</span>
            </div>

            <div class="stat-card">
                <p>Available Products</p>
                <h2><?= $availableProducts ?></h2>
                <span>Currently available</span>
            </div>

            <div class="stat-card">
                <p>Low Stock</p>
                <h2><?= $lowStockProducts ?></h2>
                <span>Stock of 5 or below</span>
            </div>

        </section>

        <!-- Add / Edit Product Form -->
        <section class="content-card">

            <h2>
                <?= $editProduct ? 'Edit Product' : 'Add New Product' ?>
            </h2>

            <form method="POST"
                  enctype="multipart/form-data"
                  class="product-form">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action"
                       value="<?= $editProduct ? 'update' : 'add' ?>">

                <?php if ($editProduct): ?>
                    <input type="hidden" name="product_id"
                           value="<?= (int)$editProduct['product_id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text"
                           name="name"
                           maxlength="100"
                           required
                           value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>"
                           placeholder="Enter product name">
                </div>

                <div class="form-group">
                    <label>Category</label>

                    <select name="category_id" required>
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int)$category['category_id'] ?>"
                                <?= isset($editProduct['category_id']) &&
                                    $editProduct['category_id'] == $category['category_id']
                                    ? 'selected' : '' ?>>

                                <?= htmlspecialchars($category['name']) ?>

                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Price (RM)</label>
                    <input type="number"
                           name="price"
                           min="0"
                           step="0.01"
                           required
                           value="<?= htmlspecialchars((string)($editProduct['price'] ?? '')) ?>"
                           placeholder="0.00">
                </div>

                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number"
                           name="stock"
                           min="0"
                           step="1"
                           required
                           value="<?= htmlspecialchars((string)($editProduct['stock'] ?? '0')) ?>"
                           placeholder="Enter stock quantity">
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description"
                              maxlength="1000"
                              placeholder="Describe the product"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group full">
                    <label>Product Image</label>

                    <input type="file"
                           name="image"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                    <small>Accepted formats: JPG, PNG, WEBP. Maximum 5MB.</small>

                    <?php if (!empty($editProduct['image_path'])): ?>
                        <p>Current image:</p>
                        <img
                            src="../<?= htmlspecialchars($editProduct['image_path']) ?>"
                            class="product-image"
                            alt="Current product image">
                    <?php endif; ?>
                </div>

                <div class="form-group full">
                    <label class="checkbox-group">
                        <input type="checkbox"
                               name="is_available"
                               value="1"
                               <?= !isset($editProduct['is_available']) ||
                                   $editProduct['is_available'] == 1
                                   ? 'checked' : '' ?>>

                        Product is available
                    </label>
                </div>

                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        <?= $editProduct ? 'Update Product' : 'Add Product' ?>
                    </button>

                    <?php if ($editProduct): ?>
                        <a href="products.php" class="btn btn-secondary">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- Product List -->
        <section class="content-card">

            <div class="section-heading">
                <h2>Product List</h2>
                <span><?= $totalProducts ?> products registered</span>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Availability</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($products) > 0): ?>

                        <?php foreach ($products as $product): ?>

                            <tr>

                                <td><?= (int)$product['product_id'] ?></td>

                                <td>
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img
                                            src="../<?= htmlspecialchars($product['image_path']) ?>"
                                            class="product-image"
                                            alt="Product image">
                                    <?php else: ?>
                                        No Image
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?>
                                </td>

                                <td>
                                    RM <?= number_format((float)$product['price'], 2) ?>
                                </td>

                                <td>
                                    <?= (int)$product['stock'] ?>

                                    <?php if ($product['stock'] <= 5): ?>
                                        <span class="status low">Low</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($product['is_available']): ?>
                                        <span class="status available">Available</span>
                                    <?php else: ?>
                                        <span class="status unavailable">Unavailable</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="table-actions">

                                        <a
                                            href="products.php?edit=<?= (int)$product['product_id'] ?>"
                                            class="btn btn-edit">
                                            Edit
                                        </a>

                                        <form method="POST"
                                              onsubmit="return confirm('Change product availability?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="toggle">

                                            <input type="hidden" name="product_id"
                                                   value="<?= (int)$product['product_id'] ?>">

                                            <button type="submit" class="btn btn-toggle">
                                                <?= $product['is_available'] ? 'Disable' : 'Enable' ?>
                                            </button>

                                        </form>

                                        <form method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this product?');">

                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                            <input type="hidden" name="action" value="delete">

                                            <input type="hidden" name="product_id"
                                                   value="<?= (int)$product['product_id'] ?>">

                                            <button type="submit" class="btn btn-delete">
                                                Delete
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">No products found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>
