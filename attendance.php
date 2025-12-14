<?php
/**
 * Attendance Management - CRUD Operations
 */

require_once 'config/database.php';
require_once 'config/session.php';
require_once 'includes/header.php';

requireLogin();

$pageTitle = 'Attendance Management';

$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $student_id = intval($_POST['student_id'] ?? 0);
    $attendance_date = $_POST['attendance_date'] ?? '';
    $status = $_POST['status'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    
    // Validation
    if (empty($student_id) || $student_id <= 0) {
        $errors[] = 'Please select a student.';
    }
    if (empty($attendance_date)) {
        $errors[] = 'Attendance date is required.';
    }
    if (empty($status) || !in_array($status, ['present', 'absent'])) {
        $errors[] = 'Please select attendance status.';
    }
    
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            $marked_by = getCurrentUserId();
            
            if ($action === 'add') {
                // Insert attendance using prepared statement
                $stmt = $pdo->prepare("INSERT INTO attendance (student_id, attendance_date, status, marked_by, remarks) 
                                      VALUES (:student_id, :attendance_date, :status, :marked_by, :remarks)");
                
                $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
                $stmt->bindParam(':attendance_date', $attendance_date, PDO::PARAM_STR);
                $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                $stmt->bindParam(':marked_by', $marked_by, PDO::PARAM_INT);
                $stmt->bindParam(':remarks', $remarks, PDO::PARAM_STR);
                
                $stmt->execute();
                $_SESSION['success_message'] = 'Attendance marked successfully!';
                header('Location: /Student Attendance System/attendance.php');
                exit();
                
            } elseif ($action === 'edit') {
                $id = intval($_POST['id'] ?? 0);
                
                // Update attendance using prepared statement
                $stmt = $pdo->prepare("UPDATE attendance SET student_id = :student_id, attendance_date = :attendance_date, 
                                      status = :status, remarks = :remarks 
                                      WHERE id = :id");
                
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':student_id', $student_id, PDO::PARAM_INT);
                $stmt->bindParam(':attendance_date', $attendance_date, PDO::PARAM_STR);
                $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                $stmt->bindParam(':remarks', $remarks, PDO::PARAM_STR);
                
                $stmt->execute();
                $_SESSION['success_message'] = 'Attendance updated successfully!';
                header('Location: /Student Attendance System/attendance.php');
                exit();
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = 'Attendance for this student on this date already exists.';
            } else {
                error_log("Attendance Error: " . $e->getMessage());
                $errors[] = 'An error occurred. Please try again.';
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("DELETE FROM attendance WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['success_message'] = 'Attendance record deleted successfully!';
        header('Location: /Student Attendance System/attendance.php');
        exit();
    } catch (PDOException $e) {
        error_log("Delete Error: " . $e->getMessage());
        $_SESSION['error_message'] = 'Error deleting attendance record.';
        header('Location: /Student Attendance System/attendance.php');
        exit();
    }
}

// Get attendance for editing
$editAttendance = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $editAttendance = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Edit Error: " . $e->getMessage());
    }
}

// Get all students for dropdown
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, student_id, full_name FROM students ORDER BY full_name");
    $stmt->execute();
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch Students Error: " . $e->getMessage());
    $students = [];
}

// Get all attendance records
try {
    $pdo = getDBConnection();
    $dateFilter = $_GET['date'] ?? '';
    
    if (!empty($dateFilter)) {
        $stmt = $pdo->prepare("SELECT a.*, s.student_id, s.full_name, u.username as marked_by_name 
                              FROM attendance a 
                              JOIN students s ON a.student_id = s.id 
                              JOIN users u ON a.marked_by = u.id 
                              WHERE a.attendance_date = :date 
                              ORDER BY a.attendance_date DESC, s.full_name");
        $stmt->bindParam(':date', $dateFilter, PDO::PARAM_STR);
    } else {
        $stmt = $pdo->prepare("SELECT a.*, s.student_id, s.full_name, u.username as marked_by_name 
                              FROM attendance a 
                              JOIN students s ON a.student_id = s.id 
                              JOIN users u ON a.marked_by = u.id 
                              ORDER BY a.attendance_date DESC, s.full_name 
                              LIMIT 100");
    }
    
    $stmt->execute();
    $attendanceRecords = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch Attendance Error: " . $e->getMessage());
    $attendanceRecords = [];
}
?>

<div class="page-header">
    <h2>Attendance Management</h2>
    <a href="/Student Attendance System/attendance.php" class="btn btn-primary">Mark New Attendance</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin-left: 1.5rem;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div class="form-container">
    <h3><?php echo $editAttendance ? 'Edit Attendance' : 'Mark Attendance'; ?></h3>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="<?php echo $editAttendance ? 'edit' : 'add'; ?>">
        <?php if ($editAttendance): ?>
            <input type="hidden" name="id" value="<?php echo $editAttendance['id']; ?>">
        <?php endif; ?>
        
        <div class="form-group">
            <label for="student_id">Student *</label>
            <select id="student_id" name="student_id" required>
                <option value="">Select Student</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?php echo $student['id']; ?>" 
                            <?php echo ($editAttendance && $editAttendance['student_id'] == $student['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['student_id'] . ' - ' . $student['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="attendance_date">Date *</label>
            <input type="date" id="attendance_date" name="attendance_date" required
                   value="<?php echo $editAttendance ? $editAttendance['attendance_date'] : date('Y-m-d'); ?>">
        </div>
        
        <div class="form-group">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
                <option value="">Select Status</option>
                <option value="present" <?php echo ($editAttendance && $editAttendance['status'] == 'present') ? 'selected' : ''; ?>>Present</option>
                <option value="absent" <?php echo ($editAttendance && $editAttendance['status'] == 'absent') ? 'selected' : ''; ?>>Absent</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="remarks">Remarks</label>
            <textarea id="remarks" name="remarks" rows="3"><?php echo htmlspecialchars($editAttendance['remarks'] ?? ''); ?></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary">
            <?php echo $editAttendance ? 'Update Attendance' : 'Mark Attendance'; ?>
        </button>
        <?php if ($editAttendance): ?>
            <a href="/Student Attendance System/attendance.php" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- Attendance List -->
<div class="table-container">
    <div class="search-filter">
        <form method="GET" action="" style="display: flex; gap: 1rem; width: 100%;">
            <input type="date" name="date" 
                   value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>">
            <button type="submit" class="btn btn-primary">Filter by Date</button>
            <?php if (!empty($_GET['date'])): ?>
                <a href="/Student Attendance System/attendance.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <h3>Attendance Records</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Student</th>
                <th>Date</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Marked By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($attendanceRecords)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 2rem;">No attendance records found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($attendanceRecords as $record): ?>
                    <tr>
                        <td><?php echo $record['id']; ?></td>
                        <td><?php echo htmlspecialchars($record['student_id'] . ' - ' . $record['full_name']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                        <td>
                            <span style="padding: 0.25rem 0.5rem; border-radius: 4px; 
                                         background-color: <?php echo $record['status'] == 'present' ? '#d4edda' : '#f8d7da'; ?>;
                                         color: <?php echo $record['status'] == 'present' ? '#155724' : '#721c24'; ?>;">
                                <?php echo ucfirst($record['status']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($record['remarks'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($record['marked_by_name']); ?></td>
                        <td class="action-buttons">
                            <a href="/Student Attendance System/attendance.php?edit=<?php echo $record['id']; ?>" class="btn btn-success">Edit</a>
                            <a href="/Student Attendance System/attendance.php?delete=<?php echo $record['id']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Are you sure you want to delete this attendance record?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>


