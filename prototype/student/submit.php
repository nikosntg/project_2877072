<?php
// student/submit.php
// ------------------------------------------------------------
// Student: κάνει submission (text) για συγκεκριμένο assignment_id.
// (Δεν έχουμε file upload για να είναι απλό και εύκολο για demo.)
//
// Βασική λογική:
// 1) RBAC: μόνο student
// 2) Παίρνουμε assignment_id από το URL (?assignment_id=...)
// 3) Ελέγχουμε ότι ο student είναι enrolled στο course του assignment
//    (ώστε να μην μπορεί να κάνει submit σε ξένο course)
// 4) POST: κάνει insert νέο submission (1 submission ανά student/assignment)
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('student'); // ✅ μόνο student επιτρέπεται εδώ

$conn = db(); // σύνδεση DB
$student_id = (int)$_SESSION['user_id']; // student id από session

$error = "";   // μήνυμα σφάλματος
$success = ""; // μήνυμα επιτυχίας


// 1) Παίρνουμε assignment_id από query string
// Αν λείπει/είναι άκυρο, γυρνάμε πίσω στα assignments

$assignment_id = (int)($_GET['assignment_id'] ?? 0);
if ($assignment_id <= 0) {
    header("Location: assignments.php");
    exit;
}

// 2) Authorization check:
// Ελέγχουμε ότι ο student είναι enrolled στο course του assignment.
// Αν δεν είναι, δεν επιτρέπουμε πρόσβαση (redirect σε forbidden).

$stmt = $conn->prepare("
  SELECT a.id, a.title, c.title AS course_title
  FROM assignments a
  JOIN courses c ON c.id = a.course_id
  JOIN enrollments e ON e.course_id = c.id
  WHERE a.id = ? AND e.student_id = ?
  LIMIT 1
");
$stmt->bind_param("ii", $assignment_id, $student_id);
$stmt->execute();
$assignment = $stmt->get_result()->fetch_assoc(); // info για την εργασία + course
$stmt->close();

if (!$assignment) {
    // Αν δεν είναι enrolled ή δεν υπάρχει assignment, απαγόρευση πρόσβασης
    header("Location: ../forbidden.php");
    exit;
}


// 3) Handle POST submit
// Ο student στέλνει submission_text από τη φόρμα.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Παίρνουμε κείμενο υποβολής
    $text = trim($_POST['submission_text'] ?? "");

    // Validation: πρέπει να γράψει κάτι
    if ($text === "") {
        $error = "Γράψε κάτι στο submission.";
    } else {

        // Insert submission στη βάση.
        // Στο schema υπάρχει UNIQUE(assignment_id, student_id)
        // => 1 submission ανά student/assignment.
        $stmt = $conn->prepare("
            INSERT INTO submissions (assignment_id, student_id, submission_text)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iis", $assignment_id, $student_id, $text);

        if ($stmt->execute()) {
            $success = "Η υποβολή ολοκληρώθηκε!";
        } else {
            // 1062 = Duplicate entry (ήδη έχει κάνει submission)
            if ($conn->errno === 1062) {
                $error = "Έχεις ήδη υποβάλει αυτή την εργασία.";
            } else {
                $error = "Σφάλμα υποβολής: " . $conn->error;
            }
        }

        $stmt->close();
    }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Student | Submit</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- ../ επειδή είμαστε σε student/ -->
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
      <a href="assignments.php">Assignments</a>
      <a href="../logout.php">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Submit Assignment</h2>

    <!-- Πληροφορίες course/assignment για να ξέρει τι υποβάλλει -->
    <p class="section-text">
      Course: <strong><?= htmlspecialchars($assignment['course_title']) ?></strong><br>
      Assignment: <strong><?= htmlspecialchars($assignment['title']) ?></strong>
    </p>

    <!-- Alerts -->
    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <p class="muted small">
        Πίσω στα <a href="assignments.php" style="text-decoration: underline;">Assignments</a>
      </p>
    <?php endif; ?>

    <!-- FORM: Submit text -->
    <!-- Στέλνουμε POST στο ίδιο αρχείο + κρατάμε assignment_id στο query string -->
    <form class="form-card" method="post" action="submit.php?assignment_id=<?= (int)$assignment_id ?>">
      <label class="form-label" for="submission_text">Submission Text</label>

      <!-- textarea για το κείμενο της υποβολής -->
      <textarea
        class="form-input"
        id="submission_text"
        name="submission_text"
        rows="7"
        placeholder="Γράψε την απάντησή σου..."
        required
      ></textarea>

      <button class="btn-primary form-btn" type="submit">Submit</button>
    </form>
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>
