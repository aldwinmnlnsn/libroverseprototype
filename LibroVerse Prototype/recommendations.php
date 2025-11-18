<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "User not logged in"]);
    exit;
}

$user_id = $_SESSION['user_id'];

/* ======================================================
   STEP 1: FETCH ALL USER-BOOK LIKES (USER-ITEM MATRIX)
   ====================================================== */
$likes = [];
$res = $mysqli->query("SELECT user_id, book_id FROM user_likes");
while ($r = $res->fetch_assoc()) {
    $likes[$r['user_id']][] = $r['book_id'];
}

/* ======================================================
   STEP 2: DEFINE COSINE SIMILARITY FUNCTION
   ====================================================== */
function cosineSimilarity($setA, $setB) {
    $intersection = count(array_intersect($setA, $setB));
    $magnitude = sqrt(count($setA)) * sqrt(count($setB));
    if ($magnitude == 0) return 0;
    return $intersection / $magnitude;
}

/* ======================================================
   STEP 3: CALCULATE USER SIMILARITIES
   ====================================================== */
$userSimilarities = [];
foreach ($likes as $other_user => $booksLiked) {
    if ($other_user == $user_id) continue;
    $sim = cosineSimilarity($likes[$user_id] ?? [], $booksLiked);
    if ($sim > 0) $userSimilarities[$other_user] = $sim;
}

/* ======================================================
   STEP 4: COLLABORATIVE FILTERING RECOMMENDATIONS
   ====================================================== */
$recommended = [];
foreach ($userSimilarities as $other_user => $simScore) {
    foreach ($likes[$other_user] as $book) {
        if (!in_array($book, $likes[$user_id] ?? [])) {
            if (!isset($recommended[$book])) $recommended[$book] = 0;
            $recommended[$book] += $simScore;
        }
    }
}

/* ======================================================
   STEP 5: CONTENT-BASED SIMILARITY (GENRE MATCH)
   ====================================================== */
$likedGenres = [];
if (!empty($likes[$user_id])) {
    $liked_books_ids = implode(',', $likes[$user_id]);
    $q = $mysqli->query("SELECT genre FROM books WHERE id IN ($liked_books_ids)");
    while ($row = $q->fetch_assoc()) {
        $likedGenres = array_merge($likedGenres, explode(',', $row['genre']));
    }
    $likedGenres = array_map('trim', array_unique($likedGenres));
}

$content_scores = [];
if (!empty($likedGenres)) {
    $q2 = $mysqli->query("SELECT id, genre FROM books");
    while ($b = $q2->fetch_assoc()) {
        if (in_array($b['id'], $likes[$user_id] ?? [])) continue;
        $tags = array_map('trim', explode(',', $b['genre']));
        $overlap = count(array_intersect($likedGenres, $tags));
        if ($overlap > 0) {
            $content_scores[$b['id']] = $overlap / count($likedGenres);
        }
    }
}

/* ======================================================
   STEP 6: HYBRID WEIGHTED COMBINATION
   ====================================================== */
$collab_weight = 0.7;  // 70% collaborative filtering
$content_weight = 0.3; // 30% content-based filtering

// Normalize collaborative scores
if (!empty($recommended)) {
    $max_collab = max($recommended);
    foreach ($recommended as &$score) {
        $score = ($score / $max_collab) * $collab_weight;
    }
}

// Merge content-based scores
foreach ($content_scores as $id => $score) {
    if (!isset($recommended[$id])) $recommended[$id] = 0;
    $recommended[$id] += $score * $content_weight;
}

/* ======================================================
   STEP 7: GET TOP 5 RECOMMENDATIONS
   ====================================================== */
arsort($recommended);
$topBooks = array_slice(array_keys($recommended), 0, 5);

if (empty($topBooks)) {
    echo json_encode(["success" => true, "recommendations" => []]);
    exit;
}

$ids = implode(',', $topBooks);
$res = $mysqli->query("SELECT id, title, author, cover_url FROM books WHERE id IN ($ids)");
$final = [];
while ($r = $res->fetch_assoc()) {
    $id = $r['id'];
    $r['score'] = round($recommended[$id], 3);
    $final[] = $r;
}

/* ======================================================
   STEP 8: OUTPUT RESULT AS JSON
   ====================================================== */
echo json_encode([
    "success" => true,
    "recommendations" => $final
]);
?>
