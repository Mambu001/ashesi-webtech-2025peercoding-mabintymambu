<?php

$host = "localhost";    
$user = "root";   
$pass = "";   
$db   = "course_portal_db";       

// Establish database connection using mysqli
$conn = new mysqli($host, $user, $pass, $db);

// Check if connection was successful
if($conn->connect_error){
    // Show detailed error for debugging (remove after fixing)
    die("Database connection failed: " . $conn->connect_error);
}

/**
 * Escape output to prevent XSS attacks
 * 
 * @param string $str The string to be escaped
 * @return string Safely escaped string for HTML output
 */
function esc($str){
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
