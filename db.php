<?php
// db.php - connects to MySQL. Include this file wherever data is needed.

$host     = "localhost";
$username = "root";               // XAMPP default user
$password = "";                   // XAMPP default: empty
$database = "university_portal";

// Report database errors as exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $username, $password, $database);
    mysqli_set_charset($conn, "utf8mb4"); // supports all languages
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());          // details go to the server log
    die("Sorry, we could not connect to the database.");
}
