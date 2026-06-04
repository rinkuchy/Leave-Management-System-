<?php
session_start();
require_once 'config.php';

if (isset($db_error) && $db_error) {
    die("<div style='color:red; padding:20px; border:1px solid red; margin:20px; font-family:sans-serif;'>
            <h3>Database Connection Error</h3>
            <p>$db_error</p>
            <p>Please ensure MySQL is running in XAMPP.</p>
         </div>");
}

// Handle marking an employee as absent
if (isset($_GET['mark_absent_id'])) {
    $markAbsentId = (int)$_GET['mark_absent_id'];

    $checkSql = "SELECT id FROM attendance WHERE id = ?";
    $stmt = $conn->prepare($checkSql);
    $stmt->bind_param("i", $markAbsentId);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $updateSql = "UPDATE attendance SET status = 'Absent' WHERE id = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("i", $markAbsentId);

        if ($stmt->execute()) {
            $successMessage = "Attendance marked as absent successfully!";
        } else {
            $errorMessage = "Error marking attendance as absent.";
        }
    } else {
        $errorMessage = "Invalid attendance ID.";
    }
    $stmt->close();
}

// Handle marking an employee as Late manually (to "consider" them)
if (isset($_GET['mark_late_emp_id'])) {
    $empId = (int)$_GET['mark_late_emp_id'];
    $today = date('Y-m-d');

    // Check if record exists
    $check = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
    $check->bind_param("is", $empId, $today);
    $check->execute();
    if ($check->get_result()->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO attendance (employee_id, date, status) VALUES (?, ?, 'Late')");
        $insert->bind_param("is", $empId, $today);
        if ($insert->execute()) {
            $successMessage = "Employee marked as Late (Expected). They won't be marked absent.";
        }
    }
}

// --- AUTO-ABSENT AUTOMATION ---
// This marks employees as 'Absent' if they haven't checked in by the cut-off time (11:45 AM)
$today = date('Y-m-d');
$currentTime = date('H:i');
$cutoffTime = '11:45';

if ($currentTime > $cutoffTime) {
    // Insert 'Absent' status for any employee who:
    // 1. Is not deleted
    // 2. Does not already have an attendance record for today (Present, Late, or On Leave)
    $auto_absent_sql = "INSERT INTO attendance (employee_id, date, status)
                        SELECT id, ?, 'Absent'
                        FROM employees
                        WHERE id NOT IN (SELECT employee_id FROM attendance WHERE date = ?)
                        AND (is_deleted IS NULL OR is_deleted != 'Y')";
    
    $auto_stmt = $conn->prepare($auto_absent_sql);
    $auto_stmt->bind_param("ss", $today, $today);
    $auto_stmt->execute();
    $auto_stmt->close();
}
// --- END AUTOMATION ---

// Fetch attendance records for the current date
$currentDate = date('Y-m-d');
$sql = "SELECT a.*, e.first_name, e.last_name 
        FROM attendance a 
        LEFT JOIN employees e ON a.employee_id = e.id 
        WHERE a.date = ? 
        ORDER BY a.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $currentDate);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        /* Specific styles for attendance table */
        .attendance-table-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
            margin-top: 20px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        th { background-color: #f8f9fa; font-weight: 600; color: #333; }
        .status-badge { padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; color: white; display: inline-block; }
        .present { background-color: #28a745; }
        .late { background-color: #ffc107; color: #000; }
        .absent { background-color: #dc3545; }
        .on-leave { background-color: #007bff; }
        
        .mark-absent-button {
            background-color: #fff3cd;
            color: #856404;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #ffeeba;
            transition: all 0.2s;
        }
        .mark-absent-button:hover { background-color: #ffeeba; }
        
        .history-link {
            background-color: #f1f2f6;
            color: #57606f;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
        }
        .history-link:hover { background-color: #e1e2e6; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Attendance Dashboard</h1>
                <div class="user-info">
                    <a href="admin-history.php" class="history-link"><i class="fas fa-history"></i> History</a>
                    <div class="admin-badge">Admin</div>
                </div>
            </div>
    <div class="attendance-table-container">
        <h2>Attendance Records for <?php echo htmlspecialchars($currentDate); ?></h2>
        <?php if (isset($successMessage)) echo "<p class='success'>$successMessage</p>"; ?>
        <?php if (isset($errorMessage)) echo "<p class='error'>$errorMessage</p>"; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['employee_id']); ?></td>
                        <td>
                            <?php 
                            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                            echo htmlspecialchars($name ?: 'N/A'); 
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['date']); ?></td>
                        <td>
                            <span class="status-badge <?php echo str_replace(' ', '-', strtolower($row['status'])); ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                        <td>
                            <?php if (!in_array(strtolower($row['status']), ['absent', 'on leave'])): ?>
                                <a href="?mark_absent_id=<?php echo $row['id']; ?>" class="mark-absent-button">Mark Absent</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Pending Attendance Section -->
    <?php
    // Fetch employees who HAVEN'T marked attendance yet today
    $pending_sql = "SELECT id, first_name, last_name FROM employees 
                    WHERE id NOT IN (SELECT employee_id FROM attendance WHERE date = ?)
                    AND (is_deleted IS NULL OR is_deleted != 'Y')";
    $p_stmt = $conn->prepare($pending_sql);
    $p_stmt->bind_param("s", $currentDate);
    $p_stmt->execute();
    $pending_result = $p_stmt->get_result();
    ?>

    <?php if ($pending_result->num_rows > 0): ?>
    <div class="attendance-table-container" style="border-top: 4px solid #ffc107;">
        <h2><i class="fas fa-clock"></i> Missing Attendance (Awaiting Check-in)</h2>
        <p style="font-size: 14px; color: #666; margin-bottom: 15px;">
            Employees listed below have no record for today. They will be <strong>automatically marked Absent at 11:45 AM</strong> unless you mark them as 'Late' (Considered).
        </p>
        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Auto-Absent Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p_row = $pending_result->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($p_row['first_name'] . ' ' . $p_row['last_name']); ?></strong></td>
                        <td><span style="color: #dc3545;">Pending Absent</span></td>
                        <td>
                            <a href="?mark_late_emp_id=<?php echo $p_row['id']; ?>" class="mark-absent-button" style="background-color: #e3f2fd; color: #1976d2; border-color: #bbdefb;">
                                <i class="fas fa-user-clock"></i> Consider Late
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div> <!-- end main-content -->
</div> <!-- end container -->
</body>
</html>
