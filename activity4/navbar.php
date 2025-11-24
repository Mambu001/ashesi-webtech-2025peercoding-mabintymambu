<?php
/**
 * Navigation Bar Component
 * 
 * This file provides a responsive navigation bar that adapts based on user role.
 * Displays different menu items for students, faculty, and admin users.
 * 
 * Features:
 * - Role-based navigation links
 * - User information display with role badge
 * - Login/Register links for guests
 * - Logout button for authenticated users
 * - Bootstrap responsive design
 */

// Start session if not already started
if(session_status() == PHP_SESSION_NONE) session_start();

// Include database connection
require_once __DIR__ . '/db.php';
?>
<nav class="navbar navbar-expand-lg navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-bold" href="home.html">🎓 Course Portal</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-center">
        <?php if(isset($_SESSION['user'])): ?>
            <li class="nav-item me-3">
                <span class="navbar-text">
                    <strong><?= esc($_SESSION['user']['fullname']) ?></strong>
                    <small class="badge bg-light text-dark ms-1"><?= ucfirst($_SESSION['user']['role']) ?></small>
                </span>
            </li>
            <?php if($_SESSION['user']['role'] === 'faculty'): ?>
                <li class="nav-item"><a class="nav-link" href="faculty_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="create_course.php">Create Course</a></li>
            <?php elseif($_SESSION['user']['role'] === 'student'): ?>
                <li class="nav-item"><a class="nav-link" href="student_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="index.php">Courses</a></li>
            <?php elseif($_SESSION['user']['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Dashboard</a></li>
            <?php endif; ?>
            <li class="nav-item"><a class="nav-link btn btn-sm btn-primary text-white ms-2" href="logout.php">Logout</a></li>
        <?php else: ?>
            <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
            <li class="nav-item"><a class="nav-link btn btn-primary text-white ms-2 px-3" href="register.php">Sign Up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
