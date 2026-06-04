<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$total_employees = $active_employees = $departments = 0;
$total_requests = $approved_requests = $pending_requests = $inactive_employees = 0;

// Fetch counts with error handling
try {
    // Total employees
    $result = $conn->query("SELECT COUNT(*) as count FROM employees WHERE (is_deleted IS NULL OR is_deleted != 'Y')");
    $total_employees = $result ? $result->fetch_assoc()['count'] : 0;

    // Departments
    $result = $conn->query("SELECT COUNT(*) as count FROM departments");
    $departments = $result ? $result->fetch_assoc()['count'] : 0;

    // Employees currently on leave
    $today = date('Y-m-d');
    $on_leave_employees = 0;
    $on_leave_query = "SELECT COUNT(DISTINCT employee_id) as count FROM leave_requests WHERE status = 'Approved' AND ? BETWEEN start_date AND end_date";
    if ($on_leave_stmt = $conn->prepare($on_leave_query)) {
        $on_leave_stmt->bind_param("s", $today);
        $on_leave_stmt->execute();
        $on_leave_result = $on_leave_stmt->get_result();
        $on_leave_employees = $on_leave_result->fetch_assoc()['count'] ?? 0;
        $on_leave_stmt->close();
    }

    // Fetch employees for table
    $employees_query = "SELECT e.*, d.name as dept_name,
                       COALESCE(lb.remaining_leaves, 0) as remaining_leaves,
                       COALESCE(lb.max_allowed_leaves, 0) as total_leaves_limit
                       FROM employees e 
                       LEFT JOIN departments d ON e.department_id = d.id 
                       LEFT JOIN leave_balances lb ON e.id = lb.employee_id
                       WHERE (e.is_deleted IS NULL OR e.is_deleted != 'Y')
                       ORDER BY e.id DESC LIMIT 5";
    $employees = $conn->query($employees_query);

} catch (Exception $e) {
    error_log($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Leave Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-left: 4px solid #007bff;
        }

        .stat-info h3 {
            font-size: 13px;
            color: #636e72;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .stat-info .number {
            font-size: 32px;
            font-weight: 700;
            color: #2d3436;
        }

        .stat-icon {
            font-size: 40px;
            color: #f1f2f6;
        }

        .management-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-header h2 {
            font-size: 18px;
            color: #2d3436;
            margin: 0;
            font-weight: 700;
        }

        .btn-add {
            background: #007bff;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .table-container th {
            color: #636e72;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            padding-bottom: 20px;
            border-bottom: 1px solid #f1f2f6;
        }

        .table-container td {
            padding: 20px 0;
            border-bottom: 1px solid #f1f2f6;
            vertical-align: middle;
        }

        .employee-info {
            display: flex;
            flex-direction: column;
        }

        .employee-name {
            font-weight: 600;
            color: #2d3436;
        }

        .employee-email {
            font-size: 12px;
            color: #b2bec3;
        }

        .dept-badge {
            background: #f1f2f6;
            color: #636e72;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 12px;
        }

        .leave-balance {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .dot {
            height: 8px;
            width: 8px;
            background-color: #007bff;
            border-radius: 50%;
            display: inline-block;
        }

        .action-link {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
            margin-right: 15px;
        }

        .history-link {
            color: #636e72;
            text-decoration: none;
            font-size: 14px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .user-meta {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .admin-tag {
            background: #007bff;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>Dashboard Overview</h1>
                <div class="user-meta">
                    <span>Welcome, <strong>Admin</strong></span>
                    <span class="admin-tag">Admin</span>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Total Employees</h3>
                        <p class="number"><?php echo $total_employees; ?></p>
                    </div>
                    <i class="fas fa-users stat-icon"></i>
                </div>

                <div class="stat-card" style="border-left-color: #2ed573;">
                    <div class="stat-info">
                        <h3>Departments</h3>
                        <p class="number"><?php echo $departments; ?></p>
                    </div>
                    <i class="fas fa-building stat-icon"></i>
                </div>

                <div class="stat-card" style="border-left-color: #eccc68;">
                    <div class="stat-info">
                        <h3>On Leave Today</h3>
                        <p class="number"><?php echo $on_leave_employees; ?></p>
                    </div>
                    <i class="fas fa-plane stat-icon"></i>
                </div>
            </div>

            <div class="management-section">
                <div class="section-header">
                    <h2>Recent Employees</h2>
                    <a href="add-employee.php" class="btn-add"><i class="fas fa-plus"></i> Add Employee</a>
                </div>

                <div class="table-container">
                    <table width="100%">
                        <thead>
                            <tr>
                                <th align="left">Employee</th>
                                <th align="left">Department</th>
                                <th align="left">Leave Balance</th>
                                <th align="left">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($employees && $employees->num_rows > 0): ?>
                                <?php while($employee = $employees->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="employee-info">
                                            <span class="employee-name"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></span>
                                            <span class="employee-email"><?php echo htmlspecialchars($employee['email']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="dept-badge"><?php echo htmlspecialchars($employee['dept_name'] ?? 'Design'); ?></span>
                                    </td>
                                    <td>
                                        <div class="leave-balance">
                                            <span class="dot"></span>
                                            <span><strong><?php echo $employee['remaining_leaves']; ?></strong> / <?php echo $employee['total_leaves_limit']; ?> Days left</span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="edit-employee.php?id=<?php echo $employee['id']; ?>" class="action-link">Edit</a>
                                        <a href="history.php?employee_id=<?php echo $employee['id']; ?>" class="history-link">History</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" align="center">No employees found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>