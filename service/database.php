<?php
/**
 * service/database.php
 * Central database connection module (loaded via include/require).
 */

$db_host = "localhost";
$db_user = "root";
$db_pass = "";                       // XAMPP default: empty password
$db_name = "db_glam_museummacan";    

// Turn off the default exception mode of PHP 8.1+ so errors can be handled
// manually via mysqli_connect_error() / mysqli_error().
mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$koneksi) {
    http_response_code(500);
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");
