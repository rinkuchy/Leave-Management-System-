<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

// Fetch employee information
$employee_query = "SELECT e.*, d.name as dept_name 
                   FROM employees e 
                   LEFT JOIN departments d ON e.department_id = d.id 
                   WHERE e.id = ?";
$stmt = $conn->prepare($employee_query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$employee_result = $stmt->get_result();

if ($employee_result->num_rows === 0) {
    header("Location: profile.php");
    exit();
}

$employee = $employee_result->fetch_assoc();

// Fetch tasks for the employee
$tasks_query = "SELECT * FROM tasks WHERE employee_id = ? ORDER BY assigned_date DESC, created_at DESC";
$stmt = $conn->prepare($tasks_query);
$stmt->bind_param("i", $userId);
$stmt->execute();
$tasks_result = $stmt->get_result();
$tasks = [];
// --- Auto mark overdue tasks as incomplete if not completed ---
while ($row = $tasks_result->fetch_assoc()) {
    $due_date = isset($row['due_date']) ? strtotime($row['due_date']) : null;
    $today = strtotime('today');
    if ($due_date && $due_date < $today && $row['status'] !== 'Completed' && $row['status'] !== 'Incomplete') {
        // Mark as incomplete in DB and in memory
        $update_stmt = $conn->prepare("UPDATE tasks SET status = 'Incomplete' WHERE id = ? AND status != 'Completed' AND status != 'Incomplete'");
        $update_stmt->bind_param("i", $row['id']);
        $update_stmt->execute();
        $row['status'] = 'Incomplete';
    }
    $tasks[] = $row;
}
// --- End auto-incomplete ---
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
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
            color: #1e3a8a;
            font-size: 24px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            background-color: #1e3a8a;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background-color: #1e40af;
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }

        .back-btn i {
            margin-right: 8px;
        }

        .employee-info {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9fafb;
            border-radius: 8px;
        }

        .employee-info p {
            margin: 5px 0;
            color: #666;
        }

        .employee-info strong {
            color: #333;
        }

        .tasks-section h2 {
            color: #1e3a8a;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .task-card {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: box-shadow 0.3s ease;
        }

        .task-card:hover {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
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

        .status-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .status-btn {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            flex: 1;
        }

        .status-btn.completed-btn {
            background-color: #28a745;
            color: white;
        }

        .status-btn.completed-btn:hover {
            background-color: #218838;
        }

        .status-btn.incomplete-btn {
            background-color: #dc3545;
            color: white;
        }

        .status-btn.incomplete-btn:hover {
            background-color: #c82333;
        }

        .status-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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
            color: #1e3a8a;
            font-weight: 500;
        }

        .no-tasks {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-tasks i {
            font-size: 64px;
            margin-bottom: 20px;
            color: #ddd;
        }

        .no-tasks p {
            font-size: 18px;
        }

        .overdue {
            color: #dc3545 !important;
            font-weight: 600;
        }

        .priority-badge {
            font-size: 13px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            display: inline-block;
        }
        .priority-badge.urgent { background: #fee2e2; color: #991b1b; }
        .priority-badge.high { background: #ffedd5; color: #9a3412; }
        .priority-badge.normal { background: #f0fdf4; color: #166534; }
        .priority-badge.low { background: #f1f5f9; color: #475569; }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .task-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-tasks"></i> My Tasks</h1>
            <a href="profile.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Profile
            </a>
        </div>

        <div class="employee-info">
            <p><strong>Employee Name:</strong> <?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($employee['email']); ?></p>
            <p><strong>Department:</strong> <?php echo htmlspecialchars($employee['dept_name'] ?? 'Not Assigned'); ?></p>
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
                                        $is_overdue = ($due_date < $today && $task['status'] !== 'Completed');
                                        $date_class = $is_overdue ? 'overdue' : '';
                                        ?>
                                        <span class="<?php echo $date_class; ?>">
                                            <?php echo date('F d, Y', $due_date); ?>
                                            <?php if ($is_overdue): ?>
                                                <span style="color: #dc3545; font-size: 12px; margin-left: 5px;">(Overdue)</span>
                                            <?php endif; ?>
                                        </span>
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
                        <div class="status-actions">
                            <button class="status-btn completed-btn" 
                                    onclick="updateTaskStatus(<?php echo $task['id']; ?>, 'Completed')"
                                    <?php echo (in_array($task['status'], ['Completed','Incomplete'])) ? 'disabled' : ''; ?>><!-- lock button -->
                                <i class="fas fa-check-circle"></i> Mark as Completed
                            </button>
                            <button class="status-btn incomplete-btn" 
                                    onclick="updateTaskStatus(<?php echo $task['id']; ?>, 'Incomplete')"
                                    <?php echo (in_array($task['status'], ['Incomplete','Completed'])) ? 'disabled' : ''; ?>><!-- lock button -->
                                <i class="fas fa-times-circle"></i> Mark as Incomplete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-tasks">
                    <i class="fas fa-clipboard-list"></i>
                    <p>No tasks assigned to you yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function updateTaskStatus(taskId, status) {
        if (!confirm('Are you sure you want to mark this task as ' + status + '?')) {
            return;
        }

        const formData = new FormData();
        formData.append('task_id', taskId);
        formData.append('status', status);
        formData.append('action', 'update_status');

        fetch('update_task_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Task status updated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to update task status'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the task status');
        });
    }
    </script>
</body>
</html>

