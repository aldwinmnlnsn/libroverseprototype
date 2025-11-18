<?php
session_start();

$user_id = $_SESSION['user_id'] ?? null;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/includes/db.php';

$books = [];
$res = $mysqli->query("SELECT id, title, author, cover_url FROM books ORDER BY id");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $books[] = $r;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LibroVerse - Discover Books</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="./style.css?v=<?php echo time(); ?>">
</head>
<body class="homepage-bg">

<!-- ===== NAVBAR ===== -->
<nav class="navbar libroverse-nav">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <div class="nav-left">
      <a class="navbar-brand libroverse-brand" href="#">📚 <span>LibroVerse</span></a>
    </div>

    <div class="nav-right d-flex align-items-center gap-3">
      <span class="username">👋 Hello, <?= htmlspecialchars($_SESSION['username']) ?></span>
      <button class="btn logout-btn" data-bs-toggle="modal" data-bs-target="#logoutModal">
        Logout
      </button>
    </div>
  </div>
</nav>

<!-- ===== HEADER SECTION ===== -->
<header class="text-center mt-5 mb-4">
  <h1 class="portal-title">E-Library Portal</h1>
  <p class="portal-subtitle">Discover the world of books</p>
</header>


<!-- ===== MAIN CONTENT ===== -->
<main class="container mt-4">
  <div class="book-grid">
    <?php foreach ($books as $b): ?>
      <?php
        $isLiked = $mysqli->query("SELECT 1 FROM user_likes WHERE user_id = $user_id AND book_id = {$b['id']}")->num_rows > 0;
          ?>
        <div class="book-card <?= $isLiked ? 'liked' : '' ?>" data-id="<?= (int)$b['id'] ?>">

        <img src="<?= htmlspecialchars($b['cover_url'] ?: 'assets/img/fallback-cover.png') ?>"
             alt="<?= htmlspecialchars($b['title']) ?> Cover"
             class="book-cover"
             onerror="this.onerror=null;this.src='assets/img/fallback-cover.png';">
        <div class="book-info">
          <h5><?= htmlspecialchars($b['title']) ?></h5>
          <p><?= htmlspecialchars($b['author']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <section class="recommendations mt-5">
    <h3 class="section-title text-center mb-3">Recommended for You</h3>
    <div id="recArea" class="rec-area">Loading recommendations...</div>
  </section>
</main>

<footer class="footer text-center mt-5">
  &copy; <?= date('Y') ?> LibroVerse — Discover. Learn. Connect.
</footer>

<!-- ===== MODAL ===== -->
<div class="modal fade" id="bookModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content text-dark">
      <div class="modal-header">
        <h5 class="modal-title" id="bookTitle">Book Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body d-flex gap-3">
        <img id="bookCover" src="" class="modal-cover">
        <div>
          <p><strong>Author:</strong> <span id="bookAuthor"></span></p>
          <p><strong>Published:</strong> <span id="bookPublished"></span></p>
          <p><strong>Genre:</strong> <span id="bookGenre"></span></p>
          <p id="bookDescription"></p>
          <div class="mt-3">
            <button class="btn btn-primary me-2">Read</button>
            <button id="likeBtn" class="btn btn-outline-danger like-btn">♡</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

  <!-- ===== LOGOUT CONFIRMATION MODAL ===== -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content logout-modal">
      <div class="modal-header border-0">
        <h5 class="modal-title">Confirm Logout</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <p>Are you sure you want to log out of <strong>LibroVerse</strong>?</p>
      </div>
      <div class="modal-footer justify-content-center border-0">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button id="confirmLogout" class="btn btn-logout-confirm">Yes, Logout</button>

      </div>
    </div>
  </div>
</div>

<script>
function loadRecommendations() {
  $.get('recommendations.php', function(res) {
    if (!res.success) {
      $('#recArea').html('<div class="text-white">' + (res.message || 'No recommendations') + '</div>');
      return;
    }
    if (res.recommendations.length == 0) {
      $('#recArea').html('<div class="text-white text-center py-3">No recommendations yet. Like some books first </div>');
      return;
    }

    let html = '<div class="rec-grid">';
    res.recommendations.forEach(b => {
      html += `
        <div class="rec-card book-card clickable" data-id="${b.id}">
          <img src="${b.cover_url || 'assets/img/fallback-cover.png'}" class="rec-thumb" alt="${b.title}">
          <div class="rec-info">
            <h6 class="rec-title mb-1">${b.title}</h6>
            <p class="rec-author mb-0">by ${b.author || 'Unknown'}</p>
            <small class="rec-score">Score: ${b.score}</small>
          </div>
        </div>`;
    });
    html += '</div>';
    $('#recArea').html(html);
  }, 'json').fail(function() {
    $('#recArea').html('<div class="text-muted text-center py-3">No Recommended Books.</div>');
  });
}

$(document).ready(function() {
  loadRecommendations();

  // open modal when clicking any book (grid or recommended)
  $(document).on('click', '.book-card, .rec-card', function() {
    let id = $(this).data('id');
    $.get('fetch_book.php', { book_id: id }, function(res) {
      if (res.success) {
        $('#bookTitle').text(res.book.title);
        $('#bookAuthor').text(res.book.author);
        $('#bookPublished').text(res.book.published_date);
        $('#bookGenre').text(res.book.genre);
        $('#bookDescription').text(res.book.description);
        $('#bookCover').attr('src', res.book.cover_url || 'assets/img/fallback-cover.png');
        $('#likeBtn').data('id', res.book.id);
        $('#likeBtn').text(res.book.liked ? '♥' : '♡');
        new bootstrap.Modal('#bookModal').show();
      }
    }, 'json');
  });

  // like/unlike button
$(document).on('click', '#likeBtn', function() {
  let bid = $(this).data('id');
  let action = $(this).text() === '♡' ? 'like' : 'unlike';

  $.post('like.php', { book_id: bid, action: action }, function(res) {
    if (res.success) {
      // Update like button
      $('#likeBtn').text(action === 'like' ? '♥' : '♡');

      // Update the book card glow in the background
      const card = $(`.book-card[data-id="${bid}"]`);
      if (action === 'like') {
        card.addClass('liked');
      } else {
        card.removeClass('liked');
      }

      loadRecommendations();
    } else {
      Swal.fire('Error', res.message || 'Please login to like books', 'error');
    }
  }, 'json');
});

});
</script>

<!-- ===== LOADER ===== -->
<div id="loader" class="loader-overlay" style="display: none;">
  <div class="spinner"></div>
  <p class="loading-text">Logging out...</p>
</div>

<script>
document.getElementById("confirmLogout").addEventListener("click", function() {
  // Close modal
  const modal = bootstrap.Modal.getInstance(document.getElementById('logoutModal'));
  modal.hide();

  // Show loader
  const loader = document.getElementById("loader");
  const loaderText = document.querySelector(".loading-text");
  loader.style.display = "flex";
  loader.style.opacity = "1";
  loaderText.textContent = "Logging out...";

  // Delay then redirect
  setTimeout(() => {
    window.location.href = "logout.php?logout=1";
  }, 1000); // shorter delay = faster logout
});
</script>



</body>
</html>
