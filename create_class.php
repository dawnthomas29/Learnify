<?php
include '../Databaseconnection.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

if (isset($_POST['create_class'])) {
    $class_name = $_POST['class_name'];
    list($course_id, $subject_id) = explode('|', $_POST['course_subject']); // course_id|subject_id

    // Convert date to datetime with 23:59:59
    $due_date_input = $_POST['due_date'];
    $due_date = date('Y-m-d H:i:s', strtotime($due_date_input . ' 23:59:59'));

    $room_name = 'class_' . uniqid();

    $stmt = $conn->prepare("
        INSERT INTO classes (class_name, teacher_id, course_id, subject_id, room_name, due_date)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("ssssss", $class_name, $teacher_id, $course_id, $subject_id, $room_name, $due_date);
    $stmt->execute();
    $stmt->close();

    header("Location: teacher_liveclass.php?success=Class created");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Class</title>
<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #667eea, #764ba2);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.container {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    padding: 40px;
    width: 100%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}
h1 {
    text-align: center;
    margin-bottom: 20px;
    color: #1f2937;
}
.form-group {
    margin-bottom: 20px;
}
label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #374151;
}
input, select {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    font-size: 16px;
}
input:focus, select:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,0.2);
}
button {
    width: 100%;
    padding: 16px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
}
button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
</style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
<div class="container">
<h1>Create New Class</h1>

<form method="post">
    <div class="form-group">
        <label for="class_name">Class Name</label>
        <input type="text" name="class_name" id="class_name" placeholder="Enter class name" required>
    </div>

    <div class="form-group">
        <label for="course_subject">Course & Subject</label>
        <select name="course_subject" id="course_subject" required>
            <option value="">Select Course & Subject</option>
            <?php
            // Fetch teacher's assigned subjects and courses
            $stmt = $conn->prepare("
                SELECT ct.course_id, ct.subject_id, c.course_name, s.subject_name
                FROM course_teachers ct
                INNER JOIN courses c ON ct.course_id = c.course_id
                INNER JOIN subjects s ON ct.subject_id = s.subject_id
                WHERE ct.teacher_id = ?
            ");
            $stmt->bind_param("s", $teacher_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $value = $row['course_id'] . '|' . $row['subject_id']; // will split in PHP
                $label = $row['course_name'] . " - " . $row['subject_name'];
                echo "<option value='$value'>$label</option>";
            }
            $stmt->close();
            ?>
        </select>
    </div>

    <div class="form-group">
    <label for="due_date">Due Date</label>
    <input 
        type="date" 
        name="due_date" 
        id="due_date" 
        required
        min="<?= date('Y-m-d'); ?>">
</div>


    <button type="submit" name="create_class">Create Class</button>
</form>
</div>

</body>
</html>
