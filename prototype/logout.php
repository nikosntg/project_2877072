<?php
// logout.php – Destroy session

session_start();

// Καθαρίζουμε όλα τα session variables
$_SESSION = [];

// Αν υπάρχουν cookies session, τα σβήνουμε
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Καταστρέφουμε το session
session_destroy();

// Επιστροφή στην αρχική
header("Location: index.php");
exit;
