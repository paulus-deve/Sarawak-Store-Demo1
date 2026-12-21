<?php
require 'db.php';

// HANDLE REGISTER
if (isset($_POST['name'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    if (strlen($pass) < 6) {
        die("Password must be at least 6 characters. <a href='register.html'>Go back</a>");
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hash]);
        header("Location: login.html");
        exit;
    } catch (PDOException $e) {
        die("Email already exists. <a href='register.html'>Go back</a>");
    }
}

// HANDLE LOGIN
if (isset($_POST['email']) && !isset($_POST['name'])) {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header("Location: index.php");
        exit;
    } else {
        die("Invalid email or password. <a href='login.html'>Go back</a>");
    }
}
?>