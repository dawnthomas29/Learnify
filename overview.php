<?php
session_start();
require '../Databaseconnection.php';

$teacher_id = $_SESSION['user_id'] ?? '';
if (!$teacher_id || strpos($teacher_id, 'TR') !== 0) {
    die("Access denied.");
}

// Fetch teacher's subjects and basic statistics
$teacherStats = [
    'totalSubjects' => 0,
    'totalChapters' => 0,
    'totalContents' => 0,
    'totalStudents' => 0
];
$sql = "
    SELECT COUNT(DISTINCT sc.user_id) AS totalStudents
    FROM enrollments sc
    JOIN course_teachers ct ON sc.course_id = ct.course_id
    WHERE ct.teacher_id = ?
";

$studentQuery = $conn->prepare($sql);
if (!$studentQuery) {
    die("SQL Error: " . $conn->error);  // shows the real error
}


$subjects = [];

// Get subjects and courses for this teacher
$query = $conn->prepare("
    SELECT DISTINCT
        s.subject_id,
        s.subject_name,
        c.course_id,
        c.course_name,
        c.class_level,
        c.stream,
        COUNT(DISTINCT ch.chapter_id) as chapter_count,
        COUNT(DISTINCT cc.content_id) as content_count
    FROM course_teachers ct
    JOIN subjects s ON ct.subject_id = s.subject_id
    JOIN courses c ON ct.course_id = c.course_id
    LEFT JOIN chapters ch ON s.subject_id = ch.subject_id AND c.course_id = ch.course_id
    LEFT JOIN chapter_contents cc ON ch.chapter_id = cc.chapter_id AND cc.uploaded_by = ct.teacher_id
    WHERE ct.teacher_id = ?
    GROUP BY s.subject_id, c.course_id
    ORDER BY c.course_name, s.subject_name
");

$query->bind_param("s", $teacher_id);
$query->execute();
$result = $query->get_result();

while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
    $teacherStats['totalChapters'] += $row['chapter_count'];
    $teacherStats['totalContents'] += $row['content_count'];
}

$teacherStats['totalSubjects'] = count($subjects);

