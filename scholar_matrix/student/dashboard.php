<?php
// student/dashboard.php - Student Home
// Shows all subjects with TAE and CAE status
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'student') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$studentId = $_SESSION['user_id'];

// Get all subjects
$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scholar Matrix - Dashboard</title>
    <link rel="stylesheet" href="../style.css">
    <style>body { display: block; }</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix</a>
    <div class="navbar-links">
        <span>👋 <?php echo $_SESSION['user_name']; ?></span>
        <a href="my_results.php">🏆 My Results</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="padding-top:85px;">
<div class="card-wide">
    <h1>My Exams</h1>
    <p class="welcome-text">Hello <strong><?php echo $_SESSION['user_name']; ?></strong>! Here are all your subjects and exam statuses.</p>

    <?php if (mysqli_num_rows($subjects) == 0): ?>
        <p class="info">No subjects available yet. Check back later!</p>
    <?php else: ?>

    <?php while ($sub = mysqli_fetch_assoc($subjects)):
        $sid = $sub['subject_id'];

        // Get TAE exams for this subject
        $taes = mysqli_query($conn, "SELECT * FROM tae_exams WHERE subject_id='$sid' ORDER BY exam_type");

        // Get CAE exams for this subject
        $caes = mysqli_query($conn, "SELECT * FROM cae_exams WHERE subject_id='$sid' ORDER BY exam_type");
    ?>

    <div class="subject-card">
        <h3>📚 <?php echo $sub['subject_name']; ?></h3>

        <!-- TAE Exams -->
        <?php if (mysqli_num_rows($taes) == 0 && mysqli_num_rows($caes) == 0): ?>
            <p style="color:#aaa; font-size:13px;">No exams created for this subject yet.</p>
        <?php endif; ?>

        <?php while ($tae = mysqli_fetch_assoc($taes)):
            $taeId = $tae['tae_id'];

            // Check if student already attempted this TAE
            $attempted = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT score FROM tae_results WHERE student_id='$studentId' AND tae_id='$taeId'"));

            // Count questions
            $qCount = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT COUNT(*) as c FROM tae_questions WHERE tae_id='$taeId'"))['c'];
        ?>
        <div class="exam-row">
            <div>
                <strong><?php echo $tae['exam_type']; ?></strong>
                <span class="badge badge-blue" style="margin-left:8px;">MCQ</span>

                <!-- Exam status badge -->
                <span class="badge <?php echo $tae['status']=='active' ? 'badge-green' : 'badge-red'; ?>" style="margin-left:6px;">
                    <?php echo $tae['status']=='active' ? '🟢 Active' : '🔴 Closed'; ?>
                </span>

                <span style="color:#888; font-size:12px; margin-left:8px;">
                    ⏱️ <?php echo $tae['timer_minutes']; ?> min &nbsp;·&nbsp; <?php echo $qCount; ?> questions &nbsp;·&nbsp; Out of 10
                </span>
            </div>

            <div>
                <?php if ($attempted): ?>
                    <!-- Already attempted — show score -->
                    <span class="badge badge-green">
                        ✅ Attempted &nbsp;|&nbsp; Score: <?php echo $attempted['score']; ?>/10
                    </span>
                <?php elseif ($tae['status'] == 'closed'): ?>
                    <!-- Exam is closed -->
                    <span class="badge badge-red">🔴 Exam Closed</span>
                <?php elseif ($qCount == 0): ?>
                    <!-- No questions yet -->
                    <span class="badge badge-gray">No questions yet</span>
                <?php else: ?>
                    <!-- Can attempt -->
                    <a href="attempt_tae.php?tae_id=<?php echo $taeId; ?>"
                       class="btn btn-green btn-small" style="text-decoration:none;">
                        Start Exam →
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>

        <!-- CAE Exams -->
        <?php while ($cae = mysqli_fetch_assoc($caes)):
            $caeId = $cae['cae_id'];

            // Check if marks entered for this student
            $markRow = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT marks_obtained FROM cae_marks WHERE student_id='$studentId' AND cae_id='$caeId'"));
        ?>
        <div class="exam-row">
            <div>
                <strong><?php echo $cae['exam_type']; ?></strong>
                <span class="badge badge-purple" style="margin-left:8px;">Written</span>
                <span style="color:#888; font-size:12px; margin-left:8px;">
                    Out of <?php echo $cae['max_marks']; ?>
                </span>
            </div>

            <div>
                <?php if ($markRow): ?>
                    <!-- Marks entered by admin -->
                    <span class="badge badge-green">
                        ✅ Marks: <?php echo $markRow['marks_obtained']; ?>/<?php echo $cae['max_marks']; ?>
                    </span>
                <?php else: ?>
                    <!-- Marks not yet entered -->
                    <span class="badge badge-orange">⏳ Marks Pending</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>

    </div>
    <?php endwhile; ?>
    <?php endif; ?>

    <!-- View Final Results button -->
    <div style="margin-top:20px; text-align:center;">
        <a href="my_results.php" class="btn btn-green" style="display:inline-block; width:auto; padding:12px 35px; text-decoration:none;">
            🏆 View My Final Results
        </a>
    </div>

</div>
</div>
</body>
</html>
