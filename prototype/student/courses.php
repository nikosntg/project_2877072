<?php
// student/courses.php
// ------------------------------------------------------------
// Student: View enrolled courses (My Courses)
// - RBAC: επιτρέπεται μόνο σε ρόλο student
// - Φέρνει από τη βάση τα courses στα οποία ο student είναι enrolled
//   (μέσω του πίνακα enrollments)
// - Τα εμφανίζει σε πίνακα
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('student'); // μόνο student, αλλιώς redirect σε forbidden.php

$conn = db(); // Σύνδεση MySQL (mysqli)
$student_id = (int)$_SESSION['user_id']; // Student id από session


// Query: Φέρνουμε τα courses στα οποία είναι enrolled ο student
// Πίνακες:
// - enrollments: course_id + student_id
// - courses: πληροφορίες μαθήματος

$stmt = $conn->prepare("
  SELECT c.id, c.title, c.description, c.created_at
  FROM enrollments e
  JOIN courses c ON c.id = e.course_id
  WHERE e.student_id = ?
  ORDER BY c.created_at DESC
");
$stmt->bind_param("i", $student_id); // bind student id ως integer
$stmt->execute();                    // εκτέλεση query
$courses = $stmt->get_result();      // result set για εμφάνιση
$stmt->close();                      // κλείσιμο statement
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Student | My Courses</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- ../ επειδή είμαστε μέσα σε υποφάκελο (student/) -->
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <!-- Student navigation -->
    <div class="nav-links">
      <a href="../dashboard.php">Dashboard</a>                <!-- επιστροφή στο dashboard -->
      <a href="available_courses.php">Available Courses</a>   <!-- σελίδα enroll -->
      <a href="../logout.php">Logout</a>                     <!-- logout -->
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>My Courses (Student)</h2>
    <p class="section-text">
      Εδώ βλέπεις τα μαθήματα στα οποία είσαι εγγεγραμμένος.
    </p>

    <div class="card" style="max-width: 920px;">

      <!-- Αν ο student δεν έχει enrollments -->
      <?php if ($courses->num_rows === 0): ?>
        <p class="muted">Δεν είσαι εγγεγραμμένος σε κανένα μάθημα ακόμα.</p>

        <p class="muted small">
          Πήγαινε στο
          <a href="available_courses.php" style="text-decoration: underline;">Available Courses</a>
          και πάτα <strong>Enroll</strong>.
        </p>

      <?php else: ?>

        <!-- Πίνακας courses -->
        <div style="overflow:auto;">
          <table style="width:100%; border-collapse: collapse;">
            <thead>
              <tr>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">ID</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Τίτλος</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Περιγραφή</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Ημ/νία</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $courses->fetch_assoc()): ?>
                <tr>
                  <!-- Casting για αριθμούς + htmlspecialchars για strings -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= (int)$row['id'] ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['title']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['description'] ?? '') ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['created_at']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

      <?php endif; ?>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>