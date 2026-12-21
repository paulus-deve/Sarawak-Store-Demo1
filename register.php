<?php
require 'db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    if ($name === '' || $email === '' || $pass === '') {
        $msg = 'All fields required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Invalid email.';
    } elseif (strlen($pass) < 6) {
        $msg = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
            $stmt->execute([$name, $email, $hash]);
            header("Location: login.html");
            exit;
        } catch (PDOException $e) {
            $msg = 'Email already registered.';
        }
    }
}
?>
<!DOCTYPE html>
<html><head><title>Register</title></head><body>
<h2>Register</h2>
<p style="color:red"><?= htmlspecialchars($msg) ?></p>
<form method="post">
  Name: <input name="name" required><br><br>
  Email: <input name="email" type="email" required><br><br>
  Password: <input name="password" type="password" required><br><br>
  <button type="submit">Register</button>
</form>
<p><a href="login.php">Already have an account? Login</a></p>
</body></html>