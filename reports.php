<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$total_employees = $active_employees = $departments = 0;
$total_tasks = $completed_tasks = $incomplete_tasks = $inactive_employees = 0;

// Fetch counts with error handling
try {
    // Total employees
    $result = $conn->query("SELECT COUNT(*) as count FROM employees WHERE is_deleted != 'Y'");
    if ($result === false) {
        throw new Exception("Error counting employees: " . $conn->error);
    }
    $total_employees = $result->fetch_assoc()['count'];

    // Departments
    $result = $conn->query("SELECT COUNT(*) as count FROM departments");
    if ($result === false) {
        throw new Exception("Error counting departments: " . $conn->error);
    }
    $departments = $result->fetch_assoc()['count'];

    // Reports Data
    // Total tasks
    $result = $conn->query("SELECT COUNT(*) as count FROM tasks");
    $total_tasks = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Completed tasks
    $result = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'");
    $completed_tasks = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Incomplete tasks
    $result = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending' OR status = 'Incomplete'");
    $incomplete_tasks = $result ? $result->fetch_assoc()['count'] : 0;
    
    // Inactive employees logic removed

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

} catch (Exception $e) {
    error_log($e->getMessage());
    $_SESSION['error'] = "There was an error loading the reports data.";
}

// Handle Yearly Leave Reset
if (isset($_POST['reset_leaves'])) {
    try {
        // Reset balances: set remaining back to max, and taken back to 0
        $reset_query = "UPDATE leave_balances SET remaining_leaves = max_allowed_leaves, leaves_taken = 0";
        if ($conn->query($reset_query)) {
            $_SESSION['success'] = "SUCCESS: All employee leave balances have been reset to 20 days for the new year!";
        } else {
            throw new Exception("Error resetting leaves: " . $conn->error);
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header("Location: reports.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Employee Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        /* Specific styles for reports cards that are not in admin_style.css */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .report-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 20px;
            display: flex;
            gap: 15px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        .report-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .report-icon { width: 50px; height: 50px; background: #007bff; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 20px; }
        .report-stats { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; }
        .report-stat-item { display: flex; justify-content: space-between; font-size: 14px; border-bottom: 1px solid #f0f0f0; padding-bottom: 5px; }
        .progress-bar-container { width: 100%; height: 8px; background: #eee; border-radius: 4px; margin-top: 10px; overflow: hidden; }
        .progress-bar { height: 100%; background: #28a745; border-radius: 4px; }
        
        .badge { padding: 4px 10px; border-radius: 4px; font-size: 12px; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>

        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Reports</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <!-- Reports Section -->
            <div class="management-section">
                <div class="section-header">
                    <h2><i class="fas fa-chart-bar"></i> System Reports</h2>
                </div>

                <div class="reports-grid">
                    <a href="employee_reports.php" class="report-card report-card-link">
                        <div class="report-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="report-content">
                            <h3>Employee Reports</h3>
                            <div class="report-stats">
                                <div class="report-stat-item">
                                    <span class="stat-label">Total Staff:</span>
                                    <span class="stat-value"><?php echo $total_employees; ?></span>
                                </div>
                            </div>
                        </div>
                    </a>

                    <a class="report-card report-card-link" href="admin_tasks.php">
                        <div class="report-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="report-content">
                            <h3>Task Reports</h3>
                            <div class="report-stats">
                                <div class="report-stat-item">
                                    <span class="stat-label">Total Tasks:</span>
                                    <span class="stat-value"><?php echo $total_tasks; ?></span>
                                </div>
                                <div class="report-stat-item">
                                    <span class="stat-label">Completed:</span>
                                    <span class="stat-value completed-stat"><?php echo $completed_tasks; ?></span>
                                </div>
                                <div class="report-stat-item">
                                    <span class="stat-label">Incomplete:</span>
                                    <span class="stat-value incomplete-stat"><?php echo $incomplete_tasks; ?></span>
                                </div>
                            </div>
                        </div>
                    </a>

                    <a class="report-card report-card-link" href="department_reports.php">
                        <div class="report-icon">
                            <i class="fas fa-building"></i>
                        </div>
                        <div class="report-content">
                            <h3>Department Reports</h3>
                            <div class="report-stats">
                                <div class="report-stat-item">
                                    <span class="stat-label">Total Departments:</span>
                                    <span class="stat-value"><?php echo $departments; ?></span>
                                </div>
                                
                            </div>
                        </div>
                    </a>

                    <a href="task_completion_pie.php" class="report-card report-card-link">
                        <div class="report-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <div class="report-content">
                            <h3>Task Completion Rate</h3>
                            <div class="report-stats">
                                <?php 
                                $completion_rate = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100, 1) : 0;
                                ?>
                                <div class="report-stat-item">
                                    <span class="stat-label">Completion Rate:</span>
                                    <span class="stat-value"><?php echo $completion_rate; ?>%</span>
                                </div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar" style="width: <?php echo $completion_rate; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </a>

                </div>
            </div>

            <!-- System Maintenance Section -->
            <div class="management-section" style="margin-top: 40px; background: #fff5f5; border: 1px solid #feb2b2;">
                <div class="section-header">
                    <h2 style="color: #c53030;"><i class="fas fa-tools"></i> System Maintenance</h2>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success" style="background: #f0fff4; color: #2f855a; border: 1px solid #9ae6b4; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error" style="background: #fff5f5; color: #c53030; border: 1px solid #feb2b2; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px;">
                    <div>
                        <h4 style="margin: 0; color: #2d3748;">Reset Yearly Leaves</h4>
                        <p style="margin: 5px 0 0 0; font-size: 14px; color: #4a5568;">This will restore all employees to their maximum leave limit (e.g., 20 days) for the next year.</p>
                    </div>
                    <form method="POST" onsubmit="return confirm('WARNING: This will reset ALL employee balances for the new year. Current leaves taken will be set to zero. History will still be preserved. Proceed?');">
                        <button type="submit" name="reset_leaves" class="btn" style="background: #f56565; color: white; border: none; padding: 12px 24px; border-radius: 10px; cursor: pointer; font-weight: 600;">
                            <i class="fas fa-sync-alt"></i> Reset All Leaves
                        </button>
                    </form>
                </div>
            </div>

        </div> <!-- end main-content -->
    </div> <!-- end container -->
</body>
.report-card-link {
    text-decoration: none;
    color: inherit;
    transition: transform 0.12s ease, box-shadow 0.15s ease;
}
.report-card-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(44, 62, 80, 0.18);
}
</style>
</html>
