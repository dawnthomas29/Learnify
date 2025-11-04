<?php
session_start();
require_once 'Databaseconnection.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {
    die("Unauthorized access.");
}

$student_id = $_SESSION['user_id'];

// Validate exam_id
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exam_id'])) {
    $exam_id = intval($_POST['exam_id']);

    // Fetch exam details
    $sqlExam = "SELECT * FROM exams WHERE exam_id = ?";
    $stmtExam = $conn->prepare($sqlExam);
    $stmtExam->bind_param("i", $exam_id);
    $stmtExam->execute();
    $resultExam = $stmtExam->get_result();

    if ($resultExam->num_rows === 0) {
        die("Exam not found.");
    }

    $exam = $resultExam->fetch_assoc();

    // Fetch questions
    $sqlQ = "SELECT * FROM exam_questions WHERE exam_id = ?";
    $stmtQ = $conn->prepare($sqlQ);
    $stmtQ->bind_param("i", $exam_id);
    $stmtQ->execute();
    $questions = $stmtQ->get_result();

} else {
    die("Invalid access.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attend Exam - <?= htmlspecialchars($exam['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #667eea;
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-color: #48bb78;
            --warning-color: #ed8936;
            --danger-color: #f56565;
            --light-bg: #f8fafc;
            --card-shadow: 0 10px 25px rgba(0,0,0,0.1);
            --border-radius: 15px;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            margin-left: 250px; /* Space for sidebar */
        }

        .main-content {
            max-width: 900px; /* Reduced from full container width */
            margin: 0 auto;
            padding: 0 20px;
        }

        .exam-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 30px 30px;
            box-shadow: var(--card-shadow);
        }

        .exam-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .exam-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }

        .progress-container {
            position: sticky;
            top: 20px;
            z-index: 100;
            margin-bottom: 2rem;
        }

        .progress-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: none;
        }

        .question-card {
            background: white;
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .question-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .question-header {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem;
            border-bottom: none;
        }

        .question-number {
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .question-text {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 0;
            font-weight: 500;
        }

        .question-body {
            padding: 2rem;
        }

        .option-container {
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .option-container:hover {
            transform: translateX(5px);
        }

        .form-check {
            background: var(--light-bg);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .form-check:hover {
            background: #e2e8f0;
            border-color: var(--primary-color);
        }

        .form-check-input:checked + .form-check-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        .form-check-input {
            width: 1.5rem;
            height: 1.5rem;
            margin-top: 0;
            border: 2px solid #cbd5e0;
            transition: all 0.3s ease;
        }

        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .form-check-label {
            font-size: 1rem;
            line-height: 1.5;
            margin-left: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .option-letter {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            font-weight: 700;
            margin-right: 0.75rem;
            font-size: 0.9rem;
        }

        .submit-section {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            text-align: center;
            margin: 3rem 0;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--success-color) 0%, #38a169 100%);
            border: none;
            padding: 1rem 3rem;
            font-size: 1.2rem;
            font-weight: 600;
            border-radius: 50px;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(72, 187, 120, 0.4);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(72, 187, 120, 0.6);
            color: white;
        }

        .btn-back {
            background: linear-gradient(135deg, #718096 0%, #4a5568 100%);
            border: none;
            padding: 0.75rem 2rem;
            font-weight: 600;
            border-radius: 50px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }

        .alert-enhanced {
            border: none;
            border-radius: var(--border-radius);
            padding: 2rem;
            font-size: 1.1rem;
            box-shadow: var(--card-shadow);
        }

        .timer-display {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--danger-color);
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0; /* Remove sidebar margin on mobile */
            }
            
            .main-content {
                max-width: 100%;
                padding: 0 15px;
            }
            
            .exam-title {
                font-size: 2rem;
            }
            
            .question-header,
            .question-body {
                padding: 1rem;
            }
            
            .submit-section {
                padding: 1.5rem;
            }
        }

        /* Animation for form submission */
        .submitting {
            pointer-events: none;
            opacity: 0.7;
        }

        .submitting .btn-submit {
            background: #cbd5e0;
            cursor: not-allowed;
        }

        /* Progress indicator */
        .answered {
            border-left: 4px solid var(--success-color) !important;
        }

        .answered .question-header {
            background: linear-gradient(135deg, var(--success-color) 0%, #38a169 100%);
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>

    <!-- Exam Header -->
    <div class="exam-header">
        <div class="main-content">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="exam-title">
                        <i class="fas fa-clipboard-list me-3"></i>
                        <?= htmlspecialchars($exam['title']) ?>
                    </h1>
                    <p class="exam-subtitle">
                        <i class="fas fa-info-circle me-2"></i>
                        Answer all questions carefully and click submit when completed
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="timer-display">
                        <i class="fas fa-clock me-2"></i>
                        <span id="timer">--:--</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <!-- Progress Indicator -->
        <div class="progress-container">
            <div class="card progress-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">
                            <i class="fas fa-tasks me-2 text-primary"></i>
                            Progress
                        </h6>
                        <small class="text-muted">
                            <span id="answered-count">0</span> of <?= $questions->num_rows ?> questions answered
                        </small>
                    </div>
                    <div class="progress" style="width: 200px; height: 8px;">
                        <div class="progress-bar bg-success" id="progress-bar" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>

        <form method="post" action="process_exam.php" id="examForm">
            <input type="hidden" name="exam_id" value="<?= $exam['exam_id'] ?>">
            
            <?php if ($questions->num_rows > 0): ?>
                <?php $qNo = 1; while ($question = $questions->fetch_assoc()): ?>
                    <div class="question-card" data-question-id="<?= $question['question_id'] ?>">
                        <div class="question-header">
                            <div class="question-number">
                                <span class="badge bg-light text-dark rounded-pill"><?= $qNo ?></span>
                                Question <?= $qNo ?>
                            </div>
                        </div>
                        <div class="question-body">
                            <p class="question-text mb-4"><?= htmlspecialchars($question['question_text']) ?></p>
                            
                            <div class="options-container">
                                <div class="option-container">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="answers[<?= $question['question_id'] ?>]" 
                                               value="A" 
                                               id="q<?= $question['question_id'] ?>a" 
                                               required
                                               onchange="updateProgress()">
                                        <label class="form-check-label" for="q<?= $question['question_id'] ?>a">
                                            <span class="option-letter">A</span>
                                            <?= htmlspecialchars($question['option_a']) ?>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="option-container">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="answers[<?= $question['question_id'] ?>]" 
                                               value="B" 
                                               id="q<?= $question['question_id'] ?>b"
                                               onchange="updateProgress()">
                                        <label class="form-check-label" for="q<?= $question['question_id'] ?>b">
                                            <span class="option-letter">B</span>
                                            <?= htmlspecialchars($question['option_b']) ?>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="option-container">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="answers[<?= $question['question_id'] ?>]" 
                                               value="C" 
                                               id="q<?= $question['question_id'] ?>c"
                                               onchange="updateProgress()">
                                        <label class="form-check-label" for="q<?= $question['question_id'] ?>c">
                                            <span class="option-letter">C</span>
                                            <?= htmlspecialchars($question['option_c']) ?>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="option-container">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="answers[<?= $question['question_id'] ?>]" 
                                               value="D" 
                                               id="q<?= $question['question_id'] ?>d"
                                               onchange="updateProgress()">
                                        <label class="form-check-label" for="q<?= $question['question_id'] ?>d">
                                            <span class="option-letter">D</span>
                                            <?= htmlspecialchars($question['option_d']) ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php $qNo++; endwhile; ?>

                <div class="submit-section">
                    <h5 class="mb-3">
                        <i class="fas fa-check-circle me-2 text-success"></i>
                        Ready to Submit?
                    </h5>
                    <p class="text-muted mb-4">Please review your answers before submitting. You cannot change them once submitted.</p>
                    <button type="submit" class="btn btn-submit me-3" onclick="submitExam()">
                        <i class="fas fa-paper-plane me-2"></i>
                        Submit Exam
                    </button>
                </div>

            <?php else: ?>
                <div class="alert alert-warning alert-enhanced text-center">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3 text-warning"></i>
                    <h4>No Questions Available</h4>
                    <p class="mb-0">There are no questions available for this exam at the moment.</p>
                </div>
            <?php endif; ?>
        </form>

        <div class="text-center mb-5">
            <a href="student_exam_dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Back to Exams
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Progress tracking
        function updateProgress() {
            const totalQuestions = <?= $questions->num_rows ?>;
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            const progressPercentage = (answeredQuestions / totalQuestions) * 100;
            
            document.getElementById('answered-count').textContent = answeredQuestions;
            document.getElementById('progress-bar').style.width = progressPercentage + '%';
            
            // Mark answered questions
            document.querySelectorAll('.question-card').forEach(card => {
                const questionId = card.dataset.questionId;
                const hasAnswer = document.querySelector(`input[name="answers[${questionId}]"]:checked`);
                card.classList.toggle('answered', hasAnswer);
            });
        }

        // Submit exam with confirmation
        function submitExam() {
            const totalQuestions = <?= $questions->num_rows ?>;
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            
            if (answeredQuestions < totalQuestions) {
                if (!confirm(`You have answered ${answeredQuestions} out of ${totalQuestions} questions. Are you sure you want to submit?`)) {
                    return false;
                }
            }
            
            if (confirm('Are you sure you want to submit your exam? You cannot change your answers after submission.')) {
                document.getElementById('examForm').classList.add('submitting');
                return true;
            }
            
            return false;
        }

        // Auto-save functionality (optional)
        let autoSaveTimer;
        document.addEventListener('change', function(e) {
            if (e.target.type === 'radio') {
                clearTimeout(autoSaveTimer);
                autoSaveTimer = setTimeout(() => {
                    // Auto-save logic can be implemented here
                    console.log('Auto-saving progress...');
                }, 2000);
            }
        });

        // Initialize progress on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateProgress();
            
            // Smooth scrolling for better UX
            document.querySelectorAll('input[type="radio"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    setTimeout(() => {
                        const nextQuestion = this.closest('.question-card').nextElementSibling;
                        if (nextQuestion && nextQuestion.classList.contains('question-card')) {
                            nextQuestion.scrollIntoView({ 
                                behavior: 'smooth', 
                                block: 'center' 
                            });
                        }
                    }, 300);
                });
            });
        });

        // Prevent accidental page refresh
        window.addEventListener('beforeunload', function(e) {
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            if (answeredQuestions > 0) {
                e.preventDefault();
                e.returnValue = 'You have unsaved answers. Are you sure you want to leave?';
                return 'You have unsaved answers. Are you sure you want to leave?';
            }
        });

        // Remove beforeunload when submitting
        document.getElementById('examForm').addEventListener('submit', function() {
            window.removeEventListener('beforeunload', function() {});
        });
    </script>
</body>
</html>