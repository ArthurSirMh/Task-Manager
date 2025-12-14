<?php
// $servername = "localhost";
// $username = "root";
// $password = "";
// $dbname = "taskmanager";

$servername = "localhost";
$username = "root";
$password = "admin";
$dbname = "taskmanager";
// ایجاد اتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// بررسی اتصال
if ($conn->connect_error) {
    die("DisConnect" . $conn->connect_error);
}
?>
