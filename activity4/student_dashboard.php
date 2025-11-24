<?php
/**
 * Student Dashboard
 * 
 * This page displays a student's course request history with status indicators.
 * Students can see which courses they've requested and their approval status.
 * 
 * Access: Restricted to logged-in students only
 * Features:
 * - View all course requests (pending, approved, rejected)
 * - Color-coded status badges for easy identification
 * - Link to browse and request new courses
 */

// Start session and include database connection
session_start();
require "db.php";

// Authentication check - redirect to login if not a student
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "student"){ 
    header("Location: login.php"); 
    exit(); 
}

// Get current student's ID from session
$student_id = $_SESSION["user"]["id"];

// Fetch all course requests for this student with course names
$stmt = $conn->prepare("SELECT course_requests.status, courses.course_name FROM course_requests JOIN courses ON courses.id = course_requests.course_id WHERE student_id = ? ORDER BY course_requests.created_at DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <h3 class="mb-0">Welcome back, <strong><?= esc($_SESSION["user"]["fullname"]) ?></strong></h3>
        <span class="text-muted fs-6">Student Dashboard</span>
    </div>

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mt-2 mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
        </ol>
    </nav>

    <h4>Your Course Requests</h4>
    <?php if($requests->num_rows > 0): ?>
    <table class="table table-bordered mt-2">
        <thead><tr><th>Course</th><th>Status</th></tr></thead>
        <tbody>
        <?php while($r = $requests->fetch_assoc()): ?>
            <tr>
                <td><?= esc($r["course_name"]) ?></td>
                <td>
                    <?php if($r["status"] == "approved"): ?>
                        <span class="badge bg-success">✓ Approved</span>
                    <?php elseif($r["status"] == "rejected"): ?>
                        <span class="badge bg-danger">✗ Rejected</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">⏱ Pending</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>No course requests yet.</strong> Browse available courses to join.
        </div>
    <?php endif; ?>

    <a href="index.php" class="btn btn-main mt-3">Browse Courses</a>

</div>
</body>
</html>
