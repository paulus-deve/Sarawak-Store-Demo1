<?php
$products = require __DIR__ . '/includes/products.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$product = null;
foreach ($products as $item) { if ((int)$item['id'] === $id) { $product = $item; break; } }
$pageTitle = $product ? $product['name'] . ' | SarawakMarket' : 'Product not found | SarawakMarket';
require __DIR__ . '/includes/header.php';
?>
<main id="main-content"><div class="container detail-container"><div class="breadcrumb"><a href="index.php">Home</a><span>/</span><a href="products.php">Shop</a><span>/</span><span>Product details</span></div>
<?php if (!$product): ?><section class="empty-state detail-not-found"><span>✦</span><h1>Product not found</h1><p>This product may have been removed or the link is incorrect.</p><a class="btn btn-primary" href="products.php">Back to shop</a></section><?php else: ?>
<section class="detail-grid"><div class="detail-image"><img src="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['alt'], ENT_QUOTES, 'UTF-8') ?>"></div><div class="detail-copy"><span class="eyebrow"><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></span><span class="detail-badge"><?= htmlspecialchars($product['badge'], ENT_QUOTES, 'UTF-8') ?></span><h1><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1><p class="detail-price">RM <?= number_format((float)$product['price'], 2) ?></p><p class="detail-description"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p><div class="stock-line"><span class="stock-dot"></span><?= (int)$product['stock'] ?> available in this demo catalogue</div><div class="detail-actions"><label for="detail-qty">Quantity</label><input id="detail-qty" type="number" min="1" max="<?= (int)$product['stock'] ?>" value="1"><button class="btn btn-primary" type="button" data-add-to-cart data-id="<?= (int)$product['id'] ?>" data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>" data-qty-input="detail-qty">Add to bag <span>↗</span></button></div><div class="detail-promise"><span>✦</span><p><strong>Supporting local makers</strong><br>This is a student project demo. Product availability and checkout are not live yet.</p></div></div></section><?php endif; ?></div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
