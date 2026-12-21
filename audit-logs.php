<?php
require_once __DIR__ . '/../config/database.php';

session_start();

if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['admin_role']) ||
    $_SESSION['admin_role'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

// Get total audit log records
$totalLogs = 0;
$auditLogs = [];
$columns = [];

try {
    // Get table columns dynamically
    $columnQuery = $pdo->query("DESCRIBE admin_audit_logs");
    $columnInfo = $columnQuery->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columnInfo as $column) {
        $columns[] = $column['Field'];
    }

    // Determine sorting column
    $orderColumn = 'id';

    foreach (['created_at', 'timestamp', 'log_time', 'id'] as $candidate) {
        if (in_array($candidate, $columns, true)) {
            $orderColumn = $candidate;
            break;
        }
    }

    // Retrieve audit records
    $stmt = $pdo->query(
        "SELECT * FROM admin_audit_logs ORDER BY `$orderColumn` DESC"
    );

    $auditLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalLogs = count($auditLogs);

} catch (PDOException $e) {
    $error = "Unable to retrieve audit logs. Please check the database table.";
}

function displayValue($value) {
    if ($value === null || $value === '') {
        return '-';
    }

    if (is_string($value) && is_array(json_decode($value, true))) {
        return json_encode(
            json_decode($value, true),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );
    }

    return (string) $value;
}

function escapeHTML($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Audit Logs | Sarawak Crafts</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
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
            <a href="members.php">Members</a>
            <a href="orders.php">Orders</a>
            <a href="audit-logs.php" class="active">Audit Logs</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php">Logout</a>
        </div>

    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Header -->
        <header class="topbar">

            <div>
                <h1>Audit Logs</h1>
                <p>Monitor administrative activities and system records</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>

        </header>

        <!-- Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Audit Logs</p>

                <h2><?= $totalLogs ?></h2>

                <span>Recorded activities</span>
            </div>

        </section>

        <!-- Audit Log Table -->
        <section class="content-card">

            <div class="section-heading">
                <h2>System Activity Records</h2>
                <span>Activity monitoring</span>
            </div>

            <?php if (isset($error)): ?>

                <p><?= escapeHTML($error) ?></p>

            <?php elseif (empty($auditLogs)): ?>

                <p>No audit records found.</p>

            <?php else: ?>

                <div style="overflow-x: auto;">

                    <table>

                        <thead>
                            <tr>
                                <?php foreach ($columns as $column): ?>

                                    <th>
                                        <?= escapeHTML(
                                            ucwords(str_replace('_', ' ', $column))
                                        ) ?>
                                    </th>

                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($auditLogs as $log): ?>

                                <tr>

                                    <?php foreach ($columns as $column): ?>

                                        <td>
                                            <?= escapeHTML(
                                                displayValue($log[$column] ?? null)
                                            ) ?>
                                        </td>

                                    <?php endforeach; ?>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
