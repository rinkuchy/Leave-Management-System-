<?php
session_start();
require_once 'config.php';

// Check database connection
if (isset($db_error) && $db_error) {
    die("<div style='color:red; padding:20px; border:1px solid red; margin:20px; font-family:sans-serif; background:white; border-radius:10px;'>
            <h3>Database Connection Error</h3>
            <p>$db_error</p>
            <p>Please ensure MySQL is running in XAMPP and refresh the page.</p>
            <a href='profile.php' style='color:#007bff;'>Go back to Profile</a>
         </div>");
}

if (!$conn) {
    die("<div style='color:red; padding:20px; border:1px solid red; margin:20px; font-family:sans-serif; background:white; border-radius:10px;'>
            <h3>Database Connection Error</h3>
            <p>Unable to connect to database. Please check your configuration.</p>
            <a href='profile.php' style='color:#007bff;'>Go back to Profile</a>
         </div>");
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
// Initialize variables for messages
$error = '';
$success = '';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user data including department name
$user_id = $_SESSION['user_id'];
$sql = "SELECT employees.*, departments.name AS department_name 
        FROM employees 
        LEFT JOIN departments ON employees.department_id = departments.id 
        WHERE employees.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc() ?? null;

// Check if user was found
if (!$user) {
    $_SESSION['error'] = "User not found. Please contact administrator.";
    header("Location: profile.php");
    exit();
}

// Fetch user leave data
$sql_leave_data = "SELECT max_allowed_leaves, remaining_leaves, leaves_taken
                   FROM leave_balances 
                   WHERE employee_id = ?";
$stmt_leave_data = $conn->prepare($sql_leave_data);
$stmt_leave_data->bind_param("i", $user_id);
$stmt_leave_data->execute();
$result_leave_data = $stmt_leave_data->get_result();
$leave_data = $result_leave_data->fetch_assoc() ?? null;

// Handle leave request submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_leave_request'])) {
    $employeeName = $_POST['employeeName'];
    $employeeId = $_POST['employeeId'];
    $department = $_POST['department'];
    $leaveType = $_POST['leaveType'];
    $startDate = $_POST['startDate'];
    $endDate = $_POST['endDate'];
    $reason = $_POST['reason'];
    
    // Calculate the number of leave days requested
    $startDateObj = new DateTime($startDate);
    $endDateObj = new DateTime($endDate);
    $interval = $startDateObj->diff($endDateObj);
    $daysRequested = $interval->days + 1; // Include the end date

    // Check for empty fields
    if (empty($employeeId) || empty($department) || empty($leaveType) || empty($startDate) || empty($endDate) || empty($reason)) {
        $error = "All fields are required.";
    } else {
        // Check if the leave request has already been submitted for today
        $today = date('Y-m-d');
     
        $check_sql = "SELECT * FROM leave_requests WHERE employee_id = ? AND DATE(start_date) = ?";
        $check_stmt = $conn->prepare($check_sql);
        if ($check_stmt === false) {
            $error = "Database error: " . htmlspecialchars($conn->error);
        } else {
            $check_stmt->bind_param("is", $employeeId, $today);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
       

            if ($check_result->num_rows > 0) {
                $error = "You have already submitted a leave request for today.";
                $check_stmt->close();
            } else {
                $check_stmt->close();
                
                // Check if the leave request already exists
                $existing_request_sql = "SELECT * FROM leave_requests WHERE employee_id = ? AND start_date = ? AND end_date = ?";
                $existing_request_stmt = $conn->prepare($existing_request_sql);
                if ($existing_request_stmt === false) {
                    $error = "Database error: " . htmlspecialchars($conn->error);
                } else {
                    $existing_request_stmt->bind_param("iss", $employeeId, $startDate, $endDate);
                    $existing_request_stmt->execute();
                    $existing_request_result = $existing_request_stmt->get_result();

                    if ($existing_request_result->num_rows > 0) {
                        // Handle existing request case
                        $existing_request_stmt->close();
                    } else {
                        $existing_request_stmt->close();
                        
                        // Check if start date is not in the past
                        if ($startDate < $today) {
                            $error = "Cannot apply for leave on past dates.";
                        } else {
                            // Check if the end date is after the start date
                            if ($endDate < $startDate) {
                                $error = "End date cannot be before start date.";
                            } else {
                                // Check if the user has enough remaining leaves (No bypass for Emergency)
                                if ($leave_data && $leave_data['remaining_leaves'] < $daysRequested) {
                                    $error = "You do not have enough remaining leaves.";
                                } else {
                                    // --- AUTOMATIC PRIORITY & EMERGENCY LOGIC ---
                                    $priority_error = false;
                                    $peer_to_auto_reject = [];

                                    // 1. Get current user's attendance count (Present)
                                    $curr_att_sql = "SELECT COUNT(*) as count FROM attendance WHERE employee_id = ? AND status = 'Present'";
                                    $curr_att_stmt = $conn->prepare($curr_att_sql);
                                    $curr_att_stmt->bind_param("i", $employeeId);
                                    $curr_att_stmt->execute();
                                    $curr_att_res = $curr_att_stmt->get_result()->fetch_assoc();
                                    $curr_att_count = $curr_att_res['count'];
                                    $curr_att_stmt->close();

                                    $dept_id = $user['department_id'];
                                    
                                    // 2. Check for overlapping requests from SAME department
                                    $overlap_query = "SELECT lr.*, e.first_name, e.last_name,
                                                     (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id AND status = 'Present') as peer_attendance
                                                     FROM leave_requests lr
                                                     JOIN employees e ON lr.employee_id = e.id
                                                     WHERE e.department_id = ? 
                                                     AND lr.status IN ('Pending', 'Approved')
                                                     AND lr.employee_id != ?
                                                     AND (lr.start_date <= ? AND lr.end_date >= ?)";
                                    
                                    $overlap_stmt = $conn->prepare($overlap_query);
                                    $overlap_stmt->bind_param("iiss", $dept_id, $employeeId, $endDate, $startDate);
                                    $overlap_stmt->execute();
                                    $overlap_res = $overlap_stmt->get_result();
                                    
                                    while ($peer = $overlap_res->fetch_assoc()) {
                                        $peer_name = htmlspecialchars($peer['first_name'] . ' ' . $peer['last_name']);
                                        
                                        // Case 1: Peer is already Approved
                                        if ($peer['status'] === 'Approved') {
                                            if ($leaveType !== 'Emergency') {
                                                $error = "Department priority: " . $peer_name . "'s leave for this period is already approved. Emergency leaves only can bypass this.";
                                                $priority_error = true;
                                                break;
                                            }
                                        } 
                                        // Case 2: Peer is Pending
                                        elseif ($peer['status'] === 'Pending') {
                                            if ($leaveType === 'Emergency') {
                                                // Emergency automatically wins over regular pending
                                                $peer_to_auto_reject[] = $peer['id'];
                                            } else {
                                                if ($peer['leave_type'] === 'Emergency') {
                                                    $error = $peer_name . " has an Emergency leave request for this period. They have priority.";
                                                    $priority_error = true;
                                                    break;
                                                } elseif ($curr_att_count < $peer['peer_attendance']) {
                                                    $error = "Priority is given to employees with higher attendance (" . $peer_name . " - " . $peer['peer_attendance'] . " days).";
                                                    $priority_error = true;
                                                    break;
                                                } elseif ($curr_att_count == $peer['peer_attendance']) {
                                                    $error = $peer_name . " already applied for this period with equal attendance. First-come priority.";
                                                    $priority_error = true;
                                                    break;
                                                } else {
                                                    // Current user has higher attendance - Auto-reject peer
                                                    $peer_to_auto_reject[] = $peer['id'];
                                                }
                                            }
                                        }
                                    }
                                    $overlap_stmt->close();
                                    
                                    if (!$priority_error) {
                                        // Auto-reject lower priority peers
                                        if (!empty($peer_to_auto_reject)) {
                                            $ids = implode(',', $peer_to_auto_reject);
                                            $reject_reason = "Automatically rejected: priority given to peer (" . $user['first_name'] . ") with " . ($leaveType === 'Emergency' ? "Emergency leave" : "higher attendance");
                                            $conn->query("UPDATE leave_requests SET status = 'Rejected', reason = CONCAT(reason, '\n\nSYSTEM: ', '$reject_reason') WHERE id IN ($ids)");
                                        }

                                        // --- WEEKLY LEAVE CHECK ---
                                        $year = $startDateObj->format('Y');
                                        $week = $startDateObj->format('W');
                                        
                                        // Find start and end of that week (Monday to Sunday)
                                        $temp_date = clone $startDateObj;
                                        $temp_date->setISODate($year, $week);
                                        $week_start = $temp_date->format('Y-m-d');
                                        $temp_date->modify('+6 days');
                                        $week_end = $temp_date->format('Y-m-d');

                                        $weekly_sql = "SELECT SUM(leave_days) as total_days 
                                                      FROM leave_requests 
                                                      WHERE employee_id = ? AND status != 'Rejected' 
                                                      AND ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))";
                                        $weekly_stmt = $conn->prepare($weekly_sql);
                                        $weekly_stmt->bind_param("issss", $employeeId, $week_start, $week_end, $week_start, $week_end);
                                        $weekly_stmt->execute();
                                        $weekly_res = $weekly_stmt->get_result()->fetch_assoc();
                                        $existing_weekly_days = $weekly_res['total_days'] ?? 0;
                                        $weekly_stmt->close();

                                        $total_weekly_impact = $existing_weekly_days + $daysRequested;

                                        // --- SICK LEAVE & PRESCRIPTION CHECK ---
                                        $prescription_path = null;
                                        if ($leaveType === 'Sick' && $daysRequested > 2) {
                                            if (!isset($_FILES['prescription']) || $_FILES['prescription']['error'] !== UPLOAD_ERR_OK) {
                                                $error = "Doctor's prescription is required for sick leave greater than 2 days.";
                                                $priority_error = true; // Block submission
                                            } else {
                                                // Handle file upload
                                                $file_ext = strtolower(pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION));
                                                $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                                                if (!in_array($file_ext, $allowed)) {
                                                    $error = "Invalid file type. Only JPG, PNG, and PDF allowed for prescriptions.";
                                                    $priority_error = true;
                                                } else {
                                                    $new_name = "prescription_" . $employeeId . "_" . time() . "." . $file_ext;
                                                    $target = "uploads/" . $new_name;
                                                    if (move_uploaded_file($_FILES['prescription']['tmp_name'], $target)) {
                                                        $prescription_path = $target;
                                                    } else {
                                                        $error = "Failed to upload prescription. Please try again.";
                                                        $priority_error = true;
                                                    }
                                                }
                                            }
                                        }

                                        if (!$priority_error) {
                                            // --- AUTO-EVALUATION DATA GATHERING ---
                                            // 1. Calculate Attendance Percentage
                                            // We look at the total number of attendance records for this user vs how many they were present/late/on-leave
                                            $att_stats_query = "SELECT 
                                                                COUNT(*) as total_days,
                                                                SUM(CASE WHEN status IN ('Present', 'Late', 'On Leave') THEN 1 ELSE 0 END) as attended_days
                                                                FROM attendance WHERE employee_id = ?";
                                            $att_stats_stmt = $conn->prepare($att_stats_query);
                                            $att_stats_stmt->bind_param("i", $employeeId);
                                            $att_stats_stmt->execute();
                                            $att_res = $att_stats_stmt->get_result()->fetch_assoc();
                                            
                                            $total_possible = $att_res['total_days'];
                                            $total_attended = $att_res['attended_days'];
                                            $att_stats_stmt->close();

                                            // Default to 100% for new employees with no records to be fair
                                            $attendance_percent = ($total_possible > 0) ? ($total_attended / $total_possible) * 100 : 100;

                                            // 2. Count Critical Tasks (Urgent or High priority incompleted tasks)
                                            $crit_sql = "SELECT COUNT(*) as count FROM tasks WHERE employee_id = ? AND status != 'Completed' AND priority IN ('Urgent', 'High')";
                                            $crit_stmt = $conn->prepare($crit_sql);
                                            $crit_stmt->bind_param("i", $employeeId);
                                            $crit_stmt->execute();
                                            $critical_tasks_count = $crit_stmt->get_result()->fetch_assoc()['count'];
                                            $crit_stmt->close();

                                            // 3. Count Total Pending Tasks
                                            $pend_sql = "SELECT COUNT(*) as count FROM tasks WHERE employee_id = ? AND status != 'Completed'";
                                            $pend_stmt = $conn->prepare($pend_sql);
                                            $pend_stmt->bind_param("i", $employeeId);
                                            $pend_stmt->execute();
                                            $pending_tasks_count = $pend_stmt->get_result()->fetch_assoc()['count'];
                                            $pend_stmt->close();

                                            // 4. Apply Decision Logic (Updated with Weekly rules)
                                            $status = 'Pending';
                                            $system_note = "";

                                            if ($leaveType === 'Emergency') {
                                                $status = 'Pending';
                                                $system_note = "Emergency Leave: Forwarded to Admin for priority review. Will deduct from balance if approved.";
                                            } elseif ($attendance_percent > 80 && $critical_tasks_count == 0 && $pending_tasks_count <= 3 && $total_weekly_impact <= 2) {
                                                $status = 'Approved';
                                                $system_note = "Automatically Approved: High attendance and no critical pending tasks.";
                                            } elseif ($attendance_percent < 60 || $critical_tasks_count > 0) {
                                                $status = 'Rejected';
                                                $system_note = "Automatically Rejected: " . ($attendance_percent < 60 ? "Low attendance (<60%)." : "Critical tasks are pending.");
                                            } else {
                                                $status = 'Pending';
                                                $system_note = "Forwarded to Admin: " . ($total_weekly_impact > 2 ? "Weekly leave limit exceeded (>2 days)." : "Attendance is moderate or high pending workload.");
                                            }

                                            // Insert leave request
                                            $sql = "INSERT INTO leave_requests ( 
                                                employee_id, 
                                                leave_type, 
                                                start_date, 
                                                end_date, 
                                                reason, 
                                                status,
                                                leave_days,
                                                prescription_file
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                                        
                                            $stmt = $conn->prepare($sql);
                                            if ($stmt === false) {
                                                $error = "Database error: " . htmlspecialchars($conn->error);
                                            } else {
                                                $stmt->bind_param("isssssis", $employeeId, $leaveType, $startDate, $endDate, $reason, $status, $daysRequested, $prescription_path);

                                                if ($stmt->execute()) {
                                                    $new_request_id = $stmt->insert_id;

                                                    // If status is Approved or Rejected, add a system comment to the reason
                                                    if ($status !== 'Pending') {
                                                        $note_sql = "UPDATE leave_requests SET reason = CONCAT(reason, '\n\n[SYSTEM]: ', ?) WHERE id = ?";
                                                        $note_stmt = $conn->prepare($note_sql);
                                                        $note_stmt->bind_param("si", $system_note, $new_request_id);
                                                        $note_stmt->execute();
                                                        $note_stmt->close();
                                                    }

                                                    // 4. Sync balances and attendance if approved
                                                    if ($status === 'Approved') {
                                                        $balance_sql = "UPDATE leave_balances 
                                                                       SET remaining_leaves = remaining_leaves - ?, 
                                                                           leaves_taken = leaves_taken + ? 
                                                                       WHERE employee_id = ?";
                                                        $balance_stmt = $conn->prepare($balance_sql);
                                                        $balance_stmt->bind_param("iii", $daysRequested, $daysRequested, $employeeId);
                                                        $balance_stmt->execute();
                                                        $balance_stmt->close();

                                                        $cur_date = clone $startDateObj;
                                                        while ($cur_date <= $endDateObj) {
                                                            $d_str = $cur_date->format('Y-m-d');
                                                            $sync_sql = "INSERT INTO attendance (employee_id, date, status) 
                                                                        VALUES (?, ?, 'On Leave') 
                                                                        ON DUPLICATE KEY UPDATE status = 'On Leave'";
                                                            $sync_stmt = $conn->prepare($sync_sql);
                                                            $sync_stmt->bind_param("is", $employeeId, $d_str);
                                                            $sync_stmt->execute();
                                                            $sync_stmt->close();
                                                            $cur_date->modify('+1 day');
                                                        }
                                                    }

                                                    $success = "Leave request submitted. Status: " . $status . ". " . $system_note;
                                                } else {
                                                    $error = "Error: " . htmlspecialchars($stmt->error);
                                                }
                                                $stmt->close();
                                            }
                                        }
                                    }
                            }
                        }
                    }
                }
            }
        }
    }
}
}

