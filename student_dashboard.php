<?php
// student_dashboard.php - Enhanced with proper authentication and real activities
session_start();
require 'Databaseconnection.php';

// Check if user is logged in
$student_id = $_SESSION['user_id'] ?? '';
if (!$student_id) die("Access denied");

// Check if user_id starts with 'ST' (Student)
if (strpos($student_id, 'ST') !== 0) die("Access denied");

$student_name = '';

// Fetch student name and verify role
if ($student_id) {
    $stmt = $conn->prepare("SELECT u.name, u.email, u.is_blocked, r.role_name FROM users u LEFT JOIN roles r ON u.role_id = r.role_id WHERE u.user_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) {
        die("Access denied: User not found");
    }
    
    if ($user['is_blocked'] == 1) {
        die("Access denied: Account blocked");
    }
    
    if (strtolower($user['role_name']) !== 'student') {
        die("Access denied: Invalid role");
    }
    
    $student_name = $user['name'];
    $student_email = $user['email'];
}

// Count enrolled courses
$enrolled_count = 0;
$enrolled_stmt = $conn->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
if ($enrolled_stmt) {
    $enrolled_stmt->bind_param("s", $student_id);
    $enrolled_stmt->execute();
    $enrolled_stmt->bind_result($enrolled_count);
    $enrolled_stmt->fetch();
    $enrolled_stmt->close();
}

// FIXED: Count pending assignments - only from enrolled courses
$pending_assignments = 0;
$assignment_stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM assignments a 
    JOIN enrollments e ON e.course_id = a.course_id AND e.user_id = ?
    LEFT JOIN student_assignments sa ON a.assignment_id = sa.assignment_id AND sa.student_id = ?
    WHERE a.due_date >= NOW() AND sa.assignment_id IS NULL
");
if ($assignment_stmt) {
    $assignment_stmt->bind_param("ss", $student_id, $student_id);
    $assignment_stmt->execute();
    $assignment_stmt->bind_result($pending_assignments);
    $assignment_stmt->fetch();
    $assignment_stmt->close();
}

