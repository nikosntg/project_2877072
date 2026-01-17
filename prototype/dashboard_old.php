<?php
// dashboard.php – Protected page (requires login)

session_start();

// Αν δεν είναι logged in, πάμε login
if (!isset($_SESSION["user_id"], $_SESSION["username"], $_SESSION["role_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$role_id = $_SESSION["role_id"];
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>UniPortal | Dashboard</title>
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
      <a href="logout.php" class="btn-secondary">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Dashboard</h2>
    <p class="section-text">
      Καλώς ήρθες <strong><?= htmlspecialchars($username) ?></strong>!
    </p>

    <div class="card" style="max-width: 520px;">
      <p class="muted small" style="margin:0;">
        <strong>Session data</strong><br>
        user_id: <?= (int)$user_id ?><br>
        username: <?= htmlspecialchars($username) ?><br>
        role_id: <?= (int)$role_id ?>
      </p>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>
