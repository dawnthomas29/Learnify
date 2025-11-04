<?php 
session_start(); 
require '../Databaseconnection.php';  

// Ensure teacher logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {     
    header("Location: ../login.php");     
    exit; 
}  

$teacher_id = $_SESSION['user_id']; 
$assignment_id = intval($_GET['assignment_id'] ?? 0); 
if (!$assignment_id) die("Invalid assignment");  

// ✅ Verify teacher owns this assignment
$sql = "SELECT a.*          
        FROM assignments a         
        JOIN course_teachers ct ON a.course_id = ct.course_id AND a.subject_id = ct.subject_id         
        WHERE a.assignment_id = ? AND ct.teacher_id = ?"; 
$stmt = $conn->prepare($sql); 
$stmt->bind_param("is", $assignment_id, $teacher_id); 
$stmt->execute(); 
$assignment = $stmt->get_result()->fetch_assoc(); 
$stmt->close(); 
if (!$assignment) die("Unauthorized access");

// ✅ Get total marks for this assignment from assignment_questions
$sql = "SELECT COALESCE(SUM(marks), 0) as total_marks FROM assignment_questions WHERE assignment_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $assignment_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$total_marks = $result['total_marks'];
$stmt->close();

// If no questions are set, default to 100 marks for display and validation
if ($total_marks == 0) {
    $total_marks = 100;
}  

// ✅ Handle grading update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submission_id'])) {     
    $submission_id = intval($_POST['submission_id']);     
    $marks = intval($_POST['marks_obtained']);     
    $feedback = $_POST['feedback'];      

    $stmt = $conn->prepare("UPDATE student_assignments                              
                           SET marks_obtained=?, feedback=?                              
                           WHERE submission_id=?");     
    $stmt->bind_param("isi", $marks, $feedback, $submission_id);     
    $stmt->execute();     
    $stmt->close();      

    // Set success message and redirect
    echo "<script>
            alert('Successfully saved!');
            window.location.href = 'teacher_assignments.php';
          </script>";
    exit; 
}  

// ✅ Fetch all student submissions for this assignment
$sql = "SELECT sa.*, u.name          
        FROM student_assignments sa         
        JOIN users u ON sa.student_id = u.user_id         
        WHERE sa.assignment_id = ?         
        AND sa.submitted_at = (             
            SELECT MAX(submitted_at)              
            FROM student_assignments              
            WHERE assignment_id = sa.assignment_id                
            AND student_id = sa.student_id         
        )";  

