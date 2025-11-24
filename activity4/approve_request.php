<?php
/**
 * Approve/Reject Course Request Handler (Faculty Only)
 * 
 * This script processes approval or rejection of student course requests.
 * Includes authorization checks to ensure faculty can only manage their own courses.
 * 
 * Access: Restricted to faculty who own the course
 * Features:
 * - Approve or reject student requests
 * - Input validation for request ID and course ID
 * - Authorization verification
 * - Updates request status in database
 * - Redirects back to manage requests page
 */

// Start session and include database connection
session_start();
require "db.php";

// Authentication check - faculty only
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "faculty"){
    header("Location: login.php");
    exit();
}

// Get and validate URL parameters
$id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
$course_id = isset($_GET["course_id"]) ? intval($_GET["course_id"]) : 0;
$action = (isset($_GET["action"]) && $_GET["action"] == "approved") ? "approved" : "rejected";

// Input validation - ensure valid IDs
if($id <= 0 || $course_id <= 0){
    header("Location: faculty_dashboard.php");
    exit();
}

// Security check: Verify this faculty owns the course
$faculty_id = $_SESSION["user"]["id"];
$verify = $conn->prepare("SELECT id FROM courses WHERE id=? AND faculty_id=?");
$verify->bind_param("ii", $course_id, $faculty_id);
$verify->execute();
$verify->store_result();

if($verify->num_rows == 0){
    die("Unauthorized: This course does not belong to you.");
}

// Update request status (approved or rejected) using prepared statement
$stmt = $conn->prepare("UPDATE course_requests SET status=? WHERE id=?");
$stmt->bind_param("si", $action, $id);
$stmt->execute();

header("Location: manage_requests.php?course_id=$course_id");
exit();
?>
