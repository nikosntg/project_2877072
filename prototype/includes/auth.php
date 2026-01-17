<?php
// includes/auth.php
// ------------------------------------------------------------
// RBAC helpers (Role-Based Access Control):
// - Έλεγχος αν ο χρήστης είναι logged in (session)
// - Επιστροφή role name από τη βάση (roles table)
// - Έλεγχος ρόλου (student/lecturer) και redirect σε forbidden.php
//
// Σημείωση: Αυτό το αρχείο το κάνουμε include σε όλες τις protected σελίδες του Part B.
// ------------------------------------------------------------

// Αν δεν έχει ξεκινήσει session, το ξεκινάμε εδώ.
// Έτσι, όποια σελίδα κάνει require το auth.php έχει σίγουρα πρόσβαση σε $_SESSION.
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Ξεκινά session αν δεν έχει ξεκινήσει ήδη
}

require_once __DIR__ . '/../db.php'; // Φέρνει τη συνάρτηση db() (mysqli connection) από το Part A

// ------------------------------------------------------------
// 1) is_logged_in()
// Επιστρέφει true/false αν ο χρήστης θεωρείται συνδεδεμένος.
// Περιμένουμε session keys από το login.php (Part A):
// - user_id, username, role_id
// ------------------------------------------------------------
function is_logged_in(): bool
{
    // Αν υπάρχουν αυτά τα session variables, θεωρούμε ότι ο χρήστης είναι logged in
    return isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id']);
}

// ------------------------------------------------------------
// 2) require_login()
// Χρησιμοποιείται στις protected σελίδες.
// Αν δεν υπάρχει login session -> redirect στο login.php
// ------------------------------------------------------------
function require_login(): void
{
    if (!is_logged_in()) {             // αν ΔΕΝ υπάρχει valid session
        header("Location: login.php"); // πήγαινε στη σελίδα σύνδεσης (Part A)
        exit;                          // σταμάτα την εκτέλεση για ασφάλεια
    }
}

// ------------------------------------------------------------
// 3) current_role_name()
// Επιστρέφει το role_name ('student' ή 'lecturer') από τη βάση δεδομένων.
// Χρησιμοποιεί cache στο session (role_name) για να μην κάνει query κάθε φορά.
// ------------------------------------------------------------
function current_role_name(): ?string
{
    // Αν δεν υπάρχει role_id στο session, δεν μπορούμε να βρούμε ρόλο
    if (!isset($_SESSION['role_id'])) {
        return null;
    }

    // Αν έχουμε ήδη role_name στο session, το επιστρέφουμε (cache hit)
    if (isset($_SESSION['role_name']) && $_SESSION['role_name'] !== '') {
        return $_SESSION['role_name'];
    }

    // Αν δεν υπάρχει cached role_name, το βρίσκουμε από τον πίνακα roles
    $conn = db(); // σύνδεση DB

    // Prepared statement για ασφάλεια (SQL injection protection)
    $stmt = $conn->prepare("SELECT role_name FROM roles WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['role_id']); // bind role_id σαν integer
    $stmt->execute();                              // εκτέλεση query
    $res = $stmt->get_result();                    // αποτέλεσμα
    $row = $res->fetch_assoc();                    // μία γραμμή (ή null)
    $stmt->close();                                // κλείσιμο statement

    // Αν βρέθηκε γραμμή, παίρνουμε το role_name, αλλιώς null
    $roleName = $row ? $row['role_name'] : null;

    // Αποθήκευση στο session σαν cache:
    // Αν δεν βρέθηκε, βάζουμε κενό string (ώστε να μην ξανακάνει query συνέχεια).
    $_SESSION['role_name'] = $roleName ?? '';

    return $roleName; // επιστροφή role name ή null
}


// 4) require_role($requiredRole)
// RBAC: επιτρέπει πρόσβαση μόνο σε συγκεκριμένο ρόλο.
// - Πρώτα διασφαλίζει ότι είμαστε logged in
// - Μετά συγκρίνει τον τρέχοντα ρόλο με τον requiredRole
// - Αν δεν ταιριάζει -> redirect σε forbidden.php ("Forbidden Action")
function require_role(string $requiredRole): void
{
    require_login(); // Πρώτα πρέπει να είναι logged in

    $roleName = current_role_name(); // 'student' ή 'lecturer'

    // Αν ο ρόλος δεν ταιριάζει, απαγόρευση πρόσβασης
    if ($roleName !== $requiredRole) {
        header("Location: forbidden.php"); // Σελίδα που δείχνει "Forbidden Action"
        exit;
    }
}