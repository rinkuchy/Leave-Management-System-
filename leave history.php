<?php
session_start();
require_once 'config.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch user data
$userId = $_SESSION['user_id'];
$sql_history = "SELECT leave_type, start_date, end_date, reason, status FROM leave_requests WHERE employee_id = ?";
$stmt_history = $conn->prepare($sql_history);
$stmt_history->bind_param("i", $userId);
$stmt_history->execute();
$result_history = $stmt_history->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave History</title>
    <style>
        /* Base Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f2f5;
            padding: 50px;
            margin: 0;
        }

        /* Container */
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 30px;
            position: relative;
        }

        /* Navigation Header */
        .nav-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }

        .back-link {
            text-decoration: none;
            color: #1a73e8;
            font-weight: 600;
            font-size: 15px;
            display: flex;
            align-items: center;
            transition: 0.3s;
        }

        .back-link:hover {
            color: #0d47a1;
            text-decoration: underline;
        }

        /* Header Title */
        h2 {
            flex-grow: 1;
            text-align: center;
            margin: 0;
            color: #333;
            font-size: 24px;
        }

        /* Table Styles */
        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .history-table th, .history-table td {
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            text-align: left;
        }

        .history-table th {
            background: #1a73e8;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
        }

        .history-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .history-table tr:hover {
            background-color: #f1f4f9;
        }

        /* Status Badge Styling */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }

        /* Responsive Styles */
        @media (max-width: 768px) {
            body { padding: 20px; }
            .container { padding: 15px; }
            .history-table { font-size: 14px; }
            .history-table th, .history-table td { padding: 8px; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="nav-header">
            <a href="profile.php" class="back-link">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Back to Profile
            </a>
            <h2>Leave History</h2>
        </div>

        <?php if ($result_history && $result_history->num_rows > 0): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result_history->fetch_assoc()): 
                        // Logic to determine status class
                        $statusClass = 'status-pending';
                        if(strtolower($row['status']) == 'approved') $statusClass = 'status-approved';
                        if(strtolower($row['status']) == 'rejected') $statusClass = 'status-rejected';
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['leave_type']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['reason']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <?php echo htmlspecialchars($row['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <p>No leave history records found in your account.</p>
                <a href="leave_request.php" style="color: #1a73e8; text-decoration: none; font-weight: bold;">Apply for Leave</a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>