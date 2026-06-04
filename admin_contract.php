<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Create employee_contracts table if it doesn't exist
$create_contracts_table = "CREATE TABLE IF NOT EXISTS employee_contracts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    contract_type VARCHAR(50) NOT NULL,
    work_type VARCHAR(50) NOT NULL,
    start_date DATE NOT NULL,
    contract_duration VARCHAR(50),
    salary DECIMAL(10, 2) NOT NULL,
    working_hours VARCHAR(100),
    responsibilities TEXT,
    termination_terms TEXT,
    status VARCHAR(50) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
)";
$conn->query($create_contracts_table);

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
            $employee_id = intval($_POST['employee_id']);
            $contract_type = trim($_POST['contract_type']);
            $work_type = trim($_POST['work_type']);
            $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
            $contract_duration = trim($_POST['contract_duration'] ?? '');
            $salary = !empty($_POST['salary']) ? floatval($_POST['salary']) : 0;
            $working_hours = trim($_POST['working_hours'] ?? '');
            $responsibilities = trim($_POST['responsibilities'] ?? '');
            $termination_terms = trim($_POST['termination_terms'] ?? '');
            $status = trim($_POST['status'] ?? 'Active');
            
            if ($_POST['action'] === 'add') {
                $stmt = $conn->prepare("INSERT INTO employee_contracts (employee_id, contract_type, work_type, start_date, contract_duration, salary, working_hours, responsibilities, termination_terms, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssdssss", $employee_id, $contract_type, $work_type, $start_date, $contract_duration, $salary, $working_hours, $responsibilities, $termination_terms, $status);
                if ($stmt->execute()) {
                    $message = "Employee contract added successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error adding contract: " . $conn->error;
                    $message_type = "error";
                }
            } else {
                $id = intval($_POST['contract_id']);
                $stmt = $conn->prepare("UPDATE employee_contracts SET employee_id=?, contract_type=?, work_type=?, start_date=?, contract_duration=?, salary=?, working_hours=?, responsibilities=?, termination_terms=?, status=? WHERE id=?");
if (!$stmt) {
    die('<b>SQL Prepare Failed (UPDATE):</b> ' . $conn->error);
}
$stmt->bind_param("issssdssssi", $employee_id, $contract_type, $work_type, $start_date, $contract_duration, $salary, $working_hours, $responsibilities, $termination_terms, $status, $id);
                if ($stmt->execute()) {
                    $message = "Contract updated successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error updating contract: " . $conn->error;
                    $message_type = "error";
                }
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'delete') {
            $id = intval($_POST['contract_id']);
            $stmt = $conn->prepare("DELETE FROM employee_contracts WHERE id = ?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = "Contract deleted successfully!";
                $message_type = "success";
            } else {
                $message = "Error deleting contract: " . $conn->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
}

// Determine if admin is managing a single employee
$filtered_employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$contracts = [];
if ($filtered_employee_id) {
    $contracts_query = "SELECT ec.*, e.first_name, e.last_name, e.email, e.position, d.name as department_name 
                        FROM employee_contracts ec 
                        LEFT JOIN employees e ON ec.employee_id = e.id 
                        LEFT JOIN departments d ON e.department_id = d.id 
                        WHERE ec.employee_id = ?
                        ORDER BY ec.created_at DESC";
    if ($stmt = $conn->prepare($contracts_query)) {
        $stmt->bind_param('i', $filtered_employee_id);
        $stmt->execute();
        $contracts_result = $stmt->get_result();
        while ($row = $contracts_result->fetch_assoc()) {
            $contracts[] = $row;
        }
        $stmt->close();
    }
} else {
    $contracts_query = "SELECT ec.*, e.first_name, e.last_name, e.email, e.position, d.name as department_name 
                        FROM employee_contracts ec 
                        LEFT JOIN employees e ON ec.employee_id = e.id 
                        LEFT JOIN departments d ON e.department_id = d.id 
                        ORDER BY ec.created_at DESC";
    $contracts_result = $conn->query($contracts_query);
    if ($contracts_result) {
        while ($row = $contracts_result->fetch_assoc()) {
            $contracts[] = $row;
        }
    }
}
// Fetch all employees for dropdown
$employees_query = "SELECT id, first_name, last_name, email FROM employees WHERE is_deleted != 'Y' AND status = 'Active' ORDER BY first_name, last_name";
$employees_result = $conn->query($employees_query);
$employees = [];
if ($employees_result) {
    while ($row = $employees_result->fetch_assoc()) {
        $employees[] = $row;
    }
}

// Get contract for editing
$edit_contract = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_stmt = $conn->prepare("SELECT * FROM employee_contracts WHERE id = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    if ($edit_result->num_rows > 0) {
        $edit_contract = $edit_result->fetch_assoc();
    }
    $edit_stmt->close();
}

