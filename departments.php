<?php
session_start();
require_once 'config.php'; // Ensure this file contains your database connection settings

// Handle form submission for adding a new department
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $departmentName = $_POST['department_name'];

    // Prepare SQL statement to insert new department
    $insertSql = "INSERT INTO departments (name) VALUES (?)";
    $stmt = $conn->prepare($insertSql);
    $stmt->bind_param("s", $departmentName);

    if ($stmt->execute()) {
        $successMessage = "Department added successfully!";
    } else {
        $errorMessage = "Error adding department: " . htmlspecialchars($stmt->error);
    }

    $stmt->close();
}

// Handle department deletion
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];

    // Prepare SQL statement to delete department
    $deleteSql = "DELETE FROM departments WHERE id = ?";
    $stmt = $conn->prepare($deleteSql);
    $stmt->bind_param("i", $deleteId);

    if ($stmt->execute()) {
        $successMessage = "Department deleted successfully!";
    } else {
        $errorMessage = "Error deleting department: " . htmlspecialchars($stmt->error);
    }

    $stmt->close();
}

// Fetch existing departments from the database
$sql = "SELECT * FROM departments";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
    <style>
        /* Specific styles for department management */
        .dept-box {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 30px;
        }
        form { display: flex; flex-direction: column; gap: 15px; margin-bottom: 30px; }
        input[type="text"] { padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 15px; background: #fcfcfc; }
        button { padding: 12px; background-color: #007bff; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        button:hover { background-color: #0056b3; transform: translateY(-2px); }
        .success { color: #28a745; text-align: center; margin-bottom: 15px; font-weight: 600; }
        .error { color: #dc3545; text-align: center; margin-bottom: 15px; font-weight: 600; }
        ul { list-style: none; padding: 0; }
        li { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; border-radius: 8px; transition: background 0.2s; }
        li:hover { background-color: #f8f9fa; }
        .delete-button { background-color: #fee2e2; color: #dc2626; text-decoration: none; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; transition: all 0.2s; }
        .delete-button:hover { background-color: #fecaca; }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="header">
                <h1>Departments</h1>
                <div class="user-info">
                    <div class="admin-badge">Admin</div>
                </div>
            </div>

            <div class="dept-box">
        <h1>Department Management</h1>

        <?php if (!empty($successMessage)): ?>
            <p class="success"><?php echo htmlspecialchars($successMessage); ?></p>
        <?php endif; ?>
        <?php if (!empty($errorMessage)): ?>
            <p class="error"><?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="text" name="department_name" placeholder="Department Name" required>
            <button type="submit" name="action" value="add">Add Department</button>
        </form>

        <h2>Existing Departments</h2>
        <ul>
            <?php while ($row = $result->fetch_assoc()): ?>
                <li>
                    <?php echo htmlspecialchars($row['name']); ?>
                    <a href="?delete_id=<?php echo $row['id']; ?>" class="delete-button">Delete</a>
                </li>
            <?php endwhile; ?>
            </div> <!-- end dept-box -->
        </div> <!-- end main-content -->
    </div> <!-- end container -->
</body>
</html> 