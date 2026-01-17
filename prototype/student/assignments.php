<?php
// student/assignments.php
// ------------------------------------------------------------
// Student: βλέπει assignments ΜΟΝΟ από τα courses στα οποία είναι enrolled.
//
// Βασική λογική:
// 1) RBAC: μόνο student
// 2) Query: φέρνει assignments από enrollments (courses που έχει κάνει enroll ο student)
// 3) LEFT JOIN submissions: για να δούμε αν ο student έχει ήδη υποβάλει την εργασία
// 4) UI: αν υπάρχει submission_id -> δείχνει "Submitted", αλλιώς δείχνει κουμπί "Submit"
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('student'); //  μόνο student επιτρέπεται εδώ

$conn = db(); // σύνδεση DB
$student_id = (int)$_SESSION['user_id']; // id student από session

// ------------------------------------------------------------
// Φέρνουμε assignments από enrolled courses
// Πίνακες που εμπλέκονται:
// - enrollments (ποιος student είναι σε ποιο course)
// - courses (τίτλος course)
// - assignments (εργασίες ανά course)
// - submissions (αν ο student έχει ήδη υποβολή για το assignment)
// ------------------------------------------------------------
$stmt = $conn->prepare("
  SELECT
    a.id AS assignment_id,          -- id εργασίας (χρήσιμο για submit link)
    a.title AS assignment_title,    -- τίτλος εργασίας
    a.description,                  -- περιγραφή (optional)
    a.due_date,                     -- due date (optional)
    c.title AS course_title,        -- τίτλος μαθήματος

    -- Αν έχει ήδη submission ο student, επιστρέφουμε το submission id (αλλιώς NULL)
    s.id AS submission_id

  FROM enrollments e
  JOIN courses c ON c.id = e.course_id               -- το course που είναι enrolled
  JOIN assignments a ON a.course_id = c.id           -- assignments που ανήκουν σε αυτό το course

  -- LEFT JOIN ώστε ακόμα κι αν δεν υπάρχει submission να εμφανίζεται το assignment.
  LEFT JOIN submissions s
    ON s.assignment_id = a.id AND s.student_id = e.student_id

  WHERE e.student_id = ?                             -- μόνο για τον συγκεκριμένο student
  ORDER BY a.created_at DESC                         -- πιο πρόσφατα assignments πρώτα
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$rows = $stmt->get_result(); // result set με assignments
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Student | Assignments</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css"> <!-- ../ επειδή είμαστε σε υποφάκελο -->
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
      <a href="available_courses.php">Available</a>
      <a href="../logout.php">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Assignments (Student)</h2>
    <p class="section-text">Εργασίες από τα μαθήματα που έχεις επιλέξει.</p>

    <div class="card" style="max-width: 1100px;">

      <!-- Αν δεν βρεθούν assignments, δείχνουμε ενημερωτικό μήνυμα -->
      <?php if ($rows->num_rows === 0): ?>
        <p class="muted">Δεν υπάρχουν assignments. (Ή δεν είσαι enrolled σε course με assignments.)</p>
      <?php else: ?>

        <div style="overflow:auto;">
          <table style="width:100%; border-collapse: collapse;">
            <thead>
              <tr>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Course</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Assignment</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Due</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($r = $rows->fetch_assoc()): ?>
                <tr>
                  <!-- Τίτλος course -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?= htmlspecialchars($r['course_title']) ?> <!-- ασφαλής εκτύπωση -->
                  </td>

                  <!-- Assignment title + description -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <div><strong><?= htmlspecialchars($r['assignment_title']) ?></strong></div>
                    <div class="muted small"><?= htmlspecialchars($r['description'] ?? '') ?></div>
                  </td>

                  <!-- Due date (ή - αν δεν υπάρχει) -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?= htmlspecialchars($r['due_date'] ?? '-') ?>
                  </td>

                  <!-- Action: αν υπάρχει submission_id -> Submitted, αλλιώς κουμπί Submit -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?php if (!empty($r['submission_id'])): ?>
                      <!-- Έχει ήδη γίνει υποβολή -->
                      <span class="pill">Submitted</span>
                    <?php else: ?>
                      <!-- Δεν υπάρχει υποβολή -> link προς submit.php με assignment_id -->
                      <a class="btn-primary" style="padding:.45rem .75rem; border-radius:12px;"
                         href="submit.php?assignment_id=<?= (int)$r['assignment_id'] ?>">
                        Submit
                      </a>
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
