<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}
// Fetch employee data
$employees = $conn->query("SELECT e.id, e.first_name, e.last_name, e.email, d.name AS department FROM employees e LEFT JOIN departments d ON e.department_id = d.id");

// For each employee: attendance count and leave requests count
$employee_data = [];
if ($employees && $employees->num_rows > 0) {
    while ($emp = $employees->fetch_assoc()) {
        // Attendance
        $aid = $emp['id'];
        $att = $conn->query("SELECT COUNT(*) as cnt FROM attendance WHERE employee_id = $aid");
        $attendance = $att && $att->num_rows ? $att->fetch_assoc()['cnt'] : 0;
        // Leave Requests
        $lid = $emp['id'];
        $leav = $conn->query("SELECT COUNT(*) as cnt FROM leave_requests WHERE employee_id = $lid");
        $leaves = $leav && $leav->num_rows ? $leav->fetch_assoc()['cnt'] : 0;
        $employee_data[] = [
            'name' => $emp['first_name'].' '.$emp['last_name'],
            'department' => $emp['department'] ?: 'Not Assigned',
            'attendance' => $attendance,
            'leaves' => $leaves,
            'email' => $emp['email'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Employee Reports</title>
    <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css'>
    <style>
        body{background:#f6f7fb;font-family:'Segoe UI',Arial,sans-serif;}
        .container{max-width:1000px;margin:40px auto 0 auto;background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(30,60,180,.09);padding:28px 32px;}
        h2{color:#1e3a8a;text-align:center;margin-bottom:28px;}
        table{width:100%;border-collapse:collapse;margin-top:22px;}
        th,td{padding:13px 9px;text-align:left;}
        th{background:#e7eaf6;color:#1e3a8a;letter-spacing:.5px;}
        tr:nth-child(even){background:#f6f7fb;}
        tr:hover{background:#f0f4ff;}
        .back-btn{background:#195ffc;color:#fff;border:none;padding:10px 24px;border-radius:8px;margin-top:22px;font-weight:600;font-size:15px;cursor:pointer;text-decoration:none;transition:background .15s;display:inline-block;}
        .back-btn:hover{background:#153e90;}
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-users"></i> Employee Reports</h2>
        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Attendance</th>
                    <th>Leave Requests</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($employee_data as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                    <td><?php echo $row['attendance']; ?></td>
                    <td><?php echo $row['leaves']; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if(empty($employee_data)): ?><tr><td colspan='5' style='text-align:center;'>No employees found.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <div style='text-align:center;'>
            <a class='back-btn' href='reports.php'>&#8592; Back to Reports</a>
        </div>
    </div>
</body>
</html>

