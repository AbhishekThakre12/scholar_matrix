<?php
// admin/final_results.php
// Final = TAE1 + TAE2 + ((CAE1 + CAE2) / 2) per subject per student
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$filterSubject = isset($_GET['subject_id']) ? $_GET['subject_id'] : "";

$subjects  = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
$students  = mysqli_query($conn, "SELECT * FROM users WHERE role='student' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Final Results</title>
<link rel="stylesheet" href="../style.css">
<style>
body{display:block;}
.final-table th { font-size:12px; padding:8px 10px; }
.final-table td { font-size:13px; padding:8px 10px; }
</style>
</head>
<body>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="results.php">📊 Exam Results</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="padding-top:85px;align-items:flex-start;">
<div class="card-wide">
    <h1>🏆 Final Results</h1>
    <p class="welcome-text">Final = TAE-1 + TAE-2 + Average of (CAE-1 + CAE-2) &nbsp;·&nbsp; Max: 40</p>

    <!-- Filter by subject -->
    <form method="GET" class="filter-bar">
        <select name="subject_id">
            <option value="">All Subjects</option>
            <?php
            $subList = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
            while ($s = mysqli_fetch_assoc($subList)):
            ?>
                <option value="<?php echo $s['subject_id']; ?>" <?php echo $filterSubject==$s['subject_id'] ? 'selected':''; ?>>
                    <?php echo $s['subject_name']; ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-blue btn-small">🔍 Filter</button>
        <a href="final_results.php" class="btn btn-orange btn-small" style="text-decoration:none;">Clear</a>
    </form>

    <?php
    $subWhere = $filterSubject ? "WHERE subject_id='$filterSubject'" : "";
    $subjectsFiltered = mysqli_query($conn, "SELECT * FROM subjects $subWhere ORDER BY subject_name");

    while ($sub = mysqli_fetch_assoc($subjectsFiltered)):
        $sid = $sub['subject_id'];

        // Get TAE exams for this subject
        $tae1Row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tae_id FROM tae_exams WHERE subject_id='$sid' AND exam_type='TAE-1'"));
        $tae2Row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT tae_id FROM tae_exams WHERE subject_id='$sid' AND exam_type='TAE-2'"));
        $cae1Row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT cae_id, max_marks FROM cae_exams WHERE subject_id='$sid' AND exam_type='CAE-1'"));
        $cae2Row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT cae_id, max_marks FROM cae_exams WHERE subject_id='$sid' AND exam_type='CAE-2'"));

        $tae1Id = $tae1Row ? $tae1Row['tae_id'] : null;
        $tae2Id = $tae2Row ? $tae2Row['tae_id'] : null;
        $cae1Id = $cae1Row ? $cae1Row['cae_id'] : null;
        $cae2Id = $cae2Row ? $cae2Row['cae_id'] : null;
    ?>
    <div class="marksheet" style="margin-bottom:25px;">
        <div class="marksheet-header">📚 <?php echo $sub['subject_name']; ?></div>
        <div style="padding:15px;">
            <?php if (!$tae1Id && !$tae2Id && !$cae1Id && !$cae2Id): ?>
                <p class="info">No exams created for this subject yet.</p>
            <?php else: ?>
            <table class="final-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>TAE-1 /10</th>
                        <th>TAE-2 /10</th>
                        <th>CAE-1 /<?php echo $cae1Row ? $cae1Row['max_marks'] : 20; ?></th>
                        <th>CAE-2 /<?php echo $cae2Row ? $cae2Row['max_marks'] : 20; ?></th>
                        <th>CAE Avg</th>
                        <th>Final /40</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $students2 = mysqli_query($conn, "SELECT * FROM users WHERE role='student' ORDER BY name");
                while ($stu = mysqli_fetch_assoc($students2)):
                    $stuId = $stu['id'];

                    // Get TAE scores
                    $t1 = $tae1Id ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT score FROM tae_results WHERE student_id='$stuId' AND tae_id='$tae1Id'")) : null;
                    $t2 = $tae2Id ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT score FROM tae_results WHERE student_id='$stuId' AND tae_id='$tae2Id'")) : null;

                    // Get CAE marks
                    $c1 = $cae1Id ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT marks_obtained FROM cae_marks WHERE student_id='$stuId' AND cae_id='$cae1Id'")) : null;
                    $c2 = $cae2Id ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT marks_obtained FROM cae_marks WHERE student_id='$stuId' AND cae_id='$cae2Id'")) : null;

                    $tae1Score = $t1 ? $t1['score'] : null;
                    $tae2Score = $t2 ? $t2['score'] : null;
                    $cae1Marks = $c1 ? $c1['marks_obtained'] : null;
                    $cae2Marks = $c2 ? $c2['marks_obtained'] : null;

                    // Skip student if no data at all for this subject
                    if ($tae1Score===null && $tae2Score===null && $cae1Marks===null && $cae2Marks===null) continue;

                    // CAE Average = (CAE1 + CAE2) / 2
                    // If only one CAE exists, use that value
                    if ($cae1Marks !== null && $cae2Marks !== null) {
                        $caeAvg = ($cae1Marks + $cae2Marks) / 2;
                    } elseif ($cae1Marks !== null) {
                        $caeAvg = $cae1Marks;
                    } elseif ($cae2Marks !== null) {
                        $caeAvg = $cae2Marks;
                    } else {
                        $caeAvg = null;
                    }

                    // Final = TAE1 + TAE2 + CAE Avg
                    $final = null;
                    if ($tae1Score !== null || $tae2Score !== null || $caeAvg !== null) {
                        $final = ($tae1Score ?? 0) + ($tae2Score ?? 0) + ($caeAvg ?? 0);
                    }
                ?>
                <tr>
                    <td><strong><?php echo $stu['name']; ?></strong><br><small style="color:#888;"><?php echo $stu['email']; ?></small></td>
                    <td><?php echo $tae1Score !== null ? $tae1Score : '<span style="color:#ccc;">—</span>'; ?></td>
                    <td><?php echo $tae2Score !== null ? $tae2Score : '<span style="color:#ccc;">—</span>'; ?></td>
                    <td><?php echo $cae1Marks !== null ? $cae1Marks : '<span style="color:#ccc;">—</span>'; ?></td>
                    <td><?php echo $cae2Marks !== null ? $cae2Marks : '<span style="color:#ccc;">—</span>'; ?></td>
                    <td><?php echo $caeAvg !== null ? round($caeAvg,2) : '<span style="color:#ccc;">—</span>'; ?></td>
                    <td><strong style="color:#1a1f5e;font-size:15px;"><?php echo $final !== null ? round($final,2) : '<span style="color:#ccc;">—</span>'; ?></strong></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; ?>
</div>
</div>
</body></html>
