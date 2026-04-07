<?php
// admin/create_cae.php - Create CAE-1 or CAE-2
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$success = ""; $error = "";
$adminId = $_SESSION['user_id'];
$preSubject = isset($_GET['subject_id']) ? $_GET['subject_id'] : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject_id = $_POST['subject_id'];
    $exam_type  = $_POST['exam_type'];
    $max_marks  = $_POST['max_marks'];

    $check = mysqli_query($conn, "SELECT cae_id FROM cae_exams WHERE subject_id='$subject_id' AND exam_type='$exam_type'");
    if (mysqli_num_rows($check) > 0) {
        $error = "$exam_type already exists for this subject!";
    } else {
        mysqli_query($conn, "INSERT INTO cae_exams (subject_id, exam_type, max_marks, created_by)
                             VALUES ('$subject_id', '$exam_type', '$max_marks', '$adminId')");
        $success = "$exam_type created!";
    }
}

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Create CAE</title>
<link rel="stylesheet" href="../style.css">
<style>body{display:block;}</style>
</head>
<body>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="padding-top:85px;">
<div class="card">
    <h1>📋 Create CAE Exam</h1>
    <?php if ($success) echo "<div class='success'>✅ $success <a href='dashboard.php'>Go to Dashboard</a></div>"; ?>
    <?php if ($error)   echo "<div class='error'>❌ $error</div>"; ?>

    <form method="POST">
        <label>Subject:</label>
        <select name="subject_id" required>
            <option value="">-- Select Subject --</option>
            <?php while ($sub = mysqli_fetch_assoc($subjects)): ?>
                <option value="<?php echo $sub['subject_id']; ?>" <?php echo $preSubject==$sub['subject_id'] ? 'selected':''; ?>>
                    <?php echo $sub['subject_name']; ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Exam Type:</label>
        <select name="exam_type" required>
            <option value="">-- Select --</option>
            <option value="CAE-1">CAE-1</option>
            <option value="CAE-2">CAE-2</option>
        </select>

        <label>Max Marks:</label>
        <input type="number" name="max_marks" value="20" min="1" max="100" required>
        <small style="color:#888;display:block;margin-top:-14px;margin-bottom:16px;">Default is 20. Admin will enter marks manually for each student.</small>

        <button type="submit" class="btn">Create CAE Exam</button>
    </form>
    <a href="dashboard.php" class="btn btn-orange">← Dashboard</a>
</div>
</div>
</body></html>
