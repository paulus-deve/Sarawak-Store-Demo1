<?php
session_start();
require 'db.php';

// Protect admin page
if (
    !isset($_SESSION['admin_id']) ||
    ($_SESSION['admin_role'] ?? '') !== 'admin'
) {
    header("Location: admin_login.html");
    exit();
}

$adminId = (int)$_SESSION['admin_id'];
$message = "";

try {
    $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details) VALUES (?, ?, ?)")
        ->execute([$adminId, 'VIEW_MEMBERS', 'Viewed members list']);
} catch (PDOException $e) { /* ignore */ }

try {
    // Customers who bought THIS admin's products
    // (kalau nak semua customer, buang bahagian WHERE EXISTS)
    $stmt = $pdo->prepare("
        SELECT DISTINCT
            u.id,
            u.name,
            u.email,
            u.phone,
            u.address,
            u.city,
            u.postcode,
            u.created_at
        FROM users u
        WHERE u.role = 'customer'
        ORDER BY u.id DESC
    ");
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalMembers = count($members);

} catch (PDOException $e) {
    die("Members Error: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members | Sarawak Crafts</title>

    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f4f5f9; color: #1a1a1a; }
        .dashboard-container { display: flex; min-height: 100vh; }

        .sidebar {
            width: 240px;
            background: #174638;
            color: #fff;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
        }
        .sidebar .logo h2 { margin: 0; font-size: 1.2rem; }
        .sidebar .logo p { margin: 4px 0 20px; font-size: .8rem; color: #b8d0c6; }
        .sidebar nav { display: flex; flex-direction: column; gap: 6px; }
        .sidebar nav a {
            color: #fff;
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: .95rem;
        }
        .sidebar nav a:hover, .sidebar nav a.active { background: #205b49; }
        .sidebar-bottom { margin-top: auto; }
        .sidebar-bottom a {
            display: block; text-align: center; padding: 10px;
            background: #e74c3c; color: #fff; text-decoration: none;
            border-radius: 8px; font-weight: 600;
        }

        .main-content { flex: 1; padding: 28px; min-width: 0; }

        .topbar {
            display: flex; justify-content: space-between;
            align-items: center; margin-bottom: 24px;
        }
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

        table { width: 100%; border-collapse: collapse; }
        th, td {
            text-align: left; padding: 10px 8px;
            border-bottom: 1px solid #eee; font-size: .92rem;
            vertical-align: top;
        }
        th { color: #555; font-weight: 600; }

        /* =========================================
           MOBILE VIEW — SAMA 100% DENGAN admin_dashboard
           ========================================= */
        @media (max-width: 900px) {
            .dashboard-container { flex-direction: column; }
            .sidebar { width: 100%; padding: 14px 16px; }
            .sidebar .logo { display: none; }

            .sidebar nav {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 6px;
            }
            .sidebar nav a {
                padding: 8px 12px;
                font-size: .88rem;
            }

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
            table, thead, tbody, th, td, tr {
                display: block;
                width: 100%;
            }
            thead { display: none; }

            tr {
                background: #fff;
                border: 1px solid #e5e7eb;
                border-radius: 10px;
                padding: 12px;
                margin-bottom: 14px;
                box-shadow: 0 2px 10px rgba(0,0,0,.04);
            }

            td {
                border: none;
                padding: 6px 0;
                display: flex;
                justify-content: space-between;
                gap: 12px;
                font-size: .92rem;
                text-align: right;
            }

            td::before {
                content: attr(data-label);
                font-weight: 600;
                color: #555;
                text-align: left;
                flex-shrink: 0;
            }

            td[colspan] {
                display: block;
                text-align: center;
            }
            td[colspan]::before { content: none; }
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
            <a href="admin_products.php">Products</a>
            <a href="admin_members.php" class="active">Members</a>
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
                <h1>Members</h1>
                <p>Manage registered Sarawak Crafts customers</p>
            </div>
            <div class="admin-profile"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator') ?></div>
        </header>

        <section class="stats-grid">
            <div class="stat-card">
                <p>Total Members</p>
                <h2><?= (int)$totalMembers ?></h2>
                <span>Registered customer accounts</span>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Registered Members</h2>
                <span>Customer information</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>City</th>
                        <th>Postcode</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($members)): ?>
                    <?php foreach ($members as $m): ?>
                    <tr>
                        <td data-label="ID"><?= (int)$m['id'] ?></td>
                        <td data-label="Full Name"><?= htmlspecialchars($m['name'] ?? '') ?></td>
                        <td data-label="Email"><?= htmlspecialchars($m['email'] ?? '') ?></td>
                        <td data-label="Phone"><?= htmlspecialchars($m['phone'] ?? '-') ?></td>
                        <td data-label="Address"><?= htmlspecialchars($m['address'] ?? '-') ?></td>
                        <td data-label="City"><?= htmlspecialchars($m['city'] ?? '-') ?></td>
                        <td data-label="Postcode"><?= htmlspecialchars($m['postcode'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No registered members found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>

    </main>
</div>

</body>
</html>