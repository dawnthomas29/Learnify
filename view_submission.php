<?php
session_start();
require 'Databaseconnection.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user_id'];
$assignment_id = intval($_GET['id'] ?? 0);

if (!$assignment_id) die("Invalid assignment");

// ✅ Fetch assignment + submission
$sql = "
    SELECT a.assignment_id, a.title, a.description, a.due_date,
           c.course_name, s.subject_name,
           sa.submitted_at, sa.answer_text, sa.file_path, sa.marks_obtained, sa.feedback
    FROM assignments a
    JOIN courses c ON a.course_id = c.course_id
    JOIN subjects s ON a.subject_id = s.subject_id
    JOIN enrollments e ON e.course_id = a.course_id
    LEFT JOIN student_assignments sa
            ON sa.assignment_id = a.assignment_id AND sa.student_id = e.user_id
    WHERE a.assignment_id = ? AND e.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $assignment_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$submission = $result->fetch_assoc();
$stmt->close();

if (!$submission) {
    die("You are not allowed to view this submission.");
}

// Check if assignment is past due
$is_past_due = strtotime($submission['due_date']) < time();
$has_submission = !empty($submission['submitted_at']);
$is_graded = $submission['marks_obtained'] !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Submission - <?= htmlspecialchars($submission['title']) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 0;
        }

        .main-container {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }

        .page-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
        }

        .page-header h1 {
            color: #2d3748;
            font-size: 32px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .assignment-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #64748b;
            font-size: 15px;
        }

        .meta-item i {
            color: #667eea;
            width: 18px;
        }

        .assignment-description {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            line-height: 1.7;
            color: #4a5568;
            font-size: 16px;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.12);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h3 {
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-content {
            padding: 30px;
        }

        .submission-details {
            background: #e8f4fd;
            border: 1px solid #bee3f8;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .submission-date {
            color: #2b6cb0;
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .answer-section {
            margin: 20px 0;
        }

        .answer-section h4 {
            color: #2d3748;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
        }

        .answer-content {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #4299e1;
            line-height: 1.6;
            color: #4a5568;
            font-size: 15px;
        }

        .file-section {
            margin: 20px 0;
        }

        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #667eea;
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
        }

        .file-link:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
        }

        .feedback-card {
            background: linear-gradient(135deg, #f0fff4 0%, #e6fffa 100%);
            border: 1px solid #9ae6b4;
            border-radius: 15px;
            padding: 30px;
            margin-top: 25px;
        }

        .feedback-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .feedback-header h3 {
            color: #2f855a;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .marks-badge {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(72, 187, 120, 0.3);
        }

        .feedback-text {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #48bb78;
            line-height: 1.7;
            color: #2d3748;
            font-size: 15px;
            margin-top: 15px;
        }

        .no-submission-card {
            background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
            border: 1px solid #feb2b2;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            color: #742a2a;
        }

        .no-submission-card i {
            font-size: 48px;
            color: #f56565;
            margin-bottom: 20px;
        }

        .no-submission-card h3 {
            font-size: 24px;
            margin-bottom: 15px;
        }

        .no-submission-card p {
            font-size: 16px;
            margin-bottom: 25px;
        }

        .submit-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .pending-grade-card {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fcd34d;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-top: 20px;
        }

        .pending-grade-card i {
            font-size: 32px;
            color: #d97706;
            margin-bottom: 15px;
        }

        .pending-grade-card h3 {
            color: #92400e;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .pending-grade-card p {
            color: #a16207;
            font-size: 14px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-submitted {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-graded {
            background: #d1fae5;
            color: #065f46;
        }

        .status-not-submitted {
            background: #fee2e2;
            color: #dc2626;
        }

        .back-button {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(107, 114, 128, 0.2);
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(107, 114, 128, 0.3);
        }

        .due-date {
            color: #dc2626;
            font-weight: 600;
        }

        .due-date.past-due {
            background: #fef2f2;
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #fecaca;
        }

        .due-date.upcoming {
            color: #059669;
        }

        /* Animation classes */
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Mobile responsiveness */
        @media (max-width: 768px) {
            .main-container {
                margin-left: 0;
                padding: 20px;
            }

            .assignment-meta {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .feedback-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }

        /* Print styles */
        @media print {
            .back-button {
                display: none;
            }
            
            body {
                background: white;
            }
            
            .main-container {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="main-container">
        <a href="student_assignments.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back to Assignments
        </a>

        <div class="page-header fade-in">
            <h1>
                <i class="fas fa-file-text"></i>
                <?= htmlspecialchars($submission['title']) ?>
            </h1>
            
            <div class="assignment-meta">
                <div class="meta-item">
                    <i class="fas fa-book"></i>
                    <span><?= htmlspecialchars($submission['course_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span><?= htmlspecialchars($submission['subject_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="due-date <?= $is_past_due ? 'past-due' : 'upcoming' ?>">
                        Due: <?= date("M d, Y g:i A", strtotime($submission['due_date'])) ?>
                        <?php if ($is_past_due): ?>
                            <span style="font-size: 12px; display: block;">(Past Due)</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <?php if ($submission['description']): ?>
                <div class="assignment-description">
                    <strong>Assignment Description:</strong><br>
                    <?= nl2br(htmlspecialchars($submission['description'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($has_submission): ?>
            <div class="content-card fade-in">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-check-circle"></i>
                        Your Submission
                    </h3>
                    <span class="status-badge <?= $is_graded ? 'status-graded' : 'status-submitted' ?>">
                        <i class="fas fa-<?= $is_graded ? 'star' : 'clock' ?>"></i>
                        <?= $is_graded ? 'Graded' : 'Submitted' ?>
                    </span>
                </div>
                <div class="card-content">
                    <div class="submission-details">
                        <div class="submission-date">
                            <i class="fas fa-clock"></i>
                            Submitted: <?= date('M j, Y g:i A', strtotime($submission['submitted_at'])) ?>
                        </div>
                        
                        <?php if ($submission['answer_text']): ?>
                            <div class="answer-section">
                                <h4>
                                    <i class="fas fa-edit"></i>
                                    Your Answer
                                </h4>
                                <div class="answer-content">
                                    <?= nl2br(htmlspecialchars($submission['answer_text'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($submission['file_path']): ?>
                            <div class="file-section">
                                <h4>
                                    <i class="fas fa-paperclip"></i>
                                    Attached File
                                </h4>
                                <a href="<?= htmlspecialchars($submission['file_path']) ?>" target="_blank" class="file-link">
                                    <i class="fas fa-download"></i>
                                    View Uploaded File
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($is_graded): ?>
                        <div class="feedback-card">
                            <div class="feedback-header">
                                <h3>
                                    <i class="fas fa-comment-dots"></i>
                                    Teacher's Feedback
                                </h3>
                                <div class="marks-badge">
                                    <i class="fas fa-award"></i>
                                    Marks: <?= htmlspecialchars($submission['marks_obtained']) ?>
                                </div>
                            </div>
                            <?php if ($submission['feedback']): ?>
                                <div class="feedback-text">
                                    <?= nl2br(htmlspecialchars($submission['feedback'])) ?>
                                </div>
                            <?php else: ?>
                                <div class="feedback-text">
                                    <em>No feedback provided.</em>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="pending-grade-card">
                            <i class="fas fa-hourglass-half"></i>
                            <h3>Grading in Progress</h3>
                            <p>Your submission is being reviewed by the teacher. You'll receive feedback and marks soon.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="content-card fade-in">
                <div class="card-content">
                    <div class="no-submission-card">
                        <i class="fas fa-exclamation-circle"></i>
                        <h3>No Submission Found</h3>
                        <p>You haven't submitted this assignment yet. <?= $is_past_due ? 'This assignment is past due.' : 'Submit before the due date.' ?></p>
                        <a href="submit_assignment.php?assignment_id=<?= $assignment_id ?>" class="submit-button">
                            <i class="fas fa-upload"></i>
                            <?= $is_past_due ? 'Submit Late' : 'Submit Assignment' ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add smooth scroll behavior
        document.documentElement.style.scrollBehavior = 'smooth';
        
        // Animate elements on load
        function animateOnLoad() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((element, index) => {
                setTimeout(() => {
                    element.classList.add('visible');
                }, index * 200);
            });
        }

        // Animate cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            // Observe fade-in elements that aren't initially visible
            document.querySelectorAll('.fade-in:not(.visible)').forEach(element => {
                observer.observe(element);
            });

            // Animate elements immediately visible
            animateOnLoad();

            // Add click effects to interactive elements
            document.querySelectorAll('.file-link, .back-button, .submit-button').forEach(element => {
                element.addEventListener('click', function(e) {
                    this.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });
        });

        // Add loading states for file downloads
        document.querySelectorAll('.file-link').forEach(link => {
            link.addEventListener('click', function() {
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Opening...';
                
                setTimeout(() => {
                    this.innerHTML = originalText;
                }, 2000);
            });
        });
    </script>
</body>
</html>