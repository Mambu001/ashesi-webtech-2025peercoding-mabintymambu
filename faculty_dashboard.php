<?php
// Start session and include database connection
session_start();
require "db.php";

// Authentication check - redirect to login if not a faculty member
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "faculty"){ 
    header("Location: login.php"); 
    exit(); 
}

// Get current faculty member's ID from session
$faculty_id = $_SESSION["user"]["id"];

// Fetch all courses created by this faculty member
$stmt = $conn->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $faculty_id);
$stmt->execute();
$courses = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <h3 class="mb-0">Welcome back, <strong><?= esc($_SESSION["user"]["fullname"]) ?></strong></h3>
        <span class="text-muted fs-6">Faculty Dashboard</span>
    </div>

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mt-2 mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
        </ol>
    </nav>

    <a href="create_course.php" class="btn btn-gold mb-4">+ Create New Course</a>

    <h4>Your Courses (<?= $courses->num_rows ?>)</h4>
    <?php if($courses->num_rows > 0): ?>
    <table class="table table-bordered mt-2">
        <thead><tr><th>Course Name</th><th>Requests</th><th>Attendance</th></tr></thead>
        <tbody>
        <?php while($c = $courses->fetch_assoc()): ?>
            <tr>
                <td><strong><?= esc($c["course_name"]) ?></strong></td>
                <td><a href="manage_requests.php?course_id=<?= $c["id"] ?>" class="btn btn-main btn-sm">View Requests</a></td>
                <td>
                    <a href="manage_sessions.php?course_id=<?= $c["id"] ?>" class="btn btn-success btn-sm">Manage Sessions</a>
                    <a href="attendance_reports.php?course_id=<?= $c["id"] ?>" class="btn btn-info btn-sm">View Reports</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>No courses created yet.</strong> Click "Create New Course" to get started.
        </div>
    <?php endif; ?>
</div>
</body>
</html>
