<?php 
require_once '../Databaseconnection.php';
session_start();

if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];
$exam_id = isset($_GET['exam_id']) ? intval($_GET['exam_id']) : null;
$student_id = $_GET['student_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Book - Professional Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header-section {
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .header-title {
            color: #f5f6f7ff;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            margin-left: 14rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .content-grid {
            display: flex;
            flex-direction: column;
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }
        }

        .glass-card {
            background: rgba(246, 246, 246, 1);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: visible;
            transition: all 0.3s ease;
            width: 1000px;
            margin: 20px auto;
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.15);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Remove animation from exam list */
        .exam-selection-container .glass-card {
            animation: none !important;
            opacity: 1 !important;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #ffffffff, #ffffffff);
            color: #764ba2;
            padding: 1.5rem;
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-body-custom {
            padding: 0;
            max-height: 500px;
            overflow-y: auto;
        }

        .card-body-custom::-webkit-scrollbar {
            width: 6px;
        }

        .card-body-custom::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .card-body-custom::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 3px;
        }

        .exam-list-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .exam-list-item:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            transform: translateX(5px);
        }

        .exam-list-item.active {
            background: linear-gradient(90deg, #667eea, #764ba2);
            color: white;
        }

        .exam-list-item a {
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .student-table {
            margin: 0;
        }

        .student-table thead {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
        }

        .student-table th {
            padding: 1rem;
            font-weight: 600;
            border: none;
        }

        .student-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }

        .student-table tbody tr {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .student-table tbody tr:hover {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            transform: translateX(3px);
        }

        .student-table tbody tr.selected {
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.2), rgba(118, 75, 162, 0.2));
        }

        .score-badge {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .percentage-indicator {
            font-weight: 700;
            font-size: 1.1rem;
        }

        .percentage-excellent { color: #27ae60; }
        .percentage-good { color: #f39c12; }
        .percentage-poor { color: #e74c3c; }

        .view-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .view-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .accordion-custom .accordion-item {
            border: none;
            margin-bottom: 1rem;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .accordion-custom .accordion-button {
            background: white;
            border: none;
            padding: 1.5rem;
            font-weight: 600;
            border-radius: 15px;
            box-shadow: none;
        }

        .accordion-custom .accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .accordion-custom .accordion-button.correct {
            border-left: 5px solid #27ae60;
        }

        .accordion-custom .accordion-button.incorrect {
            border-left: 5px solid #e74c3c;
        }

        .accordion-custom .accordion-body {
            padding: 1.5rem;
            background: #f8f9fa;
        }

        .options-list {
            list-style: none;
            padding: 0;
            margin-bottom: 1rem;
        }

        .options-list li {
            padding: 0.5rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 10px;
            background: white;
            border: 1px solid #e9ecef;
        }

        .answer-info {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .answer-correct {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border-left: 4px solid #27ae60;
        }

        .answer-incorrect {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            border-left: 4px solid #e74c3c;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .selection-guide {
            border-radius: 15px;
            text-align: center;
            color: #667eea;
            font-weight: 500;
            margin-top: 2rem;
            padding: 3rem;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    
    <div class="main-container">
        <div class="header-section">
            <h1 class="header-title">
                <i class="fas fa-graduation-cap"></i>
                Grade Book Dashboard
            </h1>
        </div>

        <div class="content-grid">
            <div class="exam-selection-container">
                <div class="glass-card">
                    <div class="card-header-custom">
                        <i class="fas fa-file-alt"></i>
                        Your Exams
                        <div class="ms-auto">
                            <div class="loading-spinner d-none" id="examLoader"></div>
                        </div>
                    </div>
                    <div class="card-body-custom">
                        <?php
                        $sql = "SELECT * FROM exams WHERE teacher_id = ? ORDER BY created_at DESC";
                        $stmt = $conn->prepare($sql);
                        
                        if (!$stmt) {
                            die("Error: " . $conn->error);
                        }
                        
                        $stmt->bind_param("s", $teacher_id);
                        $stmt->execute();
                        $exams = $stmt->get_result();

                        if ($exams->num_rows > 0) {
                            while ($exam = $exams->fetch_assoc()) {
                                $isActive = ($exam_id == $exam['exam_id']);
                                ?>
                                <div class="exam-list-item <?php echo $isActive ? 'active' : ''; ?>">
                                    <a href="?exam_id=<?php echo $exam['exam_id']; ?>" class="exam-link" data-exam-id="<?php echo $exam['exam_id']; ?>">
                                        <i class="fas fa-clipboard-list"></i>
                                        <div>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($exam['title']); ?></div>
                                            <small style="opacity: 0.8;"><?php echo $exam['total_marks']; ?> Marks • <?php echo date('M d, Y', strtotime($exam['created_at'])); ?></small>
                                        </div>
                                    </a>
                                </div>
                                <?php
                            }
                        } else {
                            ?>
                            <div class="empty-state">
                                <i class="fas fa-clipboard-list"></i>
                                <h5>No Exams Created</h5>
                                <p>Create your first exam to start grading</p>
                            </div>
                            <?php
                        }
                        $stmt->close();
                        ?>
                    </div>
                </div>
            </div>

            <?php if ($exam_id): ?>
            <div class="results-grid" id="resultsSection">
                <div class="glass-card">
                    <div class="card-header-custom">
                        <i class="fas fa-users"></i>
                        Student Results
                        <div class="ms-auto">
                            <small>Exam ID: <?php echo $exam_id; ?></small>
                        </div>
                    </div>
                    <div class="card-body-custom">
                        <table class="table student-table mb-0">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-user"></i> Student</th>
                                    <th><i class="fas fa-star"></i> Score</th>
                                    <th><i class="fas fa-percentage"></i> Grade</th>
                                    <th><i class="fas fa-eye"></i> Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $sql = "SELECT r.student_id, u.name AS student_name, r.total_score, e.total_marks, r.exam_date 
                                    FROM student_exam_results r
                                    JOIN users u ON r.student_id = u.user_id
                                    JOIN exams e ON r.exam_id = e.exam_id
                                    WHERE r.exam_id = ?";
                            $stmt = $conn->prepare($sql);
                            
                            if (!$stmt) {
                                die("Error: " . $conn->error);
                            }
                            
                            $stmt->bind_param("i", $exam_id);
                            $stmt->execute();
                            $results = $stmt->get_result();

                            if ($results->num_rows > 0) {
                                while ($row = $results->fetch_assoc()) {
                                    $percentage = ($row['total_score'] / $row['total_marks']) * 100;
                                    $percentageClass = $percentage >= 80 ? 'percentage-excellent' : 
                                                     ($percentage >= 60 ? 'percentage-good' : 'percentage-poor');
                                    $isSelected = ($student_id == $row['student_id']);
                                    ?>
                                    <tr class="student-row <?php echo $isSelected ? 'selected' : ''; ?>" data-student-id="<?php echo htmlspecialchars($row['student_id']); ?>">
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($row['student_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['student_id']); ?></small>
                                            </div>
                                        </td>
                                        <td><span class="score-badge"><?php echo $row['total_score']; ?> / <?php echo $row['total_marks']; ?></span></td>
                                        <td><span class="percentage-indicator <?php echo $percentageClass; ?>"><?php echo number_format($percentage, 1); ?>%</span></td>
                                        <td>
                                            <a href="?exam_id=<?php echo $exam_id; ?>&student_id=<?php echo urlencode($row['student_id']); ?>" class="btn view-btn btn-sm">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                ?>
                                <tr>
                                    <td colspan="4" class="text-center">
                                        <div class="empty-state">
                                            <i class="fas fa-user-graduate"></i>
                                            <h6>No Submissions Yet</h6>
                                            <small>Students haven't attempted this exam</small>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                            }
                            $stmt->close();
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="glass-card">
                    <?php if ($student_id): ?>
                        <div class="card-header-custom">
                            <i class="fas fa-clipboard-check"></i>
                            Detailed Responses
                            <div class="ms-auto">
                                <small><?php echo htmlspecialchars($student_id); ?></small>
                            </div>
                        </div>
                        <div class="card-body-custom">
                            <div class="p-3">
                                <div class="accordion accordion-custom" id="questionsAccordion">
                                    <?php
                                    $sql = "SELECT q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, 
                                                   q.correct_option, q.marks, r.selected_option, r.is_correct
                                            FROM student_responses r
                                            JOIN exam_questions q ON r.question_id = q.question_id
                                            WHERE r.exam_id = ? AND r.student_id = ?";
                                    $stmt = $conn->prepare($sql);
                                    
                                    if (!$stmt) {
                                        die("Error: " . $conn->error);
                                    }
                                    
                                    $stmt->bind_param("is", $exam_id, $student_id);
                                    $stmt->execute();
                                    $responses = $stmt->get_result();

                                    $qno = 1;
                                    if ($responses->num_rows > 0) {
                                        while ($row = $responses->fetch_assoc()) {
                                            $correctClass = $row['is_correct'] ? 'correct' : 'incorrect';
                                            $statusIcon = $row['is_correct'] ? '✅' : '❌';
                                            ?>
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="heading<?php echo $qno; ?>">
                                                    <button class="accordion-button collapsed <?php echo $correctClass; ?>" 
                                                            type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $qno; ?>">
                                                        <div class="d-flex align-items-center gap-2 w-100">
                                                            <span class="badge bg-primary">Q<?php echo $qno; ?></span>
                                                            <span><?php echo htmlspecialchars($row['question_text']); ?></span>
                                                            <span class="ms-auto"><?php echo $statusIcon; ?></span>
                                                        </div>
                                                    </button>
                                                </h2>
                                                <div id="collapse<?php echo $qno; ?>" class="accordion-collapse collapse" data-bs-parent="#questionsAccordion">
                                                    <div class="accordion-body">
                                                        <div class="mb-3">
                                                            <h6><i class="fas fa-list"></i> Options:</h6>
                                                            <ul class="options-list">
                                                                <li><strong>A)</strong> <?php echo htmlspecialchars($row['option_a']); ?></li>
                                                                <li><strong>B)</strong> <?php echo htmlspecialchars($row['option_b']); ?></li>
                                                                <li><strong>C)</strong> <?php echo htmlspecialchars($row['option_c']); ?></li>
                                                                <li><strong>D)</strong> <?php echo htmlspecialchars($row['option_d']); ?></li>
                                                            </ul>
                                                        </div>
                                                        
                                                        <div class="answer-info <?php echo $row['is_correct'] ? 'answer-correct' : 'answer-incorrect'; ?>">
                                                            <div>
                                                                <strong><i class="fas fa-check-circle"></i> Correct Answer:</strong> Option <?php echo $row['correct_option']; ?><br>
                                                                <strong><i class="fas fa-user-edit"></i> Student Answer:</strong> Option <?php echo $row['selected_option']; ?> <?php echo $statusIcon; ?>
                                                            </div>
                                                            <div class="text-end">
                                                                <span class="badge <?php echo $row['is_correct'] ? 'bg-success' : 'bg-danger'; ?> fs-6">
                                                                    <?php echo $row['is_correct'] ? $row['marks'] : 0; ?> / <?php echo $row['marks']; ?> pts
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php
                                            $qno++;
                                        }
                                    } else {
                                        ?>
                                        <div class="empty-state">
                                            <i class="fas fa-question-circle"></i>
                                            <h6>No Responses Found</h6>
                                            <p>This student hasn't answered any questions</p>
                                        </div>
                                        <?php
                                    }
                                    $stmt->close();
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="selection-guide">
                            <i class="fas fa-arrow-left fa-2x mb-3"></i>
                            <h5>Select a Student</h5>
                            <p>Choose a student from the left to view their detailed responses</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const examLinks = document.querySelectorAll('.exam-link');
            examLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const examId = this.dataset.examId;
                    document.getElementById('examLoader').classList.remove('d-none');
                    setTimeout(() => {
                        window.location.href = `?exam_id=${examId}`;
                    }, 500);
                });
            });

            const studentRows = document.querySelectorAll('.student-row');
            studentRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });

            const firstAccordionItem = document.querySelector('#questionsAccordion .accordion-collapse');
            if (firstAccordionItem) {
                setTimeout(() => {
                    firstAccordionItem.classList.add('show');
                }, 300);
            }
        });
    </script>
</body>
</html>