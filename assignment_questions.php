<?php
session_start();
require '../Databaseconnection.php';

if (!isset($_SESSION['user_id'])) die("Unauthorized access");

$assignment_id = intval($_GET['assignment_id']);

// Handle add question
if (isset($_POST['add'])) {
    $question = $_POST['question_text'];
    $marks = $_POST['marks'];
    $stmt = $conn->prepare("INSERT INTO assignment_questions (assignment_id, question_text, marks) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $assignment_id, $question, $marks);
    $stmt->execute();
}

// Handle delete question
if (isset($_GET['delete_qid'])) {
    $qid = intval($_GET['delete_qid']);
    $stmt = $conn->prepare("DELETE FROM assignment_questions WHERE question_id = ? AND assignment_id = ?");
    $stmt->bind_param("ii", $qid, $assignment_id);
    $stmt->execute();
    header("Location: assignment_questions.php?assignment_id=$assignment_id");
    exit;
}

// Handle update question
if (isset($_POST['update_qid'])) {
    $qid = intval($_POST['update_qid']);
    $text = $_POST['question_text'];
    $marks = $_POST['marks'];
    $stmt = $conn->prepare("UPDATE assignment_questions SET question_text=?, marks=? WHERE question_id=? AND assignment_id=?");
    $stmt->bind_param("siii", $text, $marks, $qid, $assignment_id);
    $stmt->execute();
}

// Fetch questions
$qstmt = $conn->prepare("SELECT * FROM assignment_questions WHERE assignment_id = ?");
$qstmt->bind_param("i", $assignment_id);
$qstmt->execute();
$questions = $qstmt->get_result();

// Fetch assignment details for header
$astmt = $conn->prepare("SELECT a.title, c.course_name, s.subject_name 
                         FROM assignments a 
                         JOIN courses c ON a.course_id = c.course_id 
                         JOIN subjects s ON a.subject_id = s.subject_id 
                         WHERE a.assignment_id = ?");
$astmt->bind_param("i", $assignment_id);
$astmt->execute();
$assignment = $astmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Questions - Education Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --light-bg: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #1a202c;
            line-height: 1.6;
            overflow-x: hidden;
        }

        /* ==================== MAIN CONTENT STYLES ==================== */
        .main-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease;
            min-height: 100vh;
            padding: 2rem;
        }

        .main-container.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        .page-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .page-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-subtitle {
            color: var(--secondary-color);
            font-size: 1.1rem;
            font-weight: 400;
        }

        .assignment-info {
            background: var(--light-bg);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid var(--border-color);
        }

        .info-item {
            display: inline-block;
            margin-right: 2rem;
            margin-bottom: 0.5rem;
        }

        .info-label {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 0.875rem;
        }

        .info-value {
            color: var(--primary-color);
            font-weight: 500;
        }

        .form-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px 0 rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, var(--primary-dark), #1e40af);
        }

        .btn-success {
            background: var(--success-color);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .btn-success:hover {
            background: #047857;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--warning-color);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .btn-warning:hover {
            background: #b45309;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger-color);
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: #b91c1c;
            transform: translateY(-1px);
        }

        .questions-card {
            background: white;
            border-radius: 16px;
            padding: 0;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, var(--light-bg), #ffffff);
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .question-item {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.3s ease;
        }

        .question-item:last-child {
            border-bottom: none;
        }

        .question-item:hover {
            background-color: rgba(37, 99, 235, 0.02);
        }

        .question-number {
            background: var(--primary-color);
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.875rem;
            margin-right: 1rem;
            flex-shrink: 0;
        }

        .question-content {
            flex: 1;
        }

        .question-text-display {
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 0.5rem;
            color: #374151;
        }

        .marks-display {
            color: var(--success-color);
            font-weight: 600;
            font-size: 0.875rem;
        }

        .question-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .edit-form {
            display: none;
            grid-template-columns: 1fr 120px;
            gap: 1rem;
            align-items: start;
            margin-top: 1rem;
        }

        .edit-form.active {
            display: grid;
        }

        .question-display {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .question-display.editing {
            display: none;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary-color);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .stats-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--light-bg);
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--border-color);
        }

        .total-marks {
            font-weight: 600;
            color: var(--success-color);
        }

        .question-count {
            font-weight: 500;
            color: var(--secondary-color);
        }

        /* ==================== MOBILE STYLES ==================== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-container {
                margin-left: 0;
                padding: 1rem;
            }

            .main-container.expanded {
                margin-left: 0;
            }

            .page-header, .form-card {
                padding: 1.5rem;
            }

            .question-item {
                padding: 1rem;
            }

            .question-display {
                flex-direction: column;
                gap: 0.5rem;
            }

            .question-number {
                align-self: flex-start;
            }

            .edit-form {
                grid-template-columns: 1fr;
            }

            .mobile-menu-btn {
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1001;
                background: var(--primary-color);
                color: white;
                border: none;
                width: 50px;
                height: 50px;
                border-radius: 10px;
                font-size: 1.2rem;
                box-shadow: var(--card-shadow);
            }
        }

        @media (min-width: 769px) {
            .mobile-menu-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    <button class="mobile-menu-btn" onclick="toggleMobileSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="main-container" id="mainContent">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-question-circle"></i>
                Assignment Questions
            </h1>
            <p class="page-subtitle">Manage questions for your assignment</p>
            
            <?php if ($assignment): ?>
            <div class="assignment-info">
                <div class="info-item">
                    <div class="info-label">Assignment:</div>
                    <div class="info-value"><?= htmlspecialchars($assignment['title']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Course:</div>
                    <div class="info-value"><?= htmlspecialchars($assignment['course_name']) ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Subject:</div>
                    <div class="info-value"><?= htmlspecialchars($assignment['subject_name']) ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Add New Question Form -->
        <div class="form-card">
            <h3 class="section-title">
                <i class="fas fa-plus-circle"></i>
                Add New Question
            </h3>
            
            <form method="POST" id="addQuestionForm">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Question Text</label>
                        <textarea name="question_text" class="form-control" rows="4" 
                                  placeholder="Enter the question text here..." required></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Marks</label>
                        <input type="number" name="marks" class="form-control" 
                               placeholder="Points" min="1" max="100" required>
                        <div class="form-text">Maximum points for this question</div>
                    </div>
                </div>
                <button type="submit" name="add" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add Question
                </button>
            </form>
        </div>

        <!-- Questions List -->
        <div class="questions-card">
            <div class="card-header">
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 600; color: var(--primary-color);">
                    <i class="fas fa-list me-2"></i>
                    Questions List
                </h3>
            </div>

            <?php
            $total_questions = 0;
            $total_marks = 0;
            $questions_array = [];
            
            // Store questions in array to display stats
            while ($row = $questions->fetch_assoc()) {
                $questions_array[] = $row;
                $total_questions++;
                $total_marks += $row['marks'];
            }
            ?>

            <?php if ($total_questions > 0): ?>
                <div class="stats-summary">
                    <div class="question-count">
                        <i class="fas fa-list-ol me-1"></i>
                        <?= $total_questions ?> Question<?= $total_questions != 1 ? 's' : '' ?>
                    </div>
                    <div class="total-marks">
                        <i class="fas fa-star me-1"></i>
                        Total: <?= $total_marks ?> Mark<?= $total_marks != 1 ? 's' : '' ?>
                    </div>
                </div>

                <?php foreach ($questions_array as $index => $row): ?>
                <div class="question-item">
                    <div class="question-display" id="display-<?= $row['question_id'] ?>">
                        <div class="question-number"><?= $index + 1 ?></div>
                        <div class="question-content">
                            <div class="question-text-display">
                                <?= nl2br(htmlspecialchars($row['question_text'])) ?>
                            </div>
                            <div class="marks-display">
                                <i class="fas fa-star me-1"></i>
                                <?= $row['marks'] ?> Mark<?= $row['marks'] != 1 ? 's' : '' ?>
                            </div>
                            <div class="question-actions">
                                <button type="button" class="btn btn-warning btn-sm" 
                                        onclick="toggleEdit(<?= $row['question_id'] ?>)">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </button>
                                <a href="?assignment_id=<?= $assignment_id ?>&delete_qid=<?= $row['question_id'] ?>" 
                                   class="btn btn-danger btn-sm" 
                                   onclick="return confirm('Are you sure you want to delete this question?')">
                                    <i class="fas fa-trash me-1"></i>Delete
                                </a>
                            </div>
                        </div>
                    </div>

                    <form method="POST" class="edit-form" id="edit-<?= $row['question_id'] ?>">
                        <div>
                            <textarea name="question_text" class="form-control mb-2" rows="3"><?= htmlspecialchars($row['question_text']) ?></textarea>
                        </div>
                        <div>
                            <input type="number" name="marks" class="form-control mb-2" 
                                   value="<?= $row['marks'] ?>" min="1" max="100">
                            <input type="hidden" name="update_qid" value="<?= $row['question_id'] ?>">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="fas fa-save"></i>
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" 
                                        onclick="toggleEdit(<?= $row['question_id'] ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-question-circle"></i>
                    <h3>No Questions Added Yet</h3>
                    <p>Start by adding your first question using the form above.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleEdit(questionId) {
            const display = document.getElementById('display-' + questionId);
            const editForm = document.getElementById('edit-' + questionId);
            
            if (editForm.classList.contains('active')) {
                // Cancel edit
                editForm.classList.remove('active');
                display.classList.remove('editing');
            } else {
                // Start edit
                editForm.classList.add('active');
                display.classList.add('editing');
            }
        }

        // Mobile sidebar toggle function
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('mobile-open');
        }

        // Form validation
        document.getElementById('addQuestionForm').addEventListener('submit', function(e) {
            const questionText = this.querySelector('textarea[name="question_text"]').value.trim();
            const marks = this.querySelector('input[name="marks"]').value;
            
            if (!questionText) {
                alert('Please enter the question text.');
                e.preventDefault();
                return false;
            }
            
            if (!marks || marks < 1) {
                alert('Please enter valid marks (minimum 1).');
                e.preventDefault();
                return false;
            }
        });

        // Enhanced delete confirmation
        document.querySelectorAll('a[href*="delete_qid"]').forEach(function(deleteLink) {
            deleteLink.addEventListener('click', function(e) {
                e.preventDefault();
                const questionText = this.closest('.question-item').querySelector('.question-text-display').textContent.substring(0, 50);
                
                if (confirm(`Are you sure you want to delete this question?\n\n"${questionText}..."\n\nThis action cannot be undone.`)) {
                    window.location.href = this.href;
                }
            });
        });
    </script>
</body>
</html>