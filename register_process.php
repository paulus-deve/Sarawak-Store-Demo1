<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'customer';

    // Only allow valid roles
    if (!in_array($role, ['customer', 'admin'], true)) {
        $role = 'customer';
    }

    // Full Name: 3–100 chars, letters/spaces/' - . @ /
    if (!preg_match("/^[A-Za-z'\\-\\.@\\/ ]{3,100}$/", $name)) {
        echo "<script>alert('Full name must be 3–100 characters; letters, spaces and \\' - . @ / only.'); window.location.href='register.html';</script>";
        exit;
    }

    // Email: valid + max 100 + lowercase
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        echo "<script>alert('Please enter a valid email (max 100 characters).'); window.location.href='register.html';</script>";
        exit;
    }

    // Password: 10–64 chars with uppercase, lowercase, number, special
    if (
        strlen($password) < 10 || strlen($password) > 64 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[\W_]/', $password)
    ) {
        echo "<script>alert('Password must be 10–64 characters with uppercase, lowercase, number and special character.'); window.location.href='register.html';</script>";
        exit;
    }

    // Unique email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "<script>alert('That email is already registered.'); window.location.href='register.html';</script>";
        exit;
    }

    // Insert (lowercase email stored)
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $hash, $role]);

    echo "<script>alert('Registration successful! Please log in.'); window.location.href='login.html';</script>";
    exit;
}

header("Location: register.html");
exit;