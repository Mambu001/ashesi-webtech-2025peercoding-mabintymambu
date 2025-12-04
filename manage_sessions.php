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

// Get course_id from URL
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Verify faculty owns this course
$stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ? AND faculty_id = ?");
$stmt->bind_param("ii", $course_id, $faculty_id);
$stmt->execute();
$course_result = $stmt->get_result();

if($course_result->num_rows == 0){
    header("Location: faculty_dashboard.php");
    exit();
}

$course = $course_result->fetch_assoc();

// Handle session creation
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_session'])){
    $session_date = trim($_POST['session_date']);
    
    // Validate date format
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $session_date)){
        $error = "Invalid date format.";
    } else {
        // Generate unique 4-digit code
        do {
            $session_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
            $check = $conn->prepare("SELECT id FROM class_sessions WHERE session_code = ?");
            $check->bind_param("s", $session_code);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
        } while($exists);
    
        $stmt = $conn->prepare("INSERT INTO class_sessions (course_id, session_date, session_code, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issi", $course_id, $session_date, $session_code, $faculty_id);
    
        if($stmt->execute()){
            $message = "Session created successfully! Code: <strong>$session_code</strong>";
        } else {
            $error = "Failed to create session.";
        }
    }
}

// Fetch all sessions for this course
$stmt = $conn->prepare("SELECT cs.*, COUNT(a.id) as attendance_count FROM class_sessions cs LEFT JOIN attendance a ON cs.id = a.session_id WHERE cs.course_id = ? GROUP BY cs.id ORDER BY cs.session_date DESC");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$sessions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sessions - <?php echo htmlspecialchars($course['course_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-10">
            <h2 class="mb-4">Manage Class Sessions</h2>
            <p class="text-muted">Course: <strong><?php echo htmlspecialchars($course['course_name']); ?></strong></p>
            
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Create New Session Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Create New Session</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="session_date" class="form-label">Session Date</label>
                            <input type="date" class="form-control" id="session_date" name="session_date" required max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <button type="submit" name="create_session" class="btn btn-primary">Create Session</button>
                    </form>
                </div>
            </div>
            
            <!-- Sessions List -->
            <div class="card">
                <div class="card-header">
                    <h5>All Sessions</h5>
                </div>
                <div class="card-body">
                    <?php if($sessions->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Session Code</th>
                                        <th>Attendance Count</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($session = $sessions->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('F j, Y', strtotime($session['session_date'])); ?></td>
                                            <td><span class="badge bg-primary fs-6"><?php echo htmlspecialchars($session['session_code']); ?></span></td>
                                            <td><?php echo $session['attendance_count']; ?> student(s)</td>
                                            <td>
                                                <a href="mark_attendance.php?session_id=<?php echo $session['id']; ?>" class="btn btn-sm btn-success">Mark Attendance</a>
                                                <a href="attendance_reports.php?session_id=<?php echo $session['id']; ?>" class="btn btn-sm btn-info">View Report</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No sessions created yet. Create your first session above!</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mt-3">
                <a href="faculty_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
