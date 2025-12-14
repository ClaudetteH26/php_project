<?php
/**
 * Enhanced Attendance Management for Companies in Rwanda
 * Includes: Time tracking, location, late arrival, overtime, leave types
 */

require_once 'config/database.php';
require_once 'config/session.php';
require_once 'includes/header.php';

requireLogin();

$pageTitle = 'Attendance Management';

$errors = [];
$success = '';

// Get attendance settings
$settings = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM attendance_settings");
    $stmt->execute();
    $settingsRows = $stmt->fetchAll();
    foreach ($settingsRows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    error_log("Settings Error: " . $e->getMessage());
}

$workStartTime = $settings['work_start_time'] ?? '08:00';
$workEndTime = $settings['work_end_time'] ?? '17:00';
$lateThreshold = intval($settings['late_threshold_minutes'] ?? 15);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $employee_id = intval($_POST['employee_id'] ?? 0);
    $attendance_date = $_POST['attendance_date'] ?? '';
    $time_in = $_POST['time_in'] ?? '';
    $time_out = $_POST['time_out'] ?? '';
    $status = $_POST['status'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    
    // Validation
    if (empty($employee_id) || $employee_id <= 0) {
        $errors[] = 'Please select an employee.';
    }
    if (empty($attendance_date)) {
        $errors[] = 'Attendance date is required.';
    }
    if (empty($status)) {
        $errors[] = 'Please select attendance status.';
    }
    
    // Calculate late minutes if present and time_in provided
    $late_minutes = 0;
    $overtime_hours = 0.00;
    $working_hours = 0.00;
    
    if ($status == 'present' || $status == 'late' || $status == 'half_day') {
        if (!empty($time_in) && !empty($time_out)) {
            // Calculate working hours
            $timeInObj = new DateTime($attendance_date . ' ' . $time_in);
            $timeOutObj = new DateTime($attendance_date . ' ' . $time_out);
            $diff = $timeInObj->diff($timeOutObj);
            $working_hours = $diff->h + ($diff->i / 60);
            
            // Calculate late minutes
            $workStartObj = new DateTime($attendance_date . ' ' . $workStartTime);
            if ($timeInObj > $workStartObj) {
                $lateDiff = $timeInObj->diff($workStartObj);
                $late_minutes = ($lateDiff->h * 60) + $lateDiff->i;
                if ($late_minutes > 0 && $status == 'present') {
                    $status = 'late';
                }
            }
            
            // Calculate overtime (hours beyond work_end_time)
            $workEndObj = new DateTime($attendance_date . ' ' . $workEndTime);
            if ($timeOutObj > $workEndObj) {
                $overtimeDiff = $timeOutObj->diff($workEndObj);
                $overtime_hours = $overtimeDiff->h + ($overtimeDiff->i / 60);
            }
        }
    }
    
    // Get IP and device info
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    $device_info = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            $marked_by = getCurrentUserId();
            
            if ($action === 'add') {
                // Insert attendance
                $stmt = $pdo->prepare("INSERT INTO attendance 
                    (employee_id, attendance_date, time_in, time_out, status, marked_by, location, 
                     late_minutes, overtime_hours, working_hours, remarks, ip_address, device_info) 
                    VALUES (:employee_id, :attendance_date, :time_in, :time_out, :status, :marked_by, :location,
                            :late_minutes, :overtime_hours, :working_hours, :remarks, :ip_address, :device_info)");
                
                $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_INT);
                $stmt->bindParam(':attendance_date', $attendance_date, PDO::PARAM_STR);
                $stmt->bindValue(':time_in', !empty($time_in) ? $time_in : null, PDO::PARAM_STR);
                $stmt->bindValue(':time_out', !empty($time_out) ? $time_out : null, PDO::PARAM_STR);
                $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                $stmt->bindParam(':marked_by', $marked_by, PDO::PARAM_INT);
                $stmt->bindValue(':location', !empty($location) ? $location : null, PDO::PARAM_STR);
                $stmt->bindParam(':late_minutes', $late_minutes, PDO::PARAM_INT);
                $stmt->bindParam(':overtime_hours', $overtime_hours, PDO::PARAM_STR);
                $stmt->bindParam(':working_hours', $working_hours, PDO::PARAM_STR);
                $stmt->bindValue(':remarks', !empty($remarks) ? $remarks : null, PDO::PARAM_STR);
                $stmt->bindValue(':ip_address', !empty($ip_address) ? $ip_address : null, PDO::PARAM_STR);
                $stmt->bindValue(':device_info', !empty($device_info) ? substr($device_info, 0, 255) : null, PDO::PARAM_STR);
                
                $stmt->execute();
                $_SESSION['success_message'] = 'Attendance marked successfully!';
                header('Location: /Student Attendance System/attendance.php');
                exit();
                
            } elseif ($action === 'edit') {
                $id = intval($_POST['id'] ?? 0);
                
                // Update attendance
                $stmt = $pdo->prepare("UPDATE attendance SET 
                    employee_id = :employee_id, attendance_date = :attendance_date, 
                    time_in = :time_in, time_out = :time_out, status = :status, 
                    location = :location, late_minutes = :late_minutes, 
                    overtime_hours = :overtime_hours, working_hours = :working_hours,
                    remarks = :remarks 
                    WHERE id = :id");
                
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_INT);
                $stmt->bindParam(':attendance_date', $attendance_date, PDO::PARAM_STR);
                $stmt->bindValue(':time_in', !empty($time_in) ? $time_in : null, PDO::PARAM_STR);
                $stmt->bindValue(':time_out', !empty($time_out) ? $time_out : null, PDO::PARAM_STR);
                $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                $stmt->bindValue(':location', !empty($location) ? $location : null, PDO::PARAM_STR);
                $stmt->bindParam(':late_minutes', $late_minutes, PDO::PARAM_INT);
                $stmt->bindParam(':overtime_hours', $overtime_hours, PDO::PARAM_STR);
                $stmt->bindParam(':working_hours', $working_hours, PDO::PARAM_STR);
                $stmt->bindValue(':remarks', !empty($remarks) ? $remarks : null, PDO::PARAM_STR);
                
                $stmt->execute();
                $_SESSION['success_message'] = 'Attendance updated successfully!';
                header('Location: /Student Attendance System/attendance.php');
                exit();
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = 'Attendance for this employee on this date already exists.';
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

// Get all employees for dropdown (check if employees table exists, otherwise use students)
try {
    $pdo = getDBConnection();
    // Try employees table first
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'employees'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT id, employee_id, full_name, department, position FROM employees WHERE status = 'active' ORDER BY full_name");
    } else {
        // Fallback to students table
        $stmt = $pdo->prepare("SELECT id, student_id as employee_id, full_name, class_section as department, 'Employee' as position FROM students ORDER BY full_name");
    }
    $stmt->execute();
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch Employees Error: " . $e->getMessage());
    $employees = [];
}

// Get all attendance records
try {
    $pdo = getDBConnection();
    $dateFilter = $_GET['date'] ?? '';
    $deptFilter = $_GET['department'] ?? '';
    
    // Check which table exists
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'employees'");
    $stmt->execute();
    $useEmployees = $stmt->rowCount() > 0;
    
    if ($useEmployees) {
        $query = "SELECT a.*, e.employee_id, e.full_name, e.department, e.position, u.username as marked_by_name 
                  FROM attendance a 
                  JOIN employees e ON a.employee_id = e.id 
                  JOIN users u ON a.marked_by = u.id";
    } else {
        $query = "SELECT a.*, s.student_id as employee_id, s.full_name, s.class_section as department, 'Employee' as position, u.username as marked_by_name 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN users u ON a.marked_by = u.id";
    }
    
    $conditions = [];
    $params = [];
    
    if (!empty($dateFilter)) {
        $conditions[] = "a.attendance_date = :date";
        $params[':date'] = $dateFilter;
    }
    
    if (!empty($deptFilter)) {
        $conditions[] = ($useEmployees ? "e.department" : "s.class_section") . " = :department";
        $params[':department'] = $deptFilter;
    }
    
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $query .= " ORDER BY a.attendance_date DESC, e.full_name LIMIT 200";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    
    $stmt->execute();
    $attendanceRecords = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch Attendance Error: " . $e->getMessage());
    $attendanceRecords = [];
}

// Get departments for filter
$departments = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'employees'");
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department != '' ORDER BY department");
    } else {
        $stmt = $pdo->prepare("SELECT DISTINCT class_section as department FROM students WHERE class_section IS NOT NULL AND class_section != '' ORDER BY class_section");
    }
    $stmt->execute();
    $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log("Fetch Departments Error: " . $e->getMessage());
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
    
    <form method="POST" action="" id="attendanceForm">
        <input type="hidden" name="action" value="<?php echo $editAttendance ? 'edit' : 'add'; ?>">
        <?php if ($editAttendance): ?>
            <input type="hidden" name="id" value="<?php echo $editAttendance['id']; ?>">
        <?php endif; ?>
        
        <div class="form-group">
            <label for="employee_id">Employee *</label>
            <select id="employee_id" name="employee_id" required>
                <option value="">Select Employee</option>
                <?php foreach ($employees as $emp): ?>
                    <option value="<?php echo $emp['id']; ?>" 
                            <?php echo ($editAttendance && $editAttendance['employee_id'] == $emp['id']) ? 'selected' : ''; ?>
                            data-dept="<?php echo htmlspecialchars($emp['department'] ?? ''); ?>">
                        <?php echo htmlspecialchars($emp['employee_id'] . ' - ' . $emp['full_name'] . ' (' . ($emp['department'] ?? 'N/A') . ')'); ?>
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
            <select id="status" name="status" required onchange="toggleTimeFields()">
                <option value="">Select Status</option>
                <option value="present" <?php echo ($editAttendance && $editAttendance['status'] == 'present') ? 'selected' : ''; ?>>Present</option>
                <option value="late" <?php echo ($editAttendance && $editAttendance['status'] == 'late') ? 'selected' : ''; ?>>Late</option>
                <option value="absent" <?php echo ($editAttendance && $editAttendance['status'] == 'absent') ? 'selected' : ''; ?>>Absent</option>
                <option value="half_day" <?php echo ($editAttendance && $editAttendance['status'] == 'half_day') ? 'selected' : ''; ?>>Half Day</option>
                <option value="sick_leave" <?php echo ($editAttendance && $editAttendance['status'] == 'sick_leave') ? 'selected' : ''; ?>>Sick Leave</option>
                <option value="vacation" <?php echo ($editAttendance && $editAttendance['status'] == 'vacation') ? 'selected' : ''; ?>>Vacation</option>
                <option value="maternity" <?php echo ($editAttendance && $editAttendance['status'] == 'maternity') ? 'selected' : ''; ?>>Maternity Leave</option>
                <option value="paternity" <?php echo ($editAttendance && $editAttendance['status'] == 'paternity') ? 'selected' : ''; ?>>Paternity Leave</option>
                <option value="emergency" <?php echo ($editAttendance && $editAttendance['status'] == 'emergency') ? 'selected' : ''; ?>>Emergency Leave</option>
                <option value="other" <?php echo ($editAttendance && $editAttendance['status'] == 'other') ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        
        <div class="form-group" id="timeInGroup">
            <label for="time_in">Time In</label>
            <input type="time" id="time_in" name="time_in"
                   value="<?php echo $editAttendance && $editAttendance['time_in'] ? date('H:i', strtotime($editAttendance['time_in'])) : ''; ?>">
            <small style="color: #666;">Default: <?php echo $workStartTime; ?></small>
        </div>
        
        <div class="form-group" id="timeOutGroup">
            <label for="time_out">Time Out</label>
            <input type="time" id="time_out" name="time_out"
                   value="<?php echo $editAttendance && $editAttendance['time_out'] ? date('H:i', strtotime($editAttendance['time_out'])) : ''; ?>">
            <small style="color: #666;">Default: <?php echo $workEndTime; ?></small>
        </div>
        
        <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" placeholder="Office location or GPS coordinates"
                   value="<?php echo htmlspecialchars($editAttendance['location'] ?? ''); ?>">
            <small style="color: #666;">e.g., Kigali Office, Main Building, or GPS coordinates</small>
        </div>
        
        <div class="form-group">
            <label for="remarks">Remarks / Notes</label>
            <textarea id="remarks" name="remarks" rows="3" placeholder="Additional notes or comments..."><?php echo htmlspecialchars($editAttendance['remarks'] ?? ''); ?></textarea>
        </div>
        
        <?php if ($editAttendance): ?>
            <div class="form-group" style="background: #f8f9fa; padding: 1rem; border-radius: 4px;">
                <strong>Calculated Information:</strong><br>
                <?php if ($editAttendance['late_minutes']): ?>
                    <span style="color: #e74c3c;">Late: <?php echo $editAttendance['late_minutes']; ?> minutes</span><br>
                <?php endif; ?>
                <?php if ($editAttendance['working_hours']): ?>
                    <span>Working Hours: <?php echo number_format($editAttendance['working_hours'], 2); ?> hrs</span><br>
                <?php endif; ?>
                <?php if ($editAttendance['overtime_hours']): ?>
                    <span style="color: #27ae60;">Overtime: <?php echo number_format($editAttendance['overtime_hours'], 2); ?> hrs</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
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
        <form method="GET" action="" style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
            <input type="date" name="date" 
                   value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>" 
                   placeholder="Filter by Date">
            <select name="department" style="padding: 0.5rem;">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo htmlspecialchars($dept); ?>" 
                            <?php echo ($_GET['department'] ?? '') == $dept ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dept); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if (!empty($_GET['date']) || !empty($_GET['department'])): ?>
                <a href="/Student Attendance System/attendance.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <h3>Attendance Records</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Employee</th>
                <th>Department</th>
                <th>Date</th>
                <th>Time In</th>
                <th>Time Out</th>
                <th>Status</th>
                <th>Hours</th>
                <th>Late</th>
                <th>Overtime</th>
                <th>Location</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($attendanceRecords)): ?>
                <tr>
                    <td colspan="12" style="text-align: center; padding: 2rem;">No attendance records found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($attendanceRecords as $record): ?>
                    <tr>
                        <td><?php echo $record['id']; ?></td>
                        <td><?php echo htmlspecialchars($record['employee_id'] . ' - ' . $record['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($record['department'] ?? 'N/A'); ?></td>
                        <td><?php echo date('M d, Y', strtotime($record['attendance_date'])); ?></td>
                        <td><?php echo $record['time_in'] ? date('H:i', strtotime($record['time_in'])) : '-'; ?></td>
                        <td><?php echo $record['time_out'] ? date('H:i', strtotime($record['time_out'])) : '-'; ?></td>
                        <td>
                            <?php
                            $statusColors = [
                                'present' => ['bg' => '#d4edda', 'color' => '#155724'],
                                'late' => ['bg' => '#fff3cd', 'color' => '#856404'],
                                'absent' => ['bg' => '#f8d7da', 'color' => '#721c24'],
                                'half_day' => ['bg' => '#d1ecf1', 'color' => '#0c5460'],
                                'sick_leave' => ['bg' => '#e2e3e5', 'color' => '#383d41'],
                                'vacation' => ['bg' => '#cce5ff', 'color' => '#004085'],
                            ];
                            $statusInfo = $statusColors[$record['status']] ?? ['bg' => '#f8f9fa', 'color' => '#212529'];
                            ?>
                            <span style="padding: 0.25rem 0.5rem; border-radius: 4px; 
                                         background-color: <?php echo $statusInfo['bg']; ?>;
                                         color: <?php echo $statusInfo['color']; ?>;">
                                <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                            </span>
                        </td>
                        <td><?php echo $record['working_hours'] ? number_format($record['working_hours'], 2) . 'h' : '-'; ?></td>
                        <td>
                            <?php if ($record['late_minutes'] > 0): ?>
                                <span style="color: #e74c3c;"><?php echo $record['late_minutes']; ?>m</span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($record['overtime_hours'] > 0): ?>
                                <span style="color: #27ae60;"><?php echo number_format($record['overtime_hours'], 2); ?>h</span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($record['location'] ?? '-'); ?></td>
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

<script>
function toggleTimeFields() {
    const status = document.getElementById('status').value;
    const timeInGroup = document.getElementById('timeInGroup');
    const timeOutGroup = document.getElementById('timeOutGroup');
    
    // Show time fields for present, late, half_day
    if (['present', 'late', 'half_day'].includes(status)) {
        timeInGroup.style.display = 'block';
        timeOutGroup.style.display = 'block';
    } else {
        timeInGroup.style.display = 'none';
        timeOutGroup.style.display = 'none';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleTimeFields();
    
    // Set default times if empty
    const timeIn = document.getElementById('time_in');
    const timeOut = document.getElementById('time_out');
    if (!timeIn.value) {
        timeIn.value = '<?php echo $workStartTime; ?>';
    }
    if (!timeOut.value) {
        timeOut.value = '<?php echo $workEndTime; ?>';
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>

