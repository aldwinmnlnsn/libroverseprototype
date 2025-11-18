<?php
require 'includes/db.php';
header('Content-Type: application/json');
$book_id = intval($_GET['book_id'] ?? 0);
if (!$book_id) { echo json_encode(['success'=>false]); exit; }
$stmt = $mysqli->prepare("SELECT id,title,author,published_date,description,genre,cover_url FROM books WHERE id=?");
$stmt->bind_param('i', $book_id);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();
if ($data) {
$data['liked'] = false;
if (isset($_SESSION['user_id'])) {
$s2 = $mysqli->prepare("SELECT 1 FROM user_likes WHERE user_id=? AND book_id=? LIMIT 1");
$s2->bind_param('ii', $_SESSION['user_id'], $book_id);
$s2->execute(); $s2->store_result();
$data['liked'] = $s2->num_rows>0;
$s2->close();
}
echo json_encode(['success'=>true,'book'=>$data]);
} else { echo json_encode(['success'=>false]); }
$stmt->close();
?>