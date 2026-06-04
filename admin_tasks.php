<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// Restrict to admins
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Optional search by employee name
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch tasks with employee info
$tasks_sql = "
    SELECT 
        t.id, 
        t.task_description, 
        t.assigned_date, 
        t.due_date, 
        t.status, 
        t.priority,
        CONCAT(COALESCE(e.first_name, ''), ' ', COALESCE(e.last_name, '')) AS employee_name,
        e.email,
        e.id AS employee_id
    FROM tasks t
    INNER JOIN employees e ON t.employee_id = e.id
    WHERE 1=1
";

if ($search !== '') {
    $safe = '%' . $conn->real_escape_string($search) . '%';
    $tasks_sql .= " AND (e.first_name LIKE '{$safe}' OR e.last_name LIKE '{$safe}' OR CONCAT(e.first_name, ' ', e.last_name) LIKE '{$safe}')";
}

$tasks_sql .= "
    ORDER BY 
        t.due_date IS NULL ASC,
        t.due_date ASC,
        t.id DESC
";

$tasks_result = $conn->query($tasks_sql);
$tasks = $tasks_result ? $tasks_result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Employee Tasks - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .tasks-container {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            margin-top: 20px;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        .search-form {
            display: flex;
            gap: 10px;
        }
        .search-input {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            min-width: 250px;
        }
        .btn-search {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
        }
        th {
            text-align: left;
            padding: 15px;
            color: #636e72;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
        }
        td {
            padding: 15px;
            background: #fcfcfc;
            border-top: 1px solid #f1f2f6;
            border-bottom: 1px solid #f1f2f6;
        }
        td:first-child { border-left: 1px solid #f1f2f6; border-radius: 12px 0 0 12px; }
        td:last-child { border-right: 1px solid #f1f2f6; border-radius: 0 12px 12px 0; }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-completed { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-incomplete { background: #f8d7da; color: #721c24; }
        
        .priority-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .priority-high { background: #ff4757; }
        .priority-normal { background: #ffa502; }
        .priority-low { background: #2ed573; }
        
        .btn-view {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>

        <div class="main-content">
            <div class="header">
                <h1>Employee Tasks</h1>
                <div class="user-info">
                    <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong></span>
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <div class="tasks-container">
                <div class="header-actions">
                    <form class="search-form" method="GET">
                        <input type="text" name="search" class="search-input" placeholder="Search employee..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                        <?php if($search): ?>
                            <a href="admin_tasks.php" class="btn-search" style="background:#6c757d; text-decoration:none;">Clear</a>
                        <?php endif; ?>
                    </form>
                    <a href="admin_task_assignment.php" class="btn-search" style="background:#28a745; text-decoration:none;">
                        <i class="fas fa-plus"></i> Assign New Task
                    </a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Task Description</th>
                            <th>Due Date</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($tasks)): ?>
                            <tr><td colspan="6" style="text-align:center; padding:40px;">No tasks found.</td></tr>
                        <?php else: ?>
                            <?php foreach($tasks as $task): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($task['employee_name']); ?></strong><br>
                                        <small style="color:#636e72;"><?php echo htmlspecialchars($task['email']); ?></small>
                                    </td>
                                    <td><?php echo nl2br(htmlspecialchars(substr($task['task_description'], 0, 50))); ?><?php echo strlen($task['task_description']) > 50 ? '...' : ''; ?></td>
                                    <td>
                                        <?php if($task['due_date']): ?>
                                            <span style="<?php echo (strtotime($task['due_date']) < time() && $task['status'] != 'Completed') ? 'color:#ff4757; font-weight:bold;' : ''; ?>">
                                                <?php echo date('M d, Y', strtotime($task['due_date'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#ccc;">No deadline</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $p = strtolower($task['priority'] ?? 'normal');
                                        $p_class = 'priority-' . $p;
                                        ?>
                                        <span class="priority-dot <?php echo $p_class; ?>"></span>
                                        <?php echo ucfirst($p); ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $s = strtolower($task['status']);
                                        if($s == 'pending') $s_class = 'status-pending';
                                        elseif($s == 'completed') $s_class = 'status-completed';
                                        else $s_class = 'status-incomplete';
                                        ?>
                                        <span class="status-badge <?php echo $s_class; ?>"><?php echo htmlspecialchars($task['status']); ?></span>
                                    </td>
                                    <td>
                                        <a href="view_tasks.php?employee_id=<?php echo $task['employee_id']; ?>" class="btn-view">Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

