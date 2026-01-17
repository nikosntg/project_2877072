<?php
// lecturer/courses.php
// ------------------------------------------------------------
// Lecturer: Create & list courses
// - RBAC: επιτρέπεται μόνο σε ρόλο lecturer
// - POST: δημιουργία νέου course (title/description)
// - GET: εμφάνιση όλων των courses που ανήκουν στον συγκεκριμένο lecturer
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // Φέρνει RBAC helpers + db()

require_role('lecturer'); //ΜΟΝΟ lecturer, αλλιώς redirect σε forbidden.php

$conn = db();   // Σύνδεση MySQL (mysqli)
$error = "";    // Μήνυμα σφάλματος για εμφάνιση
$success = "";  // Μήνυμα επιτυχίας για εμφάνιση


// 1) CREATE COURSE (POST)
// Όταν πατηθεί το κουμπί "Create Course" η φόρμα στέλνει POST στο ίδιο αρχείο.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Παίρνουμε τιμές από τη φόρμα
    $title = trim($_POST['title'] ?? "");             // Τίτλος course (υποχρεωτικός)
    $description = trim($_POST['description'] ?? ""); // Περιγραφή (προαιρετικό)

    // Validation: title είναι υποχρεωτικό
    if ($title === "") {
        $error = "Ο τίτλος μαθήματος είναι υποχρεωτικός.";
    } else {

        // Παίρνουμε το lecturer_id από το session
        $lecturer_id = (int)$_SESSION['user_id'];

        // Insert του νέου course στη βάση
        // Prepared statement για ασφάλεια (SQL injection protection)
        $stmt = $conn->prepare("INSERT INTO courses (title, description, lecturer_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $title, $description, $lecturer_id); // s=string, s=string, i=int

        if ($stmt->execute()) {
            $success = "Το μάθημα δημιουργήθηκε!";
        } else {
            $error = "Σφάλμα δημιουργίας: " . $conn->error;
        }

        $stmt->close(); // Κλείσιμο statement
    }
}

// 2) LOAD COURSES (GET)
// Φέρνουμε μόνο τα courses που ανήκουν στον logged-in lecturer.
$lecturer_id = (int)$_SESSION['user_id']; // lecturer id από session

$stmt = $conn->prepare("
    SELECT id, title, description, created_at
    FROM courses
    WHERE lecturer_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$courses = $stmt->get_result(); // ResultSet που θα το κάνουμε loop στο HTML
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Lecturer | Courses</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- ../ γιατί είμαστε μέσα σε υποφάκελο (lecturer/) -->
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <div class="nav-links">
      <a href="../dashboard.php">Dashboard</a>  <!-- επιστροφή στο dashboard -->
      <a href="../logout.php">Logout</a>        <!-- τερματισμός session -->
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Manage Courses (Lecturer)</h2>
    <p class="section-text">Δημιουργία και προβολή μαθημάτων που ανήκουν στον διδάσκοντα.</p>

    <!-- Εμφάνιση μηνυμάτων -->
    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div> <!-- htmlspecialchars για XSS -->
    <?php endif; ?>

    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- FORM: Δημιουργία νέου course -->
    <form class="form-card" method="post" action="courses.php">
      <label class="form-label" for="title">Τίτλος Μαθήματος</label>
      <input class="form-input" type="text" id="title" name="title" required>

      <label class="form-label" for="description">Περιγραφή</label>
      <textarea class="form-input" id="description" name="description" rows="4" placeholder="Προαιρετικό..."></textarea>

      <button class="btn-primary form-btn" type="submit">Create Course</button>
    </form>

    <!-- LIST: Courses του lecturer-->
    <div style="margin-top: 1.4rem;">
      <h3>Τα μαθήματά μου</h3>

      <div class="card" style="max-width: 920px;">
        <?php if ($courses->num_rows === 0): ?>
          <p class="muted">Δεν υπάρχουν μαθήματα ακόμα.</p>
        <?php else: ?>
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
                    <!-- Ασφαλής εκτύπωση δεδομένων: casting για αριθμούς, htmlspecialchars για strings -->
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
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>
</body>
</html>