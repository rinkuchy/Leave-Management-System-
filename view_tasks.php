<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Get employee ID
$employee_id = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;

if ($employee_id <= 0) {
    header("Location: a-dashboard.php");
    exit();
}

// Fetch employee information
$employee_query = "SELECT e.*, d.name as dept_name 
                   FROM employees e 
                   LEFT JOIN departments d ON e.department_id = d.id 
                   WHERE e.id = ?";
$stmt = $conn->prepare($employee_query);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$employee_result = $stmt->get_result();

if ($employee_result->num_rows === 0) {
    header("Location: a-dashboard.php");
    exit();
}

$employee = $employee_result->fetch_assoc();

// Fetch tasks for the employee
$tasks_query = "SELECT * FROM tasks WHERE employee_id = ? ORDER BY assigned_date DESC, created_at DESC";
$stmt = $conn->prepare($tasks_query);
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$tasks_result = $stmt->get_result();
$tasks = [];
while ($row = $tasks_result->fetch_assoc()) {
    $tasks[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Tasks - <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e5e7eb;
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .back-btn {
            display: inline-block;
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
        }

        .back-btn:hover {
            background-color: #5a6268;
            color: white;
            text-decoration: none;
        }

        .back-btn i {
            margin-right: 5px;
        }

        .tasks-section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .task-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .task-description {
            flex: 1;
            color: #333;
            font-size: 16px;
            line-height: 1.6;
        }

        .task-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .task-status.pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .task-status.completed {
            background-color: #d4edda;
            color: #155724;
        }

        .task-status.in-progress {
            background-color: #cfe2ff;
            color: #084298;
        }

        .task-status.incomplete {
            background-color: #f8d7da;
            color: #721c24;
        }

        .task-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .task-detail-item {
            display: flex;
            flex-direction: column;
        }

        .task-detail-item label {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .task-detail-item span {
            font-size: 14px;
            color: #333;
        }

        .task-detail-item .date-value {
            color: #007bff;
            font-weight: 500;
        }

        .no-tasks {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .no-tasks i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
        }

        .no-tasks p {
            font-size: 16px;
        }

        .priority-badge {
            font-size: 13px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .priority-badge.urgent { background: #fee2e2; color: #991b1b; }
        .priority-badge.high { background: #ffedd5; color: #9a3412; }
        .priority-badge.normal { background: #f0fdf4; color: #166534; }
        .priority-badge.low { background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-tasks"></i> Employee Tasks</h1>
            <a href="a-dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="tasks-section">
            <h2>Assigned Tasks</h2>
            
            <?php if (count($tasks) > 0): ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-card">
                        <div class="task-header">
                            <div class="task-description">
                                <?php echo nl2br(htmlspecialchars($task['task_description'])); ?>
                            </div>
                            <span class="task-status <?php 
                                $display_status = $task['status'];
                                $status_class = strtolower($task['status']);
                                if ($display_status == 'Pending') {
                                    $display_status = 'Incomplete';
                                    $status_class = 'incomplete';
                                }
                                echo $status_class; 
                            ?>">
                                <?php 
                                $display_status = $task['status'];
                                if ($display_status == 'Pending') {
                                    $display_status = 'Incomplete';
                                }
                                echo htmlspecialchars($display_status); 
                                ?>
                            </span>
                        </div>
                        <div class="task-details">
                            <div class="task-detail-item">
                                <label><i class="fas fa-calendar-plus"></i> Assigned Date</label>
                                <span class="date-value"><?php echo date('F d, Y', strtotime($task['assigned_date'])); ?></span>
                            </div>
                            <?php if ($task['due_date']): ?>
                                <div class="task-detail-item">
                                    <label><i class="fas fa-calendar-times"></i> Due Date</label>
                                    <span class="date-value">
                                        <?php 
                                        $due_date = strtotime($task['due_date']);
                                        $today = strtotime('today');
                                        $date_class = ($due_date < $today && $task['status'] !== 'Completed') ? 'style="color: #dc3545; font-weight: 600;"' : '';
                                        echo '<span ' . $date_class . '>' . date('F d, Y', $due_date) . '</span>';
                                        if ($due_date < $today && $task['status'] !== 'Completed') {
                                            echo ' <span style="color: #dc3545; font-size: 12px;">(Overdue)</span>';
                                        }
                                        ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="task-detail-item">
                                    <label><i class="fas fa-calendar-times"></i> Due Date</label>
                                    <span style="color: #999;">Not set</span>
                                </div>
                            <?php endif; ?>
                            <div class="task-detail-item">
                                <label><i class="fas fa-flag"></i> Priority</label>
                                <span class="priority-badge <?php echo strtolower($task['priority'] ?? 'Normal'); ?>">
                                    <?php echo htmlspecialchars($task['priority'] ?? 'Normal'); ?>
                                </span>
                            </div>
                            <div class="task-detail-item">
                                <label><i class="fas fa-clock"></i> Created At</label>
                                <span><?php echo date('F d, Y h:i A', strtotime($task['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-tasks">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No tasks assigned to this employee yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

