<?php
/**
 * Create Course Page (Faculty Only)
 * 
 * This page allows faculty members to create new courses.
 * Includes validation to ensure course names are appropriate length.
 * 
 * Access: Restricted to logged-in faculty only
 * Features:
 * - Create new course with validated course name
 * - Input validation (3-150 characters)
 * - Automatic faculty assignment
 * - Success/error messaging
 */

// Start session and include database connection
session_start();
require "db.php";

// Authentication check - faculty only
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "faculty"){
    header("Location: login.php");
    exit();
}

// Variable to store success/error messages
$message = "";

// Process course creation form submission
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Get and sanitize course name from form
    $course = trim($_POST["course"]);

    // Server-side validation for course name
    if($course == ""){
        $message = "Course name cannot be empty.";
    } elseif(strlen($course) < 3){
        $message = "Course name must be at least 3 characters.";
    } elseif(strlen($course) > 150){
        $message = "Course name is too long (max 150 characters).";
    } else {
        // Get faculty ID from session
        $faculty_id = $_SESSION["user"]["id"];
        
        // Insert new course into database using prepared statement
        $stmt = $conn->prepare("INSERT INTO courses(course_name, faculty_id) VALUES(?, ?)");
        $stmt->bind_param("si", $course, $faculty_id);
        $stmt->execute();

        $message = "Course created successfully.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <h2 class="mb-4">Create New Course</h2>

    <?php if($message): ?>
        <div class="alert alert-info"><?= esc($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Course Name</label>
            <input class="form-control" type="text" name="course" placeholder="Enter course name (3-150 characters)" required>
        </div>
        <button class="btn btn-success">Create Course</button>
        <a href="faculty_dashboard.php" class="btn btn-dark ms-2">Back to Dashboard</a>
    </form>
</div>

</body>
</html>
