<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['is_admin'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

header('Content-Type: application/json');

try {
    // Get form data
    $employee_id = isset($_POST['employee_id']) ? intval($_POST['employee_id']) : 0;
    $task_description = isset($_POST['task_description']) ? trim($_POST['task_description']) : '';
    $due_date = isset($_POST['due_date']) && !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    // Validate input
    if ($employee_id <= 0) {
        throw new Exception('Invalid employee ID');
    }

    if (empty($task_description)) {
        throw new Exception('Task description is required');
    }

    // Verify employee exists
    $check_employee = $conn->prepare("SELECT id FROM employees WHERE id = ?");
    $check_employee->bind_param("i", $employee_id);
    $check_employee->execute();
    $result = $check_employee->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Employee not found');
    }

    // Create tasks table if it doesn't exist
    $create_tasks_table = "CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        task_description TEXT NOT NULL,
        assigned_date DATE NOT NULL,
        due_date DATE,
        status VARCHAR(20) DEFAULT 'Pending',
        priority VARCHAR(20) DEFAULT 'Normal',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    )";
    $conn->query($create_tasks_table);

    // Also check if priority column exists, if not add it (for existing installations)
    $check_priority = $conn->query("SHOW COLUMNS FROM tasks LIKE 'priority'");
    if ($check_priority->num_rows == 0) {
        $conn->query("ALTER TABLE tasks ADD COLUMN priority VARCHAR(20) DEFAULT 'Normal' AFTER status");
    }

    $priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'Normal';
    $assigned_date = date('Y-m-d');
    $status = 'Pending';

    if ($due_date) {
        // Prevent before-today due date
        if (strtotime($due_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Due date cannot be before today.');
        }
        $stmt = $conn->prepare("INSERT INTO tasks (employee_id, task_description, assigned_date, due_date, status, priority) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $employee_id, $task_description, $assigned_date, $due_date, $status, $priority);
    } else {
        $stmt = $conn->prepare("INSERT INTO tasks (employee_id, task_description, assigned_date, due_date, status, priority) VALUES (?, ?, ?, NULL, ?, ?)");
        $stmt->bind_param("issss", $employee_id, $task_description, $assigned_date, $status, $priority);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Task assigned successfully']);
    } else {
        throw new Exception('Failed to assign task: ' . $conn->error);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

