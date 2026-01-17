<?php
// student/grades.php
// ------------------------------------------------------------
// Student: βλέπει βαθμούς + feedback για τις υποβολές του.
//
// Βασική λογική:
// 1) RBAC: μόνο student
// 2) Query: φέρνει για κάθε submission του student:
//    - course title, assignment title
//    - submitted_at + submission_text
//    - grade_value + feedback + graded_at (αν έχει βαθμολογηθεί)
// 3) UI: αν grade_value είναι NULL -> "Pending", αλλιώς εμφανίζει τον βαθμό
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('student'); // μόνο student επιτρέπεται εδώ

$conn = db(); // σύνδεση DB
$student_id = (int)$_SESSION['user_id']; // student id από session

// Φέρνουμε: course, assignment, submission, grade, feedback (μόνο του συγκεκριμένου student)
// Πίνακες:
// - submissions: υποβολές student
// - assignments: εργασία στην οποία αντιστοιχεί το submission
// - courses: course στο οποίο ανήκει το assignment
// - grades: (LEFT JOIN) μπορεί να μην υπάρχει ακόμη βαθμός

$stmt = $conn->prepare("
  SELECT
    c.title AS course_title,
    a.title AS assignment_title,
    s.submitted_at,
    s.submission_text,
    g.grade_value,
    g.feedback,
    g.graded_at
  FROM submissions s
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  LEFT JOIN grades g ON g.submission_id = s.id
  WHERE s.student_id = ?
  ORDER BY s.submitted_at DESC
");
$stmt->bind_param("i", $student_id); // bind student_id ως integer
$stmt->execute();
$rows = $stmt->get_result();         // resultset για εμφάνιση
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Student | Grades</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- ../ επειδή είμαστε σε υποφάκελο student/ -->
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
      <a href="../dashboard.php">Dashboard</a>
      <a href="courses.php">My Courses</a>
      <a href="assignments.php">Assignments</a>
      <a href="../logout.php">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Grades (Student)</h2>
    <p class="section-text">Εδώ βλέπεις τους βαθμούς και το feedback για τις υποβολές σου.</p>

    <div class="card" style="max-width: 1200px;">

      <!-- Αν δεν υπάρχουν submissions -->
      <?php if ($rows->num_rows === 0): ?>
        <p class="muted">Δεν έχεις κάνει καμία υποβολή ακόμα.</p>
        <p class="muted small">
          Πήγαινε στα
          <a href="assignments.php" style="text-decoration: underline;">Assignments</a>
          και κάνε Submit.
        </p>

      <?php else: ?>

        <!-- Πίνακας grades/submissions -->
        <div style="overflow:auto;">
          <table style="width:100%; border-collapse: collapse;">
            <thead>
              <tr>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Course</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Assignment</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Submitted</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Grade</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Feedback</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($r = $rows->fetch_assoc()): ?>
                <tr>
                  <!-- Course title -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?= htmlspecialchars($r['course_title']) ?>
                  </td>

                  <!-- Assignment title + Submission text -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <div><strong><?= htmlspecialchars($r['assignment_title']) ?></strong></div>

                    <!-- Δείχνουμε και το κείμενο υποβολής (για να θυμάται τι έστειλε) -->
                    <div class="muted small" style="max-width: 420px; white-space: pre-wrap;">
                      <?= htmlspecialchars($r['submission_text']) ?>
                    </div>
                  </td>

                  <!-- Submission timestamp -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?= htmlspecialchars($r['submitted_at']) ?>
                  </td>

                  <!-- Grade column -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?php if ($r['grade_value'] === null): ?>
                      <!-- Δεν έχει μπει βαθμός ακόμα -->
                      <span class="pill">Pending</span>
                    <?php else: ?>
                      <!-- Έχει βαθμό -->
                      <strong><?= htmlspecialchars($r['grade_value']) ?></strong>
                      <div class="muted small">Graded: <?= htmlspecialchars($r['graded_at'] ?? '-') ?></div>
                    <?php endif; ?>
                  </td>

                  <!-- Feedback column -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?php if (empty($r['feedback'])): ?>
                      <!-- Αν δεν υπάρχει feedback -->
                      <span class="muted">-</span>
                    <?php else: ?>
                      <!-- Αν υπάρχει feedback -->
                      <div class="muted small" style="white-space: pre-wrap; max-width: 340px;">
                        <?= htmlspecialchars($r['feedback']) ?>
                      </div>
                    <?php endif; ?>
                  </td>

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