// Fetch leave request history
$sql_history = "SELECT id, leave_type, start_date, end_date, reason, status, leave_days
                FROM leave_requests 
                WHERE employee_id = ? 
                ORDER BY start_date DESC";
$stmt_history = $conn->prepare($sql_history);
$stmt_history->bind_param("i", $user_id);
$stmt_history->execute();
$result_history = $stmt_history->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Application</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .user-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .leave-balance {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .balance-card {
            background: #fff;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }

        .form-container {
            background: #fff;
            padding: 20px;
            border-radius: 5px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }

        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .btn-submit {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
        }

        .btn-submit:hover {
            background: #0056b3;
        }

        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .history-table th,
        .history-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .history-table th {
            background: #f8f9fa;
            font-weight: bold;
        }

        .status-pending {
            color: #856404;
            background: #fff3cd;
            padding: 5px 10px;
            border-radius: 3px;
        }

        .status-approved {
            color: #155724;
            background: #d4edda;
            padding: 5px 10px;
            border-radius: 3px;
        }

        .status-rejected {
            color: #721c24;
            background: #f8d7da;
            padding: 5px 10px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Leave Application Form</h1>
            <a href="profile.php" style="display: inline-block; margin-top: 10px; color: #007bff; text-decoration: none;">← Back to Profile</a>
        </div>

        <?php if ($user): ?>
            <div class="user-info">
                <h2>Welcome, <?php echo htmlspecialchars($user['first_name']); ?></h2>
                <p>Department: <strong><?php echo htmlspecialchars($user['department_name'] ?? 'Not Assigned'); ?></strong></p>
            </div>

            <div class="leave-balance">
                <div class="balance-card">
                    <h3>Maximum Leaves</h3>
                    <p><?php echo htmlspecialchars($leave_data['max_allowed_leaves'] ?? '0'); ?></p>
                </div>
                <div class="balance-card">
                    <h3>Remaining Leaves</h3>
                    <p><?php echo htmlspecialchars($leave_data['remaining_leaves'] ?? '0'); ?></p>
                </div>
                <div class="balance-card">
                    <h3>Leaves Taken</h3>
                    <p><?php echo htmlspecialchars($leave_data['leaves_taken'] ?? '0'); ?></p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="employeeId" value="<?php echo htmlspecialchars($user['id'] ?? ''); ?>">
                    <input type="hidden" name="employeeName" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">
                    <input type="hidden" name="department" value="<?php echo htmlspecialchars($user['department_name'] ?? ''); ?>">

                    <div class="form-group">
                        <label for="leaveType">Leave Type:</label>
                        <select name="leaveType" id="leaveType" required onchange="checkSickLeave()">
                            <option value="">Select Leave Type</option>
                            <option value="Annual">Annual Leave</option>
                            <option value="Sick">Sick Leave</option>
                            <option value="Personal">Personal Leave</option>
                            <option value="Emergency">Emergency Leave</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="startDate">Start Date:</label>
                        <input type="date" id="startDate" name="startDate" required>
                    </div>

                    <div class="form-group">
                        <label for="endDate">End Date:</label>
                        <input type="date" id="endDate" name="endDate" required>
                    </div>

                    <div class="form-group" id="prescriptionSection" style="display: none;">
                        <label for="prescription">Doctor's Prescription (Required for Sick Leave > 2 days):</label>
                        <input type="file" id="prescription" name="prescription" accept=".jpg,.jpeg,.png,.pdf">
                        <p style="font-size: 11px; color: #666; margin-top: 5px;">Required because your sick leave is longer than 2 days.</p>
                    </div>

                    <div class="form-group">
                        <label for="reason">Reason:</label>
                        <textarea id="reason" name="reason" rows="4" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="days">Days:</label>
                        <input type="text" id="days" name="days" readonly>
                    </div>

                    <button type="submit" name="submit_leave_request" class="btn-submit">Submit Leave Request</button>
                </form>
            </div>

            <h2>Leave Request History</h2>
            <?php if ($result_history->num_rows > 0): ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Leave Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Reason</th>
                            <th>Days</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['leave_type']); ?></td>
                                <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                                <td><?php echo htmlspecialchars($row['reason']); ?></td>
                                <td><?php echo htmlspecialchars($row['leave_days']); ?></td>
                                <td>
                                    <span class="status-<?php echo strtolower($row['status']); ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No leave requests found.</p>
            <?php endif; ?>
        <?php else: ?>
            <p>User information not available.</p>
        <?php endif; ?>
    </div>
    
    <script>
        // JavaScript to calculate the number of days between start and end dates
        document.getElementById('startDate').addEventListener('change', calculateDays);
        document.getElementById('endDate').addEventListener('change', calculateDays);

        function calculateDays() {
            const startDate = new Date(document.getElementById('startDate').value);
            const endDate = new Date(document.getElementById('endDate').value);
            const daysInput = document.getElementById('days');

            if (startDate && endDate && endDate >= startDate) {
                const timeDiff = endDate - startDate;
                const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1; // Include end date
                daysInput.value = daysDiff;
                checkSickLeave();
            } else {
                daysInput.value = '';
                checkSickLeave();
            }
        }

        function checkSickLeave() {
            const leaveType = document.getElementById('leaveType').value;
            const days = parseInt(document.getElementById('days').value) || 0;
            const prescriptionSection = document.getElementById('prescriptionSection');
            const prescriptionInput = document.getElementById('prescription');

            if (leaveType === 'Sick' && days > 2) {
                prescriptionSection.style.display = 'block';
                prescriptionInput.setAttribute('required', 'required');
            } else {
                prescriptionSection.style.display = 'none';
                prescriptionInput.removeAttribute('required');
            }
        }
    </script>
</body>
</html>