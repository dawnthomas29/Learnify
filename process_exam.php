<?php
session_start();
require_once 'Databaseconnection.php';

// Ensure only students access this page
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {
    die("Unauthorized access.");
}

$student_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['exam_id']) || !isset($_POST['answers'])) {
    die("Invalid request.");
}

$exam_id = intval($_POST['exam_id']);
$answers = $_POST['answers']; // array of question_id => selected_option

// Fetch exam details
$exam_stmt = $conn->prepare("SELECT title, duration_minutes, total_marks FROM exams WHERE exam_id = ?");
$exam_stmt->bind_param("i", $exam_id);
$exam_stmt->execute();
$exam_result = $exam_stmt->get_result();
$exam_details = $exam_result->fetch_assoc();
$exam_stmt->close();

// Begin transaction
$conn->begin_transaction();

try {
    // Remove existing responses for this exam and student
    $stmtDel = $conn->prepare("DELETE FROM student_responses WHERE student_id = ? AND exam_id = ?");
    $stmtDel->bind_param("si", $student_id, $exam_id);
    $stmtDel->execute();
    $stmtDel->close();

    // Prepare statements
    $stmtFetch = $conn->prepare("SELECT question_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks FROM exam_questions WHERE exam_id = ?");
    $stmtFetch->bind_param("i", $exam_id);
    $stmtFetch->execute();
    $resultFetch = $stmtFetch->get_result();

    $questions = [];
    while ($row = $resultFetch->fetch_assoc()) {
        $questions[$row['question_id']] = $row;
    }
    $stmtFetch->close();

    $stmtInsert = $conn->prepare("INSERT INTO student_responses (exam_id, student_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?, ?)");

    $total_marks = 0;
    $obtained_marks = 0;
    $correct_answers = 0;
    $total_questions = count($questions);

    foreach ($answers as $question_id => $selected_option) {
        $question_id = intval($question_id);
        $selected_option = strtoupper($selected_option);

        if (!isset($questions[$question_id])) {
            continue; // Skip invalid questions
        }

        $correct_option = $questions[$question_id]['correct_option'];
        $marks = $questions[$question_id]['marks'];
        $question_text = $questions[$question_id]['question_text'];

        $is_correct = ($correct_option === $selected_option) ? 1 : 0;
        $stmtInsert->bind_param("isisi", $exam_id, $student_id, $question_id, $selected_option, $is_correct);

        $stmtInsert->execute();

        $total_marks += $marks;
        if ($is_correct) {
            $obtained_marks += $marks;
            $correct_answers++;
        }
    }
    $stmtInsert->close();

    $conn->commit();

} catch (Exception $e) {
    $conn->rollback();
    die("Failed to submit exam: " . $e->getMessage());
}

// Calculate percentage
$percentage = ($total_marks > 0) ? round(($obtained_marks / $total_marks) * 100, 2) : 0;

// Determine grade and performance level
$grade = '';
$performance_class = '';
$performance_message = '';

