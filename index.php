<?php
require 'db.php';

// ---- read filters ----
$keyword  = trim($_GET['q']        ?? '');
$category = trim($_GET['category'] ?? '');
$minPrice = ($_GET['min_price'] ?? '') !== '' && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = ($_GET['max_price'] ?? '') !== '' && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sort     = $_GET['sort'] ?? 'newest';

$allowedSorts = [
    'newest'     => 'id DESC',
    'price_asc'  => 'price ASC',
    'price_desc' => 'price DESC',
    'name_asc'   => 'name ASC',
];
if (!isset($allowedSorts[$sort])) $sort = 'newest';

// ---- build query ----
$where  = ["stock > 0"];
$params = [];

if ($keyword !== '') {
    $where[]  = "(name LIKE ? OR description LIKE ?)";
    $like     = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($category !== '') {
    $where[]  = "category = ?";
    $params[] = $category;
}
if ($minPrice !== null) { $where[] = "price >= ?"; $params[] = $minPrice; }
if ($maxPrice !== null) { $where[] = "price <= ?"; $params[] = $maxPrice; }

$whereSql = "WHERE " . implode(" AND ", $where);

// ---- pagination ----
$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
$countStmt->execute($params);
$total       = (int)$countStmt->fetchColumn();
$totalPages  = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

$stmt = $pdo->prepare("SELECT * FROM products $whereSql ORDER BY {$allowedSorts[$sort]} LIMIT ? OFFSET ?");
$i = 1;
foreach ($params as $p) { $stmt->bindValue($i++, $p); }
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i,   $offset,  PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// categories for dropdown
$categories = $pdo->query("SELECT DISTINCT category FROM products WHERE stock > 0 ORDER BY category")
                  ->fetchAll(PDO::FETCH_COLUMN);

// helper to keep filters on pagination links
function buildQuery(array $overrides = []): string {
    $q = $_GET; unset($q['page']);
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]); else $q[$k] = $v;
    }
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body>
<?php $isLoggedIn = isset($_SESSION['user_id']); ?>
<nav class="navbar">
    <div class="container">
        <h1>Sarawak Craft</h1>
        <div>
            <a href="index.php">Shop</a>
            <?php if ($isLoggedIn): ?>
                <a href="cart.php">Cart 🛒</a>
                <a href="orders.php">My Orders</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php" style="color:#e74c3c;">Logout</a>
            <?php else: ?>
                <a href="login.html">Login</a>
                <a href="register.html">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
    <h2>Products</h2><br>

    <!-- SEARCH + FILTER -->
    <form method="get" action="index.php"
          style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:20px;">
        <input type="text" name="q" placeholder="Search products..."
               value="<?= htmlspecialchars($keyword) ?>" style="flex:1; min-width:180px;">

        <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>"
                    <?= $c === $category ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="number" name="min_price" placeholder="Min RM" min="0" step="0.01"
               value="<?= $minPrice !== null ? htmlspecialchars($minPrice) : '' ?>" style="width:90px;">
        <input type="number" name="max_price" placeholder="Max RM" min="0" step="0.01"
               value="<?= $maxPrice !== null ? htmlspecialchars($maxPrice) : '' ?>" style="width:90px;">

        <select name="sort">
            <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Newest</option>
            <option value="price_asc"  <?= $sort === 'price_asc'  ? 'selected' : '' ?>>Price ↑</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price ↓</option>
            <option value="name_asc"   <?= $sort === 'name_asc'   ? 'selected' : '' ?>>Name A–Z</option>
        </select>

        <button type="submit" class="btn">Search</button>
        <a href="index.php" class="btn" style="background:#888;">Reset</a>
    </form>

    <!-- PRODUCT GRID -->
    <?php if (!$products): ?>
        <p>No products match your search.</p>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $p): ?>
        <div class="card product-card-click"
             data-id="<?= (int)$p['id'] ?>"
             data-name="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
             data-price="RM <?= number_format($p['price'], 2) ?>"
             data-stock="<?= (int)$p['stock'] ?>"
             data-category="<?= htmlspecialchars($p['category'] ?? 'Uncategorised', ENT_QUOTES) ?>"
             data-desc="<?= htmlspecialchars($p['description'] ?? 'No description available.', ENT_QUOTES) ?>"
             data-image="<?= !empty($p['image']) ? 'uploads/' . htmlspecialchars($p['image'], ENT_QUOTES) : 'uploads/placeholder.png' ?>">

            <!-- ✅ PRODUCT IMAGE -->
            <?php if (!empty($p['image'])): ?>
                <img src="uploads/<?= htmlspecialchars($p['image']) ?>"
                     alt="<?= htmlspecialchars($p['name']) ?>"
                     style="width:100%; height:200px; object-fit:cover; border-radius:6px;">
            <?php else: ?>
                <img src="uploads/placeholder.png"
                     alt="No image"
                     style="width:100%; height:160px; object-fit:cover; border-radius:6px; opacity:.6;">
            <?php endif; ?>

            <h3><?= htmlspecialchars($p['name']) ?></h3>
            <p class="desc"><?= htmlspecialchars($p['description'] ?? '') ?></p>
            <p>RM <?= number_format($p['price'], 2) ?></p>
            <div class="stock">Stock: <?= $p['stock'] ?></div>

            <form method="post" action="cart.php" onclick="event.stopPropagation();">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="number" name="qty" value="1" min="1" style="width:50px; margin-right:5px;">
                <button name="add_to_cart" type="submit" class="btn">Add to Cart</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- PAGINATION -->
    <?php if ($totalPages > 1): ?>
    <div style="margin:20px 0; display:flex; gap:6px; flex-wrap:wrap;">
        <?php if ($page > 1): ?>
            <a class="btn" href="<?= htmlspecialchars(buildQuery(['page' => $page - 1])) ?>">‹ Prev</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="btn" style="background:#333; color:#fff;"><?= $i ?></span>
            <?php else: ?>
                <a class="btn" href="<?= htmlspecialchars(buildQuery(['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a class="btn" href="<?= htmlspecialchars(buildQuery(['page' => $page + 1])) ?>">Next ›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- ===== PRODUCT MODAL ===== -->
