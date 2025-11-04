<?php
session_start();
require 'Databaseconnection.php';

// Ensure student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user_id'];
$assignment_id = $_GET['id'] ?? null;

if (!$assignment_id) {
    die("Invalid assignment ID.");
}

// Fetch current submission
$sql = "SELECT sa.*, a.title, a.description, a.due_date 
        FROM student_assignments sa
        JOIN assignments a ON sa.assignment_id = a.assignment_id
        WHERE sa.assignment_id = ? AND sa.student_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $assignment_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$submission = $result->fetch_assoc();

if (!$submission) {
    die("No submission found for this assignment.");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filePath = $submission['file_path']; // keep old file if no new upload
    
    if (!empty($_FILES['file']['name'])) {
        $uploadDir = "uploads/";
        $fileName = time() . "_" . basename($_FILES["file"]["name"]);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetPath)) {
            $filePath = $targetPath;
        }
    }

    $update = "UPDATE student_assignments 
               SET file_path = ?, submitted_at = NOW()
               WHERE assignment_id = ? AND student_id = ?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("sss", $filePath, $assignment_id, $student_id);
    $stmt->execute();

    header("Location: view_submission.php?id=" . $assignment_id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Submission - Student Portal</title>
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
            color: #333;
        }

        .container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .main-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 2rem;
        }

        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .header-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .content {
            padding: 2rem;
        }

        .assignment-info {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            border-left: 5px solid #4f46e5;
        }

        .assignment-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .assignment-description {
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 1rem;
            font-size: 1rem;
        }

        .due-date {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .current-submission {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 2px solid #e5e7eb;
        }

        .submission-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-info {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border-radius: 10px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .file-icon {
            font-size: 2rem;
            color: #059669;
        }

        .file-details h4 {
            color: #065f46;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .file-link {
            background: #059669;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-link:hover {
            background: #047857;
            transform: translateY(-2px);
        }

        .no-file {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            color: #92400e;
            font-weight: 500;
        }

        .upload-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border: 2px solid #e5e7eb;
        }

        .form-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-upload-area {
            border: 3px dashed #d1d5db;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
            position: relative;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        }

        .file-upload-area:hover {
            border-color: #4f46e5;
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        }

        .file-upload-area.dragover {
            border-color: #4f46e5;
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
            transform: scale(1.02);
        }

        .upload-icon {
            font-size: 3rem;
            color: #9ca3af;
            margin-bottom: 1rem;
        }

        .upload-text {
            color: #6b7280;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .upload-subtext {
            color: #9ca3af;
            font-size: 0.9rem;
        }

        .file-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .selected-file {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 2px solid #10b981;
            padding: 1rem;
            border-radius: 10px;
            margin-top: 1rem;
            display: none;
        }

        .submit-btn {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .container {
                margin: 1rem auto;
                padding: 0 0.5rem;
            }

            .header {
                padding: 1.5rem;
            }

            .header h1 {
                font-size: 1.5rem;
            }

            .content {
                padding: 1rem;
            }

            .assignment-info,
            .current-submission,
            .upload-form {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="container">
        <div class="main-card">
            <div class="header">
                <i class="fas fa-edit header-icon"></i>
                <h1>Edit Submission</h1>
            </div>
            
            <div class="content">
                <div class="assignment-info">
                    <div class="assignment-title">
                        <i class="fas fa-tasks"></i>
                        <?= htmlspecialchars($submission['title']); ?>
                    </div>
                    <div class="assignment-description">
                        <?= htmlspecialchars($submission['description']); ?>
                    </div>
                    <div class="due-date">
                        <i class="fas fa-clock"></i>
                        <strong>Due Date:</strong> <?= htmlspecialchars($submission['due_date']); ?>
                    </div>
                </div>

                <div class="current-submission">
                    <div class="submission-title">
                        <i class="fas fa-file-alt"></i>
                        Your Current Submission
                    </div>
                    
                    <?php if ($submission['file_path']): ?>
                        <div class="file-info">
                            <i class="fas fa-file-download file-icon"></i>
                            <div class="file-details">
                                <h4>File Uploaded Successfully</h4>
                                <a href="<?= htmlspecialchars($submission['file_path']); ?>" target="_blank" class="file-link">
                                    <i class="fas fa-external-link-alt"></i>
                                    View Current File
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="no-file">
                            <i class="fas fa-exclamation-triangle" style="margin-right: 0.5rem;"></i>
                            No file uploaded yet
                        </div>
                    <?php endif; ?>
                </div>

                <div class="upload-form">
                    <div class="form-title">
                        <i class="fas fa-cloud-upload-alt"></i>
                        Update Your Submission
                    </div>
                    
                    <form method="post" enctype="multipart/form-data" id="uploadForm">
                        <div class="file-upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt upload-icon"></i>
                            <div class="upload-text">Choose a file or drag it here</div>
                            <div class="upload-subtext">Supports: PDF, DOCX, TXT, ZIP, RAR, PPTX</div>
                            <input type="file" name="file" id="file" class="file-input" 
                                   accept=".pdf,.docx,.txt,.zip,.rar,.pptx">
                        </div>
                        
                        <div class="selected-file" id="selectedFile">
                            <i class="fas fa-check-circle" style="color: #10b981; margin-right: 0.5rem;"></i>
                            <span id="fileName"></span>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i>
                            Update Submission
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('file');
        const selectedFile = document.getElementById('selectedFile');
        const fileName = document.getElementById('fileName');

        // File input change handler
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                fileName.textContent = this.files[0].name;
                selectedFile.style.display = 'block';
            } else {
                selectedFile.style.display = 'none';
            }
        });

        // Drag and drop functionality
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileName.textContent = files[0].name;
                selectedFile.style.display = 'block';
            }
        });
    </script>
</body>
</html>