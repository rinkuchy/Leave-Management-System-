<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';
$step = 1; // 1: Select Type & Verify, 2: Reset Password
$user_type = isset($_POST['user_type']) ? $_POST['user_type'] : '';
$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify'])) {
        $user_type = $_POST['user_type'];
        if ($user_type === 'admin') {
            $username = trim($_POST['username']);
            
            $stmt = $conn->prepare("SELECT id FROM admin WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $user_id = $row['id'];
                $step = 2;
            } else {
                $error = "Admin username not found.";
            }
            $stmt->close();
        } else {
            $email = trim($_POST['email']);
            
            $stmt = $conn->prepare("SELECT id FROM employees WHERE email = ? AND is_deleted != 'Y'");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $user_id = $row['id'];
                $step = 2;
            } else {
                $error = "Employee email not found.";
            }
            $stmt->close();
        }
    } elseif (isset($_POST['reset'])) {
        $user_id = $_POST['user_id'];
        $user_type = $_POST['user_type'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($password !== $confirm_password) {
            $error = "Passwords do not match.";
            $step = 2;
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
            $step = 2;
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            if ($user_type === 'admin') {
                $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
            } else {
                $stmt = $conn->prepare("UPDATE employees SET password = ? WHERE id = ?");
            }
            $stmt->bind_param("si", $hashed_password, $user_id);
            if ($stmt->execute()) {
                $success = "Password reset successfully! You can now login.";
                $step = 3; // Success state
            } else {
                $error = "Failed to reset password. Please try again.";
                $step = 2;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - LMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            text-align: center;
            color: #1e3a8a;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #4b5563;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            box-sizing: border-box;
            transition: all 0.3s;
        }
        input:focus {
            border-color: #2563eb;
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #6b7280;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover {
            color: #2563eb;
        }
        .hidden { display: none; }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fas fa-key"></i> Reset Password</h2>

    <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
        <div style="text-align: center;">
            <a href="index.php" class="btn" style="text-decoration: none; display: block; margin-top: 10px;">Return to Home</a>
        </div>
    <?php endif; ?>

    <?php if ($step == 1): ?>
        <form method="POST">
            <div class="form-group">
                <label>User Type</label>
                <select name="user_type" id="user_type" onchange="toggleFields()">
                    <option value="employee" <?php echo $user_type == 'employee' ? 'selected' : ''; ?>>Employee</option>
                    <option value="admin" <?php echo $user_type == 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>

            <div id="common_email" class="form-group <?php echo $user_type == 'admin' ? 'hidden' : ''; ?>">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter your registered email">
            </div>

            <div id="admin_fields" class="form-group <?php echo $user_type == 'admin' ? '' : 'hidden'; ?>">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter your username">
            </div>


            <button type="submit" name="verify" class="btn">Verify Identity</button>
            <a href="index.php" class="back-link">Back to Login</a>
        </form>
    <?php elseif ($step == 2): ?>
        <form method="POST">
            <input type="hidden" name="user_type" value="<?php echo $user_type; ?>">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="password" required minlength="6" placeholder="At least 6 characters">
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required placeholder="Re-enter password">
            </div>

            <button type="submit" name="reset" class="btn">Reset Password</button>
        </form>
    <?php endif; ?>
</div>

<script>
function toggleFields() {
    const type = document.getElementById('user_type').value;
    const adminFields = document.getElementById('admin_fields');
    const commonEmail = document.getElementById('common_email');
    
    const adminInput = adminFields.querySelector('input');
    const emailInput = commonEmail.querySelector('input');

    if (type === 'admin') {
        adminFields.classList.remove('hidden');
        commonEmail.classList.add('hidden');
        adminInput.required = true;
        emailInput.required = false;
    } else {
        adminFields.classList.add('hidden');
        commonEmail.classList.remove('hidden');
        adminInput.required = false;
        emailInput.required = true;
    }
}
// Run once on load to ensure correct state
window.onload = toggleFields;
</script>

</body>
</html>
