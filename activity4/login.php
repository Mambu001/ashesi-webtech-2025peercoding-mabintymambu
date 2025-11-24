<?php
/**
 * User Login Page
 * 
 * This page handles authentication for all user roles (student, faculty, admin).
 * Features:
 * - Secure password verification using bcrypt
 * - Role-based redirection after successful login
 * - Session management for authenticated users
 * - Protection against SQL injection using prepared statements
 */

// Start session to store user authentication data
session_start();

// Include database connection
require "db.php";

// Variable to store login error messages
$error = "";

// Process login form submission
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Retrieve and sanitize user input
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Query database for user with provided email using prepared statement
    $stmt = $conn->prepare("SELECT id, fullname, password, role FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Verify password and authenticate user
    if($user && password_verify($password, $user["password"])){
        // Store user information in session for authenticated access
        $_SESSION["user"] = $user;
        
        // Redirect user based on their role
        if($user["role"] == "faculty"){
            header("Location: faculty_dashboard.php");
        } elseif($user["role"] == "admin"){
            header("Location: admin_dashboard.php");
        } else {
            header("Location: student_dashboard.php");
        }
        exit();
    } else {
        // Invalid credentials - show error message
        $error = "Invalid email or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="form-box">
    <h2 class="text-center mb-4">Login</h2>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if(isset($_GET["registered"])): ?>
        <div class="alert alert-success">Registration successful. Please login.</div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" placeholder="your.email@example.com" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" placeholder="Enter your password" required>
        </div>

        <button class="btn btn-primary w-100">Login</button>
    </form>

    <p class="mt-3 text-center">No account?
        <a href="register.php">Register</a>
    </p>
</div>

</body>
</html>
