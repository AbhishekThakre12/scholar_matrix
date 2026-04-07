<?php
// admin/create_tae.php - Create TAE-1 or TAE-2 exam
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$success = ""; $error = "";
$adminId = $_SESSION['user_id'];

// Pre-select subject if passed via URL
$preSubject = isset($_GET['subject_id']) ? $_GET['subject_id'] : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject_id    = $_POST['subject_id'];
    $exam_type     = $_POST['exam_type'];
    $timer_minutes = $_POST['timer_minutes'];

    // Check if this TAE type already exists for this subject
    $check = mysqli_query($conn, "SELECT tae_id FROM tae_exams WHERE subject_id='$subject_id' AND exam_type='$exam_type'");
    if (mysqli_num_rows($check) > 0) {
        $error = "$exam_type already exists for this subject!";
    } else {
        mysqli_query($conn, "INSERT INTO tae_exams (subject_id, exam_type, timer_minutes, status, created_by)
                             VALUES ('$subject_id', '$exam_type', '$timer_minutes', 'active', '$adminId')");
        $newId = mysqli_insert_id($conn);
        $success = "$exam_type created! Now add questions.";
        header("Location: add_tae_question.php?tae_id=$newId");
        exit();
    }
}

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Create TAE</title>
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
    <h1>📝 Create TAE Exam</h1>

    <?php if ($error) echo "<div class='error'>❌ $error</div>"; ?>

    <form method="POST">
        <label>Subject:</label>
        <select name="subject_id" required>
            <option value="">-- Select Subject --</option>
            <?php while ($sub = mysqli_fetch_assoc($subjects)): ?>
                <option value="<?php echo $sub['subject_id']; ?>" <?php echo $preSubject==$sub['subject_id'] ? 'selected' : ''; ?>>
                    <?php echo $sub['subject_name']; ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Exam Type:</label>
        <select name="exam_type" required>
            <option value="">-- Select --</option>
            <option value="TAE-1">TAE-1</option>
            <option value="TAE-2">TAE-2</option>
        </select>

        <label>⏱️ Timer (minutes):</label>
        <input type="number" name="timer_minutes" value="10" min="1" max="120" required>

        <small style="color:#888;display:block;margin-top:-14px;margin-bottom:16px;">
            Score = (correct answers / total questions) × 10. Out of 10 always.
        </small>

        <button type="submit" class="btn">Create TAE Exam</button>
    </form>

    <a href="dashboard.php" class="btn btn-orange">← Dashboard</a>
</div>
</div>
</body></html>
