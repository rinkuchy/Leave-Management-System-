<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch data
$total_tasks = $completed_tasks = $incomplete_tasks = 0;
$result = $conn->query("SELECT COUNT(*) as count FROM tasks");
$total_tasks = $result ? (int)$result->fetch_assoc()['count'] : 0;
$result = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'");
$completed_tasks = $result ? (int)$result->fetch_assoc()['count'] : 0;
$result = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending' OR status = 'Incomplete'");
$incomplete_tasks = $result ? (int)$result->fetch_assoc()['count'] : 0;

?>
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Task Completion Pie Chart</title>
    <script src='https://cdn.jsdelivr.net/npm/chart.js'></script>
    <style>
        body { background: #f6f7fb; font-family: 'Segoe UI', Arial, sans-serif; }
        .centered-box { background: #fff; border-radius: 18px; box-shadow: 0 2px 16px rgba(0,0,0,0.08); width: 460px; max-width: 92vw; margin: 50px auto; padding: 30px; text-align: center; }
        h2 { color: #1c347d; margin-bottom: 24px;}
        .btn-back { display: inline-block; background: #15b3d7; color: #fff; border: none; padding: 10px 28px; border-radius: 8px; margin-top: 34px; font-weight: 600; font-size: 15px; cursor:pointer; text-decoration: none; transition: background 0.15s; }
        .btn-back:hover { background: #1181a4; }
    </style>
</head>
<body>
    <div class='centered-box'>
        <h2><i class="fas fa-chart-pie"></i> Task Completion Pie Chart</h2>
        <canvas id='completionPie' width='350' height='350'></canvas>
        <div style='margin-top:28px; font-size:15px; color:#1c347d;'>
            Total Tasks: <b><?php echo $total_tasks; ?></b><br>
            Completed: <span style='color:#28a745;'><?php echo $completed_tasks; ?></span> &mdash; Incomplete: <span style='color:#dc3545;'><?php echo $incomplete_tasks; ?></span>
        </div>
        <a href='reports.php' class='btn-back'>&#8592; Back to Reports</a>
    </div>
    <script src='https://kit.fontawesome.com/2c156f93e3.js' crossorigin='anonymous'></script>
    <script>
        const ctx = document.getElementById('completionPie').getContext('2d');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Incomplete'],
                datasets: [{
                    data: [<?php echo $completed_tasks; ?>, <?php echo $incomplete_tasks; ?>],
                    backgroundColor: [ '#28a745', '#dc3545' ],
                }]
            },
            options: {
                responsive: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: 16 } }
                    }
                }
            }
        });
    </script>
</body>
</html>

