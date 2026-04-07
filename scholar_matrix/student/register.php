<?php
session_start();
require_once '../db.php';
$success = ""; $error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name=$_POST['name']; $email=$_POST['email']; $password=$_POST['password']; $confirm=$_POST['confirm_password'];
    if ($name==""||$email==""||$password==""||$confirm=="") { $error="Fill all fields!"; }
    elseif ($password!=$confirm) { $error="Passwords do not match!"; }
    elseif (strlen($password)<4) { $error="Password must be at least 4 characters!"; }
    else {
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check)>0) { $error="Email already registered!"; }
        else {
            mysqli_query($conn, "INSERT INTO users (name,email,password,role) VALUES ('$name','$email','$password','student')");
            $success = "Registered! You can now login.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Register</title>
<link rel="stylesheet" href="../style.css"></head>
<body>
<div class="card">
    <h1>👨‍🎓 Student Register</h1>
    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>
    <?php if ($error)   echo "<div class='error'>❌ $error</div>"; ?>
    <?php if (!$success): ?>
    <form method="POST" onsubmit="return checkPass()">
        <label>Full Name:</label>
        <input type="text" name="name" placeholder="Your full name" required>
        <label>Email:</label>
        <input type="email" name="email" placeholder="Your email" required>
        <label>Password:</label>
        <input type="password" id="pw" name="password" placeholder="Create password" required>
        <label>Confirm Password:</label>
        <input type="password" id="cpw" name="confirm_password" placeholder="Repeat password" required>
        <button type="submit" class="btn">Register</button>
    </form>
    <?php endif; ?>
    <div class="link-text">Have account? <a href="login.php">Login</a></div>
    <div class="link-text"><a href="../index.php">← Home</a></div>
</div>
<script>
function checkPass(){
    if(document.getElementById('pw').value!=document.getElementById('cpw').value){
        alert('Passwords do not match!'); return false;
    } return true;
}
</script>
</body></html>
