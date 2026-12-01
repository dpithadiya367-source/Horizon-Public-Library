<?php
// MySQL connection for the Horizon Public Library project (local XAMPP/WAMP setup).
$conn = mysqli_connect("localhost", "root", "", "horizon_library");

if (!$conn) {
    http_response_code(500);
    exit("Database connection failed. Import database.sql in phpMyAdmin and check includes/db.php.");
}

mysqli_set_charset($conn, "utf8mb4");
?>
