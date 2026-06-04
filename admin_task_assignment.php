<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch all employees with department names
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
try {
    $query = "SELECT e.*, d.name as department_name 
              FROM employees e 
              LEFT JOIN departments d ON e.department_id = d.id";

    if ($search !== '') {
        $safe = '%' . $conn->real_escape_string($search) . '%';
        $query .= " WHERE (e.first_name LIKE '{$safe}' OR e.last_name LIKE '{$safe}' OR CONCAT(e.first_name, ' ', e.last_name) LIKE '{$safe}')";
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
    <title>Task Assignment - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 18px 20px;
            text-align: left;
            border-bottom: 1px solid #edf2f7;
        }
        
        th {
            background: #f8fafc;
            font-weight: 700;
            color: #4a5568;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        tr:hover {
            background: #f7fafc;
        }

        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 14px;
        }

        .btn-assign { background: #1a73e8; color: white; }
        .btn-assign:hover { background: #1557b0; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(26, 115, 232, 0.3); }
        
        .btn-view { background: #edf2f7; color: #4a5568; }
        .btn-view:hover { background: #e2e8f0; }

        .search-form { display: flex; gap: 10px; align-items: center; }
        .search-input { 
            padding: 12px 16px; 
            border-radius: 10px; 
            border: 1px solid #e2e8f0; 
            min-width: 300px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .search-input:focus { border-color: #1a73e8; outline: none; }
        .search-btn { 
            padding: 12px 20px; 
            border-radius: 10px; 
            border: none; 
            background: #1a73e8; 
            color: #fff; 
            cursor: pointer;
            font-weight: 600;
        }

        
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 16px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 22px;
            color: #2d3436;
        }

        .close-modal {
            font-size: 24px;
            cursor: pointer;
            color: #a0aec0;
            transition: color 0.3s;
        }

        .close-modal:hover { color: #2d3436; }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4a5568;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 30px;
        }

        /* Toast styles */
        #toast {
            display: none;
            position: fixed;
            bottom: 30px;
            right: 30px;
            padding: 15px 25px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            z-index: 3000;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .toast-success { background: #48bb78; }
        .toast-error { background: #f56565; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-tasks"></i> Task Assignment</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin Panel</div>
                </div>
            </div>

            <div style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                <form class="search-form" method="GET" action="admin_task_assignment.php">
                    <input
                        type="text"
                        name="search"
                        class="search-input"
                        placeholder="Search employee by name..."
                        value="<?php echo htmlspecialchars($search ?? ''); ?>"
                    >
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if ($search !== ''): ?>
                        <a href="admin_task_assignment.php" style="color: #1a73e8; text-decoration: none; font-size: 14px;">Clear</a>
                    <?php endif; ?>
                </form>
                <div class="stats">
                    <span style="color: #64748b; font-size: 14px;">Total Employees: <strong><?php echo $result->num_rows; ?></strong></span>
                </div>
            </div>

            <div class="table-container">
                <?php if ($result && $result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Department</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($employee = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: #2d3748;"><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></div>
                                        <div style="font-size: 12px; color: #718096;"><?php echo htmlspecialchars($employee['email']); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                    <td>
                                        <span style="background: #ebf8ff; color: #2b6cb0; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                            <?php echo htmlspecialchars($employee['department_name'] ?: 'No Dept'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 10px;">
                                            <button onclick="openAssignModal(<?php echo $employee['id']; ?>, '<?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?>')" 
                                                    class="btn btn-assign">
                                                <i class="fas fa-plus-circle"></i> Assign Task
                                            </button>
                                            <a href="view_tasks.php?employee_id=<?php echo $employee['id']; ?>" class="btn btn-view" title="View existing tasks">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="padding: 50px; text-align: center; color: #718096;">
                        <i class="fas fa-user-slash" style="font-size: 48px; margin-bottom: 20px; opacity: 0.5;"></i>
                        <p>No employees found. Try a different search.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Assign Task Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Assign Task to <span id="targetEmployeeName"></span></h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form id="assignTaskForm">
                <input type="hidden" id="employee_id" name="employee_id">
                
                <div class="form-group">
                    <label for="task_description">Task Description</label>
                    <textarea class="form-control" id="task_description" name="task_description" placeholder="Enter task details..." required></textarea>
                </div>

                <div style="display: flex; gap: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label for="priority">Priority</label>
                        <select class="form-control" id="priority" name="priority">
                            <option value="Normal">Normal</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="due_date">Due Date</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-view" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-assign" id="submitBtn">Assign Task</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast"></div>

    <script>
        const modal = document.getElementById('assignModal');
        const form = document.getElementById('assignTaskForm');
        const toast = document.getElementById('toast');

        function openAssignModal(id, name) {
            document.getElementById('employee_id').value = id;
            document.getElementById('targetEmployeeName').textContent = name;
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
            form.reset();
        }

        function showToast(message, type) {
            toast.textContent = message;
            toast.className = type === 'success' ? 'toast-success' : 'toast-error';
            toast.style.display = 'block';
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }

        form.onsubmit = async (e) => {
            e.preventDefault();
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning...';

            const formData = new FormData(form);

            try {
                const response = await fetch('assign_task.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'success');
                    closeModal();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('An error occurred. Please try again.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Assign Task';
            }
        };

        // Close modal when clicking outside
        window.onclick = (event) => {
            if (event.target == modal) {
                closeModal();
            }
        };
    </script>
</body>
</html>
