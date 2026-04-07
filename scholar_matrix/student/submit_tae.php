<?php
// student/submit_tae.php
// Calculate score = (correct / total) x 10
// Save to tae_results table
// Show instant result with answer review
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'student') {
    header("Location: login.php"); exit();
}
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: dashboard.php"); exit();
}
require_once '../db.php';

$taeId     = $_POST['tae_id'];
$studentId = $_SESSION['user_id'];

// Double-check not already submitted (prevent browser back + resubmit)
$already = mysqli_query($conn,
    "SELECT result_id FROM tae_results WHERE student_id='$studentId' AND tae_id='$taeId'");
if (mysqli_num_rows($already) > 0) {
    header("Location: dashboard.php"); exit();
}

// Get TAE info
$taeResult = mysqli_query($conn,
    "SELECT t.*, s.subject_name FROM tae_exams t
     JOIN subjects s ON t.subject_id = s.subject_id
     WHERE t.tae_id = '$taeId'");
$tae = mysqli_fetch_assoc($taeResult);

// Get all questions
$questions = mysqli_query($conn, "SELECT * FROM tae_questions WHERE tae_id='$taeId'");
$totalQ    = mysqli_num_rows($questions);

// ── Calculate Score ──────────────────────────────────────────────
$correct      = 0;   // count of correct answers
$reviewData   = [];  // store each question result for display

$questions = mysqli_query($conn, "SELECT * FROM tae_questions WHERE tae_id='$taeId'");
while ($q = mysqli_fetch_assoc($questions)) {
    $qid           = $q['question_id'];
    $studentAnswer = isset($_POST["q_$qid"]) ? intval($_POST["q_$qid"]) : 0;
    $correctAnswer = intval($q['correct_option']);
    $isCorrect     = ($studentAnswer == $correctAnswer);

    if ($isCorrect) $correct++;

    // Store for review display
    $reviewData[] = [
        'question'       => $q['question'],
        'options'        => [$q['option1'], $q['option2'], $q['option3'], $q['option4']],
        'correct_option' => $correctAnswer,
        'student_answer' => $studentAnswer,
        'is_correct'     => $isCorrect
    ];
}

// Score formula: (correct / total) * 10
$score = $totalQ > 0 ? round(($correct / $totalQ) * 10, 2) : 0;

// ── Save to Database ─────────────────────────────────────────────
mysqli_query($conn,
    "INSERT INTO tae_results (student_id, tae_id, subject_id, exam_type, correct_answers, total_questions, score)
     VALUES ('$studentId', '$taeId', '{$tae['subject_id']}', '{$tae['exam_type']}', '$correct', '$totalQ', '$score')");

// Determine result color based on score
if ($score >= 8)      { $color = "#11998e"; $msg = "Excellent! 🎉"; }
elseif ($score >= 6)  { $color = "#4a4a9f"; $msg = "Good Job! 👍"; }
elseif ($score >= 4)  { $color = "#f7971e"; $msg = "Keep Practicing! 💪"; }
else                  { $color = "#eb3349"; $msg = "Better Luck Next Time! 😊"; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scholar Matrix - Result</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: block; background: linear-gradient(135deg, #1a1f5e 0%, #4a4a9f 100%); }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🎓 Scholar Matrix</a>
    <div class="navbar-links">
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="my_results.php">🏆 My Results</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
</nav>

<div class="page-content" style="align-items:flex-start; padding-top:85px;">
<div class="card-wide">

    <!-- Score Box -->
    <div class="score-box" style="background: linear-gradient(135deg, <?php echo $color; ?>, #1a1f5e);">
        <h2><?php echo $msg; ?></h2>
        <p style="font-size:20px; margin:8px 0;">
            <?php echo $tae['subject_name']; ?> — <?php echo $tae['exam_type']; ?>
        </p>
        <p style="font-size:42px; font-weight:bold; margin:12px 0;">
            <?php echo $score; ?> <span style="font-size:22px;">/ 10</span>
        </p>
        <p>You got <strong><?php echo $correct; ?></strong> out of <strong><?php echo $totalQ; ?></strong> questions correct</p>
        <p style="font-size:13px; margin-top:8px; opacity:0.85;">
            Formula: (<?php echo $correct; ?> / <?php echo $totalQ; ?>) × 10 = <?php echo $score; ?>
        </p>
    </div>

    <hr>

    <!-- Answer Review -->
    <h2>📋 Answer Review</h2>
    <p style="color:#888; font-size:14px; margin-bottom:15px;">
        ✅ Green = Correct &nbsp;·&nbsp; ❌ Red = Wrong &nbsp;·&nbsp; 👉 = Your answer
    </p>

    <?php
    $optLetters = ['A', 'B', 'C', 'D'];
    foreach ($reviewData as $idx => $qr):
    ?>
    <div class="question-card <?php echo $qr['is_correct'] ? 'answer-correct' : 'answer-wrong'; ?>">

        <!-- Question -->
        <div class="question-text">
            <span class="question-number"><?php echo $idx + 1; ?></span>
            <?php echo $qr['question']; ?>
            <span style="float:right;"><?php echo $qr['is_correct'] ? '✅' : '❌'; ?></span>
        </div>

        <!-- Options -->
        <?php for ($i = 0; $i < 4; $i++):
            $optNum     = $i + 1;
            $isCorrect  = ($optNum == $qr['correct_option']);
            $isStudent  = ($optNum == $qr['student_answer']);
            $styleClass = "";
            if ($isCorrect)                  $styleClass = "color:green; font-weight:bold;";
            elseif ($isStudent && !$isCorrect) $styleClass = "color:red; font-weight:bold;";
        ?>
            <p style="<?php echo $styleClass; ?> margin-bottom:5px;">
                <?php echo $optLetters[$i]; ?>) <?php echo $qr['options'][$i]; ?>
                <?php if ($isCorrect)                   echo " &nbsp;← Correct Answer ✅"; ?>
                <?php if ($isStudent && !$isCorrect)    echo " &nbsp;← Your Answer ❌"; ?>
                <?php if ($isStudent && $isCorrect)     echo " &nbsp;← Your Answer ✅"; ?>
            </p>
        <?php endfor; ?>

    </div>
    <?php endforeach; ?>

    <!-- Navigation buttons -->
    <a href="dashboard.php"  class="btn btn-green"  style="text-decoration:none;">🏠 Back to Dashboard</a>
    <a href="my_results.php" class="btn btn-orange" style="text-decoration:none;">🏆 View All My Results</a>

</div>
</div>
</body>
</html>
