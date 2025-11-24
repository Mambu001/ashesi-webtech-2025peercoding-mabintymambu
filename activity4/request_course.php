<?php
/**
 * Request Course Handler (Student Only)
 * 
 * This script processes a student's request to join a course.
 * Includes validation to prevent duplicate requests and invalid course IDs.
 * 
 * Access: Restricted to logged-in students only
 * Features:
 * - Create new course enrollment request
 * - Validate course exists
 * - Prevent duplicate requests
 * - Automatic status set to 'pending'
 * - Redirect to student dashboard after processing
 */

// Start session and include database connection
session_start();
require "db.php";

// Authentication check - students only
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "student"){
    header("Location: login.php");
    exit();
}

// Get course ID from URL parameter and validate
$course_id = isset($_GET["course_id"]) ? intval($_GET["course_id"]) : 0;
$student_id = $_SESSION["user"]["id"];

// Input validation - ensure valid course ID
if($course_id <= 0){
    header("Location: index.php");
    exit();
}

// Verify the course exists in the database
$verify_course = $conn->prepare("SELECT id FROM courses WHERE id = ?");
$verify_course->bind_param("i", $course_id);
$verify_course->execute();
$verify_course->store_result();

if($verify_course->num_rows == 0){
    header("Location: index.php");
    exit();
}

// Check if student has already requested this course (prevent duplicates)
$check = $conn->prepare("SELECT id FROM course_requests WHERE course_id=? AND student_id=?");
$check->bind_param("ii", $course_id, $student_id);
$check->execute();
$check->store_result();

// Only create request if it doesn't already exist
if($check->num_rows == 0){
    $stmt = $conn->prepare("INSERT INTO course_requests(course_id, student_id) VALUES(?, ?)");
    $stmt->bind_param("ii", $course_id, $student_id);
    $stmt->execute();
}

header("Location: student_dashboard.php");
exit();
?>
