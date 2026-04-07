<?php
// student/my_results.php
// Shows final result card per subject:
// Final = TAE1 + TAE2 + ((CAE1 + CAE2) / 2)   Max = 40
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
    <title>Scholar Matrix - My Results</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: block; background: linear-gradient(135deg, #1a1f5e 0%, #4a4a9f 100%); }
        .mark-cell { font-size: 16px; font-weight: bold; color: #1a1f5e; }
        .mark-empty { color: #ccc; }
        .final-score { font-size: 22px; font-weight: bold; color: #1a1f5e; }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix</a>
    <div class="navbar-links">
        <span>👋 <?php echo $_SESSION['user_name']; ?></span>
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="align-items:flex-start; padding-top:85px;">
<div class="card-wide">

    <h1>🏆 My Results</h1>
    <p class="welcome-text">
        Your complete marksheet &nbsp;·&nbsp;
        <strong>Formula: TAE-1 + TAE-2 + CAE Average = Final (Max 40)</strong>
    </p>

    <?php if (mysqli_num_rows($subjects) == 0): ?>
        <p class="info">No subjects available yet.</p>
    <?php else: ?>

    <?php
    $hasAnyData = false;

    while ($sub = mysqli_fetch_assoc($subjects)):
        $sid = $sub['subject_id'];

        // TAE exams for this subject
        $tae1Row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT tae_id FROM tae_exams WHERE subject_id='$sid' AND exam_type='TAE-1'"));
        $tae2Row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT tae_id FROM tae_exams WHERE subject_id='$sid' AND exam_type='TAE-2'"));

        // CAE exams for this subject
        $cae1Row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT cae_id, max_marks FROM cae_exams WHERE subject_id='$sid' AND exam_type='CAE-1'"));
        $cae2Row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT cae_id, max_marks FROM cae_exams WHERE subject_id='$sid' AND exam_type='CAE-2'"));

        // Get student's TAE scores
        $tae1Score = null; $tae2Score = null;
        if ($tae1Row) {
            $r = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT score FROM tae_results WHERE student_id='$studentId' AND tae_id='{$tae1Row['tae_id']}'"));
            if ($r) $tae1Score = $r['score'];
        }
        if ($tae2Row) {
            $r = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT score FROM tae_results WHERE student_id='$studentId' AND tae_id='{$tae2Row['tae_id']}'"));
            if ($r) $tae2Score = $r['score'];
        }

        // Get student's CAE marks
        $cae1Marks = null; $cae2Marks = null;
        $cae1Max = $cae1Row ? $cae1Row['max_marks'] : 20;
        $cae2Max = $cae2Row ? $cae2Row['max_marks'] : 20;
        if ($cae1Row) {
            $r = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT marks_obtained FROM cae_marks WHERE student_id='$studentId' AND cae_id='{$cae1Row['cae_id']}'"));
            if ($r) $cae1Marks = $r['marks_obtained'];
        }
        if ($cae2Row) {
            $r = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT marks_obtained FROM cae_marks WHERE student_id='$studentId' AND cae_id='{$cae2Row['cae_id']}'"));
            if ($r) $cae2Marks = $r['marks_obtained'];
        }

        // Calculate CAE average
        if ($cae1Marks !== null && $cae2Marks !== null) {
            $caeAvg = ($cae1Marks + $cae2Marks) / 2;
        } elseif ($cae1Marks !== null) {
            $caeAvg = $cae1Marks;
        } elseif ($cae2Marks !== null) {
            $caeAvg = $cae2Marks;
        } else {
            $caeAvg = null;
        }

        // Final = TAE1 + TAE2 + CAE Average
        $final = null;
        if ($tae1Score !== null || $tae2Score !== null || $caeAvg !== null) {
            $final = ($tae1Score ?? 0) + ($tae2Score ?? 0) + ($caeAvg ?? 0);
            $hasAnyData = true;
        }

        // Skip subjects with no data at all for this student
        if ($tae1Score===null && $tae2Score===null && $cae1Marks===null && $cae2Marks===null
            && !$tae1Row && !$tae2Row && !$cae1Row && !$cae2Row) continue;
    ?>

    <!-- Subject Marksheet Card -->
    <div class="marksheet" style="margin-bottom:22px;">
        <div class="marksheet-header">📚 <?php echo $sub['subject_name']; ?></div>

        <div style="padding:15px;">

            <!-- Marks Row -->
            <table>
                <thead>
                    <tr>
                        <th>TAE-1 <small style="font-weight:normal;">/10</small></th>
                        <th>TAE-2 <small style="font-weight:normal;">/10</small></th>
                        <th>CAE-1 <small style="font-weight:normal;">/<?php echo $cae1Max; ?></small></th>
                        <th>CAE-2 <small style="font-weight:normal;">/<?php echo $cae2Max; ?></small></th>
                        <th>CAE Avg</th>
                        <th>Final <small style="font-weight:normal;">/40</small></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <!-- TAE-1 -->
                        <td>
                            <?php if ($tae1Score !== null): ?>
                                <span class="mark-cell"><?php echo $tae1Score; ?></span>
                            <?php elseif ($tae1Row): ?>
                                <?php
                                // Check if exam is closed or not attempted
                                $t1Status = mysqli_fetch_assoc(mysqli_query($conn,
                                    "SELECT status FROM tae_exams WHERE tae_id='{$tae1Row['tae_id']}'"))['status'];
                                ?>
                                <span class="badge <?php echo $t1Status=='active' ? 'badge-orange':'badge-red'; ?>">
                                    <?php echo $t1Status=='active' ? '⏳ Pending':'🔴 Missed'; ?>
                                </span>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- TAE-2 -->
                        <td>
                            <?php if ($tae2Score !== null): ?>
                                <span class="mark-cell"><?php echo $tae2Score; ?></span>
                            <?php elseif ($tae2Row): ?>
                                <?php
                                $t2Status = mysqli_fetch_assoc(mysqli_query($conn,
                                    "SELECT status FROM tae_exams WHERE tae_id='{$tae2Row['tae_id']}'"))['status'];
                                ?>
                                <span class="badge <?php echo $t2Status=='active' ? 'badge-orange':'badge-red'; ?>">
                                    <?php echo $t2Status=='active' ? '⏳ Pending':'🔴 Missed'; ?>
                                </span>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- CAE-1 -->
                        <td>
                            <?php if ($cae1Marks !== null): ?>
                                <span class="mark-cell"><?php echo $cae1Marks; ?></span>
                            <?php elseif ($cae1Row): ?>
                                <span class="badge badge-orange">⏳ Pending</span>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- CAE-2 -->
                        <td>
                            <?php if ($cae2Marks !== null): ?>
                                <span class="mark-cell"><?php echo $cae2Marks; ?></span>
                            <?php elseif ($cae2Row): ?>
                                <span class="badge badge-orange">⏳ Pending</span>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- CAE Average -->
                        <td>
                            <?php if ($caeAvg !== null): ?>
                                <span class="mark-cell"><?php echo round($caeAvg, 2); ?></span>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>

                        <!-- FINAL SCORE -->
                        <td>
                            <?php if ($final !== null): ?>
                                <span class="final-score"><?php echo round($final, 2); ?></span>
                                <br>
                                <small style="color:#888; font-size:11px;">
                                    <?php
                                    // Show breakdown
                                    $parts = [];
                                    if ($tae1Score!==null) $parts[] = "TAE1: ".$tae1Score;
                                    if ($tae2Score!==null) $parts[] = "TAE2: ".$tae2Score;
                                    if ($caeAvg!==null)    $parts[] = "CAE Avg: ".round($caeAvg,2);
                                    echo implode(" + ", $parts);
                                    ?>
                                </small>
                            <?php else: ?>
                                <span class="mark-empty">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>

        </div>
    </div>

    <?php endwhile; ?>

    <?php if (!$hasAnyData): ?>
        <p class="info">No exam data yet. Attempt your TAE exams from the <a href="dashboard.php">Dashboard</a>.</p>
    <?php endif; ?>

    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-orange" style="text-decoration:none; margin-top:10px;">← Back to Dashboard</a>

</div>
</div>
</body>
</html>
