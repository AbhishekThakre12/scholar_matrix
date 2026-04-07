<?php
// admin/dashboard.php - Admin Home
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$adminId = $_SESSION['user_id'];

// Count stats
$totalStudents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM users WHERE role='student'"))['t'];
$totalSubjects = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM subjects"))['t'];
$totalTAE      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM tae_exams"))['t'];
$totalCAE      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM cae_exams"))['t'];

// Get all subjects with exam info
$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Dashboard</title>
<link rel="stylesheet" href="../style.css">
<style>body{display:block;}</style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix Admin</a>
    <div class="navbar-links">
        <span>👋 <?php echo $_SESSION['user_name']; ?></span>
        <a href="subjects.php">📚 Subjects</a>
        <a href="results.php">📊 Results</a>
        <a href="final_results.php">🏆 Final Results</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="padding-top:85px;">
<div class="card-wide">
    <h1>Admin Dashboard</h1>

    <!-- Stats row -->
    <div class="stats">
        <div class="stat-box"><h3><?php echo $totalStudents; ?></h3><p>Students</p></div>
        <div class="stat-box"><h3><?php echo $totalSubjects; ?></h3><p>Subjects</p></div>
        <div class="stat-box"><h3><?php echo $totalTAE; ?></h3><p>TAE Exams</p></div>
        <div class="stat-box"><h3><?php echo $totalCAE; ?></h3><p>CAE Exams</p></div>
    </div>

    <!-- Quick actions -->
    <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
        <a href="subjects.php" class="btn btn-green btn-small" style="text-decoration:none;">➕ Add Subject</a>
        <a href="create_tae.php" class="btn btn-blue btn-small" style="text-decoration:none;">📝 Create TAE</a>
        <a href="create_cae.php" class="btn btn-orange btn-small" style="text-decoration:none;">📋 Create CAE</a>
        <a href="final_results.php" class="btn btn-small" style="text-decoration:none;">🏆 Final Results</a>
    </div>

    <hr>
    <h2>All Subjects & Exams</h2>

    <?php if (mysqli_num_rows($subjects) == 0): ?>
        <p class="info">No subjects yet. <a href="subjects.php">Add a subject first!</a></p>
    <?php else: ?>
        <?php while ($sub = mysqli_fetch_assoc($subjects)):
            $sid = $sub['subject_id'];

            // Get TAE exams for this subject
            $taes = mysqli_query($conn, "SELECT * FROM tae_exams WHERE subject_id='$sid' ORDER BY exam_type");

            // Get CAE exams for this subject
            $caes = mysqli_query($conn, "SELECT * FROM cae_exams WHERE subject_id='$sid' ORDER BY exam_type");
        ?>
        <div class="subject-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3>📚 <?php echo $sub['subject_name']; ?></h3>
                <div>
                    <a href="create_tae.php?subject_id=<?php echo $sid; ?>" class="btn btn-blue btn-small" style="text-decoration:none;">+ TAE</a>
                    &nbsp;
                    <a href="create_cae.php?subject_id=<?php echo $sid; ?>" class="btn btn-orange btn-small" style="text-decoration:none;">+ CAE</a>
                </div>
            </div>

            <!-- TAE Exams -->
            <?php if (mysqli_num_rows($taes) == 0): ?>
                <p style="color:#aaa;font-size:13px;margin:5px 0;">No TAE exams yet.</p>
            <?php else: ?>
                <?php while ($tae = mysqli_fetch_assoc($taes)):
                    // Count attempts
                    $attempts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT student_id) as c FROM tae_results WHERE tae_id='{$tae['tae_id']}'"))['c'];
                    // Count questions
                    $qCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM tae_questions WHERE tae_id='{$tae['tae_id']}'"))['c'];
                ?>
                <div class="exam-row">
                    <div>
                        <strong><?php echo $tae['exam_type']; ?></strong>
                        <span class="badge <?php echo $tae['status']=='active' ? 'badge-green' : 'badge-red'; ?>" style="margin-left:8px;">
                            <?php echo ucfirst($tae['status']); ?>
                        </span>
                        <span style="color:#888;font-size:12px;margin-left:8px;">
                            ⏱️ <?php echo $tae['timer_minutes']; ?>min &nbsp;·&nbsp; <?php echo $qCount; ?> questions &nbsp;·&nbsp; <?php echo $attempts; ?> attempts
                        </span>
                    </div>
                    <div style="display:flex;gap:6px;">
                        <a href="add_tae_question.php?tae_id=<?php echo $tae['tae_id']; ?>" class="btn btn-blue btn-small" style="text-decoration:none;">Questions</a>
                        <a href="toggle_tae.php?tae_id=<?php echo $tae['tae_id']; ?>" class="btn btn-small <?php echo $tae['status']=='active' ? 'btn-red' : 'btn-green'; ?>" style="text-decoration:none;">
                            <?php echo $tae['status']=='active' ? 'Close' : 'Open'; ?>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>

            <!-- CAE Exams -->
            <?php if (mysqli_num_rows($caes) > 0): ?>
                <?php while ($cae = mysqli_fetch_assoc($caes)):
                    $marksEntered = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM cae_marks WHERE cae_id='{$cae['cae_id']}'"))['c'];
                ?>
                <div class="exam-row">
                    <div>
                        <strong><?php echo $cae['exam_type']; ?></strong>
                        <span class="badge badge-purple" style="margin-left:8px;">Written</span>
                        <span style="color:#888;font-size:12px;margin-left:8px;">
                            Out of <?php echo $cae['max_marks']; ?> &nbsp;·&nbsp; <?php echo $marksEntered; ?> marks entered
                        </span>
                    </div>
                    <a href="enter_cae_marks.php?cae_id=<?php echo $cae['cae_id']; ?>" class="btn btn-orange btn-small" style="text-decoration:none;">Enter Marks</a>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
</div>
</body></html>
