<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scholar Matrix</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { display: block; }
        .home-wrap {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            min-height: 100vh; text-align: center; padding: 30px;
        }
        .logo { font-size: 52px; font-weight: bold; color: white;
                text-shadow: 2px 2px 8px rgba(0,0,0,0.4); margin-bottom: 8px; }
        .tagline { color: rgba(255,255,255,0.8); font-size: 17px; margin-bottom: 50px; }
        .home-buttons { display: flex; gap: 20px; flex-wrap: wrap; justify-content: center; }
        .home-btn {
            background: white; border: none; padding: 22px 55px;
            border-radius: 14px; font-size: 19px; font-weight: bold;
            cursor: pointer; text-decoration: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.25);
            transition: transform 0.2s;
        }
        .home-btn:hover { transform: translateY(-4px); }
        .btn-student { color: #1a1f5e; }
        .btn-admin   { color: #4a4a9f; }
        .sub-links { margin-top: 28px; color: rgba(255,255,255,0.78); font-size: 15px; }
        .sub-links a { color: white; font-weight: bold; text-decoration: none; }
        .sub-links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="home-wrap">
    <div class="logo">🎓 Scholar Matrix</div>
    <p class="tagline">Smart Exam Management System</p>

    <div class="home-buttons">
        <a href="student/login.php" class="home-btn btn-student">👨‍🎓 Student Login</a>
        <a href="admin/login.php"   class="home-btn btn-admin">🔐 Admin Login</a>
    </div>

    <p class="sub-links">
        New student? <a href="student/register.php">Register here</a>
        &nbsp;·&nbsp;
        New admin? <a href="admin/register.php">Admin Register</a>
    </p>
</div>
</body>
</html>
