<?php
session_start();
require_once 'config.php';

$error = '';

if ($conn && isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Username/Email and password are required";
    } else {
        $sql = "SELECT * FROM admin WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $error = "SQL Error: " . $conn->error;
        } else {
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $admin = $result->fetch_assoc();
                $db_password = $admin['password'];
                $password_match = false;

                // Check if password is hashed with password_hash() (starts with $2y$ or $2a$ or $2b$)
                if (password_verify($password, $db_password)) {
                    $password_match = true;
                }
                // Check if password is stored as plain text
                elseif ($password === $db_password) {
                    $password_match = true;
                    // Update to hashed password for security
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $admin['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                }
                // Check if password is MD5 hashed
                elseif (md5($password) === $db_password) {
                    $password_match = true;
                    // Update to hashed password for security
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $admin['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                }
                // Check if password is SHA1 hashed
                elseif (sha1($password) === $db_password) {
                    $password_match = true;
                    // Update to hashed password for security
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $hashed_password, $admin['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                }

                if ($password_match) {
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['is_admin'] = true;

                    header("Location: a-dashboard.php");
                    exit;
                } else {
                    $error = "Invalid password";
                }

            } elseif ($result->num_rows === 0) {
                $error = "Admin not found. Please check your username/email.";
            } else {
                $error = "Multiple admin accounts found. Please contact administrator.";
            }

            $stmt->close();
        }
    }
} elseif (!$conn) {
    $error = "Database connection failed. Please check your configuration.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <style>
        body { font-family: Arial; background:#f4f4f4; }
        .box {
            width:350px; margin:100px auto; padding:30px;
            background:#fff; box-shadow:0 0 10px #ccc;
        }
        input { width:100%; padding:10px; margin:10px 0; }
        button { width:100%; padding:10px; background:#007bff; color:#fff; border:none; }
        .error { color:red; text-align:center; }
    </style>
</head>
<body>

<div class="box">
    <h2>Admin Login</h2>

    <form method="POST">
        <input type="text" name="username" placeholder="Username or Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
        <div style="text-align: center; margin-top: 15px;">
            <a href="forgot-password.php" style="color: #666; text-decoration: none; font-size: 14px;">Forgot Password?</a>
        </div>
    </form>

    <?php if ($error): ?>
        <p class="error"><?= $error ?></p>
    <?php endif; ?>
</div>

</body>
</html>
