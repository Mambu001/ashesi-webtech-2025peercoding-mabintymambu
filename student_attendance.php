<?php

session_start();
require "db.php";

// Authentication check
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "student"){ 
    header("Location: login.php"); 
    exit(); 
}

$student_id = $_SESSION["user"]["id"];
$message = "";
$error = "";

// Handle attendance submission
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_code'])){
    $session_code = strtoupper(trim($_POST['session_code']));
    
    // Validate session code format (must be 4 alphanumeric characters)
    if(!preg_match('/^[A-Z0-9]{4}$/', $session_code)){
        $error = "Invalid code format. Please enter a 4-character code.";
    } else {
        // Verify session exists
        $stmt = $conn->prepare("SELECT cs.id, cs.course_id, c.course_name, cs.session_date FROM class_sessions cs JOIN courses c ON cs.course_id = c.id WHERE cs.session_code = ?");
        $stmt->bind_param("s", $session_code);
        $stmt->execute();
        $session_result = $stmt->get_result();
    
        if($session_result->num_rows == 0){
            $error = "Invalid session code. Please check and try again.";
        } else {
            $session = $session_result->fetch_assoc();
            
            // Check if student is enrolled in this course
            $stmt = $conn->prepare("SELECT id FROM course_requests WHERE student_id = ? AND course_id = ? AND status = 'approved'");
            $stmt->bind_param("ii", $student_id, $session['course_id']);
            $stmt->execute();
        
            if($stmt->get_result()->num_rows == 0){
                $error = "You are not enrolled in this course.";
            } else {
                // Check if already marked attendance
                $stmt = $conn->prepare("SELECT id FROM attendance WHERE session_id = ? AND student_id = ?");
                $stmt->bind_param("ii", $session['id'], $student_id);
                $stmt->execute();
            
                if($stmt->get_result()->num_rows > 0){
                    $error = "You have already marked attendance for this session.";
                } else {
                    // Mark attendance
                    $stmt = $conn->prepare("INSERT INTO attendance (session_id, student_id, marked_by) VALUES (?, ?, 'student')");
                    $stmt->bind_param("ii", $session['id'], $student_id);
                
                    if($stmt->execute()){
                        $message = "Attendance marked successfully for <strong>" . htmlspecialchars($session['course_name']) . "</strong> on " . date('F j, Y', strtotime($session['session_date'])) . ".";
                    } else {
                        $error = "Failed to mark attendance. Please try again.";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h4>Mark Your Attendance</h4>
                </div>
                <div class="card-body">
                    <?php if($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <p class="text-muted">Enter the session code provided by your instructor to mark your attendance.</p>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="session_code" class="form-label">Session Code</label>
                            <input type="text" class="form-control text-uppercase" id="session_code" name="session_code" 
                                   placeholder="Enter 4-character code" maxlength="4" required style="letter-spacing: 2px; font-weight: bold;">
                            <div class="form-text">Example: AB12</div>
                        </div>
                        <button type="submit" name="submit_code" class="btn btn-primary w-100">Submit Attendance</button>
                    </form>
                    
                    <div class="mt-4">
                        <a href="student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                        <a href="attendance_reports.php" class="btn btn-info">View My Reports</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Auto-uppercase input
    document.getElementById('session_code').addEventListener('input', function(e) {
        e.target.value = e.target.value.toUpperCase();
    });
</script>
</body>
</html>
