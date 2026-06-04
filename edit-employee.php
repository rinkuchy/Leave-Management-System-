<?php
session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

$error = '';
$success = '';

// Fetch employee data
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $employee = $result->fetch_assoc();

        if (!$employee) {
            $_SESSION['error'] = "Employee not found!";
            header("Location: employee.php");
            exit();
        }
    } catch (Exception $e) {
        $error = "Error fetching employee: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid employee ID!";
    header("Location: employee.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $position = trim($_POST['position']);
        $department_id = (int)$_POST['department_id'];

        if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($position) || empty($department_id)) {
            throw new Exception("Please fill in all required fields.");
        }

        $sql = "UPDATE employees SET first_name = ?, last_name = ?, email = ?, phone = ?, position = ?, department_id = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssii", $first_name, $last_name, $email, $phone, $position, $department_id, $id);

        if ($stmt->execute()) {
            $_SESSION['success'] = "Employee updated successfully!";
            header("Location: employee.php");
            exit();
        } else {
            throw new Exception("Failed to update employee record.");
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Ensure required departments exist in database
$required_departments = ['IT', 'Finance', 'Accounts', 'Office Management', 'Design'];
try {
    foreach ($required_departments as $dept_name) {
        $check_stmt = $conn->prepare("SELECT id FROM departments WHERE name = ?");
        $check_stmt->bind_param("s", $dept_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            // Department doesn't exist, create it
            $insert_stmt = $conn->prepare("INSERT INTO departments (name) VALUES (?)");
            $insert_stmt->bind_param("s", $dept_name);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
} catch (Exception $e) {
    // Log error but continue
    error_log("Error ensuring departments exist: " . $e->getMessage());
}

// Fetch departments for dropdown
try {
    $dept_query = "SELECT id, name FROM departments ORDER BY 
                    CASE name 
                        WHEN 'IT' THEN 1
                        WHEN 'Finance' THEN 2
                        WHEN 'Accounts' THEN 3
                        WHEN 'Office Management' THEN 4
                        WHEN 'Design' THEN 5
                        ELSE 6
                    END, name";
    $dept_result = $conn->query($dept_query);
    if (!$dept_result) {
        throw new Exception("Error fetching departments: " . $conn->error);
    }
} catch (Exception $e) {
    $error = "Error fetching departments: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        /* Specific styles for edit employee form */
        .form-box {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .form-container h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
            font-weight: 700;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 15px;
        }
        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 14px;
        }
        .form-group input, .form-group select {
            padding: 12px;
            font-size: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fcfcfc;
            transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
            outline: none;
        }
        .form-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .btn {
            padding: 12px 25px;
            font-size: 15px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }
        .btn-secondary { background-color: #f1f2f6; color: #57606f; }
        .btn-secondary:hover { background-color: #e1e2e6; }
        .btn-primary { background-color: #007bff; color: #fff; }
        .btn-primary:hover { background-color: #0056b3; transform: translateY(-2px); }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; }
        .alert-error { background-color: #ffe8e6; color: #b42318; border: 1px solid #f3b0aa; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Edit Employee</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <div class="form-box">
    <div class="form-container">
        <h2><i class="fas fa-user-edit"></i> Edit Employee</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" class="employee-form">
            <div class="form-grid">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($employee['first_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($employee['last_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($employee['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($employee['phone']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Position</label>
                    <input type="text" name="position" value="<?php echo htmlspecialchars($employee['position']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id" required>
                        <?php while ($dept = $dept_result->fetch_assoc()): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($dept['id'] == $employee['department_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                </div>
            </div>

            <div class="form-actions">
                <a href="employee.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
            </div> <!-- end form-container -->
        </div> <!-- end form-box -->
    </div> <!-- end main-content -->
</div> <!-- end container -->

</body>
</html>