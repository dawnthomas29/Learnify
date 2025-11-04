<?php
session_start();
require 'Databaseconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$course_id = $_GET['course_id'] ?? '';
$subject_id = $_GET['subject_id'] ?? '';

if (empty($course_id) || empty($subject_id)) {
    header('Location: student_my_courses.php');
    exit();
}

// Verify that the student is enrolled in this course
$enrollment_check = "SELECT e.enrollment_id FROM enrollments e WHERE e.user_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($enrollment_check);
$stmt->bind_param("ss", $user_id, $course_id);
$stmt->execute();
$enrollment_result = $stmt->get_result();

if ($enrollment_result->num_rows === 0) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch course details
$course_query = "SELECT course_name, description, image, class_level, stream FROM courses WHERE course_id = ?";
$stmt = $conn->prepare($course_query);
$stmt->bind_param("s", $course_id);
$stmt->execute();
$course_result = $stmt->get_result();
$course = $course_result->fetch_assoc();

// Fetch subject details
$subject_query = "SELECT subject_name FROM subjects WHERE subject_id = ?";
$stmt = $conn->prepare($subject_query);
$stmt->bind_param("s", $subject_id);
$stmt->execute();
$subject_result = $stmt->get_result();
$subject = $subject_result->fetch_assoc();

// Verify subject belongs to the course
$subject_course_check = "SELECT 1 FROM course_subject WHERE course_id = ? AND subject_id = ?";
$stmt = $conn->prepare($subject_course_check);
$stmt->bind_param("ss", $course_id, $subject_id);
$stmt->execute();
$subject_course_result = $stmt->get_result();

if (!$course || !$subject || $subject_course_result->num_rows === 0) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch all content for this subject from chapter_contents table
$content_query = "
    SELECT 
        content_id,
        course_id,
        subject_id,
        chapter_id,
        title,
        description,
        file_path,
        file_type,
        uploaded_by,
        uploaded_at
    FROM chapter_contents 
    WHERE course_id = ? AND subject_id = ?
    ORDER BY chapter_id ASC, uploaded_at ASC
";

