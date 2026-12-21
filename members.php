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

// Database and audit helper
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/audit-helper.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';

// Handle member status change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        // Validate CSRF token
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Invalid request. Please try again.");
        }

        $userId = (int)($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            throw new Exception("Invalid member ID.");
        }

        // Retrieve current member status
        $stmt = $pdo->prepare("
            SELECT user_id, full_name, is_active
            FROM users
            WHERE user_id = ? AND role = 'member'
        ");
        $stmt->execute([$userId]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            throw new Exception("Member not found.");
        }

        // Determine new status
        $oldStatus = (int)$member['is_active'];
        $newStatus = $oldStatus === 1 ? 0 : 1;

        // Update member status
        $update = $pdo->prepare("
            UPDATE users
            SET is_active = ?
            WHERE user_id = ? AND role = 'member'
        ");
        $update->execute([$newStatus, $userId]);

        // Record the action in audit logs
        auditLog(
            $pdo,
            (int)$_SESSION['admin_id'],
            'MEMBER_STATUS_CHANGE',
            'users',
            $userId,
            $oldStatus ? 'Active' : 'Inactive',
            $newStatus ? 'Active' : 'Inactive',
            "Changed account status for member: " . $member['full_name']
        );

        $_SESSION['member_message'] = $newStatus
            ? "Member account activated successfully."
            : "Member account deactivated successfully.";

        header("Location: members.php");
        exit();

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    } catch (PDOException $e) {
        $message = "Database operation failed. Please try again.";
        $messageType = 'error';
    }
}

// Display success message after redirect
if (isset($_SESSION['member_message'])) {
    $message = $_SESSION['member_message'];
    unset($_SESSION['member_message']);
}

// Retrieve registered members
try {
    $stmt = $pdo->query("
        SELECT
            user_id,
            full_name,
            email,
            contact_number,
            delivery_address,
            postcode,
            city,
            is_active
        FROM users
        WHERE role = 'member'
        ORDER BY user_id DESC
    ");

    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalMembers = count($members);
    $activeMembers = 0;
    $inactiveMembers = 0;

    foreach ($members as $member) {
        if ((int)$member['is_active'] === 1) {
            $activeMembers++;
        } else {
            $inactiveMembers++;
        }
    }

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

    <link rel="stylesheet" href="../assets/css/admin.css">

    <style>
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status.active {
            background: #e4f5e9;
            color: #267548;
        }

        .status.inactive {
            background: #ffe8e8;
            color: #b52d2d;
        }

        .btn-toggle {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-activate {
            background: #e4f5e9;
            color: #267548;
        }

        .btn-deactivate {
            background: #ffe8e8;
            color: #b52d2d;
        }

        .message {
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .message.success {
            background: #e4f5e9;
            color: #236b3b;
        }

        .message.error {
            background: #ffe8e8;
            color: #b52d2d;
        }

        .member-action-form {
            margin: 0;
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
            <a href="products.php">Products</a>
            <a href="members.php" class="active">Members</a>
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
                <h1>Members</h1>
                <p>Manage registered Sarawak Crafts members</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>

        </header>

        <!-- Messages -->
        <?php if ($message !== ''): ?>
            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Member Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <p>Total Members</p>
                <h2><?= (int)$totalMembers ?></h2>
                <span>Registered member accounts</span>
            </div>

            <div class="stat-card">
                <p>Active Members</p>
                <h2><?= (int)$activeMembers ?></h2>
                <span>Currently active accounts</span>
            </div>

            <div class="stat-card">
                <p>Inactive Members</p>
                <h2><?= (int)$inactiveMembers ?></h2>
                <span>Deactivated accounts</span>
            </div>

        </section>

        <!-- Members Table -->
        <section class="content-card">

            <div class="section-heading">
                <h2>Registered Members</h2>
                <span>Member information and account status</span>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Contact Number</th>
                        <th>City</th>
                        <th>Postcode</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($members)): ?>

                        <?php foreach ($members as $member): ?>

                            <tr>

                                <td>
                                    <?= (int)$member['user_id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($member['full_name'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($member['email'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($member['contact_number'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($member['city'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($member['postcode'] ?? '') ?>
                                </td>

                                <td>
                                    <?php if ((int)$member['is_active'] === 1): ?>

                                        <span class="status active">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="status inactive">
                                            Inactive
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>

                                    <form method="POST"
                                          class="member-action-form"
                                          onsubmit="return confirm('Are you sure you want to change this member account status?');">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int)$member['user_id'] ?>">

                                        <?php if ((int)$member['is_active'] === 1): ?>

                                            <button
                                                type="submit"
                                                class="btn-toggle btn-deactivate">
                                                Deactivate
                                            </button>

                                        <?php else: ?>

                                            <button
                                                type="submit"
                                                class="btn-toggle btn-activate">
                                                Activate
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">
                                No registered members found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>