$stmt = $conn->prepare($sql); 
$stmt->bind_param("i", $assignment_id); 
$stmt->execute(); 
$submissions = $stmt->get_result(); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions - <?= htmlspecialchars($assignment['title']) ?></title>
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
        
        .header-section {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
        }
        
        .header-section h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .assignment-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #64748b;
            font-size: 14px;
        }
        
        .info-item i {
            color: #667eea;
            width: 16px;
        }
        
        .submissions-container {
            display: grid;
            gap: 20px;
        }
        
        .submission-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        
        .submission-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.15);
        }
        
        .student-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .student-info h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .student-id {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .submission-time {
            text-align: right;
            font-size: 13px;
            opacity: 0.9;
        }
        
        .submission-content {
            padding: 25px;
        }
        
        .content-section {
            margin-bottom: 25px;
        }
        
        .content-section h4 {
            color: #2d3748;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
        }
        
        .answer-text {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            line-height: 1.6;
            color: #4a5568;
        }
        
        .file-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #667eea;
            color: white;
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .file-link:hover {
            background: #5a67d8;
            transform: translateY(-1px);
        }
        
        .grading-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        
        .grading-form {
            display: grid;
            gap: 15px;
        }
        
        .form-row {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #4a5568;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input[type="number"] {
            width: 100px;
            padding: 10px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .form-group input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group textarea {
            width: 100%;
            min-height: 100px;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            transition: all 0.3s ease;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .save-btn {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            align-self: flex-start;
        }
        
        .save-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(72, 187, 120, 0.4);
        }
        
        .no-submissions {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            color: #64748b;
        }
        
        .no-submissions i {
            font-size: 48px;
            color: #cbd5e0;
            margin-bottom: 20px;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-graded {
            background: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .main-container {
                margin-left: 0;
                padding: 20px;
            }
            
            .assignment-info {
                grid-template-columns: 1fr;
            }
            
            .student-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .form-row {
                flex-direction: column;
                align-items: stretch;
            }
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #48bb78;
            display: none;
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    
    <div class="main-container">
        <div class="header-section">
            <h1>
                <i class="fas fa-file-alt"></i>
                <?= htmlspecialchars($assignment['title']) ?>
            </h1>
            <div class="assignment-info">
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <span>Due: <?= date('M j, Y', strtotime($assignment['due_date'])) ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-star"></i>
                    <span>Total Marks: <?= isset($assignment['total_marks']) ? $assignment['total_marks'] : 'N/A' ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-users"></i>
                    <span>Submissions: <?= $submissions->num_rows ?></span>
                </div>
            </div>
        </div>

        <div id="success-message" class="success-message">
            <i class="fas fa-check-circle"></i> Grades saved successfully!
        </div>

        <div class="submissions-container">
            <?php if ($submissions->num_rows === 0): ?>
                <div class="no-submissions">
                    <i class="fas fa-inbox"></i>
                    <h3>No Submissions Yet</h3>
                    <p>Students haven't submitted their assignments yet.</p>
                </div>
            <?php else: ?>
                <?php while ($row = $submissions->fetch_assoc()): ?>
                    <div class="submission-card">
                        <div class="student-header">
                            <div class="student-info">
                                <h3><?= htmlspecialchars($row['name']) ?></h3>
                                <div class="student-id">ID: <?= $row['student_id'] ?></div>
                            </div>
                            <div class="submission-time">
                                <div>
                                    <i class="fas fa-clock"></i>
                                    <?= date('M j, Y g:i A', strtotime($row['submitted_at'])) ?>
                                </div>
                                <div style="margin-top: 5px;">
                                    <?php if ($row['marks_obtained'] !== null): ?>
                                        <span class="status-badge status-graded">
                                            <i class="fas fa-check"></i> Graded
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">
                                            <i class="fas fa-clock"></i> Pending
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="submission-content">
                            <?php if ($row['answer_text']): ?>
                                <div class="content-section">
                                    <h4><i class="fas fa-edit"></i> Answer</h4>
                                    <div class="answer-text">
                                        <?= nl2br(htmlspecialchars($row['answer_text'])) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($row['file_path']): ?>
                                <div class="content-section">
                                    <h4><i class="fas fa-paperclip"></i> Attachment</h4>
                                    <a href="<?= $row['file_path'] ?>" target="_blank" class="file-link">
                                        <i class="fas fa-download"></i>
                                        View Submitted File
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="content-section">
                                <h4><i class="fas fa-star"></i> Grading</h4>
                                <div class="grading-section">
                                    <form method="POST" class="grading-form">
                                        <input type="hidden" name="submission_id" value="<?= $row['submission_id'] ?>">
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="marks_<?= $row['submission_id'] ?>">
                                                    <i class="fas fa-award"></i> Marks Obtained
                                                </label>
                                                <input 
                                                    type="number" 
                                                    id="marks_<?= $row['submission_id'] ?>"
                                                    name="marks_obtained" 
                                                    value="<?= htmlspecialchars($row['marks_obtained']) ?>"
                                                    min="0"
                                                    max="<?= $total_marks ?>"
                                                    placeholder="0"
                                                >
                                                <small style="color: #64748b; font-size: 12px;">
                                                    out of <?= $total_marks ?>
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="feedback_<?= $row['submission_id'] ?>">
                                                <i class="fas fa-comment"></i> Feedback
                                            </label>
                                            <textarea 
                                                id="feedback_<?= $row['submission_id'] ?>"
                                                name="feedback" 
                                                placeholder="Provide constructive feedback to help the student improve..."
                                            ><?= htmlspecialchars($row['feedback']) ?></textarea>
                                        </div>
                                        
                                        <button type="submit" class="save-btn">
                                            <i class="fas fa-save"></i>
                                            Save Grade & Feedback
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const marksInput = this.querySelector('input[name="marks_obtained"]');
                const maxMarks = <?= $total_marks ?>;
                
                if (marksInput.value && (parseInt(marksInput.value) < 0 || parseInt(marksInput.value) > maxMarks)) {
                    e.preventDefault();
                    alert(`Marks should be between 0 and ${maxMarks}`);
                    marksInput.focus();
                }
            });
        });

        // Auto-expand textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        });
    </script>
</body>
</html>