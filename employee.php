<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Handle employee deletion
if (isset($_POST['delete_employee'])) {
    $id = (int)$_POST['employee_id'];
    $conn->begin_transaction();
    try {
        // Delete related leave balances first
        $stmt_lb = $conn->prepare("DELETE FROM leave_balances WHERE employee_id = ?");
        $stmt_lb->bind_param("i", $id);
        $stmt_lb->execute();
        $stmt_lb->close();

        // Delete from employees table
        $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $conn->commit();
            $_SESSION['success'] = "Employee removed successfully!";
        } else {
            throw new Exception("Error deleting employee: " . $stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header("Location: employee.php");
    exit();
}

// Fetch all employees with department names (optionally filtered by search)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
try {
    $query = "SELECT e.*, d.name as department_name 
              FROM employees e 
              LEFT JOIN departments d ON e.department_id = d.id";

    if ($search !== '') {
        $safe = '%' . $conn->real_escape_string($search) . '%';
        $query .= " AND (e.first_name LIKE '{$safe}' OR e.last_name LIKE '{$safe}' OR CONCAT(e.first_name, ' ', e.last_name) LIKE '{$safe}')";
    }

    $query .= " ORDER BY e.id DESC";

    $result = $conn->query($query);
    if (!$result) {
        throw new Exception("Error fetching employees: " . $conn->error);
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching employees: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<style>
    /* Base Styles - Keeping some table-specific styles */
    .table-container {
        background: white;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        margin-top: 20px;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    th {
        background: #f8f9fa;
        font-weight: 600;
        color: #1c1e21;
    }
    
    tr:hover {
        background: #f1f1f1;
    }

    .btn {
        padding: 10px 15px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.3s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-primary { background: #1a73e8; color: white; }
    .btn-edit { background: #fff3e0; color: #ef6c00; }
    .btn-danger { background: #ffebee; color: #c62828; }
    .btn-secondary { background: #6c757d; color: white; margin-top: 20px; }

    .search-form { display: flex; gap: 8px; align-items: center; }
    .search-input { padding: 8px 10px; border-radius: 5px; border: 1px solid #d0d7de; min-width: 220px; }
    .search-btn { padding: 8px 14px; border-radius: 5px; border: none; background: #1a73e8; color: #fff; cursor: pointer; }

    .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
    .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
</style>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Employee Management</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                <form class="search-form" method="GET" action="employee.php">
                    <input
                        type="text"
                        name="search"
                        class="search-input"
                        placeholder="Search employee ..."
                        value="<?php echo htmlspecialchars($search ?? ''); ?>"
                    >
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </form>
                <a href="add-employee.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add New Employee
                </a>
            </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Position</th>
                            <th>Department</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($employee = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($employee['id']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($employee['email']); ?></td>
                                <td><?php echo htmlspecialchars($employee['phone']); ?></td>
                                <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                <td><?php echo htmlspecialchars($employee['department_name']); ?></td>
<td class="actions">
    <a href="edit-employee.php?id=<?php echo $employee['id']; ?>" 
       class="btn btn-edit" title="Edit">
        <i class="fas fa-edit"></i>
    </a>
    <button onclick="deleteEmployee(<?php echo $employee['id']; ?>, '<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>')" 
            class="btn btn-danger" title="Delete">
        <i class="fas fa-trash"></i>
    </button>
    <a href="history.php?employee_id=<?php echo $employee['id']; ?>" class="btn btn-info" title="History">
        <i class="fas fa-history"></i>
    </a>
</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-users"></i>
                    <p>No employees found</p>
                    <a href="add-employee.php" class="btn btn-primary">Add Employee</a>
                </div>
            <?php endif; ?>
            </div> <!-- end table-container -->
        </div> <!-- end main-content -->
    </div> <!-- end container -->
    <script>
    function deleteEmployee(id, name) {
        if (confirm(`Are you sure you want to delete ${name}?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'employee.php';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'employee_id';
            idInput.value = id;

            const submitInput = document.createElement('input');
            submitInput.type = 'hidden';
            submitInput.name = 'delete_employee';
            submitInput.value = '1';

            form.appendChild(idInput);
            form.appendChild(submitInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>
</html>
