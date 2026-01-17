<?php
// dashboard.php – Common dashboard (ρόλος -> διαφορετικό menu)

session_start(); // Χρειαζόμαστε το session για user_id/role_id/username
require_once __DIR__ . '/includes/auth.php'; // RBAC helpers

require_login(); // Αν δεν είναι logged in -> redirect στο login

$username = $_SESSION['username'];     // Εμφάνιση ονόματος χρήστη
$roleName = current_role_name();       // Παίρνουμε role name από DB (student/lecturer)
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>UniPortal | Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style.css"> <!-- κοινό CSS -->
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <div class="nav-links">
      <a href="index.php">Home</a>     <!-- επιστροφή αρχική -->
      <a href="logout.php">Logout</a>  <!-- logout -->
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Dashboard</h2>

    <!-- Μήνυμα καλωσορίσματος -->
    <p class="section-text">
      Καλώς ήρθες <strong><?= htmlspecialchars($username) ?></strong>!
      Ρόλος: <strong><?= htmlspecialchars($roleName ?? 'unknown') ?></strong>
    </p>

    <?php if ($roleName === 'lecturer'): ?>
      <!-- LECTURER MENU -->
      <div class="card" style="max-width: 720px;">
        <h3 style="margin-top:0;">Lecturer Menu</h3>
        <p class="muted small">Διαχείριση μαθημάτων, εργασιών και βαθμολόγηση.</p>

        <div style="display:flex; gap:.6rem; flex-wrap:wrap; margin-top:.8rem;">
          <a class="btn-primary" href="lecturer/courses.php">Manage Courses</a>
          <a class="btn-secondary" href="lecturer/assignments.php">Assignments</a>
          <a class="btn-secondary" href="lecturer/submissions.php">Submissions / Grading</a>
        </div>
      </div>

    <?php elseif ($roleName === 'student'): ?>
      <!-- STUDENT MENU -->
      <div class="card" style="max-width: 720px;">
        <h3 style="margin-top:0;">Student Menu</h3>
        <p class="muted small">Εγγραφή σε μαθήματα, υποβολές και προβολή βαθμών.</p>

        <div style="display:flex; gap:.6rem; flex-wrap:wrap; margin-top:.8rem;">
          <a class="btn-primary" href="student/courses.php">My Courses</a>
          <a class="btn-secondary" href="student/available_courses.php">Available Courses</a>
          <a class="btn-secondary" href="student/assignments.php">Assignments</a>
          <a class="btn-secondary" href="student/grades.php">Grades</a>
        </div>
      </div>

    <?php else: ?>
      <!-- UNKNOWN ROLE  -->
      <div class="alert alert-error" style="max-width:720px;">
        Δεν αναγνωρίστηκε ο ρόλος. Επικοινωνήστε με τον διαχειριστή.
      </div>
    <?php endif; ?>

  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>
