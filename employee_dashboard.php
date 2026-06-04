
<?php
session_start();
require_once 'config.php'; // Ensure this file contains database connection settings

if (isset($db_error) && $db_error) {
    $error = "Database Connection Error: " . $db_error;
}

// Handle Employee Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['employee_login']) && !isset($db_error)) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        // Check if email exists in the database
        $sql = "SELECT id, password FROM employees WHERE is_deleted != 'Y' AND email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Check if password is set
            if (!empty($user['password'])) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['email'] = $email;
                    header("Location: profile.php");
                    exit();
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                $error = "Password not set. Please <a href='login.php' style='color: #2563eb;'>set your password first</a>.";
            }
        } else {
            $error = "Invalid email or password.";
        }
        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Blurred background elements */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.3;
            z-index: 0;
        }

        .navbar {
            position: absolute;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 10;
        }

        .nav-btn {
            padding: 10px 25px;
            border-radius: 25px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .nav-btn.admin {
            background: #2563eb;
            color: white;
        }

        .nav-btn.employee {
            background: white;
            color: #2563eb;
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .dashboard-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 1000px;
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .dashboard-title {
            font-size: 28px;
            font-weight: 700;
            color: #1f2937;
            text-align: center;
            margin-bottom: 40px;
            letter-spacing: 1px;
        }

        .dashboard-content {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }

        .section {
            background: #f9fafb;
            border-radius: 15px;
            padding: 25px;
            max-width: 500px;
            width: 100%;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #2563eb;
        }



        .login-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group input {
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
        }

        .login-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .login-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #6b7280;
            font-size: 14px;
        }



        .back-dashboard-btn {
            background: #6b7280;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-dashboard-btn:hover {
            background: #4b5563;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            color: white;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .dashboard-content {
                grid-template-columns: 1fr;
            }
            
            .dashboard-card {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <a href="admin_login.php" class="nav-btn admin">Admin</a>
        <a href="employee_dashboard.php" class="nav-btn employee">Employee</a>
    </div>

    <div class="dashboard-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 class="dashboard-title" style="margin: 0;">EMPLOYEE DASHBOARD</h1>
            <a href="index.php" class="back-dashboard-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <div class="dashboard-content">


            <!-- Employee Login Section -->
            <div class="section">
                <h2 class="section-title">
                    EMPLOYEE LOGIN
                    <i class="fas fa-lock"></i>
                </h2>
                <form class="login-form" method="POST" id="emailOnlyForm" action="set_password.php" autocomplete="off">
                    <?php if (isset($error)): ?>
                        <div style="color: #dc3545; font-size: 13px; margin-bottom: 10px; padding: 8px; background: #f8d7da; border-radius: 5px;">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
    <input type="email" name="email" id="emp_email" placeholder="Email" required>
    <button type="submit" class="login-btn" style="margin-top: 10px;">Next</button>
</div>
<div style="text-align: center; margin-top: 15px;">
    <a href="forgot-password.php" style="color: #6b7280; text-decoration: none; font-size: 14px;">Forgot Password?</a>
</div>
</form>
            </div>
        </div>

       
    </div>
</body>
</html>