if ($percentage >= 90) {
    $grade = 'A+';
    $performance_class = 'excellent';
    $performance_message = 'Outstanding Performance!';
} elseif ($percentage >= 80) {
    $grade = 'A';
    $performance_class = 'very-good';
    $performance_message = 'Very Good Performance!';
} elseif ($percentage >= 70) {
    $grade = 'B+';
    $performance_class = 'good';
    $performance_message = 'Good Performance!';
} elseif ($percentage >= 60) {
    $grade = 'B';
    $performance_class = 'satisfactory';
    $performance_message = 'Satisfactory Performance';
} elseif ($percentage >= 50) {
    $grade = 'C';
    $performance_class = 'needs-improvement';
    $performance_message = 'Needs Improvement';
} else {
    $grade = 'F';
    $performance_class = 'poor';
    $performance_message = 'More Study Required';
}
// After commit
try {
    $stmtResult = $conn->prepare("INSERT INTO student_exam_results (exam_id, student_id, total_score, percentage, grade, performance_message) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtResult->bind_param("isidss", $exam_id, $student_id, $obtained_marks, $percentage, $grade, $performance_message);
    $stmtResult->execute();
    $stmtResult->close();
} catch (Exception $e) {
    die("Failed to save exam result: " . $e->getMessage());
}
// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Results - <?= htmlspecialchars($exam_details['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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

        .results-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-title {
            color: #2c3e50;
            font-weight: 800;
            margin-bottom: 40px;
            text-align: center;
            font-size: 2.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            position: relative;
        }

        .page-title::after {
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

        /* Results Cards */
        .results-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(20px);
            margin-bottom: 30px;
            overflow: hidden;
            position: relative;
        }

        .results-card::before {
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

        /* Score Card */
        .score-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .score-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(0.8); opacity: 0.5; }
            50% { transform: scale(1.2); opacity: 0.2; }
        }

        .score-display {
            position: relative;
            z-index: 2;
        }

        .exam-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 30px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            position: relative;
        }

        .score-percentage {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .score-grade {
            font-size: 1.5rem;
            font-weight: 600;
            opacity: 0.9;
        }

        .performance-message {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .score-details {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 30px;
        }

        .score-detail {
            text-align: center;
        }

        .score-detail h4 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .score-detail p {
            font-size: 1rem;
            opacity: 0.9;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Performance Classes */
        .excellent .score-circle { border-color: #27ae60; background: rgba(39, 174, 96, 0.2); }
        .very-good .score-circle { border-color: #2ecc71; background: rgba(46, 204, 113, 0.2); }
        .good .score-circle { border-color: #f39c12; background: rgba(243, 156, 18, 0.2); }
        .satisfactory .score-circle { border-color: #e67e22; background: rgba(230, 126, 34, 0.2); }
        .needs-improvement .score-circle { border-color: #e74c3c; background: rgba(231, 76, 60, 0.2); }
        .poor .score-circle { border-color: #c0392b; background: rgba(192, 57, 43, 0.2); }

        /* Questions Review */
        .questions-review {
            padding: 40px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .section-header h3 {
            margin: 0;
            font-weight: 700;
            font-size: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section-header i {
            font-size: 1.8rem;
            color: #667eea;
        }

        .question-item {
            background: rgba(248, 249, 250, 0.8);
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            position: relative;
            transition: all 0.3s ease;
        }

        .question-item.correct {
            border-color: #27ae60;
            background: rgba(39, 174, 96, 0.05);
        }

        .question-item.correct::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: #27ae60;
            border-radius: 0 3px 3px 0;
        }

        .question-item.incorrect {
            border-color: #e74c3c;
            background: rgba(231, 76, 60, 0.05);
        }

        .question-item.incorrect::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: #e74c3c;
            border-radius: 0 3px 3px 0;
        }

        .question-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }

        .question-number {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            min-width: 80px;
            text-align: center;
        }

        .question-text {
            flex: 1;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            line-height: 1.6;
        }

        .question-status {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .status-correct {
            color: #27ae60;
        }

        .status-incorrect {
            color: #e74c3c;
        }

        .answer-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        .answer-box {
            padding: 15px;
            border-radius: 12px;
            font-weight: 600;
        }

        .your-answer {
            background: rgba(52, 152, 219, 0.1);
            border: 2px solid #3498db;
            color: #2980b9;
        }

        .your-answer.correct {
            background: rgba(39, 174, 96, 0.1);
            border-color: #27ae60;
            color: #1e8449;
        }

        .your-answer.incorrect {
            background: rgba(231, 76, 60, 0.1);
            border-color: #e74c3c;
            color: #c0392b;
        }

        .correct-answer {
            background: rgba(39, 174, 96, 0.1);
            border: 2px solid #27ae60;
            color: #1e8449;
        }

        .answer-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
            opacity: 0.8;
        }

        .answer-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .marks-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .marks-awarded {
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
        }

        .marks-full {
            background: #27ae60;
            color: white;
        }

        .marks-zero {
            background: #e74c3c;
            color: white;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
        }

        .btn-professional {
            border: none;
            padding: 15px 35px;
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
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
            min-width: 180px;
            justify-content: center;
        }

        .btn-professional::before {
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

        .btn-professional:hover::before {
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

        /* Progress Bar */
        .progress-container {
            margin: 30px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-weight: 600;
            color: #2c3e50;
        }

        .progress {
            height: 12px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.3);
            overflow: hidden;
        }

        .progress-bar {
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .score-details {
                flex-direction: column;
                gap: 20px;
            }

            .answer-section {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;
            }

            .score-circle {
                width: 150px;
                height: 150px;
            }

            .score-percentage {
                font-size: 2.2rem;
            }

            .page-title {
                font-size: 2rem;
            }
        }

        /* Animation */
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
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="results-container">
            <h1 class="page-title fade-in">Exam Results</h1>

            <!-- Score Summary Card -->
            <div class="results-card fade-in">
                <div class="score-card <?= $performance_class ?>">
                    <div class="score-display">
                        <div class="exam-title"><?= htmlspecialchars($exam_details['title']) ?></div>
                        
                        <div class="score-circle">
                            <div class="score-percentage"><?= $percentage ?>%</div>
                            <div class="score-grade"><?= $grade ?></div>
                        </div>
                        
                        <div class="performance-message"><?= $performance_message ?></div>
                        
                        <div class="progress-container">
                            <div class="progress-label">
                                <span>Score Progress</span>
                                <span><?= $obtained_marks ?>/<?= $total_marks ?> marks</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-light" style="width: <?= $percentage ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="score-details">
                            <div class="score-detail">
                                <h4><?= $obtained_marks ?></h4>
                                <p>Marks Obtained</p>
                            </div>
                            <div class="score-detail">
                                <h4><?= $total_marks ?></h4>
                                <p>Total Marks</p>
                            </div>
                            <div class="score-detail">
                                <h4><?= $correct_answers ?></h4>
                                <p>Correct Answers</p>
                            </div>
                            <div class="score-detail">
                                <h4><?= $total_questions ?></h4>
                                <p>Total Questions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Review -->
            <div class="results-card fade-in">
                <div class="questions-review">
                    <div class="section-header">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>Detailed Review</h3>
                    </div>

                    <?php 
                    $question_number = 1;
                    foreach ($questions as $question_id => $question): 
                        $selected_option = isset($answers[$question_id]) ? strtoupper($answers[$question_id]) : 'N/A';
                        $is_correct = ($question['correct_option'] === $selected_option) ? 1 : 0;
                        $marks_awarded = $is_correct ? $question['marks'] : 0;
                        
                        // Get the full text of selected and correct answers
                        $selected_text = 'N/A';
                        $correct_text = '';
                        
                        if ($selected_option !== 'N/A') {
                            $selected_text = $question['option_' . strtolower($selected_option)];
                        }
                        
                        $correct_text = $question['option_' . strtolower($question['correct_option'])];
                    ?>
                        <div class="question-item <?= $is_correct ? 'correct' : 'incorrect' ?>">
                            <div class="question-header">
                                <div class="question-number">Q <?= $question_number ?></div>
                                <div class="question-text"><?= htmlspecialchars($question['question_text']) ?></div>
                                <div class="question-status">
                                    <?php if ($is_correct): ?>
                                        <i class="fas fa-check-circle status-correct"></i>
                                        <span class="status-correct">Correct</span>
                                    <?php else: ?>
                                        <i class="fas fa-times-circle status-incorrect"></i>
                                        <span class="status-incorrect">Incorrect</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="answer-section">
                                <div class="answer-box your-answer <?= $is_correct ? 'correct' : 'incorrect' ?>">
                                    <div class="answer-label">Your Answer</div>
                                    <div class="answer-value">
                                        <?= $selected_option !== 'N/A' ? $selected_option . ': ' . htmlspecialchars($selected_text) : 'Not Answered' ?>
                                    </div>
                                </div>
                                
                                <div class="answer-box correct-answer">
                                    <div class="answer-label">Correct Answer</div>
                                    <div class="answer-value">
                                        <?= $question['correct_option'] . ': ' . htmlspecialchars($correct_text) ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="marks-info">
                                <div>
                                    <strong>Question Worth:</strong> <?= $question['marks'] ?> marks
                                </div>
                                <div class="marks-awarded <?= $marks_awarded > 0 ? 'marks-full' : 'marks-zero' ?>">
                                    Awarded: <?= $marks_awarded ?> marks
                                </div>
                            </div>
                        </div>
                    <?php 
                        $question_number++;
                    endforeach; 
                    ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons fade-in">
                <a href="student_dashboard.php" class="btn-professional btn-primary-gradient">
                    <i class="fas fa-home"></i>
                    Back to Dashboard
                </a>
                
                <button onclick="window.print()" class="btn-professional btn-success-gradient">
                    <i class="fas fa-print"></i>
                    Print Results
                </button>
            </div>
        </div>
    </div>

    <script>
        // Add entrance animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.fade-in');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
            
            // Animate progress bar
            setTimeout(() => {
                const progressBar = document.querySelector('.progress-bar');
                const percentage = <?= $percentage ?>;
                progressBar.style.width = percentage + '%';
            }, 1000);
        });
    </script>
</body>
</html>