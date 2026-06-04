<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

try {
    // Fetch all employees and their metrics
    $sql = "SELECT e.id, e.first_name, e.last_name, d.name as department_name,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id AND status = 'Present') as present_days,
            (SELECT COUNT(*) FROM attendance WHERE employee_id = e.id) as total_days,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed') as pending_tasks,
            (SELECT COUNT(*) FROM tasks WHERE employee_id = e.id AND status != 'Completed' AND priority = 'Critical') as critical_tasks,
            (SELECT COUNT(*) FROM leave_requests WHERE employee_id = e.id) as leave_history
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE (e.is_deleted IS NULL OR e.is_deleted != 'Y')
            ORDER BY e.first_name ASC";
    
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception("Error fetching data: " . $conn->error);
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Algorithm Insights - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        .logic-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-top: 20px;
        }
        .formula-card {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin-bottom: 25px;
            font-family: 'Courier New', Courier, monospace;
        }
        .formula-card h3 { margin-top: 0; color: #007bff; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .formula-card p { margin: 5px 0; font-size: 14px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #edf2f7; }
        th { background: #f1f5f9; font-weight: 600; font-size: 13px; text-transform: uppercase; color: #475569; }
        
        .math-cell { font-family: 'Courier New', Courier, monospace; font-size: 12px; color: #0369a1; background: #f0f9ff; padding: 5px; border-radius: 4px; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .badge-danger { background: #fee2e2; color: #b91c1c; }
        
        .star-rating { color: #fbbf24; font-weight: bold; }
        
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            color: #1e293b;
        }
        .section-title i { color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1><i class="fas fa-brain"></i> Algorithm Insights</h1>
                <div class="user-info">
                    <span class="admin-badge">System Logic Transparency</span>
                </div>
            </div>

            <!-- Algorithm Documentation Section -->
            <div class="logic-container">
                <div class="section-title">
                    <i class="fas fa-info-circle fa-lg"></i>
                    <h2>Algorithm Documentation</h2>
                </div>
                
                <div class="grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="formula-card">
                        <h3>1. Recommendation Algorithm</h3>
                        <p><strong>Variables:</strong></p>
                        <p>P = Present Days, D = Total Days</p>
                        <p>Tp = Pending Tasks, Tc = Critical Tasks</p>
                        <p><strong>Formula:</strong></p>
                        <p>Sa (Attendance) = ( (P/D) * 5 ) * 0.60</p>
                        <p>Pw (Workload) = (Tp / 3) * 0.5</p>
                        <p>Pc (Criticality) = Tc * 1.5</p>
                        <p><strong>Result (y) = Sa - Pw - Pc</strong></p>
                    </div>

                    <div class="formula-card" style="border-left-color: #28a745;">
                        <h3>2. Rule-Based Approval</h3>
                        <p><strong>Decision Logic:</strong></p>
                        <p>IF Balance < Requested Days -> <strong>REJECTED</strong></p>
                        <p>ELSE IF Emergency = 1 -> <strong>APPROVED</strong></p>
                        <p>ELSE IF Score (y) >= 4.5 -> <strong>APPROVED</strong></p>
                        <p>ELSE IF Score (y) >= 3.0 -> <strong>PENDING</strong></p>
                        <p>ELSE -> <strong>REJECTED</strong></p>
                    </div>
                </div>
            </div>

            <!-- Live Calculation Table -->
            <div class="logic-container">
                <div class="section-title">
                    <i class="fas fa-calculator fa-lg"></i>
                    <h2>Live Logic Simulation</h2>
                </div>
                <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">This table shows how the system is currently evaluating each employee based on their live performance data.</p>
                
                <table>
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Metrics (P/D/Tp/Tc)</th>
                            <th>Mathematical Breakdown</th>
                            <th>Score (y)</th>
                            <th>System Decision</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php
                            // 1. Attendance Score
                            $p = $row['present_days'];
                            $d = $row['total_days'] > 0 ? $row['total_days'] : 1;
                            $tp = $row['pending_tasks'];
                            $tc = $row['critical_tasks'];
                            
                            $sa = (($p / $d) * 5) * 0.60;
                            
                            // 2. Workload Penalty
                            $pw = floor($tp / 3) * 0.5;
                            
                            // 3. Criticality Penalty
                            $pc = $tc * 1.5;
                            
                            // 4. Final Score
                            $y = $sa - $pw - $pc;
                            $y = max(0.5, min(5.0, $y)); // Clamp between 0.5 and 5.0
                            
                            // 5. Rule Based Decision
                            $decision = "Rejected";
                            $badge_class = "badge-danger";
                            
                            if ($y >= 4.5) {
                                $decision = "Auto-Approved";
                                $badge_class = "badge-success";
                            } elseif ($y >= 3.0) {
                                $decision = "Manual Review";
                                $badge_class = "badge-warning";
                            }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($row['department_name'] ?? 'General'); ?></small>
                                </td>
                                <td>
                                    <small>P:<?php echo $p; ?> | D:<?php echo $d; ?> | Tp:<?php echo $tp; ?> | Tc:<?php echo $tc; ?></small>
                                </td>
                                <td class="math-cell">
                                    (<?php echo round($p/$d, 2); ?> * 5 * 0.6) - (<?php echo floor($tp/3); ?> * 0.5) - (<?php echo $tc; ?> * 1.5)
                                </td>
                                <td>
                                    <span class="star-rating">
                                        <?php echo number_format($y, 1); ?> <i class="fas fa-star"></i>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $decision; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
