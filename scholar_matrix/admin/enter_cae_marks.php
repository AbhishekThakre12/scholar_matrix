<?php
// admin/enter_cae_marks.php - Batch CAE mark entry for all students
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$cae_id  = $_GET['cae_id'];
$adminId = $_SESSION['user_id'];
$success = ""; $error = "";

// Get CAE exam details
$caeResult = mysqli_query($conn, "SELECT c.*, s.subject_name FROM cae_exams c JOIN subjects s ON c.subject_id=s.subject_id WHERE c.cae_id='$cae_id'");
$cae = mysqli_fetch_assoc($caeResult);
if (!$cae) { echo "CAE exam not found!"; exit(); }

// Handle mark submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $students = $_POST['students'];   // array of student IDs
    $marks    = $_POST['marks'];      // array of marks

    foreach ($students as $idx => $student_id) {
        $mark = trim($marks[$idx]);
        if ($mark === "") continue;  // skip blank entries

        // Validate mark doesn't exceed max
        if ($mark > $cae['max_marks']) {
            $error = "Marks cannot exceed max marks ({$cae['max_marks']})!";
            break;
        }

        // Check if mark already entered — update or insert
        $existing = mysqli_query($conn, "SELECT mark_id FROM cae_marks WHERE student_id='$student_id' AND cae_id='$cae_id'");
        if (mysqli_num_rows($existing) > 0) {
            mysqli_query($conn, "UPDATE cae_marks SET marks_obtained='$mark', entered_by='$adminId'
                                 WHERE student_id='$student_id' AND cae_id='$cae_id'");
        } else {
            mysqli_query($conn, "INSERT INTO cae_marks (student_id, cae_id, subject_id, exam_type, marks_obtained, max_marks, entered_by)
                                 VALUES ('$student_id', '$cae_id', '{$cae['subject_id']}', '{$cae['exam_type']}', '$mark', '{$cae['max_marks']}', '$adminId')");
        }
    }
    if ($error == "") $success = "Marks saved successfully!";
}

// Get all students
$students = mysqli_query($conn, "SELECT id, name, email FROM users WHERE role='student' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Enter CAE Marks</title>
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
<div class="card-wide">
    <h1>📋 Enter CAE Marks</h1>
    <p class="welcome-text">
        Subject: <strong><?php echo $cae['subject_name']; ?></strong>
        &nbsp;·&nbsp; Exam: <strong><?php echo $cae['exam_type']; ?></strong>
        &nbsp;·&nbsp; Max Marks: <strong><?php echo $cae['max_marks']; ?></strong>
    </p>

    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>
    <?php if ($error)   echo "<div class='error'>❌ $error</div>"; ?>

    <?php if (mysqli_num_rows($students) == 0): ?>
        <p class="info">No students registered yet.</p>
    <?php else: ?>
        <form method="POST">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Email</th>
                        <th>Marks (out of <?php echo $cae['max_marks']; ?>)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i=1; while ($stu = mysqli_fetch_assoc($students)):
                    // Check existing mark
                    $existing = mysqli_query($conn, "SELECT marks_obtained FROM cae_marks WHERE student_id='{$stu['id']}' AND cae_id='$cae_id'");
                    $existMark = mysqli_num_rows($existing) > 0 ? mysqli_fetch_assoc($existing)['marks_obtained'] : "";
                ?>
                    <tr>
                        <td><?php echo $i; ?></td>
                        <td><?php echo $stu['name']; ?></td>
                        <td style="font-size:12px;color:#888;"><?php echo $stu['email']; ?></td>
                        <td>
                            <!-- Hidden field for student ID -->
                            <input type="hidden" name="students[]" value="<?php echo $stu['id']; ?>">
                            <!-- Mark input -->
                            <input type="number" name="marks[]" class="mark-input"
                                   value="<?php echo $existMark; ?>"
                                   min="0" max="<?php echo $cae['max_marks']; ?>"
                                   placeholder="—" step="0.5">
                        </td>
                        <td>
                            <?php if ($existMark !== ""): ?>
                                <span class="badge badge-green">✅ Entered: <?php echo $existMark; ?></span>
                            <?php else: ?>
                                <span class="badge badge-gray">⏳ Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php $i++; endwhile; ?>
                </tbody>
            </table>

            <div style="margin-top:20px;display:flex;gap:10px;">
                <button type="submit" class="btn btn-green btn-small">💾 Save All Marks</button>
                <a href="dashboard.php" class="btn btn-orange btn-small" style="text-decoration:none;">← Cancel</a>
            </div>
        </form>
    <?php endif; ?>
</div>
</div>
</body></html>
