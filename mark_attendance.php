<?php

session_start();
require "db.php";

// Authentication check
if(!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "faculty"){ 
    header("Location: login.php"); 
    exit(); 
}

$faculty_id = $_SESSION["user"]["id"];
$message = "";
$error = "";

// Get session_id from URL
$session_id = isset($_GET['session_id']) ? intval($_GET['session_id']) : 0;

// Verify faculty owns this session's course
$stmt = $conn->prepare("SELECT cs.*, c.course_name FROM class_sessions cs JOIN courses c ON cs.course_id = c.id WHERE cs.id = ? AND c.faculty_id = ?");
$stmt->bind_param("ii", $session_id, $faculty_id);
$stmt->execute();
$session_result = $stmt->get_result();

if($session_result->num_rows == 0){
    header("Location: faculty_dashboard.php");
    exit();
}

$session = $session_result->fetch_assoc();

// Handle attendance marking
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mark_attendance'])){
    $student_ids = isset($_POST['student_ids']) ? $_POST['student_ids'] : [];
    
    // Validate student_ids are integers
    $student_ids = array_filter($student_ids, function($id) {
        return is_numeric($id) && intval($id) > 0;
    });
    $student_ids = array_map('intval', $student_ids);
    
    // Remove all existing attendance for this session first (both student and faculty marked)
    $stmt = $conn->prepare("DELETE FROM attendance WHERE session_id = ?");
    $stmt->bind_param("i", $session_id);
    $stmt->execute();
    
    // Insert new attendance records
    if(!empty($student_ids)){
        $stmt = $conn->prepare("INSERT INTO attendance (session_id, student_id, marked_by) VALUES (?, ?, 'faculty')");
        foreach($student_ids as $student_id){
            $stmt->bind_param("ii", $session_id, $student_id);
            $stmt->execute();
        }
        $message = "Attendance marked successfully for " . count($student_ids) . " student(s).";
    } else {
        $message = "No students marked present.";
    }
}

// Get all enrolled students (approved course requests)
$stmt = $conn->prepare("SELECT u.id, u.fullname FROM users u JOIN course_requests cr ON u.id = cr.student_id WHERE cr.course_id = ? AND cr.status = 'approved' ORDER BY u.fullname");
$stmt->bind_param("i", $session['course_id']);
$stmt->execute();
$students = $stmt->get_result();

// Get students who are already marked present
$stmt = $conn->prepare("SELECT student_id FROM attendance WHERE session_id = ?");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$present_result = $stmt->get_result();
$present_students = [];
while($row = $present_result->fetch_assoc()){
    $present_students[] = $row['student_id'];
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
        <div class="col-md-8">
            <h2 class="mb-4">Mark Attendance</h2>
            <p class="text-muted">
                Course: <strong><?php echo htmlspecialchars($session['course_name']); ?></strong><br>
                Date: <strong><?php echo date('F j, Y', strtotime($session['session_date'])); ?></strong><br>
                Code: <span class="badge bg-primary"><?php echo htmlspecialchars($session['session_code']); ?></span>
            </p>
            
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h5>Student List</h5>
                </div>
                <div class="card-body">
                    <?php if($students->num_rows > 0): ?>
                        <form method="POST" action="">
                            <div class="list-group mb-3">
                                <?php while($student = $students->fetch_assoc()): ?>
                                    <label class="list-group-item">
                                        <input class="form-check-input me-2" type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>"
                                            <?php echo in_array($student['id'], $present_students) ? 'checked' : ''; ?>>
                                        <?php echo htmlspecialchars($student['fullname']); ?>
                                    </label>
                                <?php endwhile; ?>
                            </div>
                            <button type="submit" name="mark_attendance" class="btn btn-primary">Save Attendance</button>
                            <a href="manage_sessions.php?course_id=<?php echo $session['course_id']; ?>" class="btn btn-secondary">Back to Sessions</a>
                        </form>
                    <?php else: ?>
                        <p class="text-muted">No students enrolled in this course yet.</p>
                        <a href="manage_sessions.php?course_id=<?php echo $session['course_id']; ?>" class="btn btn-secondary">Back to Sessions</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
