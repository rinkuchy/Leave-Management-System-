<?php
session_start();
require_once 'config.php';

$passwordExists = false;
$isLoginMode = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!$email || !$password) {
        $error = 'Email and password are required.';
    } else {
        // Check if user exists and if password is already set
        $sql = "SELECT id, password FROM employees WHERE email = ? AND is_deleted != 'Y'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 0) {
            $error = 'No account found for this email.';
        } else {
            $row = $result->fetch_assoc();
            $userid = $row['id'];
            $existingPassword = $row['password'];
            
            // Check if password already exists (login mode)
            if (!empty($existingPassword)) {
                // Verify password for login
                if (password_verify($password, $existingPassword)) {
                    $_SESSION['user_id'] = $userid;
                    $_SESSION['email'] = $email;
                    header('Location: profile.php');
                    exit();
                } else {
                    $error = 'Invalid password. Please try again.';
                    $passwordExists = true;
                    $isLoginMode = true;
                }
            } else {
                // Set new password (password doesn't exist)
                if (strlen($password) < 6) {
                    $error = 'Password must be at least 6 characters.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $update = $conn->prepare("UPDATE employees SET password = ? WHERE id = ?");
                    $update->bind_param('si', $hash, $userid);
                    if ($update->execute()) {
                        $_SESSION['user_id'] = $userid;
                        $_SESSION['email'] = $email;
                        header('Location: profile.php');
                        exit();
                    } else {
                        $error = 'Could not set password. Try again.';
                    }
                }
            }
        }
        $stmt->close();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    // Email submitted, check if password exists
    $email = trim($_POST['email']);
    $sql = "SELECT password FROM employees WHERE email = ? AND is_deleted != 'Y'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $passwordExists = !empty($row['password']);
        $isLoginMode = $passwordExists;
    } else {
        $error = 'No account found for this email.';
    }
    $stmt->close();
} elseif (isset($_GET['email'])) {
    $email = trim($_GET['email']);
    // Check if password exists
    $sql = "SELECT password FROM employees WHERE email = ? AND is_deleted != 'Y'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $passwordExists = !empty($row['password']);
        $isLoginMode = $passwordExists;
    }
    $stmt->close();
} else {
    $email = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body{display:flex;justify-content:center;align-items:center;min-height:100vh;background:#f4f5fa;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;}
        .set-password-box{background:#fff;padding:30px 35px;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,0.12);width:400px;max-width:90vw}
        h2{text-align:center;color:#1e3a8a;margin-bottom:20px;}
        .form-group{margin-bottom:18px;}
        label{color:#333;font-size:14px;display:block;margin-bottom:6px;}
        input{width:100%;padding:12px 15px;border:2px solid #e5e7eb;border-radius:8px;font-size:16px;transition:border-color .2s}
        input:focus{border-color:#2563eb;outline:none;}
        .submit-btn{background:#2563eb;color:#fff;border:none;width:100%;padding:12px 0;margin-top:12px;border-radius:8px;font-weight:600;font-size:16px;cursor:pointer;transition:.2s;}
        .submit-btn:hover{background:#1d4ed8;}
        .back-link{display:inline-block;margin-top:18px;color:#2563eb;text-align:center;text-decoration:none;}
        .back-link:hover{text-decoration:underline;color:#1d4ed8;}
        .error{background:#fbeee0;color:#e74c3c;border-radius:6px;font-size:13px;padding:9px 0;margin-bottom:15px;text-align:center}
    </style>
</head>
<body>
<div class="set-password-box">
    <h2><i class="fas fa-lock"></i> <?php echo $isLoginMode ? 'Enter Your Password' : 'Set Your Password'; ?></h2>
    <?php if(!empty($error)): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
        <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
        <div class="form-group">
            <label for="password"><?php echo $isLoginMode ? 'Password:' : 'New Password:'; ?></label>
            <input type="password" name="password" id="password" required <?php echo !$isLoginMode ? 'minlength="6"' : ''; ?> placeholder="<?php echo $isLoginMode ? 'Enter your password' : 'Enter new password'; ?>">
        </div>
        <button type="submit" class="submit-btn"><?php echo $isLoginMode ? 'Login' : 'Set Password'; ?></button>
        <?php if ($isLoginMode): ?>
            <div style="text-align: center; margin-top: 15px;">
                <a href="forgot-password.php" style="color: #666; text-decoration: none; font-size: 14px;">Forgot Password?</a>
            </div>
        <?php endif; ?>
    </form>
    <a class="back-link" href="employee_dashboard.php">&#8592; Go Back</a>
</div>
</body>
</html>

