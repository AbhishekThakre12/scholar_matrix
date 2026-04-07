<?php
session_start();
require_once '../db.php';
$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = $_POST['email'];
    $password = $_POST['password'];
    $result   = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND role='admin'");
    if (mysqli_num_rows($result) == 1) {
        $admin = mysqli_fetch_assoc($result);
        if ($password == $admin['password']) {
            $_SESSION['user_id']   = $admin['id'];
            $_SESSION['user_name'] = $admin['name'];
            $_SESSION['user_role'] = 'admin';
            header("Location: dashboard.php"); exit();
        } else { $error = "Wrong password!"; }
    } else { $error = "Admin account not found!"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Admin Login</title>
<link rel="stylesheet" href="../style.css"></head>
<body>
<div class="card">
    <h1>🔐 Admin Login</h1>
    <?php if ($error) echo "<div class='error'>❌ $error</div>"; ?>
    <form method="POST">
        <label>Email:</label>
        <input type="email" name="email" placeholder="Admin email" required>
        <label>Password:</label>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" class="btn">Login</button>
    </form>
    <div class="link-text">No account? <a href="register.php">Register here</a></div>
    <div class="link-text"><a href="../index.php">← Back to Home</a></div>
</div>
</body></html>
