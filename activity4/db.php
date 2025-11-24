<?php
/**
 * Database Configuration and Connection
 * 
 * This file handles the MySQL database connection and provides
 * a helper function for output escaping to prevent XSS attacks.
 */

// Database connection parameters
$host = "127.0.0.1";    // Database server address
$user = "root";          // MySQL username
$pass = "";              // MySQL password (empty for local XAMPP)
$db   = "course_portal_db"; // Database name

// Establish database connection using mysqli
$conn = new mysqli($host, $user, $pass, $db);

// Check if connection was successful
if($conn->connect_error){
    die("Database connection failed: " . $conn->connect_error);
}

/**
 * Escape output to prevent XSS (Cross-Site Scripting) attacks
 * 
 * @param string $str The string to be escaped
 * @return string Safely escaped string for HTML output
 */
function esc($str){
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
