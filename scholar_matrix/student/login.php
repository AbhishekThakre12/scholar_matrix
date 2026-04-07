<?php
session_start();
require_once '../db.php';
$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email=$_POST['email']; $password=$_POST['password'];
    $result = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND role='student'");
    if (mysqli_num_rows($result)==1) {
        $stu = mysqli_fetch_assoc($result);
        if ($password==$stu['password']) {
            $_SESSION['user_id']=$stu['id']; $_SESSION['user_name']=$stu['name']; $_SESSION['user_role']='student';
            header("Location: dashboard.php"); exit();
        } else { $error="Wrong password!"; }
    } else { $error="Student account not found!"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Student Login</title>
<link rel="stylesheet" href="../style.css"></head>
<body>
<div class="card">
    <h1>👨‍🎓 Student Login</h1>
    <?php if ($error) echo "<div class='error'>❌ $error</div>"; ?>
    <form method="POST">
        <label>Email:</label>
        <input type="email" name="email" placeholder="Your email" required>
        <label>Password:</label>
        <input type="password" name="password" placeholder="Your password" required>
        <button type="submit" class="btn">Login</button>
    </form>
    <div class="link-text">No account? <a href="register.php">Register here</a></div>
    <div class="link-text"><a href="../index.php">← Home</a></div>
</div>
</body></html>
