<?php
require_once '../Databaseconnection.php';
session_start();

if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];
$exam_id = $_GET['exam_id'] ?? null;

if (!$exam_id) {
    die("Invalid Exam");
}

$message = "";

// Handle question addition
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = $_POST['question'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct = $_POST['correct'];
    $marks = $_POST['marks'];

    $sql = "INSERT INTO exam_questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi", $exam_id, $question, $option_a, $option_b, $option_c, $option_d, $correct, $marks);

    if ($stmt->execute()) {
        $message = "Question added successfully!";
    } else {
        $message = "Error: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Questions</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-5">
    <h2>Add Questions to Exam</h2>
    <?php if ($message): ?>
        <div class="alert alert-info"><?= $message ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Question</label>
            <textarea name="question" class="form-control" required></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Option A</label>
            <input type="text" name="option_a" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Option B</label>
            <input type="text" name="option_b" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Option C</label>
            <input type="text" name="option_c" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Option D</label>
            <input type="text" name="option_d" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Correct Answer</label>
            <select name="correct" class="form-select" required>
                <option value="">-- Select --</option>
                <option value="A">Option A</option>
                <option value="B">Option B</option>
                <option value="C">Option C</option>
                <option value="D">Option D</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Marks</label>
            <input type="number" name="marks" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-success">Add Question</button>
        <a href="teacher_dashboard.php" class="btn btn-secondary">Finish</a>
    </form>
</body>
</html>
