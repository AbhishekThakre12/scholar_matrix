<?php
// admin/toggle_tae.php - Toggle TAE exam Active/Closed
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
require_once '../db.php';

$tae_id = $_GET['tae_id'];

// Get current status
$result = mysqli_query($conn, "SELECT status FROM tae_exams WHERE tae_id='$tae_id'");
$tae    = mysqli_fetch_assoc($result);

// Toggle it
$newStatus = ($tae['status'] == 'active') ? 'closed' : 'active';
mysqli_query($conn, "UPDATE tae_exams SET status='$newStatus' WHERE tae_id='$tae_id'");

header("Location: dashboard.php");
exit();
?>
