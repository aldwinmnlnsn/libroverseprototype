<?php
require 'includes/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit; }
$user = $_SESSION['user_id'];
$book = intval($_POST['book_id'] ?? 0);
$action = $_POST['action'] ?? 'like';
if (!$book) { echo json_encode(['success'=>false,'message'=>'Invalid book']); exit; }
if ($action === 'like') {
$stmt = $mysqli->prepare("INSERT IGNORE INTO user_likes (user_id, book_id) VALUES (?, ?)");
$stmt->bind_param('ii', $user, $book);
$ok = $stmt->execute();
echo json_encode(['success' => (bool)$ok]);
$stmt->close();
} else {
$stmt = $mysqli->prepare("DELETE FROM user_likes WHERE user_id=? AND book_id=?");
$stmt->bind_param('ii', $user, $book);
$ok = $stmt->execute();
echo json_encode(['success' => (bool)$ok]);
$stmt->close();
}
?>