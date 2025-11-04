<?php
session_start();
require '../Databaseconnection.php';

$teacher_id = $_SESSION['user_id'] ?? '';

if (!$teacher_id) {
    die("Access denied - No teacher ID in session");
}

// Validate teacher_id format FIRST (before using it in queries)
if (strpos($teacher_id, 'TR') !== 0) {
    die("Access denied - Invalid teacher ID format");
}

$teacher_name = 'Unknown Teacher'; // Default value

// Check database connection
if (!$conn) {
    die("Database connection failed");
}

// Fetch teacher name with error checking
$name_stmt = $conn->prepare("SELECT name FROM users WHERE user_id = ?");

if (!$name_stmt) {
    die("Prepare failed for name query: " . $conn->error);
}

$name_stmt->bind_param("s", $teacher_id);
$execute_result = $name_stmt->execute();

if (!$execute_result) {
    die("Execute failed for name query: " . $name_stmt->error);
}

$name_result = $name_stmt->get_result();

if ($name_result->num_rows > 0) {
    $teacher_row = $name_result->fetch_assoc();
    $teacher_name = $teacher_row['name'] ?? 'No Name Found';
}
$name_stmt->close();

$profile_picture = 'uploads/default.png'; // fallback image

// fetch from database
$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$stmt->bind_result($profile_picture_db);
$stmt->fetch();
$stmt->close();

// set profile picture if exists
if (!empty($profile_picture_db)) {
    $profile_picture = 'uploads/' . $profile_picture_db;
}

// Count subject preferences
$pref_count = 0;
$pref_stmt = $conn->prepare("SELECT COUNT(*) FROM teacher_preferences WHERE teacher_id = ?");

if ($pref_stmt) {
    $pref_stmt->bind_param("s", $teacher_id);
    $pref_stmt->execute();
    $pref_stmt->bind_result($pref_count);
    $pref_stmt->fetch();
    $pref_stmt->close();
}

// Fetch assigned courses and subjects
$assignedSubjects = [];
$sql = "
SELECT 
    c.course_id,
    c.course_name,
    c.stream,
    c.class_level,
    c.description,
    s.subject_id,
    s.subject_name
FROM 
    course_teachers ct
JOIN courses c ON ct.course_id = c.course_id
JOIN subjects s ON ct.subject_id = s.subject_id
JOIN teacher_preferences tp ON ct.subject_id = tp.subject_id AND ct.teacher_id = tp.teacher_id
WHERE 
    ct.teacher_id = ?
ORDER BY c.course_name, s.subject_name
";

$assign_stmt = $conn->prepare($sql);
if ($assign_stmt) {
    $assign_stmt->bind_param("s", $teacher_id);
    $assign_stmt->execute();
    $result = $assign_stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $assignedSubjects[] = $row;
    }
    $assign_stmt->close();
}

// Get all subjects assigned to the teacher
$subjects_sql = "SELECT DISTINCT cs.subject_id, s.subject_name, c.course_id, c.course_name
        FROM course_teachers ct
        JOIN course_subject cs ON ct.course_id = cs.course_id AND ct.subject_id = cs.subject_id
        JOIN courses c ON c.course_id = cs.course_id
        JOIN subjects s ON s.subject_id = cs.subject_id
        WHERE ct.teacher_id = ?";

$subjects_stmt = $conn->prepare($subjects_sql);
$subjects = null;
if ($subjects_stmt) {
    $subjects_stmt->bind_param("s", $teacher_id);
    $subjects_stmt->execute();
    $subjects = $subjects_stmt->get_result();
    $subjects_stmt->close();
}

// Function to get icon based on subject name
function getSubjectIcon($subjectName) {
    $subjectName = strtolower($subjectName);
    if (strpos($subjectName, 'math') !== false || strpos($subjectName, 'calculus') !== false) {
        return 'fas fa-calculator';
    } elseif (strpos($subjectName, 'chemistry') !== false) {
        return 'fas fa-flask';
    } elseif (strpos($subjectName, 'physics') !== false) {
        return 'fas fa-atom';
    } elseif (strpos($subjectName, 'biology') !== false) {
        return 'fas fa-dna';
    } elseif (strpos($subjectName, 'english') !== false || strpos($subjectName, 'literature') !== false) {
        return 'fas fa-book';
    } elseif (strpos($subjectName, 'history') !== false) {
        return 'fas fa-landmark';
    } elseif (strpos($subjectName, 'geography') !== false) {
        return 'fas fa-globe';
    } elseif (strpos($subjectName, 'computer') !== false || strpos($subjectName, 'programming') !== false) {
        return 'fas fa-laptop-code';
    } else {
        return 'fas fa-book-open';
    }
}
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


// 1. Total Students (based on enrollments table to avoid counting admins/teachers)
$studentsQuery = "SELECT COUNT(DISTINCT user_id) AS total_students FROM enrollments";
$studentsResult = $conn->query($studentsQuery);
$totalStudents = $studentsResult->fetch_assoc()['total_students'];

