<?php
require_once '../Databaseconnection.php';
session_start();

// ✅ Only teachers can access
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];

// Handle adding a new exam
if (isset($_POST['add_exam'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $total_marks = $_POST['total_marks'];

    $sql = "INSERT INTO exams (teacher_id, title, description, duration_minutes, total_marks) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssii", $teacher_id, $title, $description, $duration, $total_marks);
    $stmt->execute();
}

// Handle updating an exam
if (isset($_POST['update_exam'])) {
    $exam_id = $_POST['exam_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $total_marks = $_POST['total_marks'];

    $sql = "UPDATE exams SET title=?, description=?, duration_minutes=?, total_marks=? WHERE exam_id=? AND teacher_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssiiii", $title, $description, $duration, $total_marks, $exam_id, $teacher_id);
    $stmt->execute();
}

// Handle deleting an exam
if (isset($_POST['delete_exam'])) {
    $exam_id = $_POST['exam_id'];
    $sql = "DELETE FROM exams WHERE exam_id=? AND teacher_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $exam_id, $teacher_id);
    $stmt->execute();
}

// Handle adding a question
if (isset($_POST['add_question'])) {
    $exam_id = $_POST['exam_id'];
    $question_text = $_POST['question_text'];
    $option_a = $_POST['option_a'];
    $option_b = $_POST['option_b'];
    $option_c = $_POST['option_c'];
    $option_d = $_POST['option_d'];
    $correct_option = $_POST['correct_option'];
    $marks = $_POST['marks'];

    $sql = "INSERT INTO exam_questions (exam_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssssi", $exam_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_option, $marks);
    $stmt->execute();
}

// Handle deleting a question
if (isset($_POST['delete_question'])) {
    $question_id = $_POST['question_id'];
    $sql = "DELETE FROM exam_questions WHERE question_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $question_id);
    $stmt->execute();
}

