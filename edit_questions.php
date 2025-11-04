<?php
require_once '../Databaseconnection.php';
session_start();

// ✅ Only teachers can access
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];

// Check if question_id is provided
if (!isset($_GET['question_id'])) {
    die("Invalid request");
}

$question_id = $_GET['question_id'];

// Fetch question details
$sql = "SELECT q.*, e.teacher_id FROM exam_questions q 
        JOIN exams e ON q.exam_id = e.exam_id
        WHERE q.question_id = ? AND e.teacher_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $question_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Question not found or unauthorized access");
}

$question = $result->fetch_assoc();

// Handle form submission
if (isset($_POST['update_question'])) {
    $question_text = $_POST['question_text'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct_option = $_POST['correct_option'];
    $marks = $_POST['marks'];

    $sql_update = "UPDATE exam_questions 
                   SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, marks=?
                   WHERE question_id=?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssssssii", $question_text, $option_a, $option_b, $option_c, $option_d, $correct_option, $marks, $question_id);
    $stmt_update->execute();

    // Redirect back to exam management page
    header("Location: exam_management.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Question</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h2>Edit Question</h2>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Question Text</label>
                <textarea name="question_text" class="form-control" required><?= htmlspecialchars($question['question_text']) ?></textarea>
            </div>
            <div class="row mb-3">
                <div class="col">
                    <label class="form-label">Option A</label>
                    <input type="text" name="option_a" class="form-control" value="<?= htmlspecialchars($question['option_a']) ?>" required>
                </div>
                <div class="col">
                    <label class="form-label">Option B</label>
                    <input type="text" name="option_b" class="form-control" value="<?= htmlspecialchars($question['option_b']) ?>" required>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col">
                    <label class="form-label">Option C</label>
                    <input type="text" name="option_c" class="form-control" value="<?= htmlspecialchars($question['option_c']) ?>" required>
                </div>
                <div class="col">
                    <label class="form-label">Option D</label>
                    <input type="text" name="option_d" class="form-control" value="<?= htmlspecialchars($question['option_d']) ?>" required>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col">
                    <label class="form-label">Correct Option</label>
                    <select name="correct_option" class="form-select" required>
                        <option value="A" <?= $question['correct_option']=="A" ? "selected" : "" ?>>Option A</option>
                        <option value="B" <?= $question['correct_option']=="B" ? "selected" : "" ?>>Option B</option>
                        <option value="C" <?= $question['correct_option']=="C" ? "selected" : "" ?>>Option C</option>
                        <option value="D" <?= $question['correct_option']=="D" ? "selected" : "" ?>>Option D</option>
                    </select>
                </div>
                <div class="col">
                    <label class="form-label">Marks</label>
                    <input type="number" name="marks" class="form-control" value="<?= $question['marks'] ?>" required>
                </div>
            </div>
            <button type="submit" name="update_question" class="btn btn-primary">Update Question</button>
            <a href="manage_exams.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>