// 2. Pending Grades (assuming doubts = 'pending' as proxy OR later link with submissions/grades table)
$pendingQuery = "SELECT COUNT(*) AS pending FROM doubts WHERE status = 'pending'";
$pendingResult = $conn->query($pendingQuery);
$pendingGrades = $pendingResult->fetch_assoc()['pending'];


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - E-Learning Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            padding: 5px;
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
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .nav-link i {
            width: 20px;
            margin-right: 15px;
            text-align: center;
        }

        .nav-text {
            transition: opacity 0.3s ease;
        }
        /* Recent Activities */
        .recent-activities {
            grid-column: 1 / -1;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            width: 98%;
            margin-left: 8px;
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
        .sidebar.collapsed .nav-text {
            opacity: 0;
        }

        /* Submenu Styles */
        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.1);
        }

        .submenu.open {
            max-height: 500px;
        }

        .submenu .nav-link {
            padding-left: 50px;
            font-size: 14px;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .main-content.expanded {
            margin-left: 80px;
        }

        /* Top Header */
        .top-header {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .search-bar {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            border-radius: 25px;
            padding: 8px 20px;
            width: 400px;
            max-width: 100%;
        }

        .search-bar input {
            border: none;
            outline: none;
            background: transparent;
            flex: 1;
            margin-left: 10px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 20px;
            color: #666;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        /* Dashboard Content */
        .dashboard-content {
            padding: 30px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 600;
            color: #000204ff;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-avatar img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-right: 20px;
        }

        .stat-icon.blue { background: linear-gradient(45deg, #3498db, #2980b9); }
        .stat-icon.green { background: linear-gradient(45deg, #2ecc71, #27ae60); }
        .stat-icon.orange { background: linear-gradient(45deg, #f39c12, #e67e22); }
        .stat-icon.purple { background: linear-gradient(45deg, #9b59b6, #8e44ad); }

        .stat-info h3 {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #7f8c8d;
            font-size: 14px;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        /* Recent Activity */
        .activity-card, .quick-actions-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            width: 1170px
        }

        .card-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f8f9fa;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 16px;
        }

        .activity-content h4 {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .activity-content p {
            font-size: 12px;
            color: #7f8c8d;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-align: center;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .action-btn i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .action-btn span {
            font-size: 12px;
            font-weight: 500;
        }

        /* Course Grid */
        .courses-section {
            margin-top: 30px;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 80px;
            margin-top: 20px;
            margin-left: 20px;
        }

        .course-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .course-card:hover {
            transform: translateY(-5px);
        }

        .course-header {
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }

        .course-content {
            padding: 20px;
        }

        .course-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .subject-id {
            font-size: 12px;
            color: #9b59b6;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .progress-bar {
            background: #f8f9fa;
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 15px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .course-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #667eea;
            color: white;
          
        }

        .btn-secondary {
            background: #f8f9fa;
            color: #666;
            border: 1px solid #e9ecef;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .no-subjects {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }

        .no-subjects i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #bdc3c7;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .top-header {
                padding: 15px 20px;
            }

            .search-bar {
                width: 200px;
            }

            .dashboard-content {
                padding: 20px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }

        /* Utility Classes */
        .hidden {
            display: none !important;
        }

        .text-center {
            text-align: center;
        }

        .mb-20 {
            margin-bottom: 20px;
        }

        .mt-20 {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'teacher_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Header -->
        <header class="top-header">
            <h2><div style="font-weight: 600; color:black;"> Welcome, <?= htmlspecialchars($teacher_name) ?></div></h2>
            <div class="header-actions">
                
                <div class="user-profile">
    <div class="user-avatar">
        <img src="../uploads/<?= htmlspecialchars($profile_picture_db) ?>" alt="Profile Picture" id="profileImage">

    </div>
    <div>
        <div style="font-weight: 600; color:black;"><?= htmlspecialchars($teacher_name) ?></div>
        <div style="font-size: 12px; color: #666;">Teacher</div>
    </div>
</div>

            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <div class="page-title">
                <i class="fas fa-tachometer-alt"></i>
                Teacher Dashboard
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <a href="teacher_subjecthandle.php" style="text-decoration: none; color: inherit;">
                    <div class="stat-card">
                        <div class="stat-icon blue">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?= $pref_count ?></h3>
                            <p>My Subjects Preference</p>
                        </div>
                    </div>
                </a>
                    <div class="stat-card">
    <div class="stat-icon orange">
        <i class="fas fa-users"></i>
    </div>
    <div class="stat-info">
        <h3><?php echo $totalStudents; ?></h3>
        <p>Total Students</p>
    </div>
</div>

<div class="stat-card">
    <div class="stat-icon purple">
        <i class="fas fa-clipboard-check"></i>
    </div>
    <div class="stat-info">
        <h3><?php echo $pendingGrades; ?></h3>
        <p>Pending Grades</p>
    </div>
</div>

            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Activity -->
                

                <!-- Quick Actions -->
                <div class="quick-actions-card">
                    <div class="card-header">
                        <h3 class="card-title">Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="teacher_addchapter.php" class="action-btn">
                            <i class="fas fa-plus"></i>
                            <span>Add Chapter</span>
                        </a>
                        <a href="upload_content.php" class="action-btn">
                            <i class="fas fa-upload"></i>
                            <span>Upload Content</span>
                        </a>
                        <a href="create_exam.php" class="action-btn">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Create Test</span>
                        </a>
                        <a href="create_class.php" class="action-btn">
                            <i class="fas fa-video"></i>
                            <span>Schedule Live Class</span>
                        </a>
                    </div>
                </div>
            </div>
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
            <?php 
            // Show only first 4 activities initially
            $displayCount = min(4, count($recentActivities));
            for ($i = 0; $i < $displayCount; $i++): 
                $activity = $recentActivities[$i];
            ?>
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
            <?php endfor; ?>
            
            <?php 
            // Hide the remaining activities initially
            if (count($recentActivities) > 4): 
                for ($i = 4; $i < count($recentActivities); $i++): 
                    $activity = $recentActivities[$i];
            ?>
                <div class="activity-item hidden-activity" style="display: none;">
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
            <?php 
                endfor; 
            endif; 
            ?>
        </div>
        
        <?php if (count($recentActivities) > 4): ?>
            <div class="view-more-container" style="text-align: center; margin-top: 20px;">
                <button id="viewMoreActivities" class="view-more-btn" style="
                    background: #4f46e5;
                    color: white;
                    border: none;
                    padding: 10px 20px;
                    border-radius: 6px;
                    cursor: pointer;
                    font-weight: 500;
                    transition: background 0.3s;
                ">View More Activities</button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
            <!-- My Assigned Subjects -->
            <div class="courses-section">
                <div class="card-header">
                    <h3 class="card-title">My Assigned Subjects (<?= $pref_count ?> preferences)</h3>
                </div>
                <div class="courses-grid">
                    <?php if (count($assignedSubjects) > 0): ?>
                        <?php foreach ($assignedSubjects as $subject): ?>
                            <div class="course-card">
                                <div class="course-header">
                                    <i class="<?= getSubjectIcon($subject['subject_name']) ?>"></i>
                                </div>
                                <div class="course-content">
                                    <h4 class="course-title"><?= htmlspecialchars($subject['subject_name']) ?>
                                    <p><?= htmlspecialchars($subject['course_name']) ?> (<?= htmlspecialchars($subject['stream']) ?> - Class <?= htmlspecialchars($subject['class_level']) ?>)</p></h4>
                                    <a href="teacher_subjecthandle.php?course_id=<?= $subject['course_id'] ?>&subject_id=<?= $subject['subject_id'] ?>" class="btn btn-primary">
                                        <i class="fas fa-eye"></i> Handle Subject
                                    </a>
                                    <a href="teacher_addchapter.php?course_id=<?= $subject['course_id'] ?>&subject_id=<?= $subject['subject_id'] ?>" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Add Chapter
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-subjects">
                            <i class="fas fa-book-open"></i>
                            <h3>No assigned subjects found</h3>
                            <p>Please contact your administrator to assign subjects to your account.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            </div>
           

<script>
document.addEventListener('DOMContentLoaded', function() {
    const viewMoreBtn = document.getElementById('viewMoreActivities');
    if (viewMoreBtn) {
        viewMoreBtn.addEventListener('click', function() {
            // Show all hidden activities
            const hiddenActivities = document.querySelectorAll('.hidden-activity');
            hiddenActivities.forEach(activity => {
                activity.style.display = 'flex';
            });
            
            // Hide the view more button
            viewMoreBtn.style.display = 'none';
        });
    }
});
</script>

        
    </main>

    <script>
        // Search functionality (basic implementation)
        const searchInput = document.querySelector('.search-bar input');
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const searchTerm = e.target.value.toLowerCase();
                // Implement search logic here
                console.log('Searching for:', searchTerm);
            });
        }

        // Notification handling
        const notificationBtn = document.querySelector('.notification-btn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', function() {
                // Implement notification panel toggle
                console.log('Toggle notifications');
            });
        }

        // User profile menu
        const userProfile = document.querySelector('.user-profile');
        if (userProfile) {
            userProfile.addEventListener('click', function() {
                // Implement user profile dropdown
                console.log('Toggle user menu');
            });
        }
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

// Add smooth transitions for all interactive elements
document.querySelectorAll('.stat-card, .subject-card, .action-button, .activity-item').forEach(element => {
    element.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
});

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
    </script>
</body>
</html>