// Fetch all exams by teacher
$sql = "SELECT * FROM exams WHERE teacher_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$exams = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Exam Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Professional Exam Management Styles */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .section-title {
            color: #2c3e50;
            font-weight: 800;
            margin-bottom: 40px;
            position: relative;
            font-size: 2.5rem;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 120px;
            height: 6px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 300% 300%;
            border-radius: 3px;
            animation: gradientShift 4s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Professional Card System */
        .professional-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(20px);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-bottom: 30px;
            overflow: hidden;
            position: relative;
            min-height: 400px; /* Consistent height for all cards */
        }

        .professional-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
            background-size: 300% 300%;
            animation: gradientShift 6s ease infinite;
        }

        .professional-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.2);
        }

        .card-header-professional {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .card-header-professional::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.5s;
        }

        .card-header-professional:hover::before {
            left: 100%;
        }

        .card-header-professional h5 {
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.3rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card-body-professional {
            padding: 30px;
            min-height: 300px; /* Consistent body height */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Enhanced Form Styling */
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            align-items: flex-start;
        }

        .form-row .form-control, 
        .form-row .form-select {
            flex: 1;
            height: 50px;
            border: 3px solid #e8ecef;
            border-radius: 12px;
            padding: 0 18px;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }

        .form-row .form-control:focus,
        .form-row .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
            outline: none;
            transform: translateY(-2px);
            background: white;
        }

        .form-row textarea {
            height: 90px !important;
            resize: vertical;
            padding: 15px 18px;
            line-height: 1.6;
            font-family: inherit;
        }

        /* Enhanced Professional Buttons */
        .professional-btn {
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            min-width: 140px;
            justify-content: center;
        }

        .professional-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .professional-btn:hover::before {
            width: 400px;
            height: 400px;
        }

        .btn-primary-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-primary-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.5);
        }

        .btn-success-gradient {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(17, 153, 142, 0.3);
        }

        .btn-success-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(17, 153, 142, 0.5);
        }

        .btn-danger-gradient {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(255, 65, 108, 0.3);
        }

        .btn-danger-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(255, 65, 108, 0.5);
        }

        .btn-secondary-gradient {
            background: linear-gradient(135deg, #bdc3c7 0%, #95a5a6 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(189, 195, 199, 0.3);
        }

        .btn-secondary-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(189, 195, 199, 0.5);
        }

        /* Exam Card Styling */
        .exam-card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 20px 20px 0 0;
            position: relative;
            overflow: hidden;
        }

        .exam-card-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .exam-title {
            font-size: 1.5rem;
            font-weight: 800;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .exam-meta {
            display: flex;
            align-items: center;
            gap: 20px;
            color: #bdc3c7;
            font-size: 0.95rem;
            margin-top: 10px;
            font-weight: 600;
        }

        .exam-meta i {
            color: #667eea;
            font-size: 1.1rem;
        }

        .manage-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Form Sections */
        .form-section {
            background: rgba(248, 249, 250, 0.8);
            border: 2px solid #e9ecef;
            border-radius: 16px;
            padding: 30px;
            margin: 25px 0;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            min-height: 300px; /* Consistent height for form sections */
        }

        .form-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .form-section h6 {
            color: #2c3e50;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .close-btn {
            background: linear-gradient(135deg, #ff416c, #ff4b2b);
            border: none;
            font-size: 20px;
            color: white;
            cursor: pointer;
            padding: 8px;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
            font-weight: bold;
        }

        .close-btn:hover {
            transform: rotate(90deg) scale(1.1);
            box-shadow: 0 8px 20px rgba(255, 65, 108, 0.4);
        }

        /* Enhanced Questions Styling */
        .question-item {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #e1e8ed;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.4s ease;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .question-item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: linear-gradient(to bottom, #667eea, #764ba2);
            border-radius: 0 3px 3px 0;
        }

        .question-item:hover {
            transform: translateX(8px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border-color: #667eea;
        }

        .question-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 10px;
        }

        /* Enhanced Alert Styling */
        .alert-professional {
            border: none;
            border-radius: 15px;
            padding: 25px;
            background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
            color: white;
            box-shadow: 0 8px 25px rgba(116, 185, 255, 0.4);
            backdrop-filter: blur(10px);
        }

        .alert-professional h5 {
            color: white;
            font-weight: 700;
            margin-bottom: 15px;
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hidden {
            display: none;
        }

        /* Floating Action Button */
        .fab-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .fab {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .fab:hover {
            transform: scale(1.1) rotate(45deg);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.6);
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .manage-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .exam-card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .professional-card {
                min-height: auto;
            }

            .card-body-professional {
                min-height: auto;
            }

            .form-section {
                min-height: auto;
                padding: 20px;
            }
        }

        /* Loading States */
        .loading {
            position: relative;
            pointer-events: none;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 30px;
            height: 30px;
            margin: -15px 0 0 -15px;
            border: 3px solid transparent;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Success/Error Messages */
        .message-overlay {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2000;
            max-width: 400px;
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 10px;
            font-weight: 600;
            animation: slideInRight 0.5s ease;
        }

        .message.success {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
        }

        .message.error {
            background: linear-gradient(135deg, #ff416c, #ff4b2b);
            color: white;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    
    <div class="main-content">
        <h2 class="section-title">Manage Exams</h2>

        <!-- Create New Exam Button -->
        <div class="mb-4"><button type="button" class="btn btn-primary" onclick="window.location.href='create_exam.php'">
        <i class="fas fa-plus"></i> Create New Exam
            </button>
        </div>

        

        <!-- Display Exams -->
        <div class="card-compact">
            <?php while ($exam = $exams->fetch_assoc()): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="h5 mb-0"><?= htmlspecialchars($exam['title']) ?></strong>
                            <div class="text-muted small mt-1">
                                Duration: <?= $exam['duration_minutes'] ?> mins | Total Marks: <?= $exam['total_marks'] ?>
                            </div>
                        </div>
                        <div class="d-flex manage-buttons">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleUpdateForm(<?= $exam['exam_id'] ?>)">
                                Manage
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="deleteExam(<?= $exam['exam_id'] ?>)">
                                Delete
                            </button>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($exam['description'])): ?>
                            <p class="text-muted"><?= htmlspecialchars($exam['description']) ?></p>
                        <?php endif; ?>

                        <!-- Update Exam Form (Hidden by default) -->
                        <div id="updateForm_<?= $exam['exam_id'] ?>" class="update-form hidden">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="text-secondary mb-0">Update Exam Details</h6>
                                <button type="button" class="btn-close" onclick="toggleUpdateForm(<?= $exam['exam_id'] ?>)"></button>
                            </div>
                            <form method="post">
                                <input type="hidden" name="exam_id" value="<?= $exam['exam_id'] ?>">
                                <div class="form-row">
                                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($exam['title']) ?>">
                                    <input type="number" name="duration" class="form-control" value="<?= $exam['duration_minutes'] ?>">
                                    <input type="number" name="total_marks" class="form-control" value="<?= $exam['total_marks'] ?>">
                                </div>
                                <div class="form-row">
                                    <textarea name="description" class="form-control"><?= htmlspecialchars($exam['description']) ?></textarea>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="update_exam" class="btn btn-primary btn-sm">
                                        Update Exam
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleUpdateForm(<?= $exam['exam_id'] ?>)">Cancel</button>
                                </div>
                            </form>
                        </div>

                        <!-- Add Question Form (Hidden by default) -->
                        <div id="questionForm_<?= $exam['exam_id'] ?>" class="question-form hidden">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="text-dark mb-0">Add New Question</h6>
                                <button type="button" class="btn-close" onclick="toggleQuestionForm(<?= $exam['exam_id'] ?>)"></button>
                            </div>
                            <form method="post">
                                <input type="hidden" name="exam_id" value="<?= $exam['exam_id'] ?>">
                                <div class="form-row">
                                    <textarea name="question_text" class="form-control" placeholder="Question text" required></textarea>
                                </div>
                                <div class="form-row">
                                    <input type="text" name="option_a" class="form-control" placeholder="Option A" required>
                                    <input type="text" name="option_b" class="form-control" placeholder="Option B" required>
                                </div>
                                <div class="form-row">
                                    <input type="text" name="option_c" class="form-control" placeholder="Option C" required>
                                    <input type="text" name="option_d" class="form-control" placeholder="Option D" required>
                                </div>
                                <div class="form-row">
                                    <select name="correct_option" class="form-select" required>
                                        <option value="">Select Correct Answer</option>
                                        <option value="A">Option A</option>
                                        <option value="B">Option B</option>
                                        <option value="C">Option C</option>
                                        <option value="D">Option D</option>
                                    </select>
                                    <input type="number" name="marks" class="form-control" placeholder="Marks" required>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="add_question" class="btn btn-success btn-sm">
                                        Add Question
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleQuestionForm(<?= $exam['exam_id'] ?>)">Cancel</button>
                                </div>
                            </form>
                        </div>

                        <!-- Question Management Buttons -->
                        <div class="mt-3 mb-3">
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="toggleQuestionForm(<?= $exam['exam_id'] ?>)">
                                <i class="fas fa-plus"></i> Add Question
                            </button>
                        </div>

                        <!-- Show Questions -->
                        <div class="mt-4">
                            <h6 class="text-secondary mb-3">Questions List</h6>
                            <?php
                            $sqlQ = "SELECT * FROM exam_questions WHERE exam_id=? ORDER BY question_id";
                            $stmtQ = $conn->prepare($sqlQ);
                            $stmtQ->bind_param("i", $exam['exam_id']);
                            $stmtQ->execute();
                            $questions = $stmtQ->get_result();
                            
                            if ($questions->num_rows > 0):
                                $qnum = 1;
                                while ($q = $questions->fetch_assoc()): ?>
                                    <div class="card mb-2 border-light">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <strong>Q<?= $qnum++ ?>:</strong> <?= htmlspecialchars($q['question_text']) ?>
                                                    <div class="text-muted small mt-1">
                                                        Correct Answer: <?= $q['correct_option'] ?> | Marks: <?= $q['marks'] ?>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-outline-danger btn-sm ms-2" onclick="deleteQuestion(<?= $q['question_id'] ?>)">
                                                    Delete
                                                </button>
                                               <button type="button" class="btn btn-outline-success btn-sm" 
        onclick="window.location.href='edit_questions.php?question_id=<?= $q['question_id'] ?>'">
    Edit
</button>

                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile;
                            else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> No questions added yet.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            
            <?php if ($exams->num_rows == 0): ?>
                <div class="alert alert-info text-center">
                    <h5>No Exams Created Yet</h5>
                    <p>Start by creating your first exam using the button above.</p>
                </div>
            <?php endif; ?>
        </div>

        
    </div>

    <!-- Hidden forms for delete operations -->
    <form id="deleteExamForm" method="post" style="display: none;">
        <input type="hidden" name="exam_id" id="deleteExamId">
        <input type="hidden" name="delete_exam" value="1">
    </form>

    <form id="deleteQuestionForm" method="post" style="display: none;">
        <input type="hidden" name="question_id" id="deleteQuestionId">
        <input type="hidden" name="delete_question" value="1">
    </form>

    <script>
        function toggleCreateForm() {
            const form = document.getElementById('createExamForm');
            form.classList.toggle('hidden');
        }

        function toggleUpdateForm(examId) {
            const form = document.getElementById('updateForm_' + examId);
            form.classList.toggle('hidden');
        }

        function toggleQuestionForm(examId) {
            const form = document.getElementById('questionForm_' + examId);
            form.classList.toggle('hidden');
        }

        function deleteExam(examId) {
            if (confirm('Are you sure you want to delete this exam? This will also delete all associated questions.')) {
                document.getElementById('deleteExamId').value = examId;
                document.getElementById('deleteExamForm').submit();
            }
        }

        function deleteQuestion(questionId) {
            if (confirm('Are you sure you want to delete this question?')) {
                document.getElementById('deleteQuestionId').value = questionId;
                document.getElementById('deleteQuestionForm').submit();
            }
        }
    </script>
</body>
</html>