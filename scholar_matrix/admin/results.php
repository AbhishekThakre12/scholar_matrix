<?php
// admin/results.php - View results by subject and exam type
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$filterSubject  = isset($_GET['subject_id'])  ? $_GET['subject_id']  : "";
$filterExamType = isset($_GET['exam_type'])   ? $_GET['exam_type']   : "";

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Results</title>
<link rel="stylesheet" href="../style.css">
<style>body{display:block;}</style>
</head>
<body>
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix Admin</a>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="final_results.php">🏆 Final Results</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="padding-top:85px;align-items:flex-start;">
<div class="card-wide">
    <h1>📊 Exam Results</h1>

    <!-- Filter bar -->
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
        <select name="exam_type">
            <option value="">All Types</option>
            <option value="TAE-1" <?php echo $filterExamType=='TAE-1' ? 'selected':''; ?>>TAE-1</option>
            <option value="TAE-2" <?php echo $filterExamType=='TAE-2' ? 'selected':''; ?>>TAE-2</option>
            <option value="CAE-1" <?php echo $filterExamType=='CAE-1' ? 'selected':''; ?>>CAE-1</option>
            <option value="CAE-2" <?php echo $filterExamType=='CAE-2' ? 'selected':''; ?>>CAE-2</option>
        </select>
        <button type="submit" class="btn btn-blue btn-small">🔍 Filter</button>
        <a href="results.php" class="btn btn-orange btn-small" style="text-decoration:none;">Clear</a>
    </form>

    <?php
    // Get all subjects (filtered or all)
    $subWhere = $filterSubject ? "WHERE subject_id='$filterSubject'" : "";
    $subjectsFiltered = mysqli_query($conn, "SELECT * FROM subjects $subWhere ORDER BY subject_name");

    while ($sub = mysqli_fetch_assoc($subjectsFiltered)):
        $sid = $sub['subject_id'];
        $showTAE = (!$filterExamType || in_array($filterExamType, ['TAE-1','TAE-2']));
        $showCAE = (!$filterExamType || in_array($filterExamType, ['CAE-1','CAE-2']));
    ?>
    <div class="subject-card">
        <h3>📚 <?php echo $sub['subject_name']; ?></h3>

        <?php if ($showTAE): ?>
        <!-- TAE Results -->
        <?php
        $taeWhere = $filterExamType && in_array($filterExamType,['TAE-1','TAE-2']) ? "AND t.exam_type='$filterExamType'" : "";
        $taeExams = mysqli_query($conn, "SELECT * FROM tae_exams t WHERE t.subject_id='$sid' $taeWhere ORDER BY t.exam_type");
        while ($tae = mysqli_fetch_assoc($taeExams)):
            $taeId = $tae['tae_id'];

            // Get results for this TAE with student names, find topper
            $results = mysqli_query($conn, "SELECT r.*, u.name, u.email FROM tae_results r
                                            JOIN users u ON r.student_id=u.id
                                            WHERE r.tae_id='$taeId'
                                            ORDER BY r.score DESC");
            $attemptCount = mysqli_num_rows($results);
            $results = mysqli_query($conn, "SELECT r.*, u.name, u.email FROM tae_results r
                                            JOIN users u ON r.student_id=u.id
                                            WHERE r.tae_id='$taeId'
                                            ORDER BY r.score DESC");

            // Get topper
            $topperRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT r.score, u.name FROM tae_results r JOIN users u ON r.student_id=u.id WHERE r.tae_id='$taeId' ORDER BY r.score DESC LIMIT 1"));
        ?>
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong><?php echo $tae['exam_type']; ?> — MCQ</strong>
                <span style="font-size:13px;color:#888;"><?php echo $attemptCount; ?> students attempted</span>
            </div>
            <?php if ($attemptCount > 0 && $topperRow): ?>
                <p style="font-size:13px;margin-bottom:8px;">
                    🏆 Topper: <span class="topper-badge"><?php echo $topperRow['name']; ?> — <?php echo $topperRow['score']; ?>/10</span>
                </p>
            <?php endif; ?>
            <?php if ($attemptCount == 0): ?>
                <p style="color:#aaa;font-size:13px;">No attempts yet.</p>
            <?php else: ?>
                <table>
                    <thead><tr><th>#</th><th>Student</th><th>Correct</th><th>Total Q</th><th>Score /10</th></tr></thead>
                    <tbody>
                    <?php $i=1; while ($r = mysqli_fetch_assoc($results)): ?>
                        <tr>
                            <td><?php echo $i; ?></td>
                            <td><?php echo $r['name']; ?><br><small style="color:#888;"><?php echo $r['email']; ?></small></td>
                            <td><?php echo $r['correct_answers']; ?></td>
                            <td><?php echo $r['total_questions']; ?></td>
                            <td><strong><?php echo $r['score']; ?></strong></td>
                        </tr>
                    <?php $i++; endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>

        <?php if ($showCAE): ?>
        <!-- CAE Results -->
        <?php
        $caeWhere = $filterExamType && in_array($filterExamType,['CAE-1','CAE-2']) ? "AND c.exam_type='$filterExamType'" : "";
        $caeExams = mysqli_query($conn, "SELECT * FROM cae_exams c WHERE c.subject_id='$sid' $caeWhere ORDER BY c.exam_type");
        while ($cae = mysqli_fetch_assoc($caeExams)):
            $caeId = $cae['cae_id'];
            $marks = mysqli_query($conn, "SELECT m.*, u.name, u.email FROM cae_marks m
                                          JOIN users u ON m.student_id=u.id
                                          WHERE m.cae_id='$caeId'
                                          ORDER BY m.marks_obtained DESC");
            $markCount = mysqli_num_rows($marks);
            $marks = mysqli_query($conn, "SELECT m.*, u.name, u.email FROM cae_marks m
                                          JOIN users u ON m.student_id=u.id
                                          WHERE m.cae_id='$caeId'
                                          ORDER BY m.marks_obtained DESC");
            $topperMark = mysqli_fetch_assoc(mysqli_query($conn, "SELECT m.marks_obtained, u.name FROM cae_marks m JOIN users u ON m.student_id=u.id WHERE m.cae_id='$caeId' ORDER BY m.marks_obtained DESC LIMIT 1"));
        ?>
        <div style="margin-bottom:15px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong><?php echo $cae['exam_type']; ?> — Written (out of <?php echo $cae['max_marks']; ?>)</strong>
                <span style="font-size:13px;color:#888;"><?php echo $markCount; ?> marks entered</span>
            </div>
            <?php if ($markCount > 0 && $topperMark): ?>
                <p style="font-size:13px;margin-bottom:8px;">
                    🏆 Topper: <span class="topper-badge"><?php echo $topperMark['name']; ?> — <?php echo $topperMark['marks_obtained']; ?>/<?php echo $cae['max_marks']; ?></span>
                </p>
            <?php endif; ?>
            <?php if ($markCount == 0): ?>
                <p style="color:#aaa;font-size:13px;">No marks entered yet. <a href="enter_cae_marks.php?cae_id=<?php echo $caeId; ?>">Enter marks</a></p>
            <?php else: ?>
                <table>
                    <thead><tr><th>#</th><th>Student</th><th>Marks Obtained</th><th>Max Marks</th></tr></thead>
                    <tbody>
                    <?php $i=1; while ($m = mysqli_fetch_assoc($marks)): ?>
                        <tr>
                            <td><?php echo $i; ?></td>
                            <td><?php echo $m['name']; ?><br><small style="color:#888;"><?php echo $m['email']; ?></small></td>
                            <td><strong><?php echo $m['marks_obtained']; ?></strong></td>
                            <td><?php echo $m['max_marks']; ?></td>
                        </tr>
                    <?php $i++; endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>
    <?php endwhile; ?>
</div>
</div>
</body></html>
