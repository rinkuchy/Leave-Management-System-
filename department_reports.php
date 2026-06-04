<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch department statistics
$department_stats = [];
try {
    $query = "SELECT 
                d.id,
                d.name as department_name,
                COUNT(e.id) as total_employees
              FROM departments d
              LEFT JOIN employees e ON d.id = e.department_id AND (e.is_deleted IS NULL OR e.is_deleted != 'Y')
              GROUP BY d.id, d.name
              ORDER BY d.name ASC";
    
    $result = $conn->query($query);
    if ($result === false) {
        throw new Exception("Error fetching department statistics: " . $conn->error);
    }
    
    while ($row = $result->fetch_assoc()) {
        $department_stats[] = $row;
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    $_SESSION['error'] = "There was an error loading the department reports data.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Reports - Employee Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
    <style>
       /* General Styles */
body {
    font-family: 'Inter', Arial, sans-serif;
    margin: 0;
    padding: 0;
    background-color: #f6f7fb;
    color: #324057;
}

/* Container */
.container {
    display: flex;
}

/* Sidebar Styles */
.sidebar {
    width: 238px;
    background: linear-gradient(145deg, #195ffc 70%, #103f91 100%);
    color: #fff;
    padding: 28px 18px 18px 18px;
    min-height: 100vh;
    position: fixed;
    overflow-y: auto;
    box-shadow: 2px 0 8px rgba(30,60,180,0.05);
    z-index: 10;
}

.sidebar .logo {
    display: flex;
    align-items: center;
    margin-bottom: 32px;
    gap: 10px;
}

.sidebar .logo i {
    font-size: 28px;
}

.sidebar nav a {
    display: flex;
    align-items: center;
    color: #f3f4fa;
    text-decoration: none;
    font-size: 15px;
    padding: 13px 10px;
    margin: 2px 0;
    border-radius: 7px;
    transition: background 0.2s, color 0.2s;
    gap: 10px;
    font-weight: 500;
    letter-spacing:0.3px;
}

.sidebar nav a:hover, .sidebar nav a.active {
    background: #22459f;
    color: #fff;
    font-weight: 600;
}

/* Main Content Styles */
.main-content {
    flex: 1;
    padding: 40px 28px 28px 28px;
    background: #f6f7fb;
    border-radius: 16px;
    box-shadow: 0 1px 3px rgba(30,60,180,0.02), 0 1.5px 4px rgba(60,100,200,0.04);
    margin-left: 250px;
    min-height: 100vh;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 18px;
    border-bottom: 2.5px solid #e7eaf6;
}

.header h1 {
    margin: 0;
    font-size: 2.1rem;
    color: #214392;
    font-weight:700;
    letter-spacing: 0.2px;
    display: flex; align-items: center; gap: 9px;
}

.user-info {
    display: flex;
    align-items: center;
}

.admin-badge {
    background: #195ffc;
    color: #fff;
    padding: 6px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 15px;
    margin-left: 10px;
    box-shadow: 0 1px 3.5px rgba(27,52,178,0.09);
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #195ffc;
    text-decoration: none;
    font-weight: 600;
    margin-bottom: 20px;
    transition: color 0.2s;
}

.back-link:hover {
    color: #103f91;
}

/* Table Styles */
.table-container {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(30,64,210,0.07), 0 1px 2px rgba(40,40,70,0.05);
    overflow: hidden;
    margin-top: 20px;
}

.department-table {
    width: 100%;
    border-collapse: collapse;
}

.department-table thead {
    background: linear-gradient(135deg, #195ffc 70%, #007bff 100%);
    color: #fff;
}

.department-table th {
    padding: 16px 20px;
    text-align: left;
    font-weight: 600;
    font-size: 15px;
    letter-spacing: 0.3px;
}

.department-table td {
    padding: 16px 20px;
    border-bottom: 1px solid #f2f2fa;
    font-size: 14px;
    color: #324057;
}

.department-table tbody tr:hover {
    background-color: #f8f9fa;
}

.department-table tbody tr:last-child td {
    border-bottom: none;
}

.department-name {
    font-weight: 600;
    color: #214392;
}

.stat-number {
    font-weight: 600;
    font-size: 16px;
    color: #1e2251;
}

.active-employees {
    color: #28a745;
}

.no-data {
    text-align: center;
    padding: 40px;
    color: #999;
    font-style: italic;
}

/* Responsive Styles */
@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .department-table {
        font-size: 12px;
    }
    
    .department-table th,
    .department-table td {
        padding: 12px 10px;
    }
}
    </style>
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
                <a href="employee.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'employee.php') ? 'active' : ''; ?>">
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
                
                <a href="leave-request.php" class="nav-item <?php echo (basename($_SERVER['PHP_SELF']) == 'leave-request.php') ? 'active' : ''; ?>">
                    <i class="fas fa-paper-plane"></i>
                    <span>Leave Request</span>
                </a>
                <a href="reports.php" class="active">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
                <a href="logout.php" class="logout">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-building"></i> Department Reports</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <a href="reports.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Reports
            </a>

            <!-- Department Statistics Table -->
            <div class="table-container">
                <table class="department-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-building"></i> Department Name</th>
                            <th><i class="fas fa-users"></i> Total Employees</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($department_stats)): ?>
                            <?php foreach ($department_stats as $dept): ?>
                                <tr>
                                    <td class="department-name"><?php echo htmlspecialchars($dept['department_name']); ?></td>
                                    <td><span class="stat-number"><?php echo (int)$dept['total_employees']; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="no-data">No departments found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

