<?php
// student/available_courses.php
// ------------------------------------------------------------
// Student: βλέπει όλα τα διαθέσιμα courses και μπορεί να κάνει self-enroll.
//
// Βασική λογική:
// 1) RBAC: μόνο student
// 2) POST: enroll σε course (INSERT enrollments)
//    - Αν υπάρχει ήδη (UNIQUE course_id+student_id) -> εμφανίζει μήνυμα "Already enrolled"
// 3) GET: φόρτωση λίστας courses + ένδειξη αν ο student είναι ήδη enrolled
//    - LEFT JOIN enrollments για να υπολογίσουμε το is_enrolled
// ------------------------------------------------------------

session_start(); // Χρειαζόμαστε session για user_id/role_id
require_once __DIR__ . '/../includes/auth.php'; // RBAC helpers + db()

require_role('student'); // μόνο student, αλλιώς redirect σε forbidden.php

$conn = db();                            // Σύνδεση DB
$student_id = (int)$_SESSION['user_id']; // Student ID από session

$error = "";   // Μήνυμα σφάλματος (θα εμφανιστεί στο UI)
$success = ""; // Μήνυμα επιτυχίας

// 1) HANDLE ENROLL (POST)
// Όταν ο student πατήσει "Enroll", στέλνει POST με hidden course_id

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Παίρνουμε το course_id από τη φόρμα
    $course_id = (int)($_POST['course_id'] ?? 0);

    // Validation: πρέπει να είναι θετικός αριθμός
    if ($course_id <= 0) {
        $error = "Μη έγκυρο course.";
    } else {

        // Προσπαθούμε να γράψουμε enrollment στη βάση.
        // Αν υπάρχει UNIQUE(course_id, student_id) και είναι ήδη enrolled,
        // η MySQL θα επιστρέψει error 1062 (Duplicate entry).
        $stmt = $conn->prepare("INSERT INTO enrollments (course_id, student_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $course_id, $student_id);

        if ($stmt->execute()) {
            // Επιτυχής εγγραφή
            $success = "Επιτυχής εγγραφή στο μάθημα!";
        } else {
            // 1062 = Duplicate entry (ήδη enrolled)
            if ($conn->errno === 1062) {
                $error = "Είσαι ήδη εγγεγραμμένος σε αυτό το μάθημα.";
            } else {
                // Άλλο σφάλμα DB
                $error = "Σφάλμα enroll: " . $conn->error;
            }
        }

        $stmt->close(); // Κλείσιμο statement
    }
}

// 2) LOAD COURSES LIST (GET)
// Φέρνουμε όλα τα courses + lecturer name + αν ο student είναι enrolled.
// Χρησιμοποιούμε LEFT JOIN enrollments για να βρούμε αν υπάρχει enrollment row.

$stmt = $conn->prepare("
    SELECT
      c.id,
      c.title,
      c.description,
      c.created_at,
      u.username AS lecturer_name,

      -- is_enrolled: 1 αν υπάρχει enrollment row, αλλιώς 0
      CASE WHEN e.id IS NULL THEN 0 ELSE 1 END AS is_enrolled

    FROM courses c
    JOIN users u ON u.id = c.lecturer_id              -- lecturer (username)
    LEFT JOIN enrollments e
      ON e.course_id = c.id AND e.student_id = ?      -- enrollment μόνο για τον current student

    ORDER BY c.created_at DESC                        -- πιο πρόσφατα courses πρώτα
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$courses = $stmt->get_result(); // result set για εμφάνιση
$stmt->close();
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>Student | Available Courses</title>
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

    <!-- Student navigation -->
    <div class="nav-links">
      <a href="../dashboard.php">Dashboard</a>  <!-- επιστροφή στο dashboard -->
      <a href="courses.php">My Courses</a>       <!-- enrolled courses -->
      <a href="../logout.php">Logout</a>         <!-- logout -->
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Available Courses</h2>
    <p class="section-text">
      Εδώ βλέπεις όλα τα διαθέσιμα μαθήματα. Πάτα <strong>Enroll</strong> για να γραφτείς.
    </p>

    <!-- Alerts -->
    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div> <!-- ασφαλής εκτύπωση -->
    <?php endif; ?>

    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width: 1100px;">
      <?php if ($courses->num_rows === 0): ?>
        <p class="muted">Δεν υπάρχουν μαθήματα ακόμα. Ζήτα από lecturer να δημιουργήσει course.</p>
      <?php else: ?>

        <div style="overflow:auto;">
          <table style="width:100%; border-collapse: collapse;">
            <thead>
              <tr>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">ID</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Τίτλος</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Lecturer</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Περιγραφή</th>
                <th style="text-align:left; padding:.6rem; border-bottom:1px solid var(--line);">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $courses->fetch_assoc()): ?>
                <tr>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= (int)$row['id'] ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['title']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['lecturer_name']) ?></td>
                  <td style="padding:.6rem; border-bottom:1px solid var(--line);"><?= htmlspecialchars($row['description'] ?? '') ?></td>

                  <td style="padding:.6rem; border-bottom:1px solid var(--line);">
                    <?php if ((int)$row['is_enrolled'] === 1): ?>
                      <!-- Αν είναι ήδη enrolled -->
                      <span class="pill">Enrolled</span>
                    <?php else: ?>
                      <!-- Αν ΔΕΝ είναι enrolled: φόρμα enroll (POST) -->
                      <form method="post" action="available_courses.php" style="margin:0;">
                        <input type="hidden" name="course_id" value="<?= (int)$row['id'] ?>">
                        <button class="btn-primary" type="submit" style="padding:.45rem .75rem; border-radius:12px;">
                          Enroll
                        </button>
                      </form>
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