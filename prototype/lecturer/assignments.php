<?php
// lecturer/assignments.php
// ------------------------------------------------------------
// Lecturer page: δημιουργεί assignments για courses του lecturer
// και εμφανίζει λίστα με όλα τα assignments που έχει δημιουργήσει.
//
// Βασική λογική:
// 1) RBAC: επιτρέπεται μόνο σε ρόλο 'lecturer'
// 2) GET: εμφανίζει φόρμα + λίστα assignments
// 3) POST: δημιουργεί νέο assignment για επιλεγμένο course (που ανήκει στον lecturer)
// ------------------------------------------------------------

session_start(); // χρειαζόμαστε session για user_id / role
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('lecturer'); // μόνο lecturer μπορεί να μπει σε αυτή τη σελίδα

$conn = db(); // σύνδεση στη βάση
$lecturer_id = (int)$_SESSION['user_id']; // το id του lecturer από το session

$error = "";   // μήνυμα σφάλματος
$success = ""; // μήνυμα επιτυχίας

// 1) Φέρνουμε τα courses που ανήκουν στον lecturer (για το dropdown)

$stmt = $conn->prepare("SELECT id, title FROM courses WHERE lecturer_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $lecturer_id); // bind lecturer_id ως integer
$stmt->execute();
$coursesRes = $stmt->get_result();    // result set με courses
$stmt->close();                       // κλείσιμο statement

// Μετατρέπουμε το result set σε array για να το χρησιμοποιήσουμε στο HTML
$courses = [];
while ($c = $coursesRes->fetch_assoc()) {
    $courses[] = $c;
}

// 2) Handle POST: δημιουργία νέου assignment

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Παίρνουμε inputs από τη φόρμα
    $course_id   = (int)($_POST['course_id'] ?? 0);      // course που επιλέχθηκε
    $title       = trim($_POST['title'] ?? "");          // τίτλος assignment
    $description = trim($_POST['description'] ?? "");    // περιγραφή (optional)
    $due_date    = trim($_POST['due_date'] ?? "");       // datetime-local: YYYY-MM-DDTHH:MM

    // Βασικός έλεγχος input
    if ($course_id <= 0 || $title === "") {
        $error = "Επίλεξε μάθημα και βάλε τίτλο εργασίας.";
    } else {

        
        // Ασφάλεια / Authorization check:
        // Επιβεβαιώνουμε ότι το course_id ανήκει στον συγκεκριμένο lecturer
        // (ώστε να μην μπορεί να δημιουργήσει assignment σε course άλλου lecturer)
        
        $stmt = $conn->prepare("SELECT id FROM courses WHERE id = ? AND lecturer_id = ? LIMIT 1");
        $stmt->bind_param("ii", $course_id, $lecturer_id);
        $stmt->execute();
        $ok = $stmt->get_result()->fetch_assoc(); // αν βρεθεί γραμμή, είναι OK
        $stmt->close();

        if (!$ok) {
            $error = "Δεν έχεις δικαίωμα να προσθέσεις εργασία σε αυτό το μάθημα.";
        } else {

            // Μετατροπή due_date:
            // - Αν είναι κενό, το κάνουμε NULL
            // - Αν έχει τιμή από datetime-local (π.χ. 2026-01-15T21:30),
            //   το κάνουμε "2026-01-15 21:30:00" για MySQL DATETIME
            $due = ($due_date === "") ? null : str_replace('T', ' ', $due_date) . ":00";

            // Insert στη βάση
            $stmt = $conn->prepare("
                INSERT INTO assignments (course_id, title, description, due_date)
                VALUES (?, ?, ?, ?)
            ");
            // Σημείωση: bind_param με "isss" -> int + 3 strings
            // Αν $due είναι null, στις περισσότερες περιπτώσεις MySQL θα το δεχτεί (NULL).
            $stmt->bind_param("isss", $course_id, $title, $description, $due);

            if ($stmt->execute()) {
                $success = "Η εργασία δημιουργήθηκε!";
            } else {
                $error = "Σφάλμα δημιουργίας: " . $conn->error;
            }
            $stmt->close();
        }
    }
}


// 3) Load assignments του lecturer (για εμφάνιση στον πίνακα)

$stmt = $conn->prepare("
    SELECT
      a.id, a.title, a.description, a.due_date, a.created_at,
      c.title AS course_title
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    WHERE c.lecturer_id = ?
    ORDER BY a.created_at DESC
");
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$assignments = $stmt->get_result(); // result set με assignments
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Lecturer | Assignments</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/style.css"> <!-- κοινό CSS (από parent folder) -->
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <!-- Menu lecturer -->
    <div class="nav-links">
      <a href="../dashboard.php">Dashboard</a>
      <a href="courses.php">Courses</a>
      <a href="submissions.php">Submissions</a>
      <a href="../logout.php">Logout</a>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Assignments (Lecturer)</h2>
    <p class="section-text">Δημιουργία εργασιών ανά μάθημα.</p>

    <!-- Alerts -->
    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div> <!-- htmlspecialchars για XSS -->
    <?php endif; ?>
    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- FORM: Create assignment -->
    <form class="form-card" method="post" action="assignments.php">

      <label class="form-label" for="course_id">Μάθημα</label>
      <select class="form-select" id="course_id" name="course_id" required>
        <option value="" selected disabled>Επιλέξτε μάθημα</option>
        <?php foreach ($courses as $c): ?>
          <!-- Βάζουμε id σαν value και εμφανίζουμε title -->
          <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
        <?php endforeach; ?>
      </select>

      <label class="form-label" for="title">Τίτλος Εργασίας</label>
      <input class="form-input" type="text" id="title" name="title" required>

      <label class="form-label" for="description">Περιγραφή</label>
      <textarea class="form-input" id="description" name="description" rows="4" placeholder="Προαιρετικό..."></textarea>

      <label class="form-label" for="due_date">Due Date (προαιρετικό)</label>
      <input class="form-input" type="datetime-local" id="due_date" name="due_date">

      <button class="btn-primary form-btn" type="submit">Create Assignment</button>
    </form>

    <!-- LIST: Assignments του lecturer -->
    <div style="margin-top: 1.4rem;">
      <h3>Τα assignments μου</h3>

      <div class="card" style="max-width: 1100px;">
        <?php if ($assignments->num_rows === 0): ?>
          <p class="muted">Δεν υπάρχουν assignments ακόμα.</p>
        <?php else: ?>
          <div style="overflow:auto;">
            <table style="width:100%; border-collapse: collapse;">
              <thead>
                <tr>
                  <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">ID</th>
                  <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Course</th>
                  <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Title</th>
                  <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Due</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($a = $assignments->fetch_assoc()): ?>
                  <tr>
                    <!-- Εκτυπώνουμε με casting/escaping για ασφάλεια -->
                    <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= (int)$a['id'] ?></td>
                    <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($a['course_title']) ?></td>
                    <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($a['title']) ?></td>
                    <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($a['due_date'] ?? '-') ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>