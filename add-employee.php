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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'email', 'phone', 'position', 'department_id'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("All fields are required. Please fill in {$field}.");
            }
        }

        // Validate email
        $email = trim($_POST['email']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        // Validate phone number (must start with 97 or 98 and be exactly 10 digits)
        $phone = trim($_POST['phone']);
        if (!preg_match('/^(97|98)\d{8}$/', $phone)) {
            throw new Exception("Phone number must start with 97 or 98 and be exactly 10 digits.");
        }

        // Prepare SQL statement
        $sql = "INSERT INTO employees (first_name, last_name, email, phone, position, department_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        // Prepare statement
        if ($stmt = $conn->prepare($sql)) {
            // Get and sanitize form data
            $first_name = trim($_POST['first_name']);
            $last_name = trim($_POST['last_name']);
            $position = trim($_POST['position']);
            $department_id = trim($_POST['department_id']);
            $status = 'Active';

            // Bind parameters
            $stmt->bind_param("sssssss", 
                $first_name,
                $last_name,
                $email,
                $phone,
                $position,
                $department_id,
                $status
            );

            
            // Execute the statement
            if ($stmt->execute()) {
                $employeeId = $stmt->insert_id;

            // Insert into leave_balances for the new employee
            $maxAllowedLeaves = 20; // Example default value
            $remainingLeaves = 20; // Example default value
            $leavesTaken = 0; // Example default value

            $sql_leave_balance = "INSERT INTO leave_balances (employee_id, max_allowed_leaves, remaining_leaves, leaves_taken) VALUES (?, ?, ?, ?)";
            $stmt_leave_balance = $conn->prepare($sql_leave_balance);
            $stmt_leave_balance->bind_param("iiii", $employeeId, $maxAllowedLeaves, $remainingLeaves, $leavesTaken);

            if ($stmt_leave_balance->execute()) {
                $success .= " Leave balance initialized successfully.";
            } else {
                $error = "Error initializing leave balance: " . htmlspecialchars($stmt_leave_balance->error);
            }
                $_SESSION['success'] = "Employee {$first_name} {$last_name} has been added successfully!";
                header("Location: employee.php");
                exit();
    
            } else {
                throw new Exception("Error adding employee: " . $stmt->error);
            }
        } else {
            throw new Exception("Error preparing statement: " . $conn->error);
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
    <title>Add Employee</title>
    <link rel="stylesheet" href="add-employee.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<style>
    /* Specific styles for add employee form */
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
    .alert-success { background-color: #e8f6ef; color: #1b7a37; border: 1px solid #a6d9b9; }
</style>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Add Employee</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <div class="form-box">
        <div class="form-container">
            <h2><i class="fas fa-user-plus"></i> Add New Employee</h2>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']);
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="employee-form" novalidate>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" 
                               value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" 
                               value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" 
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                               pattern="^(97|98)\d{8}$"
                               title="Phone number must start with 97 or 98 and be exactly 10 digits"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="position">Position</label>
                        <input type="text" id="position" name="position" 
                               value="<?php echo isset($_POST['position']) ? htmlspecialchars($_POST['position']) : ''; ?>" 
                               required>
                    </div>

                    <div class="form-group">
                        <label for="department_id">Department</label>
                        <select id="department_id" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php while ($dept = $dept_result->fetch_assoc()): ?>
                                <option value="<?php echo $dept['id']; ?>" 
                                    <?php echo (isset($_POST['department_id']) && $_POST['department_id'] == $dept['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    </div>
                </div>

                <div class="form-actions">
                    <a href="employee.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Employee
                    </button>
                </div>
            </form>
            </div> <!-- end form-container -->
        </div> <!-- end form-box -->
    </div> <!-- end main-content -->
</div> <!-- end container -->

    <script>
    // Form validation
    document.querySelector('.employee-form').addEventListener('submit', function(e) {
        const position = document.getElementById('position').value.trim();
        const department = document.getElementById('department_id').value;
        const phone = document.getElementById('phone').value.trim();
        const phoneRegex = /^(97|98)\d{8}$/;
        
        if (!position) {
            e.preventDefault();
            alert('Please enter the employee position');
            document.getElementById('position').focus();
            return;
        }
        
        if (!department) {
            e.preventDefault();
            alert('Please select a department');
            document.getElementById('department_id').focus();
            return;
        }

        if (!phoneRegex.test(phone)) {
            e.preventDefault();
            alert('Phone number must start with 97 or 98 and be exactly 10 digits');
            document.getElementById('phone').focus();
            return;
        }
    });
    </script>
</body>
</html>

