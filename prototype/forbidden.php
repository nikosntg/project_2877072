<?php
// forbidden.php
// Εμφανίζει "Forbidden Action" όταν κάποιος πάει σε σελίδα άλλου ρόλου.

session_start(); // session για να μην σπάει αν χρειαστούμε στοιχεία χρήστη
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Forbidden</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style.css"> <!-- Χρησιμοποιούμε το ίδιο theme -->
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>
    <div class="nav-links">
      <a href="index.php">Home</a>        <!-- Επιστροφή στην αρχική -->
      <a href="dashboard.php">Dashboard</a><!-- Επιστροφή στο dashboard -->
      <a href="logout.php">Logout</a>     <!-- Logout αν θέλει -->
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Forbidden Action</h2> 
    <p class="section-text">
      Δεν έχετε δικαίωμα πρόσβασης σε αυτή τη σελίδα με τον τρέχοντα ρόλο σας.
    </p>

    <div class="card" style="max-width: 520px;">
      <p class="muted small" style="margin:0;">
        Επιστρέψτε στο <a href="dashboard.php" style="text-decoration: underline;">Dashboard</a>.
      </p>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container">
    <p>© 2025 UniPortal</p>
  </div>
</footer>

</body>
</html>
