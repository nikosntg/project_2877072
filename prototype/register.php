<?php
// register.php – Register (DB + validation)

session_start();
require_once "db.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Παίρνουμε και καθαρίζουμε inputs
    $username = trim($_POST["username"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role     = $_POST["role"] ?? "";
    $regcode  = trim($_POST["regcode"] ?? "");

    // Βασικοί έλεγχοι εγκυρότητας
    if ($username === "" || $email === "" || $password === "" || $role === "" || $regcode === "") {
        $error = "Παρακαλώ συμπλήρωσε όλα τα πεδία.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Το email δεν είναι έγκυρο.";
    } elseif (strlen($password) < 6) {
        $error = "Ο κωδικός πρέπει να έχει τουλάχιστον 6 χαρακτήρες.";
    } elseif (!in_array($role, ["student", "lecturer"], true)) {
        $error = "Μη έγκυρος ρόλος.";
    } else {
        // Έλεγχος ειδικού κωδικού βάσει ρόλου
        $expectedCode = ($role === "student") ? "STUD2025" : "PROF2025";

        if ($regcode !== $expectedCode) {
            $error = "Λάθος ειδικός κωδικός εγγραφής για τον επιλεγμένο ρόλο.";
        } else {
            $conn = db();

            // Βρίσκουμε role_id από roles table
            $stmtRole = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
            $stmtRole->bind_param("s", $role);
            $stmtRole->execute();
            $resRole = $stmtRole->get_result();
            $roleRow = $resRole->fetch_assoc();
            $stmtRole->close();

            if (!$roleRow) {
                $error = "Ο ρόλος δεν βρέθηκε στη βάση δεδομένων.";
            } else {
                $role_id = (int)$roleRow["id"];

                // Hash password (ασφαλής αποθήκευση)
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                // Insert user
                $stmt = $conn->prepare("
                    INSERT INTO users (username, email, password_hash, role_id)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->bind_param("sssi", $username, $email, $password_hash, $role_id);

                if ($stmt->execute()) {
                    $success = "Η εγγραφή ολοκληρώθηκε! Μπορείς τώρα να κάνεις σύνδεση.";
                } else {
                    // Πιθανό duplicate email
                    if ($conn->errno === 1062) {
                        $error = "Υπάρχει ήδη χρήστης με αυτό το email.";
                    } else {
                        $error = "Σφάλμα εγγραφής: " . $conn->error;
                    }
                }
                $stmt->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <title>UniPortal | Register</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header">
  <nav class="nav container">
    <div class="brand">
      <span class="brand-mark">U</span>
      <span class="brand-text">UniPortal</span>
    </div>

    <div class="nav-links">
      <a href="index.php">Home</a>

      <div class="dropdown">
        <button class="dropbtn" id="accountBtn" type="button" aria-haspopup="true" aria-expanded="false">
          Account ▾
        </button>
        <div class="dropdown-content" id="accountMenu" role="menu">
          <a role="menuitem" href="login.php">Login</a>
          <a role="menuitem" href="register.php">Register</a>
        </div>
      </div>
    </div>
  </nav>
</header>

<section class="section">
  <div class="container">
    <h2>Εγγραφή</h2>
    <p class="section-text">
      Επιλέγεις ρόλο και βάζεις τον σωστό κωδικό:
      <strong>STUD2025</strong> για Φοιτητές, <strong>PROF2025</strong> για Καθηγητές.
    </p>

    <?php if ($error !== ""): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form class="form-card" method="post" action="register.php">
      <label class="form-label" for="username">Username</label>
      <input class="form-input" type="text" id="username" name="username" required>

      <label class="form-label" for="email">Email</label>
      <input class="form-input" type="email" id="email" name="email" required>

      <label class="form-label" for="password">Password</label>
      <input class="form-input" type="password" id="password" name="password" minlength="6" required>

      <label class="form-label" for="role">Ρόλος</label>
      <select class="form-select" id="role" name="role" required>
        <option value="" selected disabled>Επιλέξτε ρόλο</option>
        <option value="student">Φοιτητής</option>
        <option value="lecturer">Καθηγητής</option>
      </select>

      <label class="form-label" for="regcode">Ειδικός κωδικός εγγραφής</label>
      <input class="form-input" type="text" id="regcode" name="regcode" required>

      <button class="btn-primary form-btn" type="submit">Create account</button>

      <p class="muted small" style="margin-top: 1rem;">
        Έχεις ήδη λογαριασμό; <a href="login.php" style="text-decoration: underline;">Σύνδεση</a>
      </p>
    </form>
  </div>
</section>

<footer class="footer">
  <div class="container"><p>© 2025 UniPortal</p></div>
</footer>

<script>
  const btn = document.getElementById('accountBtn');
  const menu = document.getElementById('accountMenu');
  if (btn && menu) {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', () => {
      menu.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    });
  }
</script>
</body>
</html>
