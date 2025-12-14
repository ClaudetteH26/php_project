<?php
/**
 * Dashboard - Main Page
 */

require_once 'config/database.php';
require_once 'config/session.php';
require_once 'includes/header.php';

requireLogin();

$pageTitle = 'Dashboard';

try {
    $pdo = getDBConnection();
    
    // Get total students count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM students");
    $stmt->execute();
    $totalStudents = $stmt->fetch()['total'];
    
    // Get total attendance records count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance");
    $stmt->execute();
    $totalAttendance = $stmt->fetch()['total'];
    
    // Get today's attendance count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE attendance_date = CURDATE()");
    $stmt->execute();
    $todayAttendance = $stmt->fetch()['total'];
    
    // Get present count for today
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM attendance WHERE attendance_date = CURDATE() AND status = 'present'");
    $stmt->execute();
    $todayPresent = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $totalStudents = 0;
    $totalAttendance = 0;
    $todayAttendance = 0;
    $todayPresent = 0;
}
?>

<h2>Dashboard</h2>
<p>Welcome, <?php echo htmlspecialchars(getCurrentUsername()); ?>!</p>

<div class="dashboard-grid">
    <div class="card">
        <h3>Total Students</h3>
        <div class="number"><?php echo $totalStudents; ?></div>
    </div>
    
    <div class="card">
        <h3>Total Attendance Records</h3>
        <div class="number"><?php echo $totalAttendance; ?></div>
    </div>
    
    <div class="card">
        <h3>Today's Attendance</h3>
        <div class="number"><?php echo $todayAttendance; ?></div>
    </div>
    
    <div class="card">
        <h3>Present Today</h3>
        <div class="number"><?php echo $todayPresent; ?></div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>


