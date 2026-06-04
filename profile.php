<?php
session_start();
require_once 'config.php';

if (isset($db_error) && $db_error) {
    die("<div style='color:red; padding:20px; border:1px solid red; margin:20px; font-family:sans-serif; background:white; border-radius:10px;'>
            <h3>Database Connection Error</h3>
            <p>$db_error</p>
            <p>Please ensure MySQL is running in XAMPP and refresh the page.</p>
            <a href='index.php' style='color:#007bff;'>Go back to Home</a>
         </div>");
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$sql = "SELECT employees.*, departments.name AS department_name 
        FROM employees 
        LEFT JOIN departments ON employees.department_id = departments.id 
        WHERE employees.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();

// Get initials for avatar
$initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));

// Create tasks table if it doesn't exist
$create_tasks_table = "CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    task_description TEXT NOT NULL,
    assigned_date DATE NOT NULL,
    due_date DATE,
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
)";
$conn->query($create_tasks_table);

// Fetch task count for the user (Pending and Incomplete tasks)
$task_count_query = "SELECT COUNT(*) as task_count FROM tasks WHERE employee_id = ? AND (status = 'Pending' OR status = 'Incomplete')";
$task_stmt = $conn->prepare($task_count_query);
$task_stmt->bind_param("i", $userId);
$task_stmt->execute();
$task_result = $task_stmt->get_result();
$task_count = $task_result->fetch_assoc()['task_count'] ?? 0;

// Check for leave completion notification
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$leave_notif_query = "SELECT id FROM leave_requests 
                     WHERE employee_id = ? 
                     AND status = 'Approved' 
                     AND leave_days > 5 
                     AND end_date = ?";
$notif_stmt = $conn->prepare($leave_notif_query);
$notif_stmt->bind_param("is", $userId, $tomorrow);
$notif_stmt->execute();
$show_leave_notif = $notif_stmt->get_result()->num_rows > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .profile-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            width: 100%;
            padding: 40px;
        }

        .header-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #1e3a8a;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            font-weight: bold;
            margin: 0 auto 15px;
        }

        .welcome-text {
            font-size: 28px;
            font-weight: 600;
            color: #1e3a8a;
            margin-bottom: 8px;
        }

        .role-text {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .divider {
            height: 1px;
            background-color: #e5e7eb;
            margin: 25px 0;
        }

        .leave-notification {
            background: linear-gradient(135deg, #4f46e5, #3b82f6);
            color: white;
            padding: 16px 24px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 16px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
            border-left: 5px solid #ffffff;
            animation: slideIn 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .leave-notification i {
            font-size: 20px;
        }

        @keyframes slideIn {
            from { 
                transform: translateY(-20px); 
                opacity: 0;
            }
            to { 
                transform: translateY(0); 
                opacity: 1;
            }
        }

        .info-section {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            margin-bottom: 25px;
        }

        .info-block h3 {
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            font-size: 14px;
            color: #6b7280;
        }

        .contact-item i {
            color: #6b7280;
            width: 20px;
        }

        .quick-actions h3 {
            font-size: 14px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 15px;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 12px;
            color: #374151;
            background-color: #f3f4f6;
            min-height: 80px;
        }

        .action-btn:hover {
            background-color: #e5e7eb;
            transform: translateY(-2px);
        }

        .action-btn.primary {
            background-color: #1e3a8a;
            color: white;
        }

        .action-btn.primary:hover {
            background-color: #1e40af;
        }

        .action-btn i {
            font-size: 20px;
            margin-bottom: 8px;
        }

        .action-btn.logout {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .action-btn.logout:hover {
            background-color: #fecaca;
        }

        .task-badge {
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            margin-top: 5px;
            margin-left: 5px;
        }

        @media (max-width: 768px) {
            .info-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .profile-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="profile-card">
        <!-- Header Section -->
        <div class="header-section">
            <div class="avatar">
                <?php echo htmlspecialchars($initials); ?>
            </div>
            <h1 class="welcome-text">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
            <p class="role-text">
                <?php echo htmlspecialchars($user['position'] ?? 'Employee'); ?> | 
                <?php echo htmlspecialchars($user['department_name'] ?? 'Not Assigned'); ?> Department
            </p>
        </div>

        <?php if ($show_leave_notif): ?>
            <div class="leave-notification">
                <i class="fas fa-calendar-check"></i>
                <div class="notification-content">
                    Your leave will be finished tomorrow
                </div>
            </div>
        <?php endif; ?>

        <div class="divider"></div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-block">
                <h3>Contact Info</h3>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <span><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <span><?php echo htmlspecialchars($user['phone']); ?></span>
                </div>
            </div>
        </div>

        <div class="divider"></div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h3>Quick Actions</h3>
            <div class="actions-grid">
                <a href="employee_tasks.php" class="action-btn primary">
                    <i class="fas fa-list"></i>
                    <span>Tasks to Do</span>
                    <?php if ($task_count > 0): ?>
                        <span class="task-badge"><?php echo $task_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="attendanceemp.php" class="action-btn">
                    <i class="fas fa-external-link-alt"></i>
                    <span>Attendance</span>
                </a>
                <a href="update-p.php" class="action-btn">
                    <i class="fas fa-cog"></i>
                    <span>Update</>
                </a>
                <a href="leave-application.php" class="action-btn">
                    <i class="fas fa-file-alt"></i>
                    <span>Apply for Leave</span>
                </a>
                <a href="leave history.php" class="action-btn">
                    <i class="fas fa-info-circle"></i>
                    <span>Leave History</span>
                </a>
                <a href="logout.php" class="action-btn logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
