<?php
// student/attempt_tae.php - Attempt a TAE MCQ exam
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'student') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$taeId     = $_GET['tae_id'];
$studentId = $_SESSION['user_id'];

// Get TAE exam info
$taeResult = mysqli_query($conn,
    "SELECT t.*, s.subject_name FROM tae_exams t
     JOIN subjects s ON t.subject_id = s.subject_id
     WHERE t.tae_id = '$taeId'");
$tae = mysqli_fetch_assoc($taeResult);

if (!$tae) { echo "<p class='error'>Exam not found!</p>"; exit(); }

// Check exam is active
if ($tae['status'] == 'closed') {
    header("Location: dashboard.php?msg=closed"); exit();
}

// Check already attempted — prevent re-attempt
$already = mysqli_query($conn,
    "SELECT result_id FROM tae_results WHERE student_id='$studentId' AND tae_id='$taeId'");
if (mysqli_num_rows($already) > 0) {
    header("Location: dashboard.php?msg=attempted"); exit();
}

// Get all questions into a PHP array
$questionsResult = mysqli_query($conn, "SELECT * FROM tae_questions WHERE tae_id='$taeId'");
$totalQ          = mysqli_num_rows($questionsResult);

if ($totalQ == 0) { header("Location: dashboard.php"); exit(); }

// Put all questions into array then shuffle
// shuffle() gives different random order to every student
$questionsArray = [];
while ($row = mysqli_fetch_assoc($questionsResult)) {
    $questionsArray[] = $row;
}
shuffle($questionsArray);  // <-- THIS is the shuffle

// Timer in seconds
$timerSeconds = $tae['timer_minutes'] * 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scholar Matrix - <?php echo $tae['exam_type']; ?></title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: block; background: linear-gradient(135deg, #1a1f5e 0%, #4a4a9f 100%); }
    </style>
</head>
<body>

<!-- Navbar - no links during exam -->
<nav class="navbar">
    <a href="#" class="navbar-brand">🎓 Scholar Matrix — Exam Mode</a>
    <div class="navbar-links">
        <span>👋 <?php echo $_SESSION['user_name']; ?></span>
    </div>
</nav>

<div class="page-content" style="align-items:flex-start; padding-top:85px;">
<div class="card-wide">

    <h1>📝 <?php echo $tae['subject_name']; ?> — <?php echo $tae['exam_type']; ?></h1>
    <p class="welcome-text">
        <?php echo $totalQ; ?> questions &nbsp;·&nbsp;
        ⏱️ <?php echo $tae['timer_minutes']; ?> minutes &nbsp;·&nbsp;
        Score out of <strong>10</strong> &nbsp;·&nbsp;
        Questions are randomly shuffled
    </p>

    <!-- Countdown Timer -->
    <div class="timer-box" id="timerBox">
        ⏱️ Time Left: <span id="timerDisplay">--:--</span>
    </div>

    <!-- Exam Form -->
    <form id="examForm" method="POST" action="submit_tae.php">
        <input type="hidden" name="tae_id" value="<?php echo $taeId; ?>">

        <?php
        // Loop through the SHUFFLED array (not the original DB order)
        $qNum = 1;
        foreach ($questionsArray as $q):
        ?>
        <div class="question-card">
            <div class="question-text">
                <span class="question-number"><?php echo $qNum; ?></span>
                <?php echo $q['question']; ?>
            </div>

            <!-- Options use question_id in name so submit_tae.php can match answers -->
            <label class="option-label">
                <input type="radio" name="q_<?php echo $q['question_id']; ?>" value="1" required>
                A) <?php echo $q['option1']; ?>
            </label>
            <label class="option-label">
                <input type="radio" name="q_<?php echo $q['question_id']; ?>" value="2">
                B) <?php echo $q['option2']; ?>
            </label>
            <label class="option-label">
                <input type="radio" name="q_<?php echo $q['question_id']; ?>" value="3">
                C) <?php echo $q['option3']; ?>
            </label>
            <label class="option-label">
                <input type="radio" name="q_<?php echo $q['question_id']; ?>" value="4">
                D) <?php echo $q['option4']; ?>
            </label>
        </div>
        <?php $qNum++; endforeach; ?>

        <button type="submit" class="btn btn-green" onclick="return confirmSubmit()">
            ✅ Submit Exam
        </button>
    </form>

</div>
</div>

<!-- Timer JavaScript -->
<script>
    var totalSeconds = <?php echo $timerSeconds; ?>;

    var interval = setInterval(function() {
        var minutes = Math.floor(totalSeconds / 60);
        var seconds = totalSeconds % 60;
        var mm = minutes < 10 ? "0" + minutes : minutes;
        var ss = seconds < 10 ? "0" + seconds : seconds;
        document.getElementById("timerDisplay").innerHTML = mm + ":" + ss;

        // Flash when 60 seconds left
        if (totalSeconds <= 60) {
            document.getElementById("timerBox").style.animation = "pulse 1s infinite";
        }

        totalSeconds--;

        // Auto submit when time is up
        if (totalSeconds < 0) {
            clearInterval(interval);
            alert("⏰ Time is up! Submitting automatically.");
            document.getElementById("examForm").submit();
        }
    }, 1000);

    function confirmSubmit() {
        return confirm("Are you sure you want to submit?");
    }

    // Warn if student tries to leave during exam
    window.onbeforeunload = function() {
        return "Exam in progress. Are you sure you want to leave?";
    };
    document.getElementById("examForm").addEventListener("submit", function() {
        window.onbeforeunload = null;
    });
</script>
</body>
</html>
