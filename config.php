<?php
// config.php
// -------------------------------
// Global configuration for database and sessions
// Works safely across multiple includes
// -------------------------------

// ✅ Start session safely (prevents "Ignoring session_start()" notice)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Database connection (using PDO)
$host = "localhost";
$dbname = "student_social"; // change this to your actual DB name
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// ✅ (Optional) Set default timezone for timestamps
date_default_timezone_set("Asia/Kolkata");

// ✅ (Optional) Common helper function
function sanitize_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
