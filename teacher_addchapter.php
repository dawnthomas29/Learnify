<?php
session_start();
require '../Databaseconnection.php';

$teacher_id = $_SESSION['user_id'] ?? '';
if (!$teacher_id || strpos($teacher_id, 'TR') !== 0) die("Access denied.");

// Get selected subject and course from form submission or URL
$selected_subject_id = $_POST['subject_id'] ?? $_GET['subject_id'] ?? '';
$selected_course_id = $_POST['course_id'] ?? $_GET['course_id'] ?? '';

$success = $error = '';

// Handle form submission for adding chapter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_chapter'])) {
    $chapter_number = trim($_POST['chapter_number']);
    $chapter_title = trim($_POST['chapter_title']);
    $chapter_description = trim($_POST['chapter_description']);
    $course_id = $_POST['course_id'];
    $subject_id = $_POST['subject_id'];
    
    if ($chapter_number && $chapter_title && $chapter_description) {
        // Check if chapter number already exists
        $check = $conn->prepare("SELECT * FROM chapters WHERE chapter_number = ? AND course_id = ? AND subject_id = ?");
        $check->bind_param("sss", $chapter_number, $course_id, $subject_id);
        $check->execute();
        $result = $check->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Chapter number already exists for this subject.";
        } else {
            $stmt = $conn->prepare("INSERT INTO chapters (course_id, subject_id, teacher_id, chapter_number, chapter_title, chapter_description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $course_id, $subject_id, $teacher_id, $chapter_number, $chapter_title, $chapter_description);
            
            if ($stmt->execute()) {
                $success = "Chapter added successfully.";
                // Keep the form values for potential additional chapters
            } else {
                $error = "Database error: " . $stmt->error;
            }
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

// Fetch teacher's subjects with course information
$subjects = [];
$subjects_query = $conn->prepare("
    SELECT DISTINCT s.subject_id, s.subject_name, c.course_id, c.course_name, c.class_level, c.stream
    FROM course_teachers ct 
    JOIN subjects s ON ct.subject_id = s.subject_id 
    JOIN courses c ON ct.course_id = c.course_id 
    WHERE ct.teacher_id = ?
    ORDER BY c.course_name, s.subject_name
");
$subjects_query->bind_param("s", $teacher_id);
$subjects_query->execute();
$subjects_result = $subjects_query->get_result();

while ($row = $subjects_result->fetch_assoc()) {
    $subjects[] = $row;
}

// Get selected subject and course details
$selectedSubjectInfo = null;
if ($selected_subject_id && $selected_course_id) {
    $subjectStmt = $conn->prepare("
        SELECT s.subject_name, c.course_name, c.class_level, c.stream
        FROM subjects s
        JOIN courses c ON c.course_id = ?
        WHERE s.subject_id = ?
    ");
    $subjectStmt->bind_param("ss", $selected_course_id, $selected_subject_id);
    $subjectStmt->execute();
    $selectedSubjectInfo = $subjectStmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Chapter - Learnify</title>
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

        /* Sidebar Styles - Consistent with viewcontent.php */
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

        /* Page Header */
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

        /* Breadcrumb */
        .breadcrumb {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .breadcrumb-list {
            display: flex;
            align-items: center;
            gap: 10px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #6b7280;
        }

        .breadcrumb-item.active {
            color: #4f46e5;
            font-weight: 600;
        }

        .breadcrumb-separator {
            color: #d1d5db;
        }

        /* Selection Card */
        .selection-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .selection-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .selection-header h2 {
            color: #1f2937;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .selection-header i {
            color: #4f46e5;
            font-size: 1.2rem;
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
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }

        .form-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 20"><defs><radialGradient id="a" cx="50%" cy="0%" r="100%"><stop offset="0%" stop-color="white" stop-opacity="0.1"/><stop offset="100%" stop-color="white" stop-opacity="0"/></radialGradient></defs><rect width="100" height="20" fill="url(%23a)"/></svg>');
            opacity: 0.3;
        }

        .form-header-content {
            position: relative;
            z-index: 1;
        }

        .form-header h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .form-header .subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 400;
        }

        .form-header i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.8;
        }

        .form-body {
            padding: 40px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
        }

        .alert.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .alert.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            font-size: 1rem;
        }

        .form-group label i {
            margin-right: 8px;
            color: #6366f1;
            width: 16px;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
            line-height: 1.6;
        }

        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: space-between;
            align-items: center;
            margin-top: 35px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 140px;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.5);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 2px solid #e5e7eb;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
            transform: translateY(-1px);
        }

        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none !important;
        }

        /* Animations */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-body {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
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

            .page-content {
                padding: 20px;
            }

            .form-header {
                padding: 25px 20px;
            }
            
            .form-header h2 {
                font-size: 1.6rem;
            }
            
            .form-body {
                padding: 25px 20px;
            }
            
            .btn-container {
                flex-direction: column-reverse;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
            }

            .breadcrumb-list {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: #6366f1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #4f46e5;
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-plus-circle"></i> Add New Chapter</h1>
        </div>

        <div class="page-content">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <ul class="breadcrumb-list">
                    <li class="breadcrumb-item">
                        <i class="fas fa-home"></i>
                        <a href="teacher_dashboard.php" style="color: #6b7280; text-decoration: none;">Dashboard</a>
                    </li>
                    <li class="breadcrumb-separator">
                        <i class="fas fa-chevron-right"></i>
                    </li>
                    <?php if ($selectedSubjectInfo): ?>
                        <li class="breadcrumb-item">
                            <i class="fas fa-book"></i>
                            <?= htmlspecialchars($selectedSubjectInfo['subject_name']) ?>
                        </li>
                        <li class="breadcrumb-separator">
                            <i class="fas fa-chevron-right"></i>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active">
                        <i class="fas fa-plus-circle"></i>
                        Add Chapter
                    </li>
                </ul>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Subject Selection -->
            <div class="selection-card">
                <div class="selection-header">
                    <i class="fas fa-book"></i>
                    <h2>Select Subject</h2>
                </div>
                <form method="post" id="subjectForm">
                    <select name="subject_id" class="form-control" onchange="submitSubjectForm()">
                        <option value="">Choose a subject to add chapters...</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= htmlspecialchars($subject['subject_id']) ?>" 
                                    data-course-id="<?= htmlspecialchars($subject['course_id']) ?>"
                                    <?= $selected_subject_id == $subject['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['course_name']) ?> - <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="course_id" id="course_id" value="<?= htmlspecialchars($selected_course_id) ?>">
                </form>
            </div>

            <!-- Add Chapter Form -->
            <?php if ($selected_subject_id && $selected_course_id && $selectedSubjectInfo): ?>
                <div class="form-container">
                    <div class="form-header">
                        <div class="form-header-content">
                            <i class="fas fa-book-open"></i>
                            <h2>Create New Chapter</h2>
                            <p class="subtitle">
                                Add a new chapter to <?= htmlspecialchars($selectedSubjectInfo['subject_name']) ?> 
                                for <?= htmlspecialchars($selectedSubjectInfo['course_name']) ?>
                            </p>
                        </div>
                    </div>

                    <div class="form-body">
                        <form method="post" id="chapterForm">
                            <input type="hidden" name="subject_id" value="<?= htmlspecialchars($selected_subject_id) ?>">
                            <input type="hidden" name="course_id" value="<?= htmlspecialchars($selected_course_id) ?>">
                            <input type="hidden" name="add_chapter" value="1">
                            
                            <div class="form-group">
                                <label for="chapter_number">
                                    <i class="fas fa-hashtag"></i>
                                    Chapter Number
                                </label>
                                <input 
                                    type="text" 
                                    id="chapter_number"
                                    name="chapter_number" 
                                    class="form-control" 
                                    placeholder="e.g., 1, 2, 3..."
                                    required
                                    value="<?= isset($_POST['chapter_number']) ? htmlspecialchars($_POST['chapter_number']) : '' ?>"
                                >
                            </div>

                            <div class="form-group">
                                <label for="chapter_title">
                                    <i class="fas fa-heading"></i>
                                    Chapter Title
                                </label>
                                <input 
                                    type="text" 
                                    id="chapter_title"
                                    name="chapter_title" 
                                    class="form-control" 
                                    placeholder="Enter the chapter title..."
                                    required
                                    value="<?= isset($_POST['chapter_title']) ? htmlspecialchars($_POST['chapter_title']) : '' ?>"
                                >
                            </div>

                            <div class="form-group">
                                <label for="chapter_description">
                                    <i class="fas fa-align-left"></i>
                                    Chapter Description
                                </label>
                                <textarea 
                                    id="chapter_description"
                                    name="chapter_description" 
                                    class="form-control" 
                                    placeholder="Provide a detailed description of what this chapter covers..."
                                    required
                                ><?= isset($_POST['chapter_description']) ? htmlspecialchars($_POST['chapter_description']) : '' ?></textarea>
                            </div>

                            <div class="btn-container">
                                <a href="?" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to Selection
                                </a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-plus"></i>
                                    Add Chapter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function submitSubjectForm() {
            const subjectSelect = document.querySelector('select[name="subject_id"]');
            const courseIdInput = document.getElementById('course_id');
            const selectedOption = subjectSelect.options[subjectSelect.selectedIndex];
            
            if (selectedOption.value) {
                courseIdInput.value = selectedOption.getAttribute('data-course-id');
                document.getElementById('subjectForm').submit();
            }
        }

        // Add loading state to submit button
        document.getElementById('chapterForm')?.addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding Chapter...';
        });

        // Auto-hide success/error messages after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            });
        }, 5000);

        // Enhanced form validation
        document.getElementById('chapter_number')?.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Sidebar functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const toggleBtn = document.getElementById('toggleSidebar');

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    if (mainContent) {
                        mainContent.classList.toggle('expanded');
                    }
                });
            }

            // Mobile handling
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('mobile-open');
                }
            });
        });
    </script>
</body>
</html>