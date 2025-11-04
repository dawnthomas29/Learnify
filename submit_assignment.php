<?php
session_start();
require 'Databaseconnection.php';

$student_id = $_SESSION['user_id'] ?? '';
if (!$student_id) die("Access denied");

$assignment_id = intval($_GET['assignment_id'] ?? 0);
if (!$assignment_id) die("Invalid assignment");

// ✅ Verify student is enrolled in the course for this assignment
$sql = "
    SELECT a.assignment_id, a.title, a.description, a.due_date, 
           c.course_id, c.course_name, s.subject_name
    FROM assignments a
    JOIN courses c ON a.course_id = c.course_id
    JOIN subjects s ON a.subject_id = s.subject_id
    JOIN enrollments e ON e.course_id = a.course_id
    WHERE a.assignment_id = ? AND e.user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $assignment_id, $student_id);
$stmt->execute();
$assignment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assignment) {
    die("You are not allowed to submit this assignment.");
}

// ✅ Check if student already submitted
$existing = null;
$stmt = $conn->prepare("
    SELECT * FROM student_assignments 
    WHERE assignment_id = ? AND student_id = ?
");
$stmt->bind_param("is", $assignment_id, $student_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    $existing = $res->fetch_assoc();
}
$stmt->close();

// ✅ Handle new submission / resubmission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answer_text = $_POST['answer_text'] ?? null;
    $file_path = $existing['file_path'] ?? null; // keep old file if not uploading new one

    // Handle file upload
    if (!empty($_FILES['file_upload']['name'])) {
        $upload_dir = "../uploads/assignments/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_name = time() . "_" . basename($_FILES['file_upload']['name']);
        $file_path = $upload_dir . $file_name;

        if (!move_uploaded_file($_FILES['file_upload']['tmp_name'], $file_path)) {
            die("File upload failed.");
        }
    }

    // Insert or Update submission
    $stmt = $conn->prepare("
        INSERT INTO student_assignments (assignment_id, student_id, submitted_at, answer_text, file_path)
        VALUES (?, ?, NOW(), ?, ?)
        ON DUPLICATE KEY UPDATE submitted_at = NOW(), 
                                answer_text = VALUES(answer_text), 
                                file_path = VALUES(file_path)
    ");
    $stmt->bind_param("isss", $assignment_id, $student_id, $answer_text, $file_path);
    $stmt->execute();
    $stmt->close();

    header("Location: submit_assignment.php?assignment_id=" . $assignment_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Assignment - <?= htmlspecialchars($assignment['title']) ?></title>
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
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            border-left: 5px solid #667eea;
        }

        .page-header h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .assignment-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #64748b;
            font-size: 14px;
        }

        .meta-item i {
            color: #667eea;
            width: 16px;
        }

        .assignment-description {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            margin-top: 15px;
            line-height: 1.6;
            color: #4a5568;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 25px;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-header h3 {
            font-size: 18px;
            margin: 0;
        }

        .card-content {
            padding: 25px;
        }

        .submission-info {
            background: #e8f4fd;
            border: 1px solid #bee3f8;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .submission-info .date {
            color: #2b6cb0;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .submission-content {
            background: #f7fafc;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #4299e1;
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
            margin: 10px 0;
        }

        .file-link:hover {
            background: #5a67d8;
            transform: translateY(-1px);
        }

        .feedback-section {
            background: #f0fff4;
            border: 1px solid #9ae6b4;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        .feedback-section h3 {
            color: #2f855a;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .marks-display {
            background: #2f855a;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
            margin: 10px 0;
        }

        .form-section {
            background: #f8fafc;
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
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

        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-input {
            width: 100%;
            padding: 15px;
            border: 2px dashed #cbd5e0;
            border-radius: 10px;
            background: #f7fafc;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input:hover {
            border-color: #667eea;
            background: #edf2f7;
        }

        .file-input input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .submit-btn {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(72, 187, 120, 0.4);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-graded {
            background: #d4edda;
            color: #155724;
        }

        .status-submitted {
            background: #fff3cd;
            color: #856404;
        }

        .due-date-warning {
            background: #fed7d7;
            border: 1px solid #feb2b2;
            color: #742a2a;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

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
        }

        .upload-info {
            background: #e6fffa;
            border: 1px solid #81e6d9;
            border-radius: 8px;
            padding: 12px;
            margin-top: 10px;
            font-size: 13px;
            color: #285e61;
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="main-container">
        <div class="page-header">
            <h1>
                <i class="fas fa-file-alt"></i>
                <?= htmlspecialchars($assignment['title']) ?>
            </h1>
            
            <div class="assignment-meta">
                <div class="meta-item">
                    <i class="fas fa-book"></i>
                    <span><?= htmlspecialchars($assignment['course_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span><?= htmlspecialchars($assignment['subject_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Due: <?= date("M d, Y", strtotime($assignment['due_date'])) ?></span>
                </div>
            </div>

            <?php if ($assignment['description']): ?>
                <div class="assignment-description">
                    <?= nl2br(htmlspecialchars($assignment['description'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php 
        $is_overdue = strtotime($assignment['due_date']) < time();
        if ($is_overdue && !$existing): 
        ?>
            <div class="due-date-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <span>This assignment is past due. Late submissions may affect your grade.</span>
            </div>
        <?php endif; ?>

        <?php if ($existing): ?>
            <div class="content-card">
                <div class="card-header">
                    <i class="fas fa-check-circle"></i>
                    <h3>Your Submission</h3>
                    <div style="margin-left: auto;">
                        <?php if ($existing['marks_obtained'] !== null): ?>
                            <span class="status-badge status-graded">
                                <i class="fas fa-star"></i> Graded
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-submitted">
                                <i class="fas fa-clock"></i> Submitted
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-content">
                    <div class="submission-info">
                        <div class="date">
                            <i class="fas fa-clock"></i>
                            Submitted: <?= date('M j, Y g:i A', strtotime($existing['submitted_at'])) ?>
                        </div>
                        
                        <?php if ($existing['answer_text']): ?>
                            <div style="margin: 15px 0;">
                                <strong style="color: #4a5568;">
                                    <i class="fas fa-edit"></i> Answer:
                                </strong>
                                <div class="submission-content">
                                    <?= nl2br(htmlspecialchars($existing['answer_text'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($existing['file_path']): ?>
                            <div>
                                <strong style="color: #4a5568;">
                                    <i class="fas fa-paperclip"></i> Attached File:
                                </strong>
                                <br>
                                <a href="<?= $existing['file_path'] ?>" target="_blank" class="file-link">
                                    <i class="fas fa-download"></i>
                                    View Uploaded File
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($existing['marks_obtained'] !== null): ?>
                        <div class="feedback-section">
                            <h3>
                                <i class="fas fa-comment-dots"></i>
                                Teacher's Feedback
                            </h3>
                            <div class="marks-display">
                                <i class="fas fa-award"></i>
                                Marks: <?= $existing['marks_obtained'] ?>
                            </div>
                            <?php if ($existing['feedback']): ?>
                                <div style="margin-top: 15px; line-height: 1.6;">
                                    <?= nl2br(htmlspecialchars($existing['feedback'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <div class="card-header">
                <i class="fas fa-upload"></i>
                <h3>Submit Assignment</h3>
            </div>
            <div class="card-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-section">
                        <div class="form-group">
                            <label for="answer_text">
                                <i class="fas fa-edit"></i>
                                Answer Text (Optional)
                            </label>
                            <textarea 
                                id="answer_text" 
                                name="answer_text" 
                                placeholder="Type your answer here..."
                            ><?= $existing ? htmlspecialchars($existing['answer_text']) : '' ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>
                                <i class="fas fa-paperclip"></i>
                                Upload File (Optional)
                            </label>
                            <div class="file-input-wrapper">
                                <div class="file-input">
                                    <input type="file" name="file_upload" id="file_upload">
                                    <div>
                                        <i class="fas fa-cloud-upload-alt" style="font-size: 24px; color: #667eea; margin-bottom: 10px;"></i>
                                        <p style="margin: 0; color: #64748b;">Click to select a file or drag and drop</p>
                                        <p style="margin: 5px 0 0 0; font-size: 12px; color: #a0aec0;">Supported formats: PDF, DOC, DOCX, JPG, PNG</p>
                                    </div>
                                </div>
                            </div>
                            <div class="upload-info">
                                <i class="fas fa-info-circle"></i>
                                You can submit either text answer, file, or both. At least one is required.
                            </div>
                        </div>

                        <button type="submit" class="submit-btn <?= $existing ? 'resubmit-btn' : '' ?>">
                            <i class="fas fa-<?= $existing ? 'redo' : 'paper-plane' ?>"></i>
                            Submit Assignment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // File upload enhancement
        const fileInput = document.getElementById('file_upload');
        const fileInputWrapper = document.querySelector('.file-input');

        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const fileName = this.files[0].name;
                const fileSize = (this.files[0].size / 1024 / 1024).toFixed(2);
                fileInputWrapper.innerHTML = `
                    <div style="color: #667eea;">
                        <i class="fas fa-file" style="font-size: 24px; margin-bottom: 10px;"></i>
                        <p style="margin: 0; font-weight: 600;">${fileName}</p>
                        <p style="margin: 5px 0 0 0; font-size: 12px;">Size: ${fileSize} MB</p>
                    </div>
                `;
            }
        });

        // Auto-expand textarea
        const textarea = document.getElementById('answer_text');
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const answerText = document.getElementById('answer_text').value.trim();
            const fileInput = document.getElementById('file_upload');
            const hasFile = fileInput.files && fileInput.files.length > 0;

            if (!answerText && !hasFile) {
                e.preventDefault();
                alert('Please provide either an answer text or upload a file before submitting.');
                return;
            }
        });
    </script>
</body>
</html>