<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

header('Content-Type: application/json');

try {
    // Get form data
    $task_id = isset($_POST['task_id']) ? intval($_POST['task_id']) : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    $user_id = $_SESSION['user_id'];

    // Validate input
    if ($task_id <= 0) {
        throw new Exception('Invalid task ID');
    }

    if (empty($status) || !in_array($status, ['Completed', 'Incomplete'])) {
        throw new Exception('Invalid status. Must be Completed or Incomplete');
    }

    // Verify task belongs to the logged-in user
    $check_task = $conn->prepare("SELECT id, employee_id FROM tasks WHERE id = ?");
    $check_task->bind_param("i", $task_id);
    $check_task->execute();
    $result = $check_task->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Task not found');
    }

    $task = $result->fetch_assoc();
    
    if ($task['employee_id'] != $user_id) {
        throw new Exception('You do not have permission to update this task');
    }

    // --- Prevent changing status if already Incomplete or Completed ---
    $check_lock = $conn->prepare("SELECT status FROM tasks WHERE id = ? AND employee_id = ?");
    $check_lock->bind_param("ii", $task_id, $user_id);
    $check_lock->execute();
    $lock_result = $check_lock->get_result();
    $row = $lock_result->fetch_assoc();
    if (!$row || in_array($row['status'], ['Completed', 'Incomplete'])) {
        throw new Exception('You cannot update this task. It is already locked as ' . $row['status']);
    }
    // Update task status
    $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ? AND employee_id = ?");
    $stmt->bind_param("sii", $status, $task_id, $user_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Task status updated successfully']);
    } else {
        throw new Exception('Failed to update task status: ' . $conn->error);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>

