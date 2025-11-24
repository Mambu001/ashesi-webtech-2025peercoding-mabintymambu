<?php
/**
 * User Logout Handler
 * 
 * This script handles user logout by destroying the session
 * and redirecting to the home page.
 */

// Start the session to access session variables
session_start();

// Clear all session variables
session_unset();

// Destroy the session completely
session_destroy();

// Redirect user to home page
header("Location: home.html");
exit();
?>
