<?php
/**
 * Browse Courses Page
 * 
 * This page displays all available courses in the portal.
 * Students can request to join courses from this page.
 * 
 * Access: Public (but request action requires student login)
 * Features:
 * - View all available courses with faculty names
 * - Request to join courses (student only)
 * - Guest users see login prompt instead of request button
 * - Shows empty state if no courses exist
 */

// Start session and include database connection
session_start();
require "db.php";

// Fetch all courses with their faculty member names
// Courses are ordered by creation date (newest first)
$courses = $conn->query("
    SELECT courses.id, courses.course_name, users.fullname AS faculty
    FROM courses
    JOIN users ON users.id = courses.faculty_id
    ORDER BY courses.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Courses - Course Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <h2 class="mb-4">Available Courses</h2>

    <?php if($courses->num_rows > 0): ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Course Name</th>
                    <th>Faculty</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while($c = $courses->fetch_assoc()): ?>
                <tr>
                    <td><?= esc($c["course_name"]) ?></td>
                    <td><?= esc($c["faculty"]) ?></td>
                    <td>
                        <?php if(isset($_SESSION["user"]) && $_SESSION["user"]["role"] == "student"): ?>
                            <a href="request_course.php?course_id=<?= $c["id"] ?>" class="btn btn-sm btn-primary">Request to Join</a>
                        <?php else: ?>
                            <span class="badge bg-secondary">Login as student to request</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>No courses available yet.</strong> Faculty members can create courses from their dashboard.
        </div>
    <?php endif; ?>

    <a href="home.html" class="btn btn-dark mt-3">← Back to Home</a>
</div>

</body>
</html>
