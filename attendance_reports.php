<?php
session_start();
require "db.php";

// Authentication check
if(!isset($_SESSION["user"])){ 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION["user"]["id"];
$user_role = $_SESSION["user"]["role"];

// Get parameters
$session_id = isset($_GET['session_id']) ? intval($_GET['session_id']) : 0;
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Faculty view
if($user_role == "faculty"){
    if($session_id > 0){
        // View specific session attendance
        $stmt = $conn->prepare("SELECT cs.*, c.course_name FROM class_sessions cs JOIN courses c ON cs.course_id = c.id WHERE cs.id = ? AND c.faculty_id = ?");
        $stmt->bind_param("ii", $session_id, $user_id);
        $stmt->execute();
        $session_result = $stmt->get_result();
        
        if($session_result->num_rows == 0){
            header("Location: faculty_dashboard.php");
            exit();
        }
        
        $session = $session_result->fetch_assoc();
        
        // Get attendance for this session
        $stmt = $conn->prepare("SELECT u.fullname, a.marked_at, a.marked_by FROM attendance a JOIN users u ON a.student_id = u.id WHERE a.session_id = ? ORDER BY u.fullname");
        $stmt->bind_param("i", $session_id);
        $stmt->execute();
        $attendance_records = $stmt->get_result();
        
    } elseif($course_id > 0){
        // View overall course attendance
        $stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ? AND faculty_id = ?");
        $stmt->bind_param("ii", $course_id, $user_id);
        $stmt->execute();
        $course_result = $stmt->get_result();
        
        if($course_result->num_rows == 0){
            header("Location: faculty_dashboard.php");
            exit();
        }
        
        $course = $course_result->fetch_assoc();
        
        // Get overall attendance statistics
        $stmt = $conn->prepare("
            SELECT u.fullname, COUNT(DISTINCT cs.id) as total_sessions, COUNT(a.id) as attended_sessions 
            FROM users u 
            JOIN course_requests cr ON u.id = cr.student_id 
            LEFT JOIN class_sessions cs ON cs.course_id = cr.course_id 
            LEFT JOIN attendance a ON a.student_id = u.id AND a.session_id = cs.id 
            WHERE cr.course_id = ? AND cr.status = 'approved' 
            GROUP BY u.id 
            ORDER BY u.fullname
        ");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $attendance_stats = $stmt->get_result();
        
        // Get total sessions
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM class_sessions WHERE course_id = ?");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $total_sessions = $stmt->get_result()->fetch_assoc()['total'];
    } else {
        header("Location: faculty_dashboard.php");
        exit();
    }
}

// Student view
if($user_role == "student"){
    // Get all courses the student is enrolled in
    $stmt = $conn->prepare("
        SELECT c.id, c.course_name, 
               COUNT(DISTINCT cs.id) as total_sessions, 
               COUNT(a.id) as attended_sessions 
        FROM courses c 
        JOIN course_requests cr ON c.id = cr.course_id 
        LEFT JOIN class_sessions cs ON cs.course_id = c.id 
        LEFT JOIN attendance a ON a.student_id = ? AND a.session_id = cs.id 
        WHERE cr.student_id = ? AND cr.status = 'approved' 
        GROUP BY c.id 
        ORDER BY c.course_name
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $student_courses = $stmt->get_result();
    
    // If course_id specified, get detailed daily attendance
    if($course_id > 0){
        $stmt = $conn->prepare("
            SELECT cs.session_date, cs.session_code, 
                   CASE WHEN a.id IS NOT NULL THEN 'Present' ELSE 'Absent' END as status,
                   a.marked_at 
            FROM class_sessions cs 
            LEFT JOIN attendance a ON cs.id = a.session_id AND a.student_id = ? 
            WHERE cs.course_id = ? 
            ORDER BY cs.session_date DESC
        ");
        $stmt->bind_param("ii", $user_id, $course_id);
        $stmt->execute();
        $daily_attendance = $stmt->get_result();
        
        // Get course name
        $stmt = $conn->prepare("SELECT course_name FROM courses WHERE id = ?");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $course = $stmt->get_result()->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-10">
            <h2 class="mb-4">Attendance Reports</h2>
            
            <?php if($user_role == "faculty" && $session_id > 0): ?>
                <!-- Faculty: Session Report -->
                <div class="card">
                    <div class="card-header">
                        <h5>Session Attendance Report</h5>
                        <p class="mb-0 text-muted">
                            Course: <strong><?php echo htmlspecialchars($session['course_name']); ?></strong><br>
                            Date: <strong><?php echo date('F j, Y', strtotime($session['session_date'])); ?></strong><br>
                            Code: <span class="badge bg-primary"><?php echo htmlspecialchars($session['session_code']); ?></span>
                        </p>
                    </div>
                    <div class="card-body">
                        <?php if($attendance_records->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student Name</th>
                                            <th>Marked At</th>
                                            <th>Marked By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($record = $attendance_records->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['fullname']); ?></td>
                                                <td><?php echo date('g:i A', strtotime($record['marked_at'])); ?></td>
                                                <td><span class="badge bg-<?php echo $record['marked_by'] == 'faculty' ? 'warning' : 'success'; ?>"><?php echo ucfirst($record['marked_by']); ?></span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No attendance records for this session.</p>
                        <?php endif; ?>
                        <a href="manage_sessions.php?course_id=<?php echo $session['course_id']; ?>" class="btn btn-secondary">Back to Sessions</a>
                    </div>
                </div>
                
            <?php elseif($user_role == "faculty" && $course_id > 0): ?>
                <!-- Faculty: Course Overall Report -->
                <div class="card">
                    <div class="card-header">
                        <h5>Overall Course Attendance</h5>
                        <p class="mb-0 text-muted">Course: <strong><?php echo htmlspecialchars($course['course_name']); ?></strong><br>
                        Total Sessions: <strong><?php echo $total_sessions; ?></strong></p>
                    </div>
                    <div class="card-body">
                        <?php if($attendance_stats->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Student Name</th>
                                            <th>Sessions Attended</th>
                                            <th>Attendance Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($stat = $attendance_stats->fetch_assoc()): ?>
                                            <?php 
                                                $rate = $stat['total_sessions'] > 0 ? ($stat['attended_sessions'] / $stat['total_sessions']) * 100 : 0;
                                                $color = $rate >= 75 ? 'success' : ($rate >= 50 ? 'warning' : 'danger');
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($stat['fullname']); ?></td>
                                                <td><?php echo $stat['attended_sessions']; ?> / <?php echo $stat['total_sessions']; ?></td>
                                                <td><span class="badge bg-<?php echo $color; ?>"><?php echo number_format($rate, 1); ?>%</span></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No students enrolled in this course.</p>
                        <?php endif; ?>
                        <a href="faculty_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                    </div>
                </div>
                
            <?php elseif($user_role == "student"): ?>
                <!-- Student: Overall Attendance -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>My Overall Attendance</h5>
                    </div>
                    <div class="card-body">
                        <?php if($student_courses->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Course Name</th>
                                            <th>Sessions Attended</th>
                                            <th>Attendance Rate</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($course_stat = $student_courses->fetch_assoc()): ?>
                                            <?php 
                                                $rate = $course_stat['total_sessions'] > 0 ? ($course_stat['attended_sessions'] / $course_stat['total_sessions']) * 100 : 0;
                                                $color = $rate >= 75 ? 'success' : ($rate >= 50 ? 'warning' : 'danger');
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($course_stat['course_name']); ?></td>
                                                <td><?php echo $course_stat['attended_sessions']; ?> / <?php echo $course_stat['total_sessions']; ?></td>
                                                <td><span class="badge bg-<?php echo $color; ?>"><?php echo number_format($rate, 1); ?>%</span></td>
                                                <td><a href="attendance_reports.php?course_id=<?php echo $course_stat['id']; ?>" class="btn btn-sm btn-info">View Daily Report</a></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">You are not enrolled in any courses yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if($course_id > 0 && isset($daily_attendance)): ?>
                    <!-- Student: Daily Attendance for Course -->
                    <div class="card">
                        <div class="card-header">
                            <h5>Daily Attendance Report</h5>
                            <p class="mb-0 text-muted">Course: <strong><?php echo htmlspecialchars($course['course_name']); ?></strong></p>
                        </div>
                        <div class="card-body">
                            <?php if($daily_attendance->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Status</th>
                                                <th>Time Marked</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($daily = $daily_attendance->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo date('F j, Y', strtotime($daily['session_date'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $daily['status'] == 'Present' ? 'success' : 'danger'; ?>">
                                                            <?php echo $daily['status']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $daily['marked_at'] ? date('g:i A', strtotime($daily['marked_at'])) : '-'; ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No sessions held for this course yet.</p>
                            <?php endif; ?>
                            <a href="attendance_reports.php" class="btn btn-secondary">Back to Overview</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="mt-3">
                    <a href="student_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