$stmt = $conn->prepare($content_query);
$stmt->bind_param("ss", $course_id, $subject_id);
$stmt->execute();
$content_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($subject['subject_name']) ?> - <?= htmlspecialchars($course['course_name']) ?> | Learnify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin-left: 280px;
            padding: 2rem;
        }

        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            min-height: calc(100vh - 4rem);
        }

        .breadcrumb-nav {
            background: rgba(102, 126, 234, 0.1);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .breadcrumb {
            background: none;
            margin: 0;
            padding: 0;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            content: "→";
            color: #667eea;
            font-weight: bold;
        }

        .breadcrumb-item a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .breadcrumb-item a:hover {
            text-decoration: underline;
        }

        .breadcrumb-item.active {
            color: #2c3e50;
            font-weight: 600;
        }

        .subject-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .subject-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .subject-meta {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .meta-item i {
            color: #667eea;
            width: 16px;
        }

        .subject-description {
            color: #5a6c7d;
            font-size: 1rem;
            line-height: 1.6;
        }

        .content-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title i {
            color: #667eea;
        }

        .content-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .content-item {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .content-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .content-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }

        .content-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .content-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
        }

        .content-icon.chapter {
            background: linear-gradient(135deg, #4CAF50, #45a049);
        }

        .content-icon.video {
            background: linear-gradient(135deg, #f44336, #e53935);
        }

        .content-icon.document {
            background: linear-gradient(135deg, #2196F3, #1976D2);
        }

        .chapter-section {
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
        }

        .chapter-header {
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #e5e7eb;
        }

        .chapter-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .chapter-title i {
            color: #667eea;
        }

        .chapter-count {
            background: #667eea;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .chapter-section .content-item {
            margin: 0;
            border-radius: 0;
            border: none;
            border-bottom: 1px solid #f1f5f9;
        }

        .chapter-section .content-item:last-child {
            border-bottom: none;
            border-radius: 0 0 12px 12px;
        }

        .content-meta {
            display: flex;
            gap: 1.5rem;
            margin-top: 0.75rem;
            flex-wrap: wrap;
        }

        .content-author {
            color: #9ca3af;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .content-details h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.25rem;
        }

        .content-type {
            font-size: 0.8rem;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 500;
        }

        .content-actions {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-secondary {
            background: transparent;
            border: 1px solid #e5e7eb;
            color: #6b7280;
        }

        .btn-secondary:hover {
            border-color: #667eea;
            color: #667eea;
        }

        .content-description {
            color: #5a6c7d;
            font-size: 0.9rem;
            line-height: 1.5;
            margin-top: 0.75rem;
        }

        .content-date {
            color: #9ca3af;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .no-content {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .no-content-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1.5rem;
        }

        .no-content h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .no-content p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .progress-bar-container {
            background: #f1f5f9;
            border-radius: 8px;
            height: 6px;
            margin-top: 1rem;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 8px;
            transition: width 0.3s ease;
        }

        .fade-in {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 1024px) {
            body {
                margin-left: 0;
                padding: 1rem;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1.5rem;
            }
            
            .subject-header h1 {
                font-size: 2rem;
            }
            
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .content-actions {
                width: 100%;
            }
            
            .action-btn {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>

    <div class="main-content fade-in">
        <!-- Breadcrumb -->
        <nav class="breadcrumb-nav">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="student_my_courses.php"><i class="fas fa-graduation-cap"></i> My Courses</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="student_course_subjects.php?course_id=<?= urlencode($course_id) ?>"><?= htmlspecialchars($course['course_name']) ?></a>
                </li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($subject['subject_name']) ?></li>
            </ol>
        </nav>

        <!-- Subject Header -->
        <div class="subject-header">
            <h1><?= htmlspecialchars($subject['subject_name']) ?></h1>
            <div class="subject-meta">
                <div class="meta-item">
                    <i class="fas fa-book"></i>
                    <span><?= htmlspecialchars($course['course_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-layer-group"></i>
                    <span>Class <?= htmlspecialchars($course['class_level']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-stream"></i>
                    <span><?= htmlspecialchars($course['stream']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-list"></i>
                    <span><?= $content_result->num_rows ?> Items</span>
                </div>
            </div>
            <?php if (!empty($subject['description'])): ?>
                <div class="subject-description">
                    <?= htmlspecialchars($subject['description']) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Course Content -->
        <div class="content-section">
            <div class="section-title">
                <i class="fas fa-play-circle"></i>
                Learning Materials
            </div>

            <?php if ($content_result->num_rows > 0): ?>
                <div class="content-list">
                    <?php 
                    $contents = [];
                    while ($content = $content_result->fetch_assoc()) {
                        $contents[] = $content;
                    }
                    
                    // Group contents by chapter_id
                    $chapters = [];
                    foreach ($contents as $content) {
                        $chapter_id = $content['chapter_id'] ?? 'general';
                        if (!isset($chapters[$chapter_id])) {
                            $chapters[$chapter_id] = [];
                        }
                        $chapters[$chapter_id][] = $content;
                    }
                    
                    $index = 0;
                    foreach ($chapters as $chapter_id => $chapter_contents): 
                        if ($chapter_id !== 'general'):
                    ?>
                        <div class="chapter-section" style="animation-delay: <?= $index * 0.1 ?>s;">
                            <div class="chapter-header">
                                <h3 class="chapter-title">
                                    <i class="fas fa-bookmark"></i>
                                    Chapter <?= htmlspecialchars($chapter_id) ?>
                                </h3>
                                <span class="chapter-count"><?= count($chapter_contents) ?> items</span>
                            </div>
                    <?php endif; ?>
                    
                    <?php foreach ($chapter_contents as $content_index => $content): 
                        $iconClass = '';
                        $actionText = '';
                        $actionLink = '#';
                        $contentTypeClass = '';
                        
                        switch ($content['file_type']) {
                            case 'video':
                                $iconClass = 'fas fa-play';
                                $actionText = 'Watch Video';
                                $actionLink = 'student_content_viewer.php?content_id=' . $content['content_id'] . '&type=video';
                                $contentTypeClass = 'video';
                                break;
                            case 'document':
                                $iconClass = 'fas fa-file-alt';
                                $actionText = 'Read Document';
                                $actionLink = 'student_content_viewer.php?content_id=' . $content['content_id'] . '&type=document';
                                $contentTypeClass = 'document';
                                break;
                            default:
                                $iconClass = 'fas fa-book-open';
                                $actionText = 'View Content';
                                $actionLink = 'student_content_viewer.php?content_id=' . $content['content_id'];
                                $contentTypeClass = 'chapter';
                                break;
                        }
                        $index++;
                    ?>
                        <div class="content-item <?= $contentTypeClass ?>" style="animation-delay: <?= $index * 0.05 ?>s;">
                            <div class="content-header">
                                <div class="content-info">
                                    <div class="content-icon <?= $contentTypeClass ?>">
                                        <i class="<?= $iconClass ?>"></i>
                                    </div>
                                    <div class="content-details">
                                        <h4><?= htmlspecialchars($content['title']) ?></h4>
                                        <div class="content-type"><?= ucfirst($content['file_type'] ?? 'Content') ?></div>
                                    </div>
                                </div>
                                <div class="content-actions">
                                    <a href="<?= $actionLink ?>" class="action-btn btn-primary">
                                        <i class="<?= $iconClass ?>"></i> <?= $actionText ?>
                                    </a>
                                    <?php if (!empty($content['file_path'])): ?>
                                        <a href="download_content.php?content_id=<?= $content['content_id'] ?>" 
                                           class="action-btn btn-secondary">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($content['description'])): ?>
                                <div class="content-description">
                                    <?= htmlspecialchars($content['description']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="content-meta">
                                <div class="content-date">
                                    <i class="fas fa-calendar-alt"></i>
                                    Added on <?= date('M j, Y', strtotime($content['uploaded_at'])) ?>
                                </div>
                                <?php if (!empty($content['uploaded_by'])): ?>
                                    <div class="content-author">
                                        <i class="fas fa-user"></i>
                                        By <?= htmlspecialchars($content['uploaded_by']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Progress bar (you can implement progress tracking) -->
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: 0%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php if ($chapter_id !== 'general'): ?>
                        </div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
            <?php else: ?>
                <!-- No Content State -->
                <div class="no-content">
                    <div class="no-content-icon">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <h3>No Content Available</h3>
                    <p>This subject doesn't have any learning materials yet. Please check back later or contact your instructor.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Additional Resources Section (Optional) -->
        <?php if ($content_result->num_rows > 0): ?>
            <div class="content-section">
                <div class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Study Tips
                </div>
                <div class="content-item">
                    <div class="content-description">
                        <strong>How to get the most out of this subject:</strong><br>
                        • Complete materials in the order they appear<br>
                        • Take notes while reading chapters and watching videos<br>
                        • Complete all assignments to reinforce your learning<br>
                        • Don't hesitate to review materials multiple times<br>
                        • Reach out for help if you need clarification on any topic
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects and interactions
            document.querySelectorAll('.content-item').forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(-2px)';
                });
            });

            // Simulate progress tracking (you can implement real progress tracking)
            document.querySelectorAll('.progress-bar').forEach((bar, index) => {
                setTimeout(() => {
                    const randomProgress = Math.floor(Math.random() * 100);
                    bar.style.width = randomProgress + '%';
                }, 500 + (index * 100));
            });

            // Add click handlers for content items
            document.querySelectorAll('.content-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    if (e.target.tagName !== 'A' && e.target.tagName !== 'BUTTON') {
                        const primaryBtn = this.querySelector('.btn-primary');
                        if (primaryBtn) {
                            window.location.href = primaryBtn.href;
                        }
                    }
                });
            });

            // Add loading states for action buttons
            document.querySelectorAll('.action-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    if (this.href === '#') {
                        e.preventDefault();
                        // Show coming soon message or implement functionality
                        alert('This feature will be available soon!');
                        return;
                    }
                    
                    // Add loading state
                    this.style.opacity = '0.7';
                    this.style.pointerEvents = 'none';
                    
                    setTimeout(() => {
                        this.style.opacity = '1';
                        this.style.pointerEvents = 'auto';
                    }, 2000);
                });
            });

            // Add animation to progress bars
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animationPlayState = 'running';
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.content-item').forEach(item => {
                observer.observe(item);
            });
        });
    </script>
</body>
</html>