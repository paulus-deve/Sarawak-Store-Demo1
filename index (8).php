<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

$adminId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;

$uploadDir = __DIR__ . '/../uploads/products';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$messages = [];
$errors = [];

function slugify(string $text): string {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'item-' . time();
}

function resolveProductImageSrc(string $imagePath): string {
    $clean = ltrim($imagePath, '/');
    if (str_starts_with($clean, 'uploads/')) {
        return '../' . $clean;
    }
    if (is_file(__DIR__ . '/../uploads/products/' . basename($clean))) {
        return '../uploads/products/' . basename($clean);
    }
    if (is_file(__DIR__ . '/../products/' . basename($clean))) {
        return '../products/' . basename($clean);
    }
    return '../' . $clean;
}

function logAudit(
    PDO $pdo,
    int $adminUserId,
    string $actionType,
    string $targetTable,
    string $targetId,
    ?string $oldValue,
    ?string $newValue,
    ?string $details = null
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_audit_logs
                (admin_user_id, action_type, target_table, target_id, old_value, new_value, details)
             VALUES
                (:admin_user_id, :action_type, :target_table, :target_id, :old_value, :new_value, :details)'
        );
        $stmt->execute([
            ':admin_user_id' => $adminUserId,
            ':action_type'   => $actionType,
            ':target_table'  => mb_substr($targetTable, 0, 50),
            ':target_id'     => mb_substr($targetId, 0, 50),
            ':old_value'     => $oldValue !== null ? mb_substr($oldValue, 0, 255) : null,
            ':new_value'     => $newValue !== null ? mb_substr($newValue, 0, 255) : null,
            ':details'       => $details !== null ? mb_substr($details, 0, 500) : null,
        ]);
    } catch (PDOException $e) {
        // Skip if actionType is outside ENUM or user_id is missing
    }
}

