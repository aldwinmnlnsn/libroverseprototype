<?php
require_once __DIR__ . '/includes/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errorMessage = "";
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($username === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $errorMessage = "All fields are required.";
    } elseif ($password !== $confirmPassword) {
        $errorMessage = "Passwords do not match.";
    } else {
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $errorMessage = "Username or email already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashedPassword);
            if ($stmt->execute()) {
                $successMessage = "Registration successful! Redirecting to login...";
                echo "<script>
                    setTimeout(() => { window.location.href = 'login.php?transition=1'; }, 2500);
                </script>";
            } else {
                $errorMessage = "Something went wrong. Please try again.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>LibroVerse | Register</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./style.css?v=<?php echo time(); ?>">
  <!-- ✅ Use the same Font Awesome CDN as login.php -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="login-bg">
<!-- 🔮 LibroVerse Loader (hidden by default to avoid flash) -->
<div id="loader" style="display:none;">
  <div class="spinner"></div>
  <p class="loading-text"></p>
</div>

<!-- Wrap everything else (main content visible by default) -->
<div id="main-content">


  <div class="login-card">
    <!-- LEFT SECTION: SIGNUP FORM -->
    <div class="right-section2">
      <form method="POST">
        <h2>Sign Up</h2>

        <?php if (!empty($errorMessage)): ?>
          <div class="error-box"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <?php if (!empty($successMessage)): ?>
          <div class="error-box" style="border-color:#4fff8c;color:#4fff8c;background:rgba(79,255,140,0.1);">
            <?= htmlspecialchars($successMessage) ?>
          </div>
        <?php endif; ?>

        <div class="input-group">
          <input type="text" name="username" placeholder="Username" required>
        </div>

        <div class="input-group">
          <input type="email" name="email" placeholder="Email" required>
        </div>

        <div class="input-group password-group">
          <input type="password" name="password" id="password" placeholder="Password" required>
          <span class="toggle-password">
            <i class="fa-solid fa-eye-slash eye-icon" id="togglePassword"></i>
          </span>
        </div>

        <div class="input-group password-group">
          <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" required>
          <span class="toggle-password">
            <i class="fa-solid fa-eye-slash eye-icon" id="toggleConfirmPassword"></i>
          </span>
        </div>

        <button type="submit" class="login-btn">SIGN UP</button>

        <p class="signup-text">Already have an account? <a href="login.php?transition=1">Login →</a></p>
      </form>
    </div>

    <!-- RIGHT SECTION: INFO / PROMO -->
    <div class="left-section">
      <h1>Join <span>LibroVerse</span></h1>
      <p>Where every reader finds their universe — embark on your literary journey today.</p>
    </div>
  </div>

  <script>
    const passwordInput = document.getElementById("password");
    const confirmInput = document.getElementById("confirm_password");
    const togglePassword = document.getElementById("togglePassword");
    const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");

    togglePassword.addEventListener("click", () => {
      const isHidden = passwordInput.type === "password";
      passwordInput.type = isHidden ? "text" : "password";
      togglePassword.classList.toggle("fa-eye", isHidden);
      togglePassword.classList.toggle("fa-eye-slash", !isHidden);
    });

    toggleConfirmPassword.addEventListener("click", () => {
      const isHidden = confirmInput.type === "password";
      confirmInput.type = isHidden ? "text" : "password";
      toggleConfirmPassword.classList.toggle("fa-eye", isHidden);
      toggleConfirmPassword.classList.toggle("fa-eye-slash", !isHidden);
    });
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
</body>
</html>
