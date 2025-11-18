<?php
require_once __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errorMessage = "";
$loginSuccess = false;
$usernameValue = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $passwordRaw = trim($_POST['password'] ?? '');

    if ($username === '' || $passwordRaw === '') {
        $errorMessage = "Please enter username and password.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($passwordRaw, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $loginSuccess = true;
            $usernameValue = $user['username'];
        } else {
            $errorMessage = "Invalid username or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>LibroVerse | Login</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./style.css?v=<?php echo time(); ?>">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <!-- ✅ SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="login-bg">

<!-- 🔮 LibroVerse Loader -->
<div id="loader">
  <div class="spinner"></div>
  <p class="loading-text"></p>
</div>

<!-- Wrap everything else inside this -->
<div id="main-content" style="display:none;">

  <div class="login-card">
    <div class="left-section">
      <h1>Welcome to <span>LibroVerse</span></h1>
      <p>A Smarter Space for What You Do — Every Book a World for You.</p>
    </div>

    <div class="right-section">
      <form method="POST">
        <h2>Login</h2>

        <?php if (!empty($errorMessage)): ?>
          <div class="error-box"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <div class="input-group">
          <input type="text" name="username" placeholder="Username or Email" required>
        </div>

        <div class="input-group password-group">
          <input type="password" name="password" id="password" placeholder="Password" required>
          <span class="toggle-password">
            <i class="fa-solid fa-eye-slash eye-icon" id="togglePassword"></i>
          </span>
        </div>

        <button type="submit" class="login-btn">LOGIN</button>

        <p class="signup-text">Don’t have an account? <a href="register.php?transition=1">Signup →</a></p>

      </form>
    </div>
  </div>

  <script>
    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");

    togglePassword.addEventListener("click", () => {
      const isHidden = passwordInput.type === "password";
      passwordInput.type = isHidden ? "text" : "password";
      togglePassword.classList.toggle("fa-eye", isHidden);
      togglePassword.classList.toggle("fa-eye-slash", !isHidden);
    });

    <?php if ($loginSuccess): ?>
      Swal.fire({
        title: 'Successful Login',
        html: `<strong>Hello, <?php echo htmlspecialchars($usernameValue); ?>!</strong><br>Welcome to <b>LibroVerse</b>.`,
        icon: 'success',
        confirmButtonText: 'OK',
        background: '#1c0730',
        color: '#e0caff',
        confirmButtonColor: '#6C63FF',
        customClass: {
          popup: 'libroverse-swal',
          confirmButton: 'libroverse-btn'
        }
      }).then(() => {
        window.location.href = 'index.php';
      });
    <?php endif; ?>
  </script>
<!-- All your HTML content here -->

<script>
  // 🧩 Your transition/loader JS logic here
  document.addEventListener("DOMContentLoaded", () => {
    const loader = document.getElementById("loader");
    const mainContent = document.getElementById("main-content");
    const params = new URLSearchParams(window.location.search);

    const isTransition = params.get("transition") === "1";
    const isLogout = params.get("logout") === "1";

    if (isTransition || isLogout) {
      const textEl = loader.querySelector(".loading-text");
      if (textEl) {
        textEl.textContent = isLogout ? "Logging out..." : "Welcome to LibroVerse...";
      }

      loader.style.display = "flex";
      mainContent.style.display = "none";

      setTimeout(() => {
        loader.style.opacity = "0";
        setTimeout(() => {
          loader.style.display = "none";
          mainContent.style.display = "block";
        }, 400);
      }, 1000);
    } else {
      loader.style.display = "none";
      mainContent.style.display = "block";
    }

    // Optional: remove ?transition=1 or ?logout=1 from URL
    if (history.replaceState) {
      const url = new URL(window.location);
      url.searchParams.delete('transition');
      url.searchParams.delete('logout');
      history.replaceState(null, '', url.pathname + url.search);
    }
  });
</script>
</div>
</body>
</html>
