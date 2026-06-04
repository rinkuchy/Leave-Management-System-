<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ems');
define('DB_PORT', 3308);

// Base URL configuration
define('BASE_URL', '/ems/');

// Create connection
$conn = null;
$db_error = null;

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    if ($conn->connect_error) {
        $db_error = $conn->connect_error;
        $conn = null;
    } else {
        $conn->set_charset("utf8mb4");
    }
} catch (Exception $e) {
    $db_error = $e->getMessage();
    $conn = null;
}
?>
