<?php
// admin/subjects.php - Manage Subjects
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$success = ""; $error = "";
$adminId = $_SESSION['user_id'];

// Handle Add
if (isset($_POST['add_subject'])) {
    $name = trim($_POST['subject_name']);
    if ($name == "") { $error = "Subject name cannot be empty!"; }
    else {
        $check = mysqli_query($conn, "SELECT subject_id FROM subjects WHERE subject_name='$name'");
        if (mysqli_num_rows($check) > 0) { $error = "Subject already exists!"; }
        else {
            mysqli_query($conn, "INSERT INTO subjects (subject_name, created_by) VALUES ('$name', '$adminId')");
            $success = "Subject '$name' added!";
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $sid = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM subjects WHERE subject_id='$sid'");
    $success = "Subject deleted!";
}

// Handle Edit
if (isset($_POST['edit_subject'])) {
    $sid  = $_POST['subject_id'];
    $name = trim($_POST['subject_name_edit']);
    mysqli_query($conn, "UPDATE subjects SET subject_name='$name' WHERE subject_id='$sid'");
    $success = "Subject updated!";
}

$subjects = mysqli_query($conn, "SELECT * FROM subjects ORDER BY subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Scholar Matrix - Subjects</title>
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
    <h1>📚 Manage Subjects</h1>

    <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>
    <?php if ($error)   echo "<div class='error'>❌ $error</div>"; ?>

    <!-- Add Subject Form -->
    <form method="POST" style="display:flex;gap:10px;margin-bottom:20px;align-items:flex-end;">
        <div style="flex:1;">
            <label>New Subject Name:</label>
            <input type="text" name="subject_name" placeholder="e.g. DBMS, Mathematics, Physics..." style="margin-bottom:0;" required>
        </div>
        <button type="submit" name="add_subject" class="btn btn-green btn-small" style="margin-bottom:0;">➕ Add Subject</button>
    </form>

    <hr>
    <h2>All Subjects</h2>

    <?php if (mysqli_num_rows($subjects) == 0): ?>
        <p class="info">No subjects added yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>#</th><th>Subject Name</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php $i=1; while ($sub = mysqli_fetch_assoc($subjects)): ?>
                <tr>
                    <td><?php echo $i; ?></td>
                    <td>
                        <!-- Inline edit form -->
                        <form method="POST" style="display:inline-flex;gap:8px;align-items:center;">
                            <input type="hidden" name="subject_id" value="<?php echo $sub['subject_id']; ?>">
                            <input type="text" name="subject_name_edit" value="<?php echo $sub['subject_name']; ?>" style="width:200px;padding:6px;margin-bottom:0;font-size:13px;">
                            <button type="submit" name="edit_subject" class="btn btn-orange btn-small">Save</button>
                        </form>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $sub['subject_id']; ?>"
                           onclick="return confirm('Delete this subject? All related exams will be affected!')"
                           class="btn btn-red btn-small" style="text-decoration:none;">🗑 Delete</a>
                    </td>
                </tr>
            <?php $i++; endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="dashboard.php" class="btn btn-orange" style="margin-top:20px;">← Dashboard</a>
</div>
</div>
</body></html>
