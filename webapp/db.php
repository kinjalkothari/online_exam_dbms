<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = ''; // Default XAMPP password is empty
$db = 'online_exam_db';
$port = 3307;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db, $port);
    $conn->set_charset("utf8mb4");
} catch(Exception $e) {
    error_log($e->getMessage());
    exit('Error connecting to database'); // Should be a message a typical user could understand
}
?>
