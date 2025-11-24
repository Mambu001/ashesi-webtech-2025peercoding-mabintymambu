<?php
/**
 * Admin Dashboard
 * 
 * Central administration panel for monitoring the entire course portal system.
 * Provides comprehensive overview of users, courses, and enrollment requests.
 * 
 * Access: Restricted to admin users only
 * Features:
 * - System-wide statistics (total users, students, faculty, courses)
 * - View all registered users with role badges
 * - Monitor all courses across faculty members
 * - Track all student course requests and their status
 * - Read-only view for oversight and monitoring
 */

// Start session and include database connection
session_start();
require "db.php";

// Strict authentication check - admin access only
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "admin"){
    header("Location: login.php");
    exit();
}

// Fetch all users from the database for display
$users = $conn->query("SELECT id, fullname, email, role, created_at FROM users ORDER BY created_at DESC");

// Fetch all courses with their faculty member names
$courses = $conn->query("SELECT courses.id, courses.course_name, users.fullname AS faculty, courses.created_at FROM courses JOIN users ON users.id = courses.faculty_id ORDER BY courses.created_at DESC");

// Fetch all course requests with student and course details
$reqs = $conn->query("SELECT course_requests.id, course_requests.status, users.fullname AS student, courses.course_name FROM course_requests JOIN users ON users.id = course_requests.student_id JOIN courses ON courses.id = course_requests.course_id ORDER BY course_requests.created_at DESC");

// Calculate system-wide statistics for dashboard overview
$stats = [];
$stats['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$stats['total_students'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='student'")->fetch_assoc()['count'];
$stats['total_faculty'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='faculty'")->fetch_assoc()['count'];
$stats['total_courses'] = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$stats['pending_requests'] = $conn->query("SELECT COUNT(*) as count FROM course_requests WHERE status='pending'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="welcome-banner">
        <h3 class="mb-0">Admin Dashboard</h3>
        <span class="text-muted fs-6">Manage users, courses and requests</span>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center" style="border-left: 4px solid #6366f1;">
                <div class="card-body">
                    <h3 class="mb-0"><?= $stats['total_users'] ?></h3>
                    <small class="text-muted">Total Users</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center" style="border-left: 4px solid #10b981;">
                <div class="card-body">
                    <h3 class="mb-0"><?= $stats['total_students'] ?></h3>
                    <small class="text-muted">Students</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center" style="border-left: 4px solid #8b5cf6;">
                <div class="card-body">
                    <h3 class="mb-0"><?= $stats['total_faculty'] ?></h3>
                    <small class="text-muted">Faculty</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center" style="border-left: 4px solid #f59e0b;">
                <div class="card-body">
                    <h3 class="mb-0"><?= $stats['total_courses'] ?></h3>
                    <small class="text-muted">Courses</small>
                </div>
            </div>
        </div>
    </div>

    <h4 class="mt-4">Registered Users</h4>
    <table class="table table-bordered">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
            <tr>
                <td><?= esc($u['id']) ?></td>
                <td><?= esc($u['fullname']) ?></td>
                <td><?= esc($u['email']) ?></td>
                <td>
                    <?php if($u['role'] == 'admin'): ?>
                        <span class="badge bg-danger">Admin</span>
                    <?php elseif($u['role'] == 'faculty'): ?>
                        <span class="badge bg-primary">Faculty</span>
                    <?php else: ?>
                        <span class="badge bg-success">Student</span>
                    <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <h4 class="mt-4">Courses</h4>
    <table class="table table-bordered">
        <thead><tr><th>ID</th><th>Course</th><th>Faculty</th><th>Created</th></tr></thead>
        <tbody>
        <?php while($c = $courses->fetch_assoc()): ?>
            <tr>
                <td><?= esc($c['id']) ?></td>
                <td><?= esc($c['course_name']) ?></td>
                <td><?= esc($c['faculty']) ?></td>
                <td><?= esc($c['created_at']) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <h4 class="mt-4">Recent Requests</h4>
    <table class="table table-bordered">
        <thead><tr><th>ID</th><th>Student</th><th>Course</th><th>Status</th></tr></thead>
        <tbody>
        <?php while($r = $reqs->fetch_assoc()): ?>
            <tr>
                <td><?= esc($r['id']) ?></td>
                <td><?= esc($r['student']) ?></td>
                <td><?= esc($r['course_name']) ?></td>
                <td>
                    <?php if($r['status'] == 'approved'): ?>
                        <span class="badge bg-success">Approved</span>
                    <?php elseif($r['status'] == 'rejected'): ?>
                        <span class="badge bg-danger">Rejected</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

</div>
</body>
</html>