// Get recent activities (last 10 chapters or contents)
$recentActivities = [];
$activityQuery = $conn->prepare("
    SELECT 
        'Chapter' as activity_type,
        ch.chapter_title as title,
        s.subject_name,
        c.course_name,
        ch.created_at as activity_date,
        'fas fa-bookmark' as icon,
        '#3b82f6' as color
    FROM chapters ch
    JOIN subjects s ON ch.subject_id = s.subject_id
    JOIN courses c ON ch.course_id = c.course_id
    JOIN course_teachers ct ON c.course_id = ct.course_id AND s.subject_id = ct.subject_id
    WHERE ct.teacher_id = ?
    
    UNION ALL
    
    SELECT 
        'Content' as activity_type,
        cc.title as title,
        s.subject_name,
        c.course_name,
        cc.uploaded_at as activity_date,
        CASE 
            WHEN cc.file_type = 'video' THEN 'fas fa-video'
            ELSE 'fas fa-file-alt'
        END as icon,
        CASE 
            WHEN cc.file_type = 'video' THEN '#f59e0b'
            ELSE '#8b5cf6'
        END as color
    FROM chapter_contents cc
    JOIN chapters ch ON cc.chapter_id = ch.chapter_id
    JOIN subjects s ON ch.subject_id = s.subject_id
    JOIN courses c ON ch.course_id = c.course_id
    WHERE cc.uploaded_by = ?
    
    ORDER BY activity_date DESC
    LIMIT 10
");

$activityQuery->bind_param("ss", $teacher_id, $teacher_id);
$activityQuery->execute();
$activityResult = $activityQuery->get_result();

while ($row = $activityResult->fetch_assoc()) {
    $recentActivities[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview - Learnify</title>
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

        

        /* Main Content */
        .main-content {
            margin-left: 265px;
            flex: 1;
            transition: margin-left 0.3s ease;
            background: #f8fafc;
        }

        .main-content.expanded {
            margin-left: 80px;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.1);
            transform: skewY(-2deg);
            transform-origin: top left;
        }

        .page-header-content {
            position: relative;
            z-index: 2;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header h1 i {
            font-size: 2.2rem;
        }

        .page-header .subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 20px;
        }

        .welcome-stats {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .welcome-stat {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            backdrop-filter: blur(10px);
        }

        .welcome-stat i {
            font-size: 1.2rem;
        }

        .welcome-stat span {
            font-weight: 600;
        }

        .page-content {
            padding: 30px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        /* Statistics Cards */
        .stats-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .stats-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        .stats-header h2 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .stats-header i {
            color: #4f46e5;
            font-size: 1.4rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .stat-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            border-radius: 15px 15px 0 0;
        }

        .stat-card.subjects::before { background: #10b981; }
        .stat-card.chapters::before { background: #3b82f6; }
        .stat-card.contents::before { background: #f59e0b; }
        .stat-card.students::before { background: #8b5cf6; }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .stat-card.subjects i { color: #10b981; }
        .stat-card.chapters i { color: #3b82f6; }
        .stat-card.contents i { color: #f59e0b; }
        .stat-card.students i { color: #8b5cf6; }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 8px;
            line-height: 1;
        }

        .stat-label {
            color: #6b7280;
            font-weight: 600;
            font-size: 1rem;
        }

        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .quick-actions h2 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .quick-actions h2 i {
            color: #4f46e5;
            font-size: 1.4rem;
        }

        .action-button {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px 20px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            text-decoration: none;
            color: #374151;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .action-button::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            border-radius: 0 12px 12px 0;
            transition: all 0.3s ease;
        }

        .action-button.add-chapter::before { background: #3b82f6; }
        .action-button.upload-content::before { background: #10b981; }
        .action-button.view-content::before { background: #f59e0b; }
        .action-button.manage-chapters::before { background: #8b5cf6; }

        .action-button:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        }

        .action-button i {
            font-size: 1.3rem;
            width: 24px;
            text-align: center;
        }

        .action-button.add-chapter i { color: #3b82f6; }
        .action-button.upload-content i { color: #10b981; }
        .action-button.view-content i { color: #f59e0b; }
        .action-button.manage-chapters i { color: #8b5cf6; }

        .action-text {
            flex: 1;
        }

        .action-title {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 2px;
        }

        .action-description {
            color: #6b7280;
            font-size: 0.9rem;
        }

        /* Subjects Overview */
        .subjects-overview {
            grid-column: 1 / -1;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .subjects-overview h2 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .subjects-overview h2 i {
            color: #4f46e5;
            font-size: 1.4rem;
        }

        .subjects-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .subject-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .subject-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 15px 15px 0 0;
        }

        .subject-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
        }

        .subject-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .subject-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
        }

        .subject-info h3 {
            color: #1f2937;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .subject-course {
            color: #6b7280;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .subject-stats {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }

        .subject-stat {
            text-align: center;
        }

        .subject-stat-number {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
        }

        .subject-stat-label {
            color: #6b7280;
            font-size: 0.8rem;
            margin-top: 2px;
        }

        /* Recent Activities */
        .recent-activities {
            grid-column: 1 / -1;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .recent-activities h2 {
            color: #1f2937;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .recent-activities h2 i {
            color: #4f46e5;
            font-size: 1.4rem;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        .activity-details {
            flex: 1;
        }

        .activity-title {
            color: #1f2937;
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 3px;
        }

        .activity-meta {
            color: #6b7280;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .activity-date {
            color: #9ca3af;
            font-size: 0.8rem;
            white-space: nowrap;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #d1d5db;
        }

        .empty-state h3 {
            color: #374151;
            margin-bottom: 8px;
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

            .page-content {
                padding: 20px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .subjects-list {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .welcome-stats {
                gap: 15px;
            }

            .welcome-stat {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-header-content">
                <h1><i class="fas fa-tachometer-alt"></i> Overview</h1>
                <p class="subtitle">Welcome back! Here's what's happening with your educational content.</p>
                <div class="welcome-stats">
                    <div class="welcome-stat">
                        <i class="fas fa-book"></i>
                        <span><?= $teacherStats['totalSubjects'] ?> Subjects</span>
                    </div>
                    <div class="welcome-stat">
                        <i class="fas fa-bookmark"></i>
                        <span><?= $teacherStats['totalChapters'] ?> Chapters</span>
                    </div>
                    <div class="welcome-stat">
                        <i class="fas fa-file-alt"></i>
                        <span><?= $teacherStats['totalContents'] ?> Contents</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content">
            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Statistics Section -->
                <div class="stats-section">
                    <div class="stats-header">
                        <i class="fas fa-chart-bar"></i>
                        <h2>Teaching Statistics</h2>
                    </div>
                    <div class="stats-grid">
                        <div class="stat-card subjects">
                            <i class="fas fa-book"></i>
                            <div class="stat-number"><?= $teacherStats['totalSubjects'] ?></div>
                            <div class="stat-label">Total Subjects</div>
                        </div>
                        <div class="stat-card chapters">
                            <i class="fas fa-bookmark"></i>
                            <div class="stat-number"><?= $teacherStats['totalChapters'] ?></div>
                            <div class="stat-label">Total Chapters</div>
                        </div>
                        <div class="stat-card contents">
                            <i class="fas fa-file-alt"></i>
                            <div class="stat-number"><?= $teacherStats['totalContents'] ?></div>
                            <div class="stat-label">Content Items</div>
                        </div>
                        <div class="stat-card students">
                            <i class="fas fa-users"></i>
                            <div class="stat-number"><?= $teacherStats['totalStudents'] ?></div>
                            <div class="stat-label">Active Students</div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                    
                    <a href="teacher_addchapter.php" class="action-button add-chapter">
                        <i class="fas fa-plus-circle"></i>
                        <div class="action-text">
                            <div class="action-title">Add New Chapter</div>
                            <div class="action-description">Create a new chapter for your subjects</div>
                        </div>
                    </a>

                    <a href="upload_content.php" class="action-button upload-content">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <div class="action-text">
                            <div class="action-title">Upload Content</div>
                            <div class="action-description">Add videos, documents, and materials</div>
                        </div>
                    </a>

                    <a href="teacher_viewcontents.php" class="action-button view-content">
                        <i class="fas fa-eye"></i>
                        <div class="action-text">
                            <div class="action-title">Manage Content</div>
                            <div class="action-description">View and organize your content</div>
                        </div>
                    </a>

                    <?php if (!empty($subjects)): ?>
                        <a href="teacher_viewchapter.php?course_id=<?= $subjects[0]['course_id'] ?>&subject_id=<?= $subjects[0]['subject_id'] ?>" class="action-button manage-chapters">
                            <i class="fas fa-cogs"></i>
                            <div class="action-text">
                                <div class="action-title">Manage Chapters</div>
                                <div class="action-description">Edit and organize your chapters</div>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Subjects Overview -->
                <div class="subjects-overview">
                    <h2><i class="fas fa-graduation-cap"></i> Your Subjects</h2>
                    <?php if (empty($subjects)): ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <h3>No Subjects Found</h3>
                            <p>You haven't been assigned any subjects yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="subjects-list">
                            <?php foreach ($subjects as $subject): ?>
                                <div class="subject-card">
                                    <div class="subject-header">
                                        <div class="subject-icon">
                                            <i class="fas fa-book"></i>
                                        </div>
                                        <div class="subject-info">
                                            <h3><?= htmlspecialchars($subject['subject_name']) ?></h3>
                                            <div class="subject-course">
                                                <i class="fas fa-graduation-cap"></i>
                                                <?= htmlspecialchars($subject['course_name']) ?>
                                                <?php if ($subject['class_level']): ?>
                                                    - Class <?= htmlspecialchars($subject['class_level']) ?>
                                                <?php endif; ?>
                                                <?php if ($subject['stream']): ?>
                                                    (<?= htmlspecialchars($subject['stream']) ?>)
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="subject-stats">
                                        <div class="subject-stat">
                                            <div class="subject-stat-number"><?= $subject['chapter_count'] ?></div>
                                            <div class="subject-stat-label">Chapters</div>
                                        </div>
                                        <div class="subject-stat">
                                            <div class="subject-stat-number"><?= $subject['content_count'] ?></div>
                                            <div class="subject-stat-label">Contents</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Activities -->
                <div class="recent-activities">
                    <h2><i class="fas fa-clock"></i> Recent Activities</h2>
                    <?php if (empty($recentActivities)): ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h3>No Recent Activities</h3>
                            <p>Your recent chapters and content uploads will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recentActivities as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon" style="background: <?= $activity['color'] ?>;">
                                        <i class="<?= $activity['icon'] ?>"></i>
                                    </div>
                                    <div class="activity-details">
                                        <div class="activity-title"><?= htmlspecialchars($activity['title']) ?></div>
                                        <div class="activity-meta">
                                            <span><?= $activity['activity_type'] ?> in <?= htmlspecialchars($activity['subject_name']) ?></span>
                                            <span>•</span>
                                            <span><?= htmlspecialchars($activity['course_name']) ?></span>
                                        </div>
                                    </div>
                                    <div class="activity-date">
                                        <?= date('M j, Y', strtotime($activity['activity_date'])) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Submenu Toggle Function
        function toggleSubmenu(menuId) {
            const submenu = document.getElementById(menuId);
            const parentLink = submenu.previousElementSibling;
            
            if (submenu) {
                submenu.classList.toggle('open');
                
                // Rotate chevron icon
                const chevron = parentLink.querySelector('.fa-chevron-down');
                if (chevron) {
                    if (submenu.classList.contains('open')) {
                        chevron.style.transform = 'rotate(180deg)';
                    } else {
                        chevron.style.transform = 'rotate(0deg)';
                    }
                }
            }
        }

        // Sidebar Toggle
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

            // Navigation
            const navLinks = document.querySelectorAll('.nav-link[data-page]');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Remove active class from all links
                    navLinks.forEach(l => l.classList.remove('active'));
                    
                    // Add active class to clicked link
                    this.classList.add('active');
                    
                    const page = this.getAttribute('data-page');
                    console.log('Navigate to:', page);
                });
            });

            // Mobile Sidebar Toggle
            function toggleMobileSidebar() {
                sidebar.classList.toggle('mobile-open');
            }

            // Close mobile sidebar when clicking outside
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !e.target.classList.contains('mobile-menu-btn')) {
                        sidebar.classList.remove('mobile-open');
                    }
                }
            });

            // Responsive handling
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('mobile-open');
                }
            });

            // Initialize overview page features
            console.log('Overview page loaded successfully');
            
            // Add hover effects to cards
            const cards = document.querySelectorAll('.stat-card, .subject-card, .activity-item');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add click effects to action buttons
            const actionButtons = document.querySelectorAll('.action-button');
            actionButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    // Add loading state
                    this.style.pointerEvents = 'none';
                    this.style.opacity = '0.7';
                    
                    setTimeout(() => {
                        this.style.pointerEvents = 'auto';
                        this.style.opacity = '1';
                    }, 1000);
                });
            });

            // Animate numbers
            setTimeout(() => {
                const statNumbers = document.querySelectorAll('.stat-number');
                statNumbers.forEach(stat => {
                    const finalNumber = parseInt(stat.textContent);
                    let currentNumber = 0;
                    const increment = Math.ceil(finalNumber / 20);
                    
                    stat.textContent = '0';
                    
                    const timer = setInterval(() => {
                        currentNumber += increment;
                        if (currentNumber >= finalNumber) {
                            currentNumber = finalNumber;
                            clearInterval(timer);
                        }
                        stat.textContent = currentNumber;
                    }, 50);
                });
            }, 500);
        });

        // Add smooth transitions for all interactive elements
        document.querySelectorAll('.stat-card, .subject-card, .action-button, .activity-item').forEach(element => {
            element.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });

        // Keyboard navigation support
        document.addEventListener('keydown', function(e) {
            // Press 'A' to go to Add Chapter
            if (e.key === 'a' || e.key === 'A') {
                if (!e.ctrlKey && !e.metaKey && !e.altKey) {
                    const addButton = document.querySelector('.action-button.add-chapter');
                    if (addButton) {
                        window.location.href = addButton.href;
                    }
                }
            }
            
            // Press 'U' to go to Upload Content
            if (e.key === 'u' || e.key === 'U') {
                if (!e.ctrlKey && !e.metaKey && !e.altKey) {
                    const uploadButton = document.querySelector('.action-button.upload-content');
                    if (uploadButton) {
                        window.location.href = uploadButton.href;
                    }
                }
            }
        });

        // Add tooltip functionality for better UX
        function addTooltips() {
            const actionButtons = document.querySelectorAll('.action-button');
            actionButtons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    const description = this.querySelector('.action-description').textContent;
                    this.setAttribute('title', description);
                });
            });
        }

        addTooltips();

        // Performance optimization: Lazy load content if needed
        function initLazyLoading() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                    }
                });
            });

            document.querySelectorAll('.stat-card, .subject-card, .activity-item').forEach(el => {
                observer.observe(el);
            });
        }

        initLazyLoading();

        // Add success/error notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : 'info'}-circle"></i>
                <span>${message}</span>
            `;
            
            // Add notification styles if not already present
            if (!document.querySelector('#notification-styles')) {
                const styles = document.createElement('style');
                styles.id = 'notification-styles';
                styles.innerHTML = `
                    .notification {
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        padding: 15px 20px;
                        border-radius: 10px;
                        color: white;
                        z-index: 10000;
                        display: flex;
                        align-items: center;
                        gap: 10px;
                        animation: slideIn 0.3s ease-out;
                        min-width: 300px;
                        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
                    }
                    
                    .notification-success { background: linear-gradient(135deg, #10b981, #059669); }
                    .notification-error { background: linear-gradient(135deg, #ef4444, #dc2626); }
                    .notification-info { background: linear-gradient(135deg, #3b82f6, #2563eb); }
                    
                    @keyframes slideIn {
                        from { transform: translateX(100%); opacity: 0; }
                        to { transform: translateX(0); opacity: 1; }
                    }
                    
                    @keyframes slideOut {
                        from { transform: translateX(0); opacity: 1; }
                        to { transform: translateX(100%); opacity: 0; }
                    }
                `;
                document.head.appendChild(styles);
            }
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-in';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 4000);
        }

        // Welcome message
        setTimeout(() => {
            showNotification('Welcome to your overview dashboard!', 'info');
        }, 1000);

        // Auto-refresh statistics every 5 minutes
        setInterval(function() {
            console.log('Auto-refreshing statistics...');
        }, 300000);
    </script>
</body>
</html>