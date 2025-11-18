<?php
// includes/db.php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'db'; // <- set your DB name

// create mysqli connection and expose both $mysqli and $conn (some files use one name or the other)
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    // friendly error for dev (XAMPP). In production, don't echo connection info.
    die('DB Connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

// also provide $conn alias for compatibility
$conn = $mysqli;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
