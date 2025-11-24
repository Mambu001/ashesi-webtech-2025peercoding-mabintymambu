<?php
/**
 * User Registration Page
 * 
 * This page handles user registration for students, faculty, and admin roles.
 * Features:
 * - Secure password hashing using bcrypt
 * - Email validation (client and server-side)
 * - Password confirmation matching
 * - Duplicate email detection
 * - Role-based registration (student, faculty, admin)
 */

// Start session to maintain user state
session_start();

// Include database connection
require "db.php";

// Array to store validation errors
$errors = [];

// Process form submission
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Sanitize and retrieve form inputs
    $fullname = trim($_POST["fullname"]);
    $email = trim($_POST["email"]);
    $role = $_POST["role"];
    $password = $_POST["password"];
    $confirm = $_POST["confirm"];

    // Server-side validation
    if($fullname == "") $errors[] = "Full name is required";
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Please enter a valid email address containing @";
    if(strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if($password !== $confirm) $errors[] = "Passwords do not match";

    // Check if email already exists in database (prevent duplicate accounts)
    $check = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if($check->num_rows > 0) $errors[] = "Email already registered";

    // If no validation errors, proceed with registration
    if(empty($errors)){
        // Hash password securely using bcrypt algorithm
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert new user into database using prepared statement (prevents SQL injection)
        $stmt = $conn->prepare("INSERT INTO users(fullname, email, password, role) VALUES(?, ?, ?, ?)");
        $stmt->bind_param("ssss", $fullname, $email, $hashed, $role);
        $stmt->execute();
        
        // Redirect to login page with success message
        header("Location: login.php?registered=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="form-box">
    <h2 class="text-center mb-4">Create Account</h2>

    <?php if(!empty($errors)): ?>
        <div class="alert alert-danger">
          <?php foreach($errors as $e) echo "<div>".esc($e)."</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="POST" onsubmit="return validateEmail();">
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input class="form-control" type="text" name="fullname" placeholder="Enter your full name" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" id="email" placeholder="your.email@example.com" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Role</label>
            <select class="form-select" name="role">
                <option value="student">Student</option>
                <option value="faculty">Faculty</option>
                <option value="admin">Admin</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" placeholder="Minimum 6 characters" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input class="form-control" type="password" name="confirm" placeholder="Re-enter your password" required>
        </div>

        <button class="btn btn-primary w-100">Register</button>
    </form>

    <p class="mt-3 text-center">Already have an account?
        <a href="login.php">Login</a>
    </p>
</div>

<script>
function validateEmail(){
    let email = document.getElementById("email").value;
    if(!email.includes("@")){
        alert("Email must contain @");
        return false;
    }
    return true;
}
</script>

</body>
</html>