// Format currency
function formatCurrency($amount) {
    return number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Contracts Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f4f4;
        }

        .container {
            display: flex;
        }

        .sidebar {
            width: 250px;
            background-color: #007bff;
            color: white;
            padding: 20px;
            height: 100vh;
            position: fixed;
        }

        .sidebar .logo {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .sidebar .logo i {
            font-size: 24px;
            margin-right: 10px;
        }

        .sidebar nav a {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar nav a:hover,
        .sidebar nav a.active {
            background-color: #0056b3;
        }

        .main-content {
            flex: 1;
            padding: 20px;
            margin-left: 250px;
            background-color: #ffffff;
            min-height: 100vh;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            margin: 0;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .admin-badge {
            background-color: #007bff;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            margin-left: 10px;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .btn {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .btn-success {
            background-color: #28a745;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-danger {
            background-color: #dc3545;
        }

        .btn-danger:hover {
            background-color: #c82333;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 2% auto;
            padding: 25px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 90%;
            max-width: 700px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .table-container {
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f0f2f5;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-expired {
            background-color: #fff3cd;
            color: #856404;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <i class="fas fa-users-cog"></i>
                <span>Dashboard Panel</span>
            </div>
            <nav>
                <a href="a-dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="employee.php">
                    <i class="fas fa-users"></i>
                    <span>Employees</span>
                </a>
                <a href="departments.php">
                    <i class="fas fa-building"></i>
                    <span>Departments</span>
                </a>
                <a href="attendance.php">
                    <i class="fas fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
                <a href="leave-request.php">
                    <i class="fas fa-paper-plane"></i>
                    <span>Leave Request</span>
                </a>
                <a href="reports.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
                
                <a href="admin_contract.php" class="active">
                    <i class="fas fa-user-tie"></i>
                    <span>Employee Contracts</span>
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-user-tie"></i> Employee Contracts Management</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <h2>Employee Contracts</h2>
                <button class="btn btn-success" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add New Contract
                </button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Contract Type</th>
                            <th>Work Type</th>
                            <th>Salary</th>
                            <th>Start Date</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($contracts) > 0): ?>
                            <?php foreach ($contracts as $contract): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars(($contract['first_name'] ?? '') . ' ' . ($contract['last_name'] ?? '')); ?></strong></td>
                                    <td><?php echo htmlspecialchars($contract['email'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($contract['department_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($contract['contract_type']); ?></td>
                                    <td><?php echo htmlspecialchars($contract['work_type']); ?></td>
                                    <td><strong>NPR <?php echo formatCurrency($contract['salary']); ?></strong></td>
                                    <td><?php echo $contract['start_date'] ? date('Y-m-d', strtotime($contract['start_date'])) : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($contract['contract_duration'] ?? '-'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower($contract['status']); ?>">
                                            <?php echo htmlspecialchars($contract['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $contract['id']; ?>" class="btn btn-sm">Edit</a>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this contract?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="contract_id" value="<?php echo $contract['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 40px; color: #999;">
                                    No employee contracts found. Click "Add New Contract" to create one.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Contract Modal -->
    <div id="contractModal" class="modal" style="<?php echo $edit_contract ? 'display:block;' : ''; ?>">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2><?php echo $edit_contract ? 'Edit Employee Contract' : 'Add New Employee Contract'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_contract ? 'edit' : 'add'; ?>">
                <?php if ($edit_contract): ?>
                    <input type="hidden" name="contract_id" value="<?php echo $edit_contract['id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Employee *</label>
                    <?php if ($filtered_employee_id): ?>
    <select name="employee_id" required readonly disabled>
        <?php foreach ($employees as $emp): ?>
            <?php if ($emp['id'] == $filtered_employee_id): ?>
                <option value="<?php echo $emp['id']; ?>" selected>
                    <?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name'] . ' (' . $emp['email'] . ')'); ?>
                </option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
    <input type="hidden" name="employee_id" value="<?php echo $filtered_employee_id; ?>">
<?php else: ?>
    <select name="employee_id" required>
        <option value="">Select Employee</option>
        <?php foreach ($employees as $emp): ?>
            <option value="<?php echo $emp['id']; ?>"
                <?php echo ($edit_contract && $edit_contract['employee_id'] == $emp['id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name'] . ' (' . $emp['email'] . ')'); ?>
            </option>
        <?php endforeach; ?>
    </select>
<?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Contract Type *</label>
                    <select name="contract_type" required>
                        <option value="Permanent" <?php echo (($edit_contract['contract_type'] ?? '') === 'Permanent') ? 'selected' : ''; ?>>Permanent</option>
                        <option value="Temporary" <?php echo (($edit_contract['contract_type'] ?? '') === 'Temporary') ? 'selected' : ''; ?>>Temporary</option>
                        <option value="Intern" <?php echo (($edit_contract['contract_type'] ?? '') === 'Intern') ? 'selected' : ''; ?>>Intern</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Work Type *</label>
                    <select name="work_type" required>
                        <option value="Full-time" <?php echo (($edit_contract['work_type'] ?? '') === 'Full-time') ? 'selected' : ''; ?>>Full-time</option>
                        <option value="Part-time" <?php echo (($edit_contract['work_type'] ?? '') === 'Part-time') ? 'selected' : ''; ?>>Part-time</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Start Date *</label>
                    <input type="date" name="start_date" required value="<?php echo $edit_contract['start_date'] ?? ''; ?>">
                </div>

                <div class="form-group">
    <label>Contract Duration *</label>
    <select name="contract_duration" required>
        <option value="">Select duration</option>
        <option value="3 months" <?php echo (($edit_contract['contract_duration'] ?? '') === '3 months') ? 'selected' : ''; ?>>3 months</option>
        <option value="6 months" <?php echo (($edit_contract['contract_duration'] ?? '') === '6 months') ? 'selected' : ''; ?>>6 months</option>
        <option value="1 year" <?php echo (($edit_contract['contract_duration'] ?? '') === '1 year') ? 'selected' : ''; ?>>1 year</option>
        <option value="2 years" <?php echo (($edit_contract['contract_duration'] ?? '') === '2 years') ? 'selected' : ''; ?>>2 years</option>
    </select>
</div>

                <div class="form-group">
                    <label>Salary (NPR) *</label>
                    <input type="number" name="salary" step="0.01" min="0" required value="<?php echo $edit_contract['salary'] ?? ''; ?>" placeholder="Enter salary amount">
                </div>

                <div class="form-group">
                    <label>Working Hours</label>
                    <input type="text" name="working_hours" value="<?php echo htmlspecialchars($edit_contract['working_hours'] ?? ''); ?>" placeholder="e.g., 9 AM - 5 PM">
                </div>

                <div class="form-group">
                    <label>Responsibilities</label>
                    <textarea name="responsibilities" placeholder="Enter employee responsibilities"><?php echo htmlspecialchars($edit_contract['responsibilities'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Termination Terms</label>
                    <textarea name="termination_terms" placeholder="Enter termination terms and conditions"><?php echo htmlspecialchars($edit_contract['termination_terms'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="Active" <?php echo (($edit_contract['status'] ?? 'Active') === 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo (($edit_contract['status'] ?? '') === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Expired" <?php echo (($edit_contract['status'] ?? '') === 'Expired') ? 'selected' : ''; ?>>Expired</option>
                    </select>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-success"><?php echo $edit_contract ? 'Update Contract' : 'Create Contract'; ?></button>
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('contractModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('contractModal').style.display = 'none';
            window.location.href = 'admin_contract.php';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('contractModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