function handleProductImageUpload(array $file, string $uploadDir, array &$errors): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Image upload failed.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Image file size must be 2 MB or smaller.';
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        $errors[] = 'Only JPG, PNG, and WebP images are allowed.';
        return null;
    }
    $safeName = 'craft_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $errors[] = 'Failed to save uploaded image on server.';
        return null;
    }
    return 'uploads/products/' . $safeName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'add_category') {
        $name = trim($_POST['cat_name'] ?? '');
        $desc = trim($_POST['cat_description'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Category name is required (max 100 characters).';
        }
        if ($desc === '' || mb_strlen($desc) > 1000) {
            $errors[] = 'Category description is required (max 1000 characters).';
        }

        if (!$errors) {
            try {
                $slug = slugify($name);
                $stmt = $pdo->prepare(
                    'INSERT INTO categories (name, slug, description, is_active) VALUES (:name, :slug, :description, 1)'
                );
                $stmt->execute([
                    ':name'        => $name,
                    ':slug'        => $slug,
                    ':description' => $desc,
                ]);
                $catId = (int)$pdo->lastInsertId();
                logAudit($pdo, $adminId, 'STOCK_CHANGE', 'categories', (string)$catId, null, $name, "Added category \"{$name}\"");
                $messages[] = "Category \"{$name}\" added successfully.";
            } catch (PDOException $e) {
                $errors[] = 'Could not add category: ' . $e->getMessage();
            }
        }
    }

    if ($formAction === 'update_category') {
        $catId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        $name  = trim($_POST['cat_name'] ?? '');
        $desc  = trim($_POST['cat_description'] ?? '');

        if ($catId <= 0 || $name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Valid category ID and name (max 100 chars) are required.';
        }
        if ($desc === '' || mb_strlen($desc) > 1000) {
            $errors[] = 'Category description is required (max 1000 chars).';
        }

        if (!$errors) {
            $oldStmt = $pdo->prepare('SELECT category_id, name, description FROM categories WHERE category_id = :id');
            $oldStmt->execute([':id' => $catId]);
            $oldCat = $oldStmt->fetch();

            if (!$oldCat) {
                $errors[] = 'Category not found.';
            } else {
                try {
                    $upd = $pdo->prepare(
                        'UPDATE categories SET name = :name, description = :description WHERE category_id = :id'
                    );
                    $upd->execute([
                        ':name'        => $name,
                        ':description' => $desc,
                        ':id'          => $catId,
                    ]);
                    logAudit($pdo, $adminId, 'STOCK_CHANGE', 'categories', (string)$catId, $oldCat['name'], $name, "Updated category ID {$catId}");
                    $messages[] = "Category \"{$name}\" updated.";
                } catch (PDOException $e) {
                    $errors[] = 'Could not update category: ' . $e->getMessage();
                }
            }
        }
    }

    if ($formAction === 'delete_category') {
        $catId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        if ($catId > 0) {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
            $cntStmt->execute([':id' => $catId]);
            $productCount = (int)$cntStmt->fetchColumn();

            if ($productCount > 0) {
                $errors[] = "Cannot delete category: {$productCount} product(s) still belong to it.";
            } else {
                $oldStmt = $pdo->prepare('SELECT category_id, name FROM categories WHERE category_id = :id');
                $oldStmt->execute([':id' => $catId]);
                $oldCat = $oldStmt->fetch();

                if ($oldCat) {
                    $del = $pdo->prepare('DELETE FROM categories WHERE category_id = :id');
                    $del->execute([':id' => $catId]);
                    logAudit($pdo, $adminId, 'STOCK_CHANGE', 'categories', (string)$catId, $oldCat['name'], null, "Deleted category \"{$oldCat['name']}\"");
                    $messages[] = "Deleted category \"{$oldCat['name']}\".";
                }
            }
        }
    }

    if ($formAction === 'add_product') {
        $categoryId  = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        $name        = trim($_POST['product_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = trim($_POST['price'] ?? '');
        $stockRaw    = trim($_POST['stock'] ?? '');

        if ($categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Product name is required (max 100 characters).';
        }
        if ($description === '' || mb_strlen($description) > 1000) {
            $errors[] = 'Product description is required (max 1000 characters).';
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $priceRaw)) {
            $errors[] = 'Price must be a valid number with up to 2 decimal places.';
        }
        $price = (float)$priceRaw;
        if ($price < 0.01 || $price > 99999.99) {
            $errors[] = 'Price must be between RM 0.01 and RM 99,999.99.';
        }

        if (filter_var($stockRaw, FILTER_VALIDATE_INT) === false) {
            $errors[] = 'Stock must be a whole number.';
        }
        $stock = (int)$stockRaw;
        if ($stock < 0 || $stock > 9999) {
            $errors[] = 'Stock must be between 0 and 9,999.';
        }

        $uploadedPath = isset($_FILES['product_image'])
            ? handleProductImageUpload($_FILES['product_image'], $uploadDir, $errors)
            : null;
        $imagePath = $uploadedPath ?? 'uploads/products/placeholder-craft.jpg';

        if (!$errors) {
            $slug = slugify($name) . '-' . random_int(10, 99);
            $priceFormatted = number_format($price, 2, '.', '');
            $stmt = $pdo->prepare(
                'INSERT INTO products (category_id, name, slug, description, price, stock, image_path, is_available)
                 VALUES (:category_id, :name, :slug, :description, :price, :stock, :image_path, :is_available)'
            );
            $stmt->execute([
                ':category_id'  => $categoryId,
                ':name'         => $name,
                ':slug'         => $slug,
                ':description'  => $description,
                ':price'        => $priceFormatted,
                ':stock'        => $stock,
                ':image_path'   => $imagePath,
                ':is_available' => $stock > 0 ? 1 : 0,
            ]);
            $newId = (int)$pdo->lastInsertId();
            logAudit($pdo, $adminId, 'PRICE_CHANGE', 'products', (string)$newId, null, $priceFormatted, "Created product \"{$name}\"");
            logAudit($pdo, $adminId, 'STOCK_CHANGE', 'products', (string)$newId, null, (string)$stock, "Initial stock for \"{$name}\"");
            $messages[] = "Added Sarawak craft product \"{$name}\".";
        }
    }

    if ($formAction === 'update_product') {
        $productId   = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $categoryId  = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;
        $name        = trim($_POST['product_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = trim($_POST['price'] ?? '');
        $stockRaw    = trim($_POST['stock'] ?? '');

        if ($productId <= 0 || $categoryId <= 0) {
            $errors[] = 'Invalid product or category.';
        }
        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Product name is required (max 100 characters).';
        }
        if ($description === '' || mb_strlen($description) > 1000) {
            $errors[] = 'Product description is required (max 1000 characters).';
        }
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $priceRaw)) {
            $errors[] = 'Invalid price format.';
        }
        $newPrice = (float)$priceRaw;
        if ($newPrice < 0.01 || $newPrice > 99999.99) {
            $errors[] = 'Price must be between RM 0.01 and RM 99,999.99.';
        }
        if (filter_var($stockRaw, FILTER_VALIDATE_INT) === false) {
            $errors[] = 'Stock must be an integer.';
        }
        $newStock = (int)$stockRaw;
        if ($newStock < 0 || $newStock > 9999) {
            $errors[] = 'Stock must be between 0 and 9,999.';
        }

        $newUploadedPath = isset($_FILES['product_image'])
            ? handleProductImageUpload($_FILES['product_image'], $uploadDir, $errors)
            : null;

        if (!$errors) {
            $curStmt = $pdo->prepare('SELECT * FROM products WHERE product_id = :id');
            $curStmt->execute([':id' => $productId]);
            $current = $curStmt->fetch();

            if (!$current) {
                $errors[] = 'Product not found.';
            } else {
                $finalImagePath = $newUploadedPath ?? $current['image_path'];
                $oldPriceStr    = number_format((float)$current['price'], 2, '.', '');
                $newPriceStr    = number_format($newPrice, 2, '.', '');
                $oldStock       = (int)$current['stock'];

                $upd = $pdo->prepare(
                    'UPDATE products
                     SET category_id = :category_id,
                         name = :name,
                         description = :description,
                         price = :price,
                         stock = :stock,
                         image_path = :image_path,
                         is_available = :is_available
                     WHERE product_id = :id'
                );
                $upd->execute([
                    ':category_id'  => $categoryId,
                    ':name'         => $name,
                    ':description'  => $description,
                    ':price'        => $newPriceStr,
                    ':stock'        => $newStock,
                    ':image_path'   => $finalImagePath,
                    ':is_available' => $newStock > 0 ? 1 : 0,
                    ':id'           => $productId,
                ]);

                if ($oldPriceStr !== $newPriceStr) {
                    logAudit(
                        $pdo,
                        $adminId,
                        'PRICE_CHANGE',
                        'products',
                        (string)$productId,
                        $oldPriceStr,
                        $newPriceStr,
                        "Updated price for \"{$name}\" (ID {$productId})"
                    );
                }

                if ($oldStock !== $newStock) {
                    logAudit(
                        $pdo,
                        $adminId,
                        'STOCK_CHANGE',
                        'products',
                        (string)$productId,
                        (string)$oldStock,
                        (string)$newStock,
                        "Updated stock for \"{$name}\" (ID {$productId})"
                    );
                }

                $messages[] = "Updated \"{$name}\" (RM " . number_format($newPrice, 2) . ", Stock: {$newStock}).";
            }
        }
    }

    if ($formAction === 'delete_product') {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        if ($productId > 0) {
            $curStmt = $pdo->prepare('SELECT product_id, name, price, stock FROM products WHERE product_id = :id');
            $curStmt->execute([':id' => $productId]);
            $current = $curStmt->fetch();

            if ($current) {
                $del = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
                $del->execute([':id' => $productId]);
                logAudit(
                    $pdo,
                    $adminId,
                    'STOCK_CHANGE',
                    'products',
                    (string)$productId,
                    (string)$current['stock'],
                    '0',
                    "Deleted product \"{$current['name']}\""
                );
                $messages[] = "Deleted product \"{$current['name']}\".";
            }
        }
    }
}

