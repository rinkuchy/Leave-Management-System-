<?php
// admin_sidebar.php

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure config is loaded
require_once 'config.php';

// Pending leave requests count for the badge
$pending_leave_count = 0;
$pending_leave_query = "SELECT COUNT(*) as total FROM leave_requests WHERE status = 'Pending'";
$pending_leave_result = $conn->query($pending_leave_query);
if ($pending_leave_result) {
    $row = $pending_leave_result->fetch_assoc();
    $pending_leave_count = $row['total'] ?? 0;
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="logo" onclick="location.href='a-dashboard.php'" style="cursor: pointer;">
        <i class="fas fa-calendar-check"></i>
        <span>Leave Panel</span>
    </div>
    <nav>
        <a href="a-dashboard.php" class="<?php echo ($current_page == 'a-dashboard.php') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        <a href="employee.php" class="<?php echo ($current_page == 'employee.php' || $current_page == 'add-employee.php' || $current_page == 'edit-employee.php') ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Employees</span>
        </a>
        
        <a href="departments.php" class="<?php echo ($current_page == 'departments.php') ? 'active' : ''; ?>">
            <i class="fas fa-building"></i>
            <span>Departments</span>
        </a>
        <a href="attendance.php" class="<?php echo ($current_page == 'attendance.php') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Attendance</span>
        </a>
        
        <a href="leave-request.php" class="<?php echo ($current_page == 'leave-request.php') ? 'active' : ''; ?>">
            <i class="fas fa-paper-plane"></i>
            <span>Leave Request</span>
            <?php if ($pending_leave_count > 0): ?>
                <span class="notification-badge"><?php echo $pending_leave_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="admin_tasks.php" class="<?php echo ($current_page == 'admin_tasks.php' || $current_page == 'admin_task_assignment.php') ? 'active' : ''; ?>">
            <i class="fas fa-tasks"></i>
            <span>Tasks</span>
        </a>
        <a href="reports.php" class="<?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
        <a href="algo-logic.php" class="<?php echo ($current_page == 'algo-logic.php') ? 'active' : ''; ?>">
            <i class="fas fa-brain"></i>
            <span>Algorithm Insights</span>
        </a>
        <a href="logout.php" class="logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>
