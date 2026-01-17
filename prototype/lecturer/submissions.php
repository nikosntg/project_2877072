<?php
// lecturer/submissions.php
// ------------------------------------------------------------
// Lecturer: βλέπει submissions (υποβολές) για τα courses του
// και μπορεί να καταχωρήσει grade + feedback.
//
// Βασική λογική:
// 1) RBAC: μόνο lecturer
// 2) POST: grading (insert/update στον πίνακα grades)
// 3) GET: φόρτωση όλων των submissions για courses του lecturer
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session (user_id/role_id)
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('lecturer'); //μόνο lecturer επιτρέπεται εδώ

$conn = db();                         // σύνδεση DB
$lecturer_id = (int)$_SESSION['user_id']; // ο logged-in lecturer

$error = "";   // μήνυμα σφάλματος
$success = ""; // μήνυμα επιτυχίας


// 1) Handle grading (POST)
// Κάθε row στον πίνακα έχει φόρμα grading που στέλνει:
// - submission_id (hidden)
// - grade_value (0-100)
// - feedback (optional)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Inputs από τη φόρμα grading
    $submission_id = (int)($_POST['submission_id'] ?? 0); // το submission που βαθμολογούμε
    $grade_value   = trim($_POST['grade_value'] ?? "");   // βαθμός (string -> γίνεται number στο DB)
    $feedback      = trim($_POST['feedback'] ?? "");      // σχόλιο (optional)

    // Βασικός έλεγχος input
    if ($submission_id <= 0 || $grade_value === "") {
        $error = "Συμπλήρωσε submission και βαθμό.";
    } else {

        // Authorization / Security check:
        // Βεβαιώνουμε ότι το submission ανήκει σε assignment->course του lecturer.
        // Έτσι ο lecturer δεν μπορεί να βαθμολογήσει submissions άλλου lecturer.
        $stmt = $conn->prepare("
          SELECT s.id
          FROM submissions s
          JOIN assignments a ON a.id = s.assignment_id
          JOIN courses c ON c.id = a.course_id
          WHERE s.id = ? AND c.lecturer_id = ?
          LIMIT 1
        ");
        $stmt->bind_param("ii", $submission_id, $lecturer_id);
        $stmt->execute();
        $ok = $stmt->get_result()->fetch_assoc(); // αν βρεθεί γραμμή -> OK
        $stmt->close();

        if (!$ok) {
            $error = "Δεν έχεις δικαίωμα να βαθμολογήσεις αυτό το submission.";
        } else {

            // 2) Upsert logic (demo-friendly):
            // Αν υπάρχει ήδη grade για αυτό το submission -> UPDATE
            // Αλλιώς -> INSERT νέο grade

            // Έλεγχος αν υπάρχει ήδη εγγραφή στον πίνακα grades
            $stmt = $conn->prepare("SELECT id FROM grades WHERE submission_id = ? LIMIT 1");
            $stmt->bind_param("i", $submission_id);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {
                // UPDATE υπάρχοντος grade + ενημέρωση graded_at
                // Σημείωση: bind_param "dsii":
                // d = double (grade_value), s = string (feedback), i = int (lecturer_id), i = int (submission_id)
                $stmt = $conn->prepare("
                    UPDATE grades
                    SET grade_value = ?, feedback = ?, lecturer_id = ?, graded_at = CURRENT_TIMESTAMP
                    WHERE submission_id = ?
                ");
                $stmt->bind_param("dsii", $grade_value, $feedback, $lecturer_id, $submission_id);
                $stmt->execute();
                $stmt->close();

                $success = "Ο βαθμός ενημερώθηκε!";
            } else {
                // INSERT νέου grade
                $stmt = $conn->prepare("
                    INSERT INTO grades (submission_id, lecturer_id, grade_value, feedback)
                    VALUES (?, ?, ?, ?)
                ");
                // i = submission_id, i = lecturer_id, d = grade_value, s = feedback
                $stmt->bind_param("iids", $submission_id, $lecturer_id, $grade_value, $feedback);

                if ($stmt->execute()) {
                    $success = "Ο βαθμός καταχωρήθηκε!";
                } else {
                    $error = "Σφάλμα grading: " . $conn->error;
                }
                $stmt->close();
            }
        }
    }
}

// 3) Load submissions για courses του lecturer (GET view)
// Φέρνουμε:
// - course title, assignment title
// - student username
// - submission text + submitted_at
// - grade_value/feedback (αν υπάρχει ήδη grade)
$stmt = $conn->prepare("
  SELECT
    s.id AS submission_id,
    s.submitted_at,
    s.submission_text,
    u.username AS student_username,
    a.title AS assignment_title,
    c.title AS course_title,
    g.grade_value,
    g.feedback
  FROM submissions s
  JOIN users u ON u.id = s.student_id
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  LEFT JOIN grades g ON g.submission_id = s.id
  WHERE c.lecturer_id = ?
  ORDER BY s.submitted_at DESC
");
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$subs = $stmt->get_result(); // result set για εμφάνιση
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Lecturer | Submissions</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css"> <!-- κοινό css -->
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <!-- Lecturer navigation -->
    <div class="nav-links">
      <a href="../dashboard.php">Dashboard</a>
      <a href="courses.php">Courses</a>
      <a href="assignments.php">Assignments</a>
      <a href="../logout.php">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Submissions & Grading (Lecturer)</h2>
    <p class="section-text">Βλέπεις υποβολές και βάζεις βαθμό.</p>

    <!-- Alerts -->
    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 1200px;">
      <?php if ($subs->num_rows === 0): ?>
        <p class="muted">Δεν υπάρχουν submissions ακόμα.</p>
      <?php else: ?>
        <div style="overflow:auto;">
          <table style="width:100%; border-collapse: collapse;">
            <thead>
              <tr>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Course</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Assignment</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Student</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Submitted</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Text</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Grade</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($r = $subs->fetch_assoc()): ?>
                <tr>
                  <!-- Ασφαλής εκτύπωση strings με htmlspecialchars -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($r['course_title']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($r['assignment_title']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($r['student_username']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($r['submitted_at']) ?></td>

                  <!-- Submission text -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <div class="muted small" style="max-width: 320px; white-space: pre-wrap;">
                      <?= htmlspecialchars($r['submission_text']) ?>
                    </div>
                  </td>

                  <!-- Grading form (ένα mini-form ανά submission row) -->
                  <td style="padding:.6rem; border-bottom:1px solid var(--line); min-width: 260px;">
                    <form method="post" action="submissions.php" style="margin:0;">
                      <!-- hidden id ώστε να ξέρουμε ποιο submission βαθμολογείται -->
                      <input type="hidden" name="submission_id" value="<?= (int)$r['submission_id'] ?>">

                      <!-- Grade value (0-100) -->
                      <input class="form-input" type="number" step="0.01" min="0" max="100"
                             name="grade_value"
                             value="<?= htmlspecialchars($r['grade_value'] ?? '') ?>"
                             placeholder="Grade (0-100)"
                             style="margin-bottom:.5rem;">

                      <!-- Optional feedback -->
                      <textarea class="form-input" name="feedback" rows="2" placeholder="Feedback (optional)"><?= htmlspecialchars($r['feedback'] ?? '') ?></textarea>

                      <button class="btn-primary" type="submit" style="margin-top:.5rem; padding:.45rem .75rem; border-radius:12px;">
                        Save
                      </button>
                    </form>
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
