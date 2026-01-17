<?php
// login.php – Login (DB + sessions)

session_start();
require_once "db.php";

$error = "";

// Αν είναι ήδη συνδεδεμένος, πάμε dashboard
if (isset($_SESSION["user_id"], $_SESSION["username"], $_SESSION["role_id"])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Συμπλήρωσε email και password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Το email δεν είναι έγκυρο.";
    } else {
        $conn = db();

        // Παίρνουμε χρήστη με το role_id
        $stmt = $conn->prepare("SELECT id, username, password_hash, role_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = "Λάθος email ή password.";
        } else {
            // Έλεγχος password hash
            if (!password_verify($password, $user["password_hash"])) {
                $error = "Λάθος email ή password.";
            } else {
                // ✅ Δημιουργία session όπως ζητάει η εργασία
                $_SESSION["user_id"] = (int)$user["id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["role_id"] = (int)$user["role_id"];

                header("Location: dashboard.php");
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>UniPortal | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <div class="nav-links">
      <a href="index.php">Home</a>

      <div class="dropdown">
        <button class="dropbtn" id="accountBtn" type="button" aria-haspopup="true" aria-expanded="false">
          Account ▾
        </button>
        <div class="dropdown-content" id="accountMenu" role="menu">
          <a role="menuitem" href="login.php">Login</a>
          <a role="menuitem" href="register.php">Register</a>
        </div>
      </div>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Σύνδεση</h2>
    <p class="section-text">Εισάγετε email και password για να συνδεθείτε.</p>

    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form class="form-card" method="post" action="login.php">
      <label class="form-label" for="email">Email</label>
      <input class="form-input" type="email" id="email" name="email" required>

      <label class="form-label" for="password">Password</label>
      <input class="form-input" type="password" id="password" name="password" required>

      <button class="btn-primary form-btn" type="submit">Login</button>

      <p class="muted small" style="margin-top: 1rem;">
        Δεν έχεις λογαριασμό; <a href="register.php" style="text-decoration: underline;">Εγγραφή</a>
      </p>
    </form>
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>

<script>
  const btn = document.getElementById('accountBtn');
  const menu = document.getElementById('accountMenu');
  if (btn && menu) {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', () => {
      menu.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    });
  }
</script>
</body>
</html>
