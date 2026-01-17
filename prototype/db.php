<?php
// db.php - Database connection helper (mysqli)

function db(): mysqli
{
    static $conn = null; // κρατάει μία σύνδεση

    if ($conn instanceof mysqli) {
        return $conn; // επιστρέφει την υπάρχουσα σύνδεση
    }

    $host = "localhost";        // XAMPP host
    $user = "root";             // XAMPP default user
    $pass = "";                 // XAMPP default password
    $name = "university_portal";// DB name (από setup.sql)

    $conn = new mysqli($host, $user, $pass, $name);

    // Αν αποτύχει η σύνδεση, τερματίζουμε
    if ($conn->connect_error) {
        die("DB connection failed: " . $conn->connect_error);
    }

    // Υποστήριξη ελληνικών/utf8
    $conn->set_charset("utf8mb4");

    return $conn;
}
