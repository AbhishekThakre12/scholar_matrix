<?php
// =============================================
// db.php - Database Connection
// Include this file in every page
// =============================================

$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "scholar_matrix";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>
