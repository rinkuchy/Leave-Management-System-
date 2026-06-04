<?php
session_start();
require_once 'config.php';


if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_request_id']) && isset($_POST['status'])) {
    $leave_request_id = (int)$_POST['leave_request_id'];
    $status = trim($_POST['status']);
    
    
    if (!in_array($status, ['Approved', 'Rejected'])) {
        $_SESSION['error'] = "Invalid status.";
    } else {
        try {
            
            $update_sql = "UPDATE leave_requests SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("si", $status, $leave_request_id);
            
            if ($stmt->execute()) {
                
                if ($status === 'Approved') {
                
                    $leave_query = $conn->prepare("SELECT employee_id, start_date, end_date, leave_type FROM leave_requests WHERE id = ?");
                    $leave_query->bind_param("i", $leave_request_id);
                    $leave_query->execute();
                    $leave_result = $leave_query->get_result();
                    $leave_data = $leave_result->fetch_assoc();
                    
                    if ($leave_data) {
                     
                        $start = new DateTime($leave_data['start_date']);
                        $end = new DateTime($leave_data['end_date']);
                        $days = $start->diff($end)->days + 1;
                        
                    
                        $check_balance_sql = "SELECT remaining_leaves FROM leave_balances WHERE employee_id = ?";
                        $check_balance_stmt = $conn->prepare($check_balance_sql);
                        $check_balance_stmt->bind_param("i", $leave_data['employee_id']);
                        $check_balance_stmt->execute();
                        $check_balance_result = $check_balance_stmt->get_result();
                        $balance_data = $check_balance_result->fetch_assoc();
                        $check_balance_stmt->close();

                        if (!isset($balance_data) || $balance_data['remaining_leaves'] < $days) {
                            throw new Exception("Insufficient leave balance for this employee.");
                        }

                       
                        $balance_sql = "UPDATE leave_balances 
                                       SET remaining_leaves = remaining_leaves - ?, 
                                           leaves_taken = leaves_taken + ? 
                                       WHERE employee_id = ?";
                        $balance_stmt = $conn->prepare($balance_sql);
                        $balance_stmt->bind_param("iii", $days, $days, $leave_data['employee_id']);
                        $balance_stmt->execute();
                        $balance_stmt->close();


                        $current = clone $start;
                        $end_date_obj = clone $end;
                        
                        while ($current <= $end_date_obj) {
                            $date_str = $current->format('Y-m-d');
                            
                            
                            
                            $check_att_sql = "SELECT id FROM attendance WHERE employee_id = ? AND date = ?";
                            $check_att_stmt = $conn->prepare($check_att_sql);
                            $check_att_stmt->bind_param("is", $leave_data['employee_id'], $date_str);
                            $check_att_stmt->execute();
                            $check_att_result = $check_att_stmt->get_result();
                            
                            if ($check_att_result->num_rows > 0) {
                                
                                $update_att_sql = "UPDATE attendance SET status = 'On Leave' WHERE employee_id = ? AND date = ?";
                                $update_att_stmt = $conn->prepare($update_att_sql);
                                $update_att_stmt->bind_param("is", $leave_data['employee_id'], $date_str);
                                $update_att_stmt->execute();
                                $update_att_stmt->close();
                            } else {
                                
                                $insert_att_sql = "INSERT INTO attendance (employee_id, date, status) VALUES (?, ?, 'On Leave')";
                                $insert_att_stmt = $conn->prepare($insert_att_sql);
                                $insert_att_stmt->bind_param("is", $leave_data['employee_id'], $date_str);
                                $insert_att_stmt->execute();
                                $insert_att_stmt->close();
                            }
                            $check_att_stmt->close();
                            $current->modify('+1 day');
                        }
                      
                    }
                    $leave_query->close();
                }
                
                $_SESSION['success'] = "Leave request " . strtolower($status) . " successfully!";
            } else {
                throw new Exception("Error updating status: " . $stmt->error);
            }
            $stmt->close();
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
    }
    
    header("Location: leave-request.php");
    exit();
}