// FIXED: Calculate average grade using marks_obtained from student_assignments
$average_grade = 0;
$grade_stmt = $conn->prepare("
    SELECT AVG(sa.marks_obtained) 
    FROM student_assignments sa
    WHERE sa.student_id = ? AND sa.marks_obtained IS NOT NULL
");
if ($grade_stmt) {
    $grade_stmt->bind_param("s", $student_id);
    $grade_stmt->execute();
    $grade_stmt->bind_result($avg);
    $grade_stmt->fetch();
    $average_grade = round($avg ?? 0);
    $grade_stmt->close();
}

// FIXED: Get recent assignments - only from enrolled courses
$recent_assignments = [];
$recent_stmt = $conn->prepare("
    SELECT 
        a.assignment_id,
        a.title, 
        a.due_date, 
        a.course_id,
        a.subject_id,
        s.subject_name,
        c.course_name,
        CASE 
            WHEN sa.submitted_at IS NOT NULL THEN 'submitted'
            WHEN a.due_date < NOW() THEN 'overdue'
            ELSE 'pending'
        END as status,
        sa.submitted_at
    FROM assignments a
    JOIN subjects s ON a.subject_id = s.subject_id
    JOIN courses c ON a.course_id = c.course_id
    JOIN enrollments e ON e.course_id = a.course_id AND e.user_id = ?
    LEFT JOIN student_assignments sa ON a.assignment_id = sa.assignment_id AND sa.student_id = ?
    ORDER BY a.due_date ASC
    LIMIT 5
");

if ($recent_stmt) {
    $recent_stmt->bind_param("ss", $student_id, $student_id);
    $recent_stmt->execute();
    $result = $recent_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_assignments[] = $row;
    }
    $recent_stmt->close();
}

// FIXED: Get enrolled courses for progress
$enrolled_courses = [];
$courses_stmt = $conn->prepare("
    SELECT 
        c.course_name, 
        c.course_id, 
        e.enrolled_at,
        -- Calculate progress based on submitted assignments vs total assignments
        COALESCE(
            ROUND(
                (SELECT COUNT(*) * 100.0 / NULLIF(
                    (SELECT COUNT(*) FROM assignments a2 WHERE a2.course_id = c.course_id), 0
                )
                FROM student_assignments sa 
                JOIN assignments a ON sa.assignment_id = a.assignment_id 
                WHERE sa.student_id = ? AND a.course_id = c.course_id), 0
            ), 0
        ) as progress
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.course_id 
    WHERE e.user_id = ? 
    ORDER BY e.enrolled_at DESC
    LIMIT 4
");

if ($courses_stmt) {
    $courses_stmt->bind_param("ss", $student_id, $student_id);
    $courses_stmt->execute();
    $result = $courses_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // Ensure progress is between 0 and 100
        $row['progress'] = max(0, min(100, $row['progress']));
        $enrolled_courses[] = $row;
    }
    $courses_stmt->close();
}

// FIXED: Get recent activities - Using real data from existing tables
$recent_activities = [];

// 1. Course Enrollments
$enrollments_stmt = $conn->prepare("
    SELECT 
        'course_enrollment' as activity_type,
        CONCAT('Enrolled in ', c.course_name) as title,
        e.enrolled_at as activity_date,
        'Successfully enrolled in new course' as description,
        'fas fa-book' as icon,
        'courses-icon' as icon_class
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
    LIMIT 3
");

if ($enrollments_stmt) {
    $enrollments_stmt->bind_param("s", $student_id);
    $enrollments_stmt->execute();
    $result = $enrollments_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
    $enrollments_stmt->close();
}

// 2. Assignment Submissions
$submissions_stmt = $conn->prepare("
    SELECT 
        'assignment_submission' as activity_type,
        CONCAT('Submitted: ', a.title) as title,
        sa.submitted_at as activity_date,
        CONCAT('Assignment submitted for ', s.subject_name) as description,
        'fas fa-upload' as icon,
        'assignments-icon' as icon_class
    FROM student_assignments sa
    JOIN assignments a ON sa.assignment_id = a.assignment_id
    JOIN subjects s ON a.subject_id = s.subject_id
    WHERE sa.student_id = ?
    ORDER BY sa.submitted_at DESC
    LIMIT 3
");

if ($submissions_stmt) {
    $submissions_stmt->bind_param("s", $student_id);
    $submissions_stmt->execute();
    $result = $submissions_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
    $submissions_stmt->close();
}

// 3. Content Downloads
$downloads_stmt = $conn->prepare("
    SELECT 
        'content_download' as activity_type,
        CONCAT('Downloaded: ', cc.title) as title,
        sd.downloaded_at as activity_date,
        CONCAT('Downloaded content from ', s.subject_name) as description,
        'fas fa-download' as icon,
        'progress-icon' as icon_class
    FROM student_downloads sd
    JOIN chapter_contents cc ON sd.content_id = cc.content_id
    JOIN subjects s ON cc.subject_id = s.subject_id
    WHERE sd.student_id = ?
    ORDER BY sd.downloaded_at DESC
    LIMIT 3
");

if ($downloads_stmt) {
    $downloads_stmt->bind_param("s", $student_id);
    $downloads_stmt->execute();
    $result = $downloads_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
    $downloads_stmt->close();
}

// 4. Exam Results (if any exist)
$exam_results_stmt = $conn->prepare("
    SELECT 
        'exam_result' as activity_type,
        CONCAT('Exam Result: ', e.title) as title,
        ser.exam_date as activity_date,
        CONCAT('Scored ', ser.percentage, '% - ', ser.grade) as description,
        'fas fa-trophy' as icon,
        'grades-icon' as icon_class
    FROM student_exam_results ser
    JOIN exams e ON ser.exam_id = e.exam_id
    WHERE ser.student_id = ?
    ORDER BY ser.exam_date DESC
    LIMIT 2
");

if ($exam_results_stmt) {
    $exam_results_stmt->bind_param("s", $student_id);
    $exam_results_stmt->execute();
    $result = $exam_results_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
    $exam_results_stmt->close();
}

// Sort all activities by date
usort($recent_activities, function($a, $b) {
    return strtotime($b['activity_date']) - strtotime($a['activity_date']);
});

// Keep only the 6 most recent
$recent_activities = array_slice($recent_activities, 0, 2);

// Functions
function formatDate($date) {
    return date('M j, Y', strtotime($date));
}

function getStatusClass($status) {
    switch (strtolower($status)) {
        case 'submitted': return 'status-submitted';
        case 'overdue': return 'status-overdue';
        default: return 'status-pending';
    }
}

function getProgressColor($index) {
    $colors = ['progress-math', 'progress-science', 'progress-english', 'progress-history'];
    return $colors[$index % 4];
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learnify - Student Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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

        /* Main Content */
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        /* Top Header */
        .top-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px 30px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome-section h1 {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .welcome-section p {
            color: #7f8c8d;
            font-size: 16px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .user-details h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 16px;
        }

        .user-details p {
            margin: 0;
            color: #7f8c8d;
            font-size: 12px;
        }

        .notification-btn {
            position: relative;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .notification-btn:hover {
            transform: scale(1.1);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logout-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* Dashboard Content */
        .dashboard-content {
            padding: 30px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .courses-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
        .assignments-icon { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .grades-icon { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .progress-icon { background: linear-gradient(135deg, #43e97b, #38f9d7); }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
        }

        .view-all-btn {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 14px;
            text-decoration: underline;
        }

        /* Assignment Items */
        .assignment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .assignment-item:last-child {
            border-bottom: none;
        }

        .assignment-info h4 {
            color: #2c3e50;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .assignment-info p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .assignment-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-submitted {
            background: #d4edda;
            color: #155724;
        }

        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        /* Activity Items */
        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin: 0 -15px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: white;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .activity-content {
            flex: 1;
            min-width: 0;
        }

        .activity-content h4 {
            color: #2c3e50;
            font-size: 14px;
            margin-bottom: 5px;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .activity-content p {
            color: #7f8c8d;
            font-size: 12px;
            margin-bottom: 3px;
        }

        .activity-time {
            color: #95a5a6;
            font-size: 11px;
            font-style: italic;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 15px 20px;
            border-radius: 12px;
            cursor: pointer;
            transition: transform 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .no-data {
            text-align: center;
            color: #7f8c8d;
            font-style: italic;
            padding: 20px;
        }

        .no-data i {
            display: block;
            font-size: 48px;
            color: #bdc3c7;
            margin-bottom: 15px;
        }

        /* Mobile Responsiveness */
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
                flex-direction: column;
                gap: 15px;
            }

            .dashboard-content {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }

        /* Sidebar Toggle for Mobile */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php include 'student_sidebar.php'; ?>
    
    <!-- Mobile Sidebar Toggle -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div class="welcome-section">
                <h1>Welcome back, <?= htmlspecialchars($student_name) ?>!</h1>
                <p>Ready to continue your learning journey?</p>
            </div>
            
            <div class="header-actions">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($student_name, 0, 1)) ?>
                    </div>
                    <div class="user-details">
                        <h3><?= htmlspecialchars($student_id) ?></h3>
                        <p style="color:black"><?= htmlspecialchars($student_email) ?></p>
                    </div>
                </div>
                
                <button class="notification-btn" onclick="showNotifications()">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge"><?= $pending_assignments ?></span>
                </button>
                
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon courses-icon">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?= $enrolled_count ?></div>
                    <div class="stat-label">Enrolled Courses</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon assignments-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?= $pending_assignments ?></div>
                    <div class="stat-label">Pending Assignments</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon grades-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?= $average_grade ?>%</div>
                    <div class="stat-label">Average Grade</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon progress-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?= !empty($enrolled_courses) ? round(array_sum(array_column($enrolled_courses, 'progress')) / count($enrolled_courses)) : 0 ?>%</div>
                    <div class="stat-label">Overall Progress</div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Assignments -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Assignments</h3>
                        <button class="view-all-btn" onclick="window.location.href='student_assignments.php'">View All</button>
                    </div>
                    
                    <?php if (empty($recent_assignments)): ?>
                        <div class="no-data">
                            <i class="fas fa-tasks"></i>
                            <p>No assignments found</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_assignments as $assignment): ?>
                            <div class="assignment-item">
                                <div class="assignment-info">
                                    <h4><?= htmlspecialchars($assignment['title']) ?></h4>
                                    <p>Due: <?= formatDate($assignment['due_date']) ?></p>
                                    <small style="color: #666;"><?= htmlspecialchars($assignment['subject_name']) ?></small>
                                </div>
                                <span class="assignment-status <?= getStatusClass($assignment['status']) ?>">
                                    <?= ucfirst($assignment['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Recent Activity</h3>
                    </div>
                    
                    <?php if (empty($recent_activities)): ?>
                        <div class="no-data">
                            <i class="fas fa-history"></i>
                            <p>No recent activities found</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?= $activity['icon_class'] ?>">
                                    <i class="<?= $activity['icon'] ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <h4 title="<?= htmlspecialchars($activity['title']) ?>"><?= htmlspecialchars($activity['title']) ?></h4>
                                    <p><?= htmlspecialchars($activity['description']) ?></p>
                                    <div class="activity-time"><?= timeAgo($activity['activity_date']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="courses.php" class="action-btn">
                    <i class="fas fa-book"></i>
                    View Courses
                </a>
                <a href="student_assignments.php" class="action-btn">
                    <i class="fas fa-tasks"></i>
                    My Assignments
                </a>
                <a href="student_view_grades.php" class="action-btn">
                    <i class="fas fa-chart-bar"></i>
                    View Grades
                </a>
                <a href="student_liveclass.php" class="action-btn">
                    <i class="fas fa-calendar"></i>
                    My Schedule
                </a>
            </div>
        </div>
    </main>

    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('mobile-open');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.sidebar-toggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                !toggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });

        // Real notification function with dynamic count
        function showNotifications() {
            let notifications = [];
            
            <?php if ($pending_assignments > 0): ?>
                notifications.push('• You have <?= $pending_assignments ?> pending assignment(s)');
            <?php endif; ?>
            
            <?php if ($average_grade > 0): ?>
                notifications.push('• Your current average grade is <?= $average_grade ?>%');
            <?php endif; ?>
            
            <?php if (!empty($recent_activities)): ?>
                notifications.push('• Last activity: <?= htmlspecialchars($recent_activities[0]['description']) ?>');
            <?php endif; ?>
            
            if (notifications.length === 0) {
                notifications.push('• No new notifications');
            }
            
            alert('Notifications:\n' + notifications.join('\n'));
        }

        // Progress bar animation on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
        });

        // Auto-refresh dashboard data every 5 minutes
        setInterval(function() {
            console.log('Auto-refresh dashboard data');
            // You can implement AJAX refresh here
        }, 300000);

        // Session timeout warning (29 minutes)
        let sessionTimeout = setTimeout(function() {
            if (confirm('Your session is about to expire. Click OK to stay logged in.')) {
                // Refresh session
                fetch('refresh_session.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            clearTimeout(sessionTimeout);
                            // Reset timeout
                            sessionTimeout = setTimeout(arguments.callee, 1740000);
                        }
                    })
                    .catch(error => {
                        console.log('Session refresh failed');
                    });
            } else {
                window.location.href = 'logout.php';
            }
        }, 1740000);

        // Add smooth scrolling to quick action buttons
        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });

        // Handle window resize for responsive design
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.remove('mobile-open');
            }
        });

        // Animate activity items on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, index) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }, index * 100);
                }
            });
        }, observerOptions);

        // Observe activity items for animation
        document.querySelectorAll('.activity-item').forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = 'all 0.6s ease';
            observer.observe(item);
        });

        // Real-time updates for activities (every 2 minutes)
        setInterval(function() {
            // You can implement AJAX to fetch new activities
            fetch('get_recent_activities.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.activities.length > 0) {
                        updateActivityFeed(data.activities);
                    }
                })
                .catch(error => {
                    console.log('Failed to fetch recent activities');
                });
        }, 120000);

        function updateActivityFeed(activities) {
            const activityContainer = document.querySelector('.card:nth-child(2) .activity-item').parentNode;
            // Update activity feed with new data
            // Implementation depends on your specific needs
        }
    </script>
</body>
</html>