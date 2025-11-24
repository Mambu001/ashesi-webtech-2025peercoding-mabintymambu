<?php
/**
 * Manage Course Requests (Faculty Only)
 * 
 * This page displays all student requests for a specific course.
 * Faculty can approve or reject pending requests.
 * 
 * Access: Restricted to faculty who own the course
 * Features:
 * - View all student requests for a course
 * - Approve/reject pending requests
 * - View request status (pending, approved, rejected)
 * - Authorization check to ensure faculty can only manage their own courses
 */

// Start session and include database connection
session_start();
require "db.php";

// Authentication check - faculty only
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "faculty"){
    header("Location: login.php");
    exit();
}

// Get course ID from URL parameter
$course_id = intval($_GET["course_id"]);
$faculty_id = $_SESSION["user"]["id"];

// Security check: Verify this course belongs to the logged-in faculty
$verify = $conn->prepare("SELECT id FROM courses WHERE id=? AND faculty_id=?");
$verify->bind_param("ii", $course_id, $faculty_id);
$verify->execute();
$verify->store_result();
if($verify->num_rows == 0) die("Unauthorized course access");

// Fetch all student requests for this course with student names
$stmt = $conn->prepare("
    SELECT course_requests.id, course_requests.status, users.fullname
    FROM course_requests
    JOIN users ON users.id = course_requests.student_id
    WHERE course_requests.course_id = ?
    ORDER BY course_requests.created_at DESC
");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$requests = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Requests - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <h2 class="mb-4">Student Requests</h2>

    <?php if($requests->num_rows > 0): ?>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while($r = $requests->fetch_assoc()): ?>
            <tr>
                <td><?= esc($r["fullname"]) ?></td>
                <td>
                    <?php if($r["status"] == "approved"): ?>
                        <span class="badge bg-success">Approved</span>
                    <?php elseif($r["status"] == "rejected"): ?>
                        <span class="badge bg-danger">Rejected</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($r["status"] == "pending"): ?>
                        <a href="approve_request.php?id=<?= $r['id'] ?>&course_id=<?= $course_id ?>&action=approved" class="btn btn-sm btn-success">✓ Approve</a>
                        <a href="approve_request.php?id=<?= $r['id'] ?>&course_id=<?= $course_id ?>&action=rejected" class="btn btn-sm btn-danger ms-1">✗ Reject</a>
                    <?php else: ?>
                        <span class="badge bg-secondary">Completed</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>No student requests yet.</strong> Students can request to join this course from the course browse page.
        </div>
    <?php endif; ?>

    <a href="faculty_dashboard.php" class="btn btn-dark">Back to Dashboard</a>
</div>

</body>
</html>
