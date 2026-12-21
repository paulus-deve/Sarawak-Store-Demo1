<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {

        $_SESSION = [];
        session_regenerate_id(true);

        $_SESSION['admin_id']    = $admin['id'];
        $_SESSION['admin_name']  = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role']  = 'admin';

        // Log login
        try {
            $pdo->prepare("INSERT INTO audit_logs (admin_id, action, details) VALUES (?, ?, ?)")
                ->execute([$admin['id'], 'LOGIN', 'Admin logged in']);
        } catch (PDOException $e) { /* ignore */ }

        header("Location: admin_dashboard.php");
        exit;

    } else {
        header("Location: admin_login.html?error=1");
        exit;
    }
}

header("Location: admin_login.html");
exit;