<div id="productModal" class="modal-overlay">
    <div class="modal-box">
        <button class="modal-close" id="modalClose" aria-label="Close">×</button>

        <div class="modal-grid">
            <div class="modal-image">
                <img id="modalImg" src="" alt="">
            </div>
            <div class="modal-info">
                <div class="modal-category" id="modalCategory"></div>
                <h2 id="modalName"></h2>
                <p class="modal-price" id="modalPrice"></p>
                <p class="modal-stock" id="modalStock"></p>
                <p class="modal-desc" id="modalDesc"></p>

                <form method="post" action="cart.php" class="modal-cart-form">
                    <input type="hidden" name="product_id" id="modalProductId" value="">
                    <input type="number" name="qty" value="1" min="1" id="modalQty">
                    <button name="add_to_cart" type="submit" class="btn">Add to Cart</button>
                </form>
            </div>
        </div>
    </div>
</div>

<button id="backToTop" aria-label="Back to top">↑ Top</button>

<footer>
    <p>Thank you for visiting Sarawak Craft!</p>
    <p>🕐 Current time: <span id="clock"></span></p>
    <p>&copy; <span id="year"></span> From Sarawak To All </p>
</footer>

<script src="script.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal    = document.getElementById('productModal');
    const closeBtn = document.getElementById('modalClose');
    const cards    = document.querySelectorAll('.product-card-click');

    if (!modal || !cards.length) return;

    function openModal(card) {
        document.getElementById('modalImg').src              = card.dataset.image;
        document.getElementById('modalImg').alt              = card.dataset.name;
        document.getElementById('modalName').textContent     = card.dataset.name;
        document.getElementById('modalPrice').textContent    = card.dataset.price;
        document.getElementById('modalStock').textContent    = 'Stock: ' + card.dataset.stock;
        document.getElementById('modalCategory').textContent = card.dataset.category;
        document.getElementById('modalDesc').textContent     = card.dataset.desc;
        document.getElementById('modalProductId').value      = card.dataset.id;
        document.getElementById('modalQty').value            = 1;

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            if (e.target.closest('form')) return;
            openModal(card);
        });
    });

    closeBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
    });
});
</script>

</body>
</html>