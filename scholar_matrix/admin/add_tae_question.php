<?php
// admin/add_tae_question.php - Add/Edit/Delete questions for a TAE exam
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$tae_id  = $_GET['tae_id'];
$success = ""; $error = "";

// Get TAE exam details + subject name
$taeResult = mysqli_query($conn, "SELECT t.*, s.subject_name FROM tae_exams t JOIN subjects s ON t.subject_id=s.subject_id WHERE t.tae_id='$tae_id'");
$tae = mysqli_fetch_assoc($taeResult);
if (!$tae) { echo "TAE exam not found!"; exit(); }

// Handle Add Question
if (isset($_POST['add_question'])) {
    $q  = $_POST['question'];
    $o1 = $_POST['option1'];
    $o2 = $_POST['option2'];
    $o3 = $_POST['option3'];
    $o4 = $_POST['option4'];
    $co = $_POST['correct_option'];
    if ($q==""||$o1==""||$o2==""||$o3==""||$o4=="") { $error="Fill all fields!"; }
    else {
        mysqli_query($conn, "INSERT INTO tae_questions (tae_id,question,option1,option2,option3,option4,correct_option)
                             VALUES ('$tae_id','$q','$o1','$o2','$o3','$o4','$co')");
        $success = "Question added!";
    }
}

// Handle Delete Question
if (isset($_GET['delete_q'])) {
    mysqli_query($conn, "DELETE FROM tae_questions WHERE question_id='{$_GET['delete_q']}' AND tae_id='$tae_id'");
    $success = "Question deleted!";
}

// Handle Edit Question
if (isset($_POST['edit_question'])) {
    $qid = $_POST['question_id'];
    $q   = $_POST['eq']; $o1=$_POST['eo1']; $o2=$_POST['eo2']; $o3=$_POST['eo3']; $o4=$_POST['eo4']; $co=$_POST['eco'];
    mysqli_query($conn, "UPDATE tae_questions SET question='$q',option1='$o1',option2='$o2',option3='$o3',option4='$o4',correct_option='$co' WHERE question_id='$qid'");
    $success = "Question updated!";
}

// Get all questions
$questions = mysqli_query($conn, "SELECT * FROM tae_questions WHERE tae_id='$tae_id'");
$qCount    = mysqli_num_rows($questions);
$questions = mysqli_query($conn, "SELECT * FROM tae_questions WHERE tae_id='$tae_id'");

// Edit mode: which question to edit
$editId = isset($_GET['edit_q']) ? $_GET['edit_q'] : 0;
$editQ  = [];
if ($editId) {
    $eq = mysqli_query($conn, "SELECT * FROM tae_questions WHERE question_id='$editId'");
    $editQ = mysqli_fetch_assoc($eq);
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - TAE Questions</title>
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

<div class="page-content" style="align-items:flex-start;padding-top:85px;">
<div class="card-wide">
    <h1>📝 <?php echo $tae['subject_name']; ?> — <?php echo $tae['exam_type']; ?></h1>
    <p class="welcome-text">
        Timer: <strong><?php echo $tae['timer_minutes']; ?> min</strong> &nbsp;·&nbsp;
        Status: <span class="badge <?php echo $tae['status']=='active' ? 'badge-green' : 'badge-red'; ?>"><?php echo ucfirst($tae['status']); ?></span>
        &nbsp;·&nbsp; Questions: <strong><?php echo $qCount; ?></strong>
        &nbsp;·&nbsp; Score out of: <strong>10</strong>
    </p>

    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>
    <?php if ($error)   echo "<div class='error'>❌ $error</div>"; ?>

    <!-- ADD or EDIT form -->
    <h2><?php echo $editId ? '✏️ Edit Question' : 'Add New Question'; ?></h2>
    <form method="POST" action="?tae_id=<?php echo $tae_id; ?>">
        <?php if ($editId): ?>
            <input type="hidden" name="question_id" value="<?php echo $editId; ?>">
            <label>Question:</label>
            <textarea name="eq" required><?php echo $editQ['question']; ?></textarea>
            <label>Option 1:</label><input type="text" name="eo1" value="<?php echo $editQ['option1']; ?>" required>
            <label>Option 2:</label><input type="text" name="eo2" value="<?php echo $editQ['option2']; ?>" required>
            <label>Option 3:</label><input type="text" name="eo3" value="<?php echo $editQ['option3']; ?>" required>
            <label>Option 4:</label><input type="text" name="eo4" value="<?php echo $editQ['option4']; ?>" required>
            <label>Correct Option:</label>
            <select name="eco" required>
                <?php for ($x=1;$x<=4;$x++): ?>
                    <option value="<?php echo $x; ?>" <?php echo $editQ['correct_option']==$x ? 'selected':'' ; ?>>Option <?php echo $x; ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit" name="edit_question" class="btn btn-green">💾 Save Changes</button>
            <a href="?tae_id=<?php echo $tae_id; ?>" class="btn btn-orange">Cancel</a>
        <?php else: ?>
            <label>Question:</label>
            <textarea name="question" placeholder="Type your question..." required></textarea>
            <label>Option 1:</label><input type="text" name="option1" placeholder="Option 1" required>
            <label>Option 2:</label><input type="text" name="option2" placeholder="Option 2" required>
            <label>Option 3:</label><input type="text" name="option3" placeholder="Option 3" required>
            <label>Option 4:</label><input type="text" name="option4" placeholder="Option 4" required>
            <label>Correct Option:</label>
            <select name="correct_option" required>
                <option value="">-- Select --</option>
                <option value="1">Option 1</option>
                <option value="2">Option 2</option>
                <option value="3">Option 3</option>
                <option value="4">Option 4</option>
            </select>
            <button type="submit" name="add_question" class="btn">➕ Add Question</button>
        <?php endif; ?>
    </form>

    <hr>
    <h2>Questions (<?php echo $qCount; ?>)</h2>
    <?php if ($qCount == 0): ?>
        <p class="info">No questions yet. Add above!</p>
    <?php else: ?>
        <?php $i=1; while ($q = mysqli_fetch_assoc($questions)): ?>
            <div class="question-card">
                <div class="question-text">
                    <span class="question-number"><?php echo $i; ?></span>
                    <?php echo $q['question']; ?>
                </div>
                <p>
                    <?php $opts = ['A','B','C','D']; for ($x=1;$x<=4;$x++): ?>
                        <span style="color:<?php echo $q['correct_option']==$x ? 'green;font-weight:bold':'inherit'; ?>">
                            <?php echo $opts[$x-1]; ?>) <?php echo $q["option$x"]; ?>
                            <?php echo $q['correct_option']==$x ? ' ✅':''; ?>
                        </span><br>
                    <?php endfor; ?>
                </p>
                <div style="margin-top:10px;display:flex;gap:8px;">
                    <a href="?tae_id=<?php echo $tae_id; ?>&edit_q=<?php echo $q['question_id']; ?>" class="btn btn-orange btn-small" style="text-decoration:none;">✏️ Edit</a>
                    <a href="?tae_id=<?php echo $tae_id; ?>&delete_q=<?php echo $q['question_id']; ?>"
                       onclick="return confirm('Delete this question?')"
                       class="btn btn-red btn-small" style="text-decoration:none;">🗑 Delete</a>
                </div>
            </div>
        <?php $i++; endwhile; ?>
    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-orange" style="margin-top:15px;">← Dashboard</a>
</div>
</div>
</body></html>
