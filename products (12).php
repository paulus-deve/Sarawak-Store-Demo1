<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed. Use GET.']);
    exit;
}

$pdo = null;
$dbFile  = __DIR__ . '/../config/db.php';
$cfgFile = __DIR__ . '/../config/config.php';

if (file_exists($dbFile)) {
    require_once $dbFile;
}

if (!($pdo instanceof PDO)) {
    $cfg  = file_exists($cfgFile) ? require $cfgFile : [];
    $host = $cfg['db_host'] ?? '127.0.0.1';
    $db   = $cfg['db_name'] ?? 'sarawak_crafts_db';
    $user = $cfg['db_user'] ?? 'root';
    $pass = $cfg['db_pass'] ?? '';

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Database connection failed: ' . $e->getMessage(),
        ]);
        exit;
    }
}

try {
    $productId = trim((string)($_GET['id'] ?? ''));
    $slug      = trim((string)($_GET['slug'] ?? ''));

    if ($productId !== '' || $slug !== '') {
        $sql = "
            SELECT
                p.product_id,
                p.category_id,
                c.name AS category_name,
                c.slug AS category_slug,
                p.name,
                p.slug,
                p.description,
                p.price,
                p.stock,
                p.image_path,
                p.is_available,
                p.created_at,
                p.updated_at
            FROM products p
            LEFT JOIN categories c ON c.category_id = p.category_id
            WHERE " . ($productId !== '' ? 'p.product_id = :val' : 'p.slug = :val') . "
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':val' => $productId !== '' ? (int)$productId : $slug]);
        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
            exit;
        }

        $product['product_id']   = (int)$product['product_id'];
        $product['category_id']  = (int)$product['category_id'];
        $product['price']        = (float)$product['price'];
        $product['stock']        = (int)$product['stock'];
        $product['is_available'] = (int)$product['is_available'];

        echo json_encode([
            'status' => 'success',
            'data'   => $product,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $search   = trim((string)($_GET['q'] ?? $_GET['search'] ?? ''));
    $category = trim((string)($_GET['category'] ?? ''));
    $sort     = strtolower(trim((string)($_GET['sort'] ?? 'newest')));

    $where  = ['p.is_available = 1'];
    $params = [];

    if ($search !== '') {
        $like              = '%' . $search . '%';
        $where[]           = '(p.name LIKE :q_name OR p.description LIKE :q_desc)';
        $params[':q_name'] = $like;
        $params[':q_desc'] = $like;
    }

    if ($category !== '' && strtolower($category) !== 'all') {
        if (ctype_digit($category)) {
            $where[]           = 'p.category_id = :cat_id';
            $params[':cat_id'] = (int)$category;
        } else {
            $where[]             = 'c.slug = :cat_slug';
            $params[':cat_slug'] = $category;
        }
    }

    $orderBy = match ($sort) {
        'price_asc'  => 'p.price ASC, p.product_id ASC',
        'price_desc' => 'p.price DESC, p.product_id ASC',
        'name_asc'   => 'p.name ASC',
        'name_desc'  => 'p.name DESC',
        'oldest'     => 'p.product_id ASC',
        default      => 'p.product_id DESC',
    };

    $sql = "
        SELECT
            p.product_id,
            p.category_id,
            c.name AS category_name,
            c.slug AS category_slug,
            p.name,
            p.slug,
            p.description,
            p.price,
            p.stock,
            p.image_path,
            p.is_available,
            p.created_at,
            p.updated_at
        FROM products p
        LEFT JOIN categories c ON c.category_id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY {$orderBy}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    foreach ($products as &$row) {
        $row['product_id']   = (int)$row['product_id'];
        $row['category_id']  = (int)$row['category_id'];
        $row['price']        = (float)$row['price'];
        $row['stock']        = (int)$row['stock'];
        $row['is_available'] = (int)$row['is_available'];
    }
    unset($row);

    $catStmt    = $pdo->query("SELECT category_id, name, slug FROM categories WHERE is_active = 1 ORDER BY name ASC");
    $categories = $catStmt->fetchAll();

    echo json_encode([
        'status'     => 'success',
        'count'      => count($products),
        'filters'    => [
            'q'        => $search,
            'category' => $category,
            'sort'     => $sort,
        ],
        'categories' => $categories,
        'data'       => $products,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Query failed: ' . $e->getMessage(),
    ]);
}