$editProduct = null;
if (isset($_GET['edit_product'])) {
    $editId = filter_input(INPUT_GET, 'edit_product', FILTER_VALIDATE_INT) ?: 0;
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = :id');
        $stmt->execute([':id' => $editId]);
        $editProduct = $stmt->fetch() ?: null;
    }
}

$categories = $pdo->query(
    'SELECT c.category_id, c.name, c.slug, c.description, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id
     GROUP BY c.category_id, c.name, c.slug, c.description
     ORDER BY c.name ASC'
)->fetchAll();

$products = $pdo->query(
    'SELECT p.product_id, p.category_id, p.name, p.slug, p.description, p.price, p.stock, p.image_path, p.is_available, c.name AS category_name
     FROM products p
     JOIN categories c ON p.category_id = c.category_id
     ORDER BY p.product_id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Member 3 — Sarawak Crafts Admin CRUD</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 24px; background: #f7f7f7; color: #222; }
    h1, h2 { margin-top: 0; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; margin-bottom: 24px; }
    .card { background: #fff; padding: 16px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 24px; }
    label { display: block; margin: 10px 0 4px; font-weight: bold; font-size: 14px; }
    input, select, textarea, button { width: 100%; padding: 8px; box-sizing: border-box; }
    button, .btn-link { display: inline-block; margin-top: 12px; cursor: pointer; background: #1f5c3f; color: #fff; border: none; border-radius: 4px; text-decoration: none; text-align: center; }
    .btn-sm { width: auto; padding: 5px 10px; margin-top: 0; font-size: 12px; }
    .btn-del { background: #a62626; }
    .btn-sec { background: #4a5568; }
    table { width: 100%; border-collapse: collapse; background: #fff; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 13px; vertical-align: middle; }
    .msg { padding: 10px; background: #e3f6ea; border-left: 4px solid #1f5c3f; margin-bottom: 12px; }
    .err { padding: 10px; background: #fde8e8; border-left: 4px solid #a62626; margin-bottom: 12px; }
    .thumb { width: 52px; height: 52px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc; background: #eee; }
  </style>
</head>
<body>
  <h1>Sarawak Crafts Store — Product &amp; Category Management (Member 3)</h1>

  <?php foreach ($messages as $m): ?>
    <div class="msg"><?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endforeach; ?>
  <?php foreach ($errors as $e): ?>
    <div class="err"><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endforeach; ?>

  <div class="grid">
    <form class="card" method="POST">
      <h2>Add Category</h2>
      <input type="hidden" name="form_action" value="add_category">
      <label>Category Name</label>
      <input type="text" name="cat_name" maxlength="100" required placeholder="e.g. Pua Kumbu &amp; Textiles">
      <label>Description</label>
      <textarea name="cat_description" rows="3" maxlength="1000" required></textarea>
      <button type="submit">Save Category</button>
    </form>

    <form class="card" method="POST" enctype="multipart/form-data">
      <h2><?= $editProduct ? 'Edit Product #' . (int)$editProduct['product_id'] : 'Add Sarawak Craft Product' ?></h2>
      <input type="hidden" name="form_action" value="<?= $editProduct ? 'update_product' : 'add_product' ?>">
      <?php if ($editProduct): ?>
        <input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>">
      <?php endif; ?>

      <label>Category</label>
      <select name="category_id" required>
        <option value="">-- Select Category --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int)$cat['category_id'] ?>"
            <?= ($editProduct && (int)$editProduct['category_id'] === (int)$cat['category_id']) ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label>Product Name</label>
      <input type="text" name="product_name" maxlength="100" required
             value="<?= htmlspecialchars($editProduct['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
             placeholder="e.g. Handwoven Penan Rattan Basket">

      <label>Description</label>
      <textarea name="description" rows="2" maxlength="1000" required><?= htmlspecialchars($editProduct['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

      <label>Price (RM 0.01 – 99,999.99)</label>
      <input type="number" name="price" step="0.01" min="0.01" max="99999.99" required
             value="<?= htmlspecialchars((string)($editProduct['price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

      <label>Stock (0 – 9,999)</label>
      <input type="number" name="stock" step="1" min="0" max="9999" required
             value="<?= htmlspecialchars((string)($editProduct['stock'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

      <label>Product Image (JPG, PNG, WebP — max 2 MB<?= $editProduct ? ', leave blank to keep current' : '' ?>)</label>
      <input type="file" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

      <button type="submit"><?= $editProduct ? 'Save Product Changes' : 'Add Product' ?></button>
      <?php if ($editProduct): ?>
        <a href="index.php" class="btn-link btn-sec" style="padding:8px; width:100%; box-sizing:border-box;">Cancel Edit</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h2>Categories (<?= count($categories) ?>)</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Name &amp; Description</th>
          <th>Products</th>
          <th>Delete</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <tr>
            <td><?= (int)$cat['category_id'] ?></td>
            <td>
              <form method="POST" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                <input type="hidden" name="form_action" value="update_category">
                <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                <input type="text" name="cat_name" maxlength="100" required
                       value="<?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>" style="width:200px;">
                <input type="text" name="cat_description" maxlength="1000" required
                       value="<?= htmlspecialchars($cat['description'], ENT_QUOTES, 'UTF-8') ?>" style="flex:1; min-width:220px;">
                <button type="submit" class="btn-sm">Save</button>
              </form>
            </td>
            <td><?= (int)$cat['product_count'] ?></td>
            <td>
              <form method="POST" onsubmit="return confirm('Delete this category?');">
                <input type="hidden" name="form_action" value="delete_category">
                <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                <button type="submit" class="btn-sm btn-del">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2>Products, Prices, Stock &amp; Images (<?= count($products) ?> items)</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Image</th>
          <th>Product</th>
          <th>Category</th>
          <th>Quick Price (RM) &amp; Stock</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= (int)$p['product_id'] ?></td>
            <td>
              <img class="thumb" src="<?= htmlspecialchars(resolveProductImageSrc((string)$p['image_path']), ENT_QUOTES, 'UTF-8') ?>" alt="">
            </td>
            <td>
              <strong><?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
              <small><?= htmlspecialchars($p['image_path'], ENT_QUOTES, 'UTF-8') ?></small>
            </td>
            <td><?= htmlspecialchars($p['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <form method="POST" style="display:flex; gap:6px; align-items:center;">
                <input type="hidden" name="form_action" value="update_product">
                <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                <input type="hidden" name="category_id" value="<?= (int)$p['category_id'] ?>">
                <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="description" value="<?= htmlspecialchars($p['description'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="number" name="price" step="0.01" min="0.01" max="99999.99"
                       value="<?= htmlspecialchars((string)$p['price'], ENT_QUOTES, 'UTF-8') ?>" style="width:95px;" required>
                <input type="number" name="stock" step="1" min="0" max="9999"
                       value="<?= (int)$p['stock'] ?>" style="width:75px;" required>
                <button type="submit" class="btn-sm">Update</button>
              </form>
            </td>
            <td style="white-space:nowrap;">
              <a href="?edit_product=<?= (int)$p['product_id'] ?>" class="btn-link btn-sm">Edit</a>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this product?');">
                <input type="hidden" name="form_action" value="delete_product">
                <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                <button type="submit" class="btn-sm btn-del">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