try {
    // Fetch Pending Requests
    $sql_pending = "SELECT lr.*, e.first_name, e.last_name, e.email, e.department_id, d.name as department_name,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id AND status = 'Present') as attendance_count,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id) as total_attendance,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed') as pending_tasks,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed' AND priority = 'Critical') as critical_tasks
            FROM leave_requests lr
            LEFT JOIN employees e ON lr.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE lr.status = 'Pending'
            ORDER BY lr.created_at DESC";
    $result_pending = $conn->query($sql_pending);

    // Fetch System Approved Requests (Requests that were auto-approved)
    $sql_system = "SELECT lr.*, e.first_name, e.last_name, e.email, e.department_id, d.name as department_name,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id AND status = 'Present') as attendance_count,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id) as total_attendance,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed') as pending_tasks,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed' AND priority = 'Critical') as critical_tasks
            FROM leave_requests lr
            LEFT JOIN employees e ON lr.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE lr.status = 'Approved' AND lr.reason LIKE '%[SYSTEM]%'
            ORDER BY lr.created_at DESC LIMIT 10";
    $result_system = $conn->query($sql_system);

    if (!$result_pending || !$result_system) {
        throw new Exception("Error fetching leave requests: " . $conn->error);
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    $result_pending = $result_system = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Requests - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
      
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
            margin-top: 20px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        th { background-color: #f8f9fa; font-weight: 600; color: #333; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .pending { background-color: #fff3cd; color: #856404; }
        .emergency-badge { background-color: #dc3545; color: white; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; animation: pulse 2s infinite; }
        .action-buttons { display: flex; gap: 8px; }
        .btn-approve { background-color: #28a745; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; }
        .btn-reject { background-color: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; }
        .recommendation-badge { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; display: inline-block; }
        .rec-good { background-color: #d1f2eb; color: #0e6251; }
        .rec-moderate { background-color: #fef5e7; color: #a04000; }
        .rec-warning { background-color: #fce4ec; color: #880e4f; }
        .rec-reject { background-color: #fdedec; color: #943126; border: 1px solid #e6b0aa; }
        
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Leave Requests</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php 
            echo htmlspecialchars($_SESSION['success']);
            unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php 
            echo htmlspecialchars($_SESSION['error']);
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div class="table-container">
        <h2 style="margin-bottom: 20px; color: #2d3436;"><i class="fas fa-clock"></i> Pending Leave Requests</h2>
        <?php if ($result_pending && $result_pending->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Attendance</th>
                        <th>Workload</th>
                        <th>Recommendation</th>
                        <th>Leave Info</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result_pending->fetch_assoc()): ?>
                        <?php
                        
                        $attendance_pc = 0;
                        if ($row['total_attendance'] > 0) {
                            $attendance_pc = ($row['attendance_count'] / $row['total_attendance']) * 100;
                        }
                        
                        $rec_text = "Good";
                        $rec_class = "rec-good";
                        
                        if ($attendance_pc < 60) {
                            $rec_text = "Not Recommended (Low Attendance)";
                            $rec_class = "rec-reject";
                        } elseif ($attendance_pc <= 80) {
                            $rec_text = "Moderate (Fair Attendance)";
                            $rec_class = "rec-moderate";
                        }
                        
                        if ($row['critical_tasks'] > 0) {
                            $rec_text = "Reject (Critical Tasks Pending)";
                            $rec_class = "rec-reject";
                        } elseif ($row['pending_tasks'] > 3) {
                            $rec_text = "Warning (High Pending Workload)";
                            $rec_class = "rec-warning";
                        }
                        ?>
                        <tr>
                            <td>
                                <div><strong><?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')); ?></strong></div>
                                <div style="font-size: 11px; color: #666;"><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <div style="font-weight: bold; color: <?php echo ($attendance_pc < 60) ? '#dc3545' : (($attendance_pc < 80) ? '#ffc107' : '#28a745'); ?>;">
                                    <?php echo round($attendance_pc); ?>%
                                </div>
                                <div style="font-size: 10px; color: #888;">(<?php echo $row['attendance_count']; ?>/<?php echo $row['total_attendance']; ?> days)</div>
                            </td>
                            <td>
                                <div style="font-size: 12px;">Tasks Pending: <strong><?php echo $row['pending_tasks']; ?></strong></div>
                                <?php if ($row['critical_tasks'] > 0): ?>
                                    <div style="font-size: 10px; color: #dc3545; font-weight: bold;"><i class="fas fa-exclamation-circle"></i> <?php echo $row['critical_tasks']; ?> Critical</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="recommendation-badge <?php echo $rec_class; ?>">
                                    <?php echo $rec_text; ?>
                                </span>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars($row['leave_type'] ?? 'N/A'); ?></strong></div>
                                <div style="font-size: 11px;"><?php echo date('M d', strtotime($row['start_date'])); ?> - <?php echo date('M d', strtotime($row['end_date'])); ?></div>
                                <?php if (!empty($row['prescription_file'])): ?>
                                    <div style="margin-top: 4px;">
                                        <a href="<?php echo htmlspecialchars($row['prescription_file']); ?>" target="_blank" style="font-size: 10px; color: #195ffc; text-decoration: none; font-weight: bold;">
                                            <i class="fas fa-file-medical"></i> View Prescription
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <div style="font-size: 10px; color: #666; max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($row['reason'] ?? ''); ?>"><?php echo htmlspecialchars($row['reason'] ?? ''); ?></div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="leave_request_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="status" value="Approved">
                                        <button type="submit" class="btn-approve" title="Approve" onclick="return confirm('Are you sure you want to approve this leave request?');">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="leave_request_id" value="<?php echo $row['id']; ?>">
                                        <input type="hidden" name="status" value="Rejected">
                                        <button type="submit" class="btn-reject" title="Reject" onclick="return confirm('Are you sure you want to reject this leave request?');">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-inbox"></i>
                <p>No pending leave requests.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- System Approved Leaves Section -->
    <div class="table-container" style="margin-top: 40px; border-top: 4px solid #28a745;">
        <h2 style="margin-bottom: 20px; color: #28a745;"><i class="fas fa-robot"></i> System-Approved Leaves</h2>
        <?php if ($result_system && $result_system->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Recommendation</th>
                        <th>Leave Info</th>
                        <th>System Note</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result_system->fetch_assoc()): ?>
                        <?php
                        $attendance_pc = ($row['total_attendance'] > 0) ? ($row['attendance_count'] / $row['total_attendance']) * 100 : 100;
                        ?>
                        <tr>
                            <td>
                                <div><strong><?php echo htmlspecialchars(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')); ?></strong></div>
                                <div style="font-size: 11px; color: #666;"><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <span class="recommendation-badge rec-good">Verified High Priority</span>
                            </td>
                            <td>
                                <div><strong><?php echo htmlspecialchars($row['leave_type'] ?? 'N/A'); ?></strong></div>
                                <div style="font-size: 11px;"><?php echo date('M d', strtotime($row['start_date'])); ?> - <?php echo date('M d', strtotime($row['end_date'])); ?></div>
                            </td>
                            <td style="max-width: 250px;">
                                <div style="font-size: 11px; color: #28a745; font-style: italic; background: #f0fff4; padding: 8px; border-radius: 4px;">
                                    <?php 
                                    $parts = explode('[SYSTEM]:', $row['reason']);
                                    echo htmlspecialchars(trim(end($parts))); 
                                    ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge" style="background: #d4edda; color: #155724; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;">
                                    <i class="fas fa-check-circle"></i> AUTO-APPROVED
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data" style="padding: 20px;">
                <p style="color: #666;">No system-approved leaves to show yet.</p>
            </div>
        <?php endif; ?>
    </div> 
    </div> 

</body>
</html>

