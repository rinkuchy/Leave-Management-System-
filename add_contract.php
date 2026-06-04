<?php
include 'config.php';

if (isset($_POST['submit'])) {
    $employee_id = $_POST['employee_id'];
    $contract_type = $_POST['contract_type'];
    $work_type = $_POST['work_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $salary = $_POST['salary'];
    $working_hours = $_POST['working_hours'];
    $responsibilities = $_POST['responsibilities'];
    $termination_terms = $_POST['termination_terms'];

    $sql = "INSERT INTO employee_contracts 
            (employee_id, contract_type, work_type, start_date, end_date, salary, working_hours, responsibilities, termination_terms)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "issssdsss",
        $employee_id,
        $contract_type,
        $work_type,
        $start_date,
        $end_date,
        $salary,
        $working_hours,
        $responsibilities,
        $termination_terms
    );

    if ($stmt->execute()) {
        echo "Contract added successfully";
    } else {
        echo "Error adding contract";
    }
}
?>

<form method="POST">
    <label>Employee ID</label>
    <input type="number" name="employee_id" required>

    <label>Contract Type</label>
    <select name="contract_type">
        <option>Permanent</option>
        <option>Temporary</option>
        <option>Intern</option>
    </select>

    <label>Work Type</label>
    <select name="work_type">
        <option>Full-time</option>
        <option>Part-time</option>
    </select>

    <label>Start Date</label>
    <input type="date" name="start_date" required>

    <label>End Date</label>
    <input type="date" name="end_date">

    <label>Salary</label>
    <input type="number" name="salary" required>

    <label>Working Hours</label>
    <input type="text" name="working_hours" placeholder="9 AM - 5 PM">

    <label>Responsibilities</label>
    <textarea name="responsibilities"></textarea>

    <label>Termination Terms</label>
    <textarea name="termination_terms"></textarea>

    <button type="submit" name="submit">Save Contract</button>
</form>
