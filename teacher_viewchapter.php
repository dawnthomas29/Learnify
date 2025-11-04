<?php
session_start();
require '../Databaseconnection.php';

$teacher_id = $_SESSION['user_id'] ?? '';
if (!$teacher_id || strpos($teacher_id, 'TR') !== 0) {
    die("Access denied.");
}

$success = false;
$error = "";

// Debug: Clear any output buffers to prevent duplication
if (ob_get_level()) {
    ob_clean();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chapter_id'], $_POST['title'], $_POST['description']) && !empty($_POST['chapter_id'])) {
    $subject_id = $_POST['subject_id'];
    $chapter_id = $_POST['chapter_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $video_file = $_FILES['video_file'] ?? null;
    $doc_file = $_FILES['doc_file'] ?? null;

    // Determine which file is uploaded
    if (!empty($video_file['name']) && !empty($doc_file['name'])) {
        $error = "Please upload either a video or a document, not both.";
    } elseif (!empty($video_file['name']) || !empty($doc_file['name'])) {
        $file = !empty($video_file['name']) ? $video_file : $doc_file;
        $file_type_raw = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_type = strtolower($file_type_raw);
        $allowed_docs = ['pdf', 'docx'];
        $allowed_videos = ['mp4', 'mov', 'avi'];

        $type = in_array($file_type, $allowed_videos) ? 'video' : (in_array($file_type, $allowed_docs) ? 'document' : '');

        if (!$type) {
            $error = "Invalid file type. Only PDF, DOCX, MP4, MOV, AVI allowed.";
        } else {
            // Get course_id for this subject and teacher
            $stmt = $conn->prepare("SELECT course_id FROM course_teachers WHERE teacher_id = ? AND subject_id = ?");
            $stmt->bind_param("ss", $teacher_id, $subject_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $course = $result->fetch_assoc();
            $course_id = $course['course_id'] ?? null;

            if (!$course_id) {
                $error = "Course not found for selected subject.";
            } else {
                // File handling
                $upload_dir = "../uploads/";
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

                $filename = time() . "_" . basename($file['name']);
                $file_path = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    // Insert into chapter_contents
                    $stmt = $conn->prepare("INSERT INTO chapter_contents 
                        (course_id, subject_id, chapter_id, title, description, file_path, file_type, uploaded_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssisssss", $course_id, $subject_id, $chapter_id, $title, $description, $file_path, $type, $teacher_id);
                    $stmt->execute();
                    $success = true;
                } else {
                    $error = "File upload failed.";
                }
            }
        }
    } else {
        $error = "Please upload a video or a document.";
    }
}

// Get subjects assigned to teacher (with course name) - Using prepared statement
$subjects = [];
$stmt_subjects = $conn->prepare("
    SELECT DISTINCT s.subject_id, s.subject_name, c.course_name 
    FROM course_teachers ct 
    JOIN subjects s ON ct.subject_id = s.subject_id 
    JOIN courses c ON ct.course_id = c.course_id 
    WHERE ct.teacher_id = ?
");

if ($stmt_subjects) {
    $stmt_subjects->bind_param("s", $teacher_id);
    $stmt_subjects->execute();
    $result_subjects = $stmt_subjects->get_result();
    
    while ($row = $result_subjects->fetch_assoc()) {
        $subjects[] = $row;
    }
    $stmt_subjects->close();
}

// Get chapters (if subject selected)
$chapters = [];
$selected_subject_id = $_POST['subject_id'] ?? $_GET['subject_id'] ?? '';

if (!empty($selected_subject_id)) {
    $stmt_chapters = $conn->prepare("SELECT chapter_id, chapter_number FROM chapters WHERE subject_id = ? ORDER BY chapter_number");
    
    if ($stmt_chapters) {
        $stmt_chapters->bind_param("s", $selected_subject_id);
        $stmt_chapters->execute();
        $result_chapters = $stmt_chapters->get_result();
        
        while ($ch = $result_chapters->fetch_assoc()) {
            $chapters[] = $ch;
        }
        $stmt_chapters->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Chapter Content - Learnify</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo i {
            font-size: 2rem;
            color: #fbbf24;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 8px;
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .toggle-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #fbbf24;
        }

        .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0, 0, 0, 0.1);
        }

        .submenu.open {
            max-height: 500px;
        }

        .submenu .nav-link {
            padding: 12px 20px 12px 52px;
            font-size: 0.9rem;
        }

        .sidebar.collapsed .nav-text {
            display: none;
        }

        .sidebar.collapsed .submenu {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            transition: margin-left 0.3s ease;
            background: #f8fafc;
        }

        .main-content.expanded {
            margin-left: 80px;
        }

        /* White Header Cap */
        .page-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .page-header h1 {
            color: #1f2937;
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 i {
            color: #4f46e5;
            font-size: 1.6rem;
        }

        .page-content {
            padding: 30px;
        }

        .content-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            padding: 25px 40px;
            text-align: center;
        }

        .content-header h2 {
            font-size: 1.6rem;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .content-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .form-container {
            padding: 40px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
        }

        .alert.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .alert.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 1rem;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-control:focus {
            outline: none;
            border-color: #4f46e5;
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            transform: translateY(-2px);
        }

        .form-control:hover {
            border-color: #d1d5db;
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .file-upload-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 10px;
        }

        .file-upload-box {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 30px 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            background: #f9fafb;
            position: relative;
            overflow: hidden;
        }

        .file-upload-box:hover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.05);
            transform: translateY(-2px);
        }

        .file-upload-box.drag-over {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.1);
        }

        .file-upload-box input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-upload-icon {
            font-size: 2.5rem;
            color: #6b7280;
            margin-bottom: 10px;
        }

        .file-upload-text {
            color: #6b7280;
            font-weight: 500;
        }

        .file-upload-formats {
            font-size: 0.8rem;
            color: #9ca3af;
            margin-top: 5px;
        }

        .file-selected {
            background: rgba(16, 185, 129, 0.1);
            border-color: #10b981;
        }

        .file-selected .file-upload-icon {
            color: #10b981;
        }

        .file-selected .file-upload-text {
            color: #10b981;
        }

        .submit-btn {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            height: 2px;
            background: #e5e7eb;
            z-index: 1;
        }

        .step {
            background: white;
            border: 3px solid #e5e7eb;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #6b7280;
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
        }

        .step.active {
            border-color: #4f46e5;
            background: #4f46e5;
            color: white;
        }

        .step.completed {
            border-color: #10b981;
            background: #10b981;
            color: white;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .chapter-section {
            animation: fadeIn 0.5s ease-out;
        }

        .file-name {
            font-size: 0.9rem;
            color: #4f46e5;
            margin-top: 8px;
            font-weight: 500;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.expanded {
                margin-left: 0;
            }

            .file-upload-container {
                grid-template-columns: 1fr;
            }
            
            .content-header h2 {
                font-size: 1.4rem;
            }
            
            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <!-- White Header Cap -->
        <div class="page-header">
            <h1><i class="fas fa-cloud-upload-alt"></i> Upload Content</h1>
        </div>

        <div class="page-content">
            <div class="content-container">
                <div class="content-header">
                    <h2><i class="fas fa-file-upload"></i> Share Knowledge</h2>
                    <p>Upload educational content for your students</p>
                </div>

            <div class="form-container">
                <?php if ($success): ?>
                    <div class="alert success">
                        <i class="fas fa-check-circle"></i>
                        <span>Content uploaded successfully! Your students can now access this material.</span>
                    </div>
                <?php elseif (!empty($error)): ?>
                    <div class="alert error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <div class="progress-steps">
                    <div class="step completed">1</div>
                    <div class="step <?= isset($_POST['subject_id']) ? 'completed' : 'active' ?>">2</div>
                    <div class="step <?= isset($_POST['subject_id']) ? 'active' : '' ?>">3</div>
                </div>

                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="form-group">
                        <label for="subject_id">
                            <i class="fas fa-book"></i> Select Subject & Course
                        </label>
                        <select name="subject_id" id="subject_id" class="form-control" required onchange="this.form.submit()">
                            <option value="">Choose your subject...</option>
                            <?php if (!empty($subjects)): ?>
                                <?php foreach ($subjects as $row): ?>
                                    <option value="<?= htmlspecialchars($row['subject_id']) ?>" 
                                            <?= (isset($_POST['subject_id']) && $_POST['subject_id'] == $row['subject_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars("[{$row['course_name']}] - {$row['subject_name']}") ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No subjects assigned</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <?php if (isset($_POST['subject_id']) && !empty($_POST['subject_id'])): ?>
                        <div class="chapter-section">
                            <div class="form-group">
                                <label for="chapter_id">
                                    <i class="fas fa-list-ol"></i> Select Chapter
                                </label>
                                <select name="chapter_id" id="chapter_id" class="form-control" required>
                                    <option value="">Choose chapter...</option>
                                    <?php if (!empty($chapters)): ?>
                                        <?php foreach ($chapters as $ch): ?>
                                            <option value="<?= htmlspecialchars($ch['chapter_id']) ?>">
                                                Chapter <?= htmlspecialchars($ch['chapter_number']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="" disabled>No chapters found for this subject</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="title">
                                    <i class="fas fa-heading"></i> Content Title
                                </label>
                                <input type="text" name="title" id="title" class="form-control" 
                                       placeholder="Enter a descriptive title for your content..." required>
                            </div>

                            <div class="form-group">
                                <label for="description">
                                    <i class="fas fa-align-left"></i> Description
                                </label>
                                <textarea name="description" id="description" class="form-control" 
                                          placeholder="Provide a brief description of what students will learn from this content..."></textarea>
                            </div>

                            <div class="form-group">
                                <label>
                                    <i class="fas fa-upload"></i> Upload File (Video OR Document)
                                </label>
                                <div class="file-upload-container">
                                    <div class="file-upload-box" id="videoBox">
                                        <input type="file" name="video_file" id="video_file" accept=".mp4,.mov,.avi">
                                        <div class="file-upload-icon">
                                            <i class="fas fa-video"></i>
                                        </div>
                                        <div class="file-upload-text">
                                            <strong>Upload Video</strong><br>
                                            Click or drag to upload
                                        </div>
                                        <div class="file-upload-formats">MP4, MOV, AVI</div>
                                        <div class="file-name" id="videoFileName"></div>
                                    </div>

                                    <div class="file-upload-box" id="docBox">
                                        <input type="file" name="doc_file" id="doc_file" accept=".pdf,.docx">
                                        <div class="file-upload-icon">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <div class="file-upload-text">
                                            <strong>Upload Document</strong><br>
                                            Click or drag to upload
                                        </div>
                                        <div class="file-upload-formats">PDF, DOCX</div>
                                        <div class="file-name" id="docFileName"></div>
                                    </div>
                                </div>
                            </div>

                            <button class="submit-btn" type="submit" id="submitBtn">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Upload Content
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const videoInput = document.getElementById('video_file');
        const docInput = document.getElementById('doc_file');
        const videoBox = document.getElementById('videoBox');
        const docBox = document.getElementById('docBox');
        const videoFileName = document.getElementById('videoFileName');
        const docFileName = document.getElementById('docFileName');

        // File upload handling
        function handleFileSelect(input, box, fileNameDiv, otherInput, otherBox) {
            input.addEventListener('change', function() {
                if (this.files.length > 0) {
                    const fileName = this.files[0].name;
                    fileNameDiv.textContent = fileName;
                    box.classList.add('file-selected');
                    
                    // Clear other input
                    otherInput.value = '';
                    otherBox.classList.remove('file-selected');
                    otherBox.querySelector('.file-name').textContent = '';
                } else {
                    fileNameDiv.textContent = '';
                    box.classList.remove('file-selected');
                }
            });
        }

        handleFileSelect(videoInput, videoBox, videoFileName, docInput, docBox);
        handleFileSelect(docInput, docBox, docFileName, videoInput, videoBox);

        // Drag and drop functionality
        function setupDragDrop(box, input) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                box.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                box.addEventListener(eventName, () => box.classList.add('drag-over'), false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                box.addEventListener(eventName, () => box.classList.remove('drag-over'), false);
            });

            box.addEventListener('drop', function(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files.length > 0) {
                    input.files = files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }

        setupDragDrop(videoBox, videoInput);
        setupDragDrop(docBox, docInput);

        // Form validation
        const form = document.getElementById('uploadForm');
        const submitBtn = document.getElementById('submitBtn');

        form.addEventListener('submit', function(e) {
            const hasVideo = videoInput.files.length > 0;
            const hasDoc = docInput.files.length > 0;

            if (!hasVideo && !hasDoc) {
                e.preventDefault();
                alert('Please upload either a video or a document.');
                return;
            }

            if (hasVideo && hasDoc) {
                e.preventDefault();
                alert('Please upload either a video or a document, not both.');
                return;
            }

            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';
        });
    });
    </script>
</body>
</html>