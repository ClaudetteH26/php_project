<?php
/**
 * Employees Management - Enhanced for Companies in Rwanda
 * CRUD Operations with company-specific fields
 */

require_once 'config/database.php';
require_once 'config/session.php';
require_once 'includes/header.php';

requireLogin();

$pageTitle = 'Employees Management';

$errors = [];
$success = '';

// Check if employees table exists, otherwise use students
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SHOW TABLES LIKE 'employees'");
    $useEmployees = $stmt->rowCount() > 0;
} catch (PDOException $e) {
    $useEmployees = false;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $employee_id = trim($_POST['employee_id'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $salary = !empty($_POST['salary']) ? floatval($_POST['salary']) : null;
    $hire_date = $_POST['hire_date'] ?? null;
    $shift = $_POST['shift'] ?? 'morning';
    $work_location = trim($_POST['work_location'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $nid_number = trim($_POST['nid_number'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $emergency_phone = trim($_POST['emergency_phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($employee_id)) {
        $errors[] = 'Employee ID is required.';
    }
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }
    if (empty($department)) {
        $errors[] = 'Department is required.';
    }
    if (empty($position)) {
        $errors[] = 'Position is required.';
    }
    
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            
            if ($useEmployees) {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO employees 
                        (employee_id, full_name, email, phone, department, position, salary, hire_date, 
                         shift, work_location, address, nid_number, emergency_contact, emergency_phone, status) 
                        VALUES (:employee_id, :full_name, :email, :phone, :department, :position, :salary, :hire_date,
                                :shift, :work_location, :address, :nid_number, :emergency_contact, :emergency_phone, :status)");
                    
                    $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_STR);
                    $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindValue(':phone', !empty($phone) ? $phone : null, PDO::PARAM_STR);
                    $stmt->bindParam(':department', $department, PDO::PARAM_STR);
                    $stmt->bindParam(':position', $position, PDO::PARAM_STR);
                    $stmt->bindValue(':salary', $salary, PDO::PARAM_STR);
                    $stmt->bindValue(':hire_date', !empty($hire_date) ? $hire_date : null, PDO::PARAM_STR);
                    $stmt->bindParam(':shift', $shift, PDO::PARAM_STR);
                    $stmt->bindValue(':work_location', !empty($work_location) ? $work_location : null, PDO::PARAM_STR);
                    $stmt->bindValue(':address', !empty($address) ? $address : null, PDO::PARAM_STR);
                    $stmt->bindValue(':nid_number', !empty($nid_number) ? $nid_number : null, PDO::PARAM_STR);
                    $stmt->bindValue(':emergency_contact', !empty($emergency_contact) ? $emergency_contact : null, PDO::PARAM_STR);
                    $stmt->bindValue(':emergency_phone', !empty($emergency_phone) ? $emergency_phone : null, PDO::PARAM_STR);
                    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                    
                    $stmt->execute();
                    $_SESSION['success_message'] = 'Employee added successfully!';
                    header('Location: /Student Attendance System/employees.php');
                    exit();
                    
                } elseif ($action === 'edit') {
                    $id = intval($_POST['id'] ?? 0);
                    
                    $stmt = $pdo->prepare("UPDATE employees SET 
                        employee_id = :employee_id, full_name = :full_name, email = :email, phone = :phone,
                        department = :department, position = :position, salary = :salary, hire_date = :hire_date,
                        shift = :shift, work_location = :work_location, address = :address, nid_number = :nid_number,
                        emergency_contact = :emergency_contact, emergency_phone = :emergency_phone, status = :status
                        WHERE id = :id");
                    
                    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt->bindParam(':employee_id', $employee_id, PDO::PARAM_STR);
                    $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindValue(':phone', !empty($phone) ? $phone : null, PDO::PARAM_STR);
                    $stmt->bindParam(':department', $department, PDO::PARAM_STR);
                    $stmt->bindParam(':position', $position, PDO::PARAM_STR);
                    $stmt->bindValue(':salary', $salary, PDO::PARAM_STR);
                    $stmt->bindValue(':hire_date', !empty($hire_date) ? $hire_date : null, PDO::PARAM_STR);
                    $stmt->bindParam(':shift', $shift, PDO::PARAM_STR);
                    $stmt->bindValue(':work_location', !empty($work_location) ? $work_location : null, PDO::PARAM_STR);
                    $stmt->bindValue(':address', !empty($address) ? $address : null, PDO::PARAM_STR);
                    $stmt->bindValue(':nid_number', !empty($nid_number) ? $nid_number : null, PDO::PARAM_STR);
                    $stmt->bindValue(':emergency_contact', !empty($emergency_contact) ? $emergency_contact : null, PDO::PARAM_STR);
                    $stmt->bindValue(':emergency_phone', !empty($emergency_phone) ? $emergency_phone : null, PDO::PARAM_STR);
                    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                    
                    $stmt->execute();
                    $_SESSION['success_message'] = 'Employee updated successfully!';
                    header('Location: /Student Attendance System/employees.php');
                    exit();
                }
            } else {
                // Fallback to students table
                $class_section = $department;
                if ($action === 'add') {
                    $stmt = $pdo->prepare("INSERT INTO students (student_id, full_name, email, class_section, phone) 
                                          VALUES (:student_id, :full_name, :email, :class_section, :phone)");
                    $stmt->bindParam(':student_id', $employee_id, PDO::PARAM_STR);
                    $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindParam(':class_section', $class_section, PDO::PARAM_STR);
                    $stmt->bindValue(':phone', !empty($phone) ? $phone : null, PDO::PARAM_STR);
                    $stmt->execute();
                    $_SESSION['success_message'] = 'Employee added successfully!';
                    header('Location: /Student Attendance System/employees.php');
                    exit();
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors[] = 'Employee ID or Email already exists.';
            } else {
                error_log("Employee Error: " . $e->getMessage());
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
        if ($useEmployees) {
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id = :id");
        } else {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
        }
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $_SESSION['success_message'] = 'Employee deleted successfully!';
        header('Location: /Student Attendance System/employees.php');
        exit();
    } catch (PDOException $e) {
        error_log("Delete Error: " . $e->getMessage());
        $_SESSION['error_message'] = 'Error deleting employee.';
        header('Location: /Student Attendance System/employees.php');
        exit();
    }
}

// Get employee for editing
$editEmployee = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    try {
        $pdo = getDBConnection();
        if ($useEmployees) {
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = :id");
        } else {
            $stmt = $pdo->prepare("SELECT *, student_id as employee_id, class_section as department, 'Employee' as position FROM students WHERE id = :id");
        }
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $editEmployee = $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Edit Error: " . $e->getMessage());
    }
}

// Get all employees
try {
    $pdo = getDBConnection();
    $search = $_GET['search'] ?? '';
    $deptFilter = $_GET['department'] ?? '';
    
    if ($useEmployees) {
        $query = "SELECT * FROM employees WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $query .= " AND (employee_id LIKE :search OR full_name LIKE :search OR email LIKE :search)";
            $params[':search'] = "%$search%";
        }
        if (!empty($deptFilter)) {
            $query .= " AND department = :dept";
            $params[':dept'] = $deptFilter;
        }
        
        $query .= " ORDER BY id DESC";
        $stmt = $pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    } else {
        if (!empty($search)) {
            $stmt = $pdo->prepare("SELECT *, student_id as employee_id, class_section as department, 'Employee' as position, 'active' as status FROM students WHERE student_id LIKE :search OR full_name LIKE :search OR email LIKE :search ORDER BY id DESC");
            $searchParam = "%$search%";
            $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
        } else {
            $stmt = $pdo->prepare("SELECT *, student_id as employee_id, class_section as department, 'Employee' as position, 'active' as status FROM students ORDER BY id DESC");
        }
    }
    
    $stmt->execute();
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch Error: " . $e->getMessage());
    $employees = [];
}

// Get departments
$departments = [];
try {
    $pdo = getDBConnection();
    if ($useEmployees) {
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
    <h2>Employees Management</h2>
    <a href="/Student Attendance System/employees.php" class="btn btn-primary">Add New Employee</a>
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
    <h3><?php echo $editEmployee ? 'Edit Employee' : 'Add New Employee'; ?></h3>
    
    <form method="POST" action="">
        <input type="hidden" name="action" value="<?php echo $editEmployee ? 'edit' : 'add'; ?>">
        <?php if ($editEmployee): ?>
            <input type="hidden" name="id" value="<?php echo $editEmployee['id']; ?>">
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="employee_id">Employee ID *</label>
                <input type="text" id="employee_id" name="employee_id" required
                       value="<?php echo htmlspecialchars($editEmployee['employee_id'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required
                       value="<?php echo htmlspecialchars($editEmployee['full_name'] ?? ''); ?>">
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required
                       value="<?php echo htmlspecialchars($editEmployee['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" placeholder="+250 XXX XXX XXX"
                       value="<?php echo htmlspecialchars($editEmployee['phone'] ?? ''); ?>">
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="department">Department *</label>
                <input type="text" id="department" name="department" required list="departments"
                       value="<?php echo htmlspecialchars($editEmployee['department'] ?? ''); ?>">
                <datalist id="departments">
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            
            <div class="form-group">
                <label for="position">Position / Job Title *</label>
                <input type="text" id="position" name="position" required
                       value="<?php echo htmlspecialchars($editEmployee['position'] ?? ''); ?>">
            </div>
        </div>
        
        <?php if ($useEmployees): ?>
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="salary">Salary (RWF)</label>
                <input type="number" id="salary" name="salary" step="0.01" min="0"
                       value="<?php echo $editEmployee['salary'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="hire_date">Hire Date</label>
                <input type="date" id="hire_date" name="hire_date"
                       value="<?php echo $editEmployee['hire_date'] ?? ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="shift">Shift</label>
                <select id="shift" name="shift">
                    <option value="morning" <?php echo ($editEmployee['shift'] ?? 'morning') == 'morning' ? 'selected' : ''; ?>>Morning</option>
                    <option value="afternoon" <?php echo ($editEmployee['shift'] ?? '') == 'afternoon' ? 'selected' : ''; ?>>Afternoon</option>
                    <option value="night" <?php echo ($editEmployee['shift'] ?? '') == 'night' ? 'selected' : ''; ?>>Night</option>
                    <option value="flexible" <?php echo ($editEmployee['shift'] ?? '') == 'flexible' ? 'selected' : ''; ?>>Flexible</option>
                </select>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="work_location">Work Location</label>
                <input type="text" id="work_location" name="work_location" placeholder="e.g., Kigali Office"
                       value="<?php echo htmlspecialchars($editEmployee['work_location'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" <?php echo ($editEmployee['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($editEmployee['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="suspended" <?php echo ($editEmployee['status'] ?? '') == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2" placeholder="Full address in Rwanda"><?php echo htmlspecialchars($editEmployee['address'] ?? ''); ?></textarea>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
            <div class="form-group">
                <label for="nid_number">National ID (NID) Number</label>
                <input type="text" id="nid_number" name="nid_number"
                       value="<?php echo htmlspecialchars($editEmployee['nid_number'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="emergency_contact">Emergency Contact Name</label>
                <input type="text" id="emergency_contact" name="emergency_contact"
                       value="<?php echo htmlspecialchars($editEmployee['emergency_contact'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="emergency_phone">Emergency Contact Phone</label>
            <input type="text" id="emergency_phone" name="emergency_phone" placeholder="+250 XXX XXX XXX"
                   value="<?php echo htmlspecialchars($editEmployee['emergency_phone'] ?? ''); ?>">
        </div>
        <?php endif; ?>
        
        <button type="submit" class="btn btn-primary">
            <?php echo $editEmployee ? 'Update Employee' : 'Add Employee'; ?>
        </button>
        <?php if ($editEmployee): ?>
            <a href="/Student Attendance System/employees.php" class="btn btn-secondary">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<!-- Employees List -->
<div class="table-container">
    <div class="search-filter">
        <form method="GET" action="" style="display: flex; gap: 1rem; width: 100%; flex-wrap: wrap;">
            <input type="text" name="search" placeholder="Search by ID, Name, or Email" 
                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" style="flex: 1;">
            <select name="department" style="padding: 0.5rem;">
                <option value="">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo htmlspecialchars($dept); ?>" 
                            <?php echo ($_GET['department'] ?? '') == $dept ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dept); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if (!empty($_GET['search']) || !empty($_GET['department'])): ?>
                <a href="/Student Attendance System/employees.php" class="btn btn-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    
    <h3>Employees List</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Employee ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Position</th>
                <?php if ($useEmployees): ?>
                    <th>Salary</th>
                    <th>Shift</th>
                    <th>Status</th>
                <?php else: ?>
                    <th>Phone</th>
                <?php endif; ?>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($employees)): ?>
                <tr>
                    <td colspan="<?php echo $useEmployees ? '10' : '7'; ?>" style="text-align: center; padding: 2rem;">No employees found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><?php echo $emp['id']; ?></td>
                        <td><?php echo htmlspecialchars($emp['employee_id']); ?></td>
                        <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                        <td><?php echo htmlspecialchars($emp['department']); ?></td>
                        <td><?php echo htmlspecialchars($emp['position'] ?? 'Employee'); ?></td>
                        <?php if ($useEmployees): ?>
                            <td><?php echo $emp['salary'] ? number_format($emp['salary'], 2) . ' RWF' : '-'; ?></td>
                            <td><?php echo ucfirst($emp['shift'] ?? 'morning'); ?></td>
                            <td>
                                <span style="padding: 0.25rem 0.5rem; border-radius: 4px; 
                                             background-color: <?php echo $emp['status'] == 'active' ? '#d4edda' : '#f8d7da'; ?>;
                                             color: <?php echo $emp['status'] == 'active' ? '#155724' : '#721c24'; ?>;">
                                    <?php echo ucfirst($emp['status'] ?? 'active'); ?>
                                </span>
                            </td>
                        <?php else: ?>
                            <td><?php echo htmlspecialchars($emp['phone'] ?? '-'); ?></td>
                        <?php endif; ?>
                        <td class="action-buttons">
                            <a href="/Student Attendance System/employees.php?edit=<?php echo $emp['id']; ?>" class="btn btn-success">Edit</a>
                            <a href="/Student Attendance System/employees.php?delete=<?php echo $emp['id']; ?>" 
                               class="btn btn-danger" 
                               onclick="return confirm('Are you sure you want to delete this employee?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>

