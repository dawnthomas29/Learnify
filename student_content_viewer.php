<?php
session_start();
require 'Databaseconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$content_id = $_GET['content_id'] ?? '';
$type = $_GET['type'] ?? '';

if (empty($content_id)) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch content details
$content_query = "
    SELECT cc.*, c.course_name, s.subject_name
    FROM chapter_contents cc
    LEFT JOIN courses c ON cc.course_id = c.course_id
    LEFT JOIN subjects s ON cc.subject_id = s.subject_id
    WHERE cc.content_id = ?
";

$stmt = $conn->prepare($content_query);
$stmt->bind_param("i", $content_id);
$stmt->execute();
$content_result = $stmt->get_result();
$content = $content_result->fetch_assoc();

if (!$content) {
    header('Location: student_my_courses.php');
    exit();
}

// Verify student enrollment
$enrollment_check = "SELECT e.enrollment_id FROM enrollments e WHERE e.user_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($enrollment_check);
$stmt->bind_param("ss", $user_id, $content['course_id']);
$stmt->execute();
$enrollment_result = $stmt->get_result();

if ($enrollment_result->num_rows === 0) {
    header('Location: student_my_courses.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($content['title']) ?> | Learnify</title>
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

        .content-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .content-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .content-meta {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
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

        .content-description {
            color: #5a6c7d;
            font-size: 1rem;
            line-height: 1.6;
            background: #f8f9ff;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .content-viewer {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 0;
            padding-bottom: 56.25%; /* 16:9 aspect ratio */
            margin-bottom: 1.5rem;
        }

        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .document-viewer {
            min-height: 500px;
            border: 2px dashed #e5e7eb;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 2rem;
            background: #f9fafb;
        }

        .document-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .document-info h4 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .document-info p {
            color: #7f8c8d;
            margin-bottom: 2rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-secondary-custom {
            background: transparent;
            border: 2px solid #e5e7eb;
            color: #6b7280;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-secondary-custom:hover {
            border-color: #667eea;
            color: #667eea;
            transform: translateY(-1px);
        }

        .progress-section {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .progress-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .progress-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .progress-percentage {
            color: #667eea;
            font-weight: 600;
        }

        .progress-bar-container {
            background: #f1f5f9;
            border-radius: 8px;
            height: 8px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 8px;
            transition: width 0.3s ease;
            width: 0%;
        }

        .navigation-section {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .navigation-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .nav-buttons {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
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
            
            .content-title {
                font-size: 2rem;
            }
            
            .content-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .nav-buttons {
                flex-direction: column;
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
                    <a href="student_course_subjects.php?course_id=<?= urlencode($content['course_id']) ?>"><?= htmlspecialchars($content['course_name']) ?></a>
                </li>
                <li class="breadcrumb-item">
                    <a href="student_course_content.php?course_id=<?= urlencode($content['course_id']) ?>&subject_id=<?= urlencode($content['subject_id']) ?>"><?= htmlspecialchars($content['subject_name']) ?></a>
                </li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($content['title']) ?></li>
            </ol>
        </nav>
        

        <!-- Content Header -->
        <div class="content-header">
            <h1 class="content-title"><?= htmlspecialchars($content['title']) ?></h1>
            <div class="content-meta">
                <div class="meta-item">
                    <i class="fas fa-book"></i>
                    <span><?= htmlspecialchars($content['course_name']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-bookmark"></i>
                    <span><?= htmlspecialchars($content['subject_name']) ?></span>
                </div>
                <?php if ($content['chapter_id']): ?>
                    <div class="meta-item">
                        <i class="fas fa-list-ol"></i>
                        <span>Chapter <?= htmlspecialchars($content['chapter_id']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="meta-item">
                    <i class="fas fa-file"></i>
                    <span><?= ucfirst($content['file_type']) ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span><?= date('M j, Y', strtotime($content['uploaded_at'])) ?></span>
                </div>
            </div>
            <?php if (!empty($content['description'])): ?>
                <div class="content-description">
                    <strong>About this content:</strong><br>
                    <?= htmlspecialchars($content['description']) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Content Viewer -->
        <div class="content-viewer">
            <?php if ($content['file_type'] === 'video'): ?>
                <div class="video-container">
                    <video controls>
                        <source src="uploads/<?= htmlspecialchars($content['file_path']) ?>" type="video/mp4">
                        <source src="uploads/<?= htmlspecialchars($content['file_path']) ?>" type="video/webm">
                        <source src="uploads/<?= htmlspecialchars($content['file_path']) ?>" type="video/ogg">
                        Your browser does not support the video tag.
                    </video>
                </div>
                <div class="action-buttons">
                    <a href="uploads/<?= htmlspecialchars($content['file_path']) ?>" class="btn-primary-custom" download>
                        <i class="fas fa-download"></i> Download Video
                    </a>
                    <button class="btn-secondary-custom" onclick="markAsCompleted()">
                        <i class="fas fa-check"></i> Mark as Completed
                    </button>
                </div>
            <?php elseif ($content['file_type'] === 'document'): ?>
                <div class="document-viewer">
                    <div class="document-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="document-info">
                        <h4><?= htmlspecialchars($content['title']) ?></h4>
                        <p>Click the button below to download and view this document</p>
                    </div>
                </div>
                <div class="action-buttons">
                    <a href="uploads/<?= htmlspecialchars($content['file_path']) ?>" class="btn-primary-custom" download>
                        <i class="fas fa-download"></i> Download Document
                    </a>
                    <a href="uploads/<?= htmlspecialchars($content['file_path']) ?>"  target="_blank">
                      
                    </a>
                    <button class="btn-secondary-custom" onclick="markAsCompleted()">
                        <i class="fas fa-check"></i> Mark as Completed
                    </button>
                </div>
            <?php else: ?>
                <div class="document-viewer">
                    <div class="document-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="document-info">
                        <h4>Content Not Available</h4>
                        <p>This content type is not currently supported or the file may be missing.</p>
                    </div>
                </div>
                <div class="action-buttons">
                    <button class="btn-secondary-custom" onclick="window.history.back()">
                        <i class="fas fa-arrow-left"></i> Go Back
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Progress Section -->
        <div class="progress-section">
            <div class="progress-header">
                <div class="progress-title">Your Progress</div>
                <div class="progress-percentage">0%</div>
            </div>
            <div class="progress-bar-container">
                <div class="progress-bar" id="progressBar"></div>
            </div>
            <p style="color: #7f8c8d; font-size: 0.9rem; margin: 0;">
                Complete this content to update your progress
            </p>
        </div>

        <!-- Navigation Section -->
        <div class="navigation-section">
            <div class="navigation-title">Continue Learning</div>
            <div class="nav-buttons">
                
            <a href="student_course_content.php?course_id=<?= urlencode($content['course_id']) ?>&subject_id=<?= urlencode($content['subject_id']) ?>" class="btn-secondary-custom">
                    <i class="fas fa-list"></i> Next Content
            </a>


            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let progressValue = 0;
        let isCompleted = false;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize progress tracking
            loadProgress();
            
            // Track video progress if it's a video
            const video = document.querySelector('video');
            if (video) {
                video.addEventListener('timeupdate', function() {
                    const progress = (video.currentTime / video.duration) * 100;
                    updateProgress(progress);
                });

                video.addEventListener('ended', function() {
                    markAsCompleted();
                });
            }

            // Auto-mark documents as viewable after 3 seconds
            <?php if ($content['file_type'] === 'document'): ?>
                setTimeout(function() {
                    updateProgress(50);
                }, 3000);
            <?php endif; ?>
        });

        function updateProgress(value) {
            progressValue = Math.min(value, 100);
            const progressBar = document.getElementById('progressBar');
            const progressPercentage = document.querySelector('.progress-percentage');
            
            if (progressBar && progressPercentage) {
                progressBar.style.width = progressValue + '%';
                progressPercentage.textContent = Math.round(progressValue) + '%';
                
                // Save progress to local storage (you can replace with server-side storage)
                saveProgress();
            }
        }

        function markAsCompleted() {
            if (!isCompleted) {
                updateProgress(100);
                isCompleted = true;
                
                // Show completion message
                showNotification('Content completed! Great job!', 'success');
                
                // You can add server-side completion tracking here
                // fetch('mark_content_completed.php', { ... });
            }
        }

        function saveProgress() {
            const contentId = <?= $content['content_id'] ?>;
            localStorage.setItem('content_progress_' + contentId, JSON.stringify({
                progress: progressValue,
                completed: isCompleted,
                lastViewed: new Date().toISOString()
            }));
        }

        function loadProgress() {
            const contentId = <?= $content['content_id'] ?>;
            const saved = localStorage.getItem('content_progress_' + contentId);
            
            if (saved) {
                const data = JSON.parse(saved);
                progressValue = data.progress || 0;
                isCompleted = data.completed || false;
                updateProgress(progressValue);
            }
        }

               


        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
                min-width: 300px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            `;
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // Prevent right-click on videos (optional content protection)
        document.addEventListener('contextmenu', function(e) {
            if (e.target.tagName === 'VIDEO') {
                e.preventDefault();
            }
        });

        // Handle video playback controls
        const video = document.querySelector('video');
        if (video) {
            // Add custom video controls styling
            video.addEventListener('loadedmetadata', function() {
                console.log('Video loaded: ' + this.duration + ' seconds');
            });

            // Track when user pauses/plays
            video.addEventListener('play', function() {
                console.log('Video started playing');
            });

            video.addEventListener('pause', function() {
                console.log('Video paused at: ' + this.currentTime);
            });
        }
    </script>
</body>
</html>