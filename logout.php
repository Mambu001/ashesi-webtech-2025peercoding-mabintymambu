<?php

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
