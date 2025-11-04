<?php
session_start();
require 'Databaseconnection.php';

$course_id = $_GET['course_id'] ?? '';
if (!$course_id) {
    die("Invalid request.");
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $_SESSION['user_id'] ?? null;

// Check if user is already enrolled in any course
$is_enrolled = false;
$enrolled_course_name = '';
if ($is_logged_in) {
    $enrollment_check = $conn->prepare("
        SELECT e.course_id, c.course_name 
        FROM enrollments e 
        JOIN courses c ON e.course_id = c.course_id 
        WHERE e.user_id = ?
    ");
    $enrollment_check->bind_param("s", $user_id);
    $enrollment_check->execute();
    $enrollment_result = $enrollment_check->get_result();
    
    if ($enrollment_result->num_rows > 0) {
        $is_enrolled = true;
        $enrolled_course = $enrollment_result->fetch_assoc();
        $enrolled_course_name = $enrolled_course['course_name'];
    }
}

// Fetch course details with price
$course_stmt = $conn->prepare("SELECT course_name, class_level, stream, description, image, price FROM courses WHERE course_id = ?");
$course_stmt->bind_param("s", $course_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();

if ($course_result->num_rows === 0) {
    die("Course not found.");
}
$course = $course_result->fetch_assoc();

// Fetch subjects
$subject_stmt = $conn->prepare("
    SELECT s.subject_id, s.subject_name
    FROM course_subject cs
    JOIN subjects s ON cs.subject_id = s.subject_id
    WHERE cs.course_id = ?
    ORDER BY s.subject_name
");
$subject_stmt->bind_param("s", $course_id);
$subject_stmt->execute();
$subjects_result = $subject_stmt->get_result();

$subjects = [];
while ($row = $subjects_result->fetch_assoc()) {
    $subjects[] = $row;
}

// Razorpay configuration
$razorpay_key_id = 'rzp_test_h00GQeTEU7xI1R';
$amount = $course['price'] * 100; // Convert to paise
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['course_name']) ?> - Course Details</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --danger-gradient: linear-gradient(135deg, #795d5dff 0%, #ee5a52 100%);
            --warning-gradient: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.1);
            --card-hover-shadow: 0 20px 60px rgba(0,0,0,0.15);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            transition: var(--transition);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .main-container {
            min-height: 100vh;
            position: relative;
        }

        .course-detail-container {
            background: white;
            padding: 0;
            margin: 0;
            position: relative;
            z-index: 10;
            overflow: hidden;
            min-height: 100vh;
        }

        .course-hero {
            background: var(--primary-gradient);
            padding: 3rem 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .course-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" fill-opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" fill-opacity="0.1"/><circle cx="50" cy="10" r="1" fill="white" fill-opacity="0.1"/><circle cx="10" cy="50" r="1" fill="white" fill-opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .course-hero::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .breadcrumb-nav {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 0.75rem 1.5rem;
            margin-bottom: 2rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .breadcrumb-nav:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .breadcrumb-nav a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .breadcrumb-nav a:hover {
            color: white;
        }

        .course-image-wrapper {
            position: relative;
            width: 140px;
            height: 140px;
            border-radius: 20px;
            overflow: hidden;
            border: 4px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .course-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .course-badge {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(255, 255, 255, 0.9);
            color: #667eea;
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .course-hero-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0 0 1.5rem 0;
            text-shadow: 0 4px 15px rgba(0,0,0,0.3);
            line-height: 1.2;
        }

        .course-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .meta-badge {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.75rem 1.25rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.9rem;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition);
        }

        .meta-badge:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }

        .meta-badge i {
            font-size: 1rem;
        }

        .price-badge {
            background: rgba(255, 255, 255, 0.9) !important;
            color: #667eea !important;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .course-stats {
            display: flex;
            gap: 2.5rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1rem;
            opacity: 0.95;
            font-weight: 500;
        }

        .stat-item i {
            font-size: 1.1rem;
            opacity: 0.8;
        }

        .course-body {
            padding: 2rem;
        }

        .section-card {
            background: #f8f9ff;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-gradient);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }

        .description-content {
            line-height: 1.7;
            color: #4a5568;
            font-size: 1rem;
        }

        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
        }

        .subject-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1.25rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .subject-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-gradient);
        }

        .subject-card:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .subject-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .subject-icon {
            width: 32px;
            height: 32px;
            background: var(--secondary-gradient);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.875rem;
        }

        .subject-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #718096;
            font-size: 0.875rem;
        }

        .action-section {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
        }

        .action-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 1rem;
        }

        .action-description {
            color: #718096;
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-purchase {
            background: var(--success-gradient);
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
            transition: var(--transition);
        }

        .btn-purchase:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
            color: white;
        }

        .btn-cancel {
            background: var(--danger-gradient);
            border: none;
            color: white;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            transition: var(--transition);
        }

        .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
            color: white;
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .highlight-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .highlight-box::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .highlight-content {
            position: relative;
            z-index: 2;
        }

        .price-tag {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.25rem;
            backdrop-filter: blur(10px);
            display: inline-block;
        }

        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .loading.show {
            display: flex;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #007bff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-btn {
            opacity: 0.7;
            pointer-events: none;
        }

        .loading-btn i {
            animation: spin 1s linear infinite;
        }

        /* Enrollment Alert Styles */
        .enrollment-alert {
            background: var(--danger-gradient);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(255, 167, 38, 0.3);
        }

        .enrollment-alert::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .alert-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .alert-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }

        .alert-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .alert-message {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .btn-disabled {
            background: #6c757d !important;
            cursor: not-allowed !important;
            opacity: 0.6;
        }

        .btn-disabled:hover {
            transform: none !important;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3) !important;
        }

        /* Custom Modal Styles */
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 0;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            position: relative;
            animation: modalSlideIn 0.3s ease-out;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        @keyframes modalSlideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            background: var(--warning-gradient);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }

        .modal-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .modal-header-content {
            position: relative;
            z-index: 2;
        }

        .modal-body {
            padding: 2rem;
            text-align: center;
        }

        .modal-footer {
            padding: 1rem 2rem 2rem;
            text-align: center;
        }

        .btn-modal-close {
            background: var(--primary-gradient);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-modal-close:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        @media (max-width: 768px) {
            .course-hero {
                padding: 2rem 1.5rem;
            }
            
            .course-hero-title {
                font-size: 2rem;
            }
            
            .course-body {
                padding: 1.5rem;
            }
            
            .subjects-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-buttons .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .course-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .course-stats {
                flex-direction: column;
                gap: 1rem;
            }

            .course-image-wrapper {
                width: 100px;
                height: 100px;
            }

            .modal-content {
                margin: 20% auto;
                width: 95%;
            }
        }
    </style>
</head>
<body>
    <div class="loading" id="loading">
        <div class="spinner"></div>
    </div>

    <!-- Custom Enrollment Modal -->
    <div id="enrollmentModal" class="custom-modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-header-content">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <h3 style="margin: 0; font-weight: 700;">Already Enrolled</h3>
                </div>
            </div>
            <div class="modal-body">
                <p style="font-size: 1.1rem; color: #4a5568; margin-bottom: 1rem;">
                    You are already enrolled in: 
                    <strong style="color: #667eea;"><?= htmlspecialchars($enrolled_course_name) ?></strong>
                </p>
                <p style="color: #718096;">
                    You can only enroll in one course at a time. Please complete your current course before enrolling in a new one.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn-modal-close" onclick="closeEnrollmentModal()">
                    <i class="fas fa-check me-2"></i>
                    Got it
                </button>
            </div>
        </div>
    </div>

    <div class="main-container">
        <div class="container-fluid p-0">
            <!-- Course Detail Container -->
            <div class="course-detail-container fade-in">
                <!-- Course Hero Section -->
                <div class="course-hero">
                    <div class="hero-content">
                        <div class="container">
                            <div class="breadcrumb-nav">
                                <a href="courses.php">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to Courses
                                </a>
                            </div>
                            <div class="row align-items-center">
                                <div class="col-md-2 col-sm-3 mb-3 mb-md-0">
                                    <div class="course-image-wrapper">
                                        <?php
                                        $imagePath = !empty($course['image']) ? 'uploads/' . $course['image'] : 'default.jpg';
                                        ?>
                                        <img src="<?= $imagePath ?>" 
                                             class="course-image" 
                                             alt="<?= htmlspecialchars($course['course_name']) ?>"
                                             onerror="this.src='default.jpg'; this.onerror=null;">
                                        <div class="course-badge">Class <?= htmlspecialchars($course['class_level']) ?></div>
                                    </div>
                                </div>
                                <div class="col-md-10 col-sm-9">
                                    <h1 class="course-hero-title"><?= htmlspecialchars($course['course_name']) ?></h1>
                                    
                                    <div class="course-meta">
                                        <span class="meta-badge">
                                            <i class="fas fa-layer-group"></i>
                                            Class <?= htmlspecialchars($course['class_level']) ?>
                                        </span>
                                        <span class="meta-badge">
                                            <i class="fas fa-stream"></i>
                                            <?= htmlspecialchars($course['stream']) ?>
                                        </span>
                                        <span class="meta-badge price-badge">
                                            <i class="fas fa-rupee-sign"></i>
                                            ₹<?= number_format($course['price']) ?>
                                        </span>
                                    </div>

                                    <div class="course-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-book-open"></i>
                                            <span><?= count($subjects) ?> Subjects</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-clock"></i>
                                            <span>Self-paced Learning</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-certificate"></i>
                                            <span>Comprehensive Coverage</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-infinity"></i>
                                            <span>Lifetime Access</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Body -->
                <div class="course-body">
                    <div class="container">
                        <?php if ($is_enrolled): ?>
                            <!-- Enrollment Alert -->
                            <div class="enrollment-alert fade-in">
                                <div class="alert-content">
                                    <i class="fas fa-user-graduate alert-icon"></i>
                                    <h3 class="alert-title">You're Already Enrolled!</h3>
                                    <p class="alert-message">
                                        You are currently enrolled in <strong><?= htmlspecialchars($enrolled_course_name) ?></strong>. 
                                        Complete your current course before enrolling in a new one.
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Course Description -->
                        <?php if (!empty($course['description'])): ?>
                            <div class="section-card fade-in" style="animation-delay: 0.1s;">
                                <h3 class="section-title">
                                    <div class="section-icon">
                                        <i class="fas fa-align-left"></i>
                                    </div>
                                    Course Description
                                </h3>
                                <div class="description-content">
                                    <?= nl2br(htmlspecialchars($course['description'])) ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Curriculum Overview -->
                        <div class="section-card fade-in" style="animation-delay: 0.2s;">
                            <h3 class="section-title">
                                <div class="section-icon">
                                    <i class="fas fa-list-ul"></i>
                                </div>
                                Curriculum Overview
                            </h3>
                            
                            <?php if (empty($subjects)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Subjects Available</h5>
                                    <p class="text-muted">This course doesn't have any subjects assigned yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="subjects-grid">
                                    <?php foreach ($subjects as $index => $subject): ?>
                                        <div class="subject-card" style="animation-delay: <?= 0.3 + ($index * 0.1) ?>s;">
                                            <div class="subject-name">
                                                <div class="subject-icon">
                                                    <i class="fas fa-book"></i>
                                                </div>
                                                <?= htmlspecialchars($subject['subject_name']) ?>
                                            </div>
                                            <div class="subject-info">
                                                <i class="fas fa-graduation-cap"></i>
                                                <span>Complete syllabus coverage</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Course Highlights -->
                        <div class="highlight-box fade-in" style="animation-delay: 0.4s;">
                            <div class="highlight-content">
                                <h4 class="mb-3">
                                    <i class="fas fa-star me-2"></i>
                                    What You'll Get
                                </h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> Complete course materials</li>
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> <?= count($subjects) ?> comprehensive subjects</li>
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> Structured learning path</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> Self-paced learning</li>
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> Expert guidance</li>
                                            <li class="mb-2"><i class="fas fa-check me-2"></i> Lifetime access</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Purchase Section -->
                        <div class="action-section fade-in" style="animation-delay: 0.5s;">
                            <h3 class="action-title">Ready to Start Learning?</h3>
                            <p class="action-description">
                                <?php if ($is_enrolled): ?>
                                    You're already enrolled in a course. Complete it first to unlock new learning opportunities!
                                <?php else: ?>
                                    Get instant access to all course materials for just <strong>₹<?= number_format($course['price']) ?></strong> and start your learning journey today.
                                <?php endif; ?>
                            </p>
                            
                            <div class="action-buttons">
                                <?php if (!$is_logged_in): ?>
                                    <a href="login.php" class="btn btn-purchase">
                                        <i class="fas fa-sign-in-alt me-2"></i>
                                        Login to Purchase
                                    </a>
                                <?php elseif ($is_enrolled): ?>
                                    <button type="button" class="btn btn-purchase btn-disabled" onclick="showEnrollmentModal()">
                                        <i class="fas fa-lock me-2"></i>
                                        Already Enrolled
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-purchase" onclick="proceedToPayment()">
                                        <i class="fas fa-credit-card me-2"></i>
                                        Buy Now - ₹<?= number_format($course['price']) ?>
                                    </button>
                                <?php endif; ?>
                                <a href="courses.php" class="btn btn-cancel" onclick="handleCancel(this)">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Back to Courses
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showLoading() {
            document.getElementById('loading').classList.add('show');
        }

        function hideLoading() {
            document.getElementById('loading').classList.remove('show');
        }

        function showEnrollmentModal() {
            document.getElementById('enrollmentModal').style.display = 'block';
        }

        function closeEnrollmentModal() {
            document.getElementById('enrollmentModal').style.display = 'none';
        }

        function proceedToPayment() {
            <?php if (!$is_logged_in): ?>
                window.location.href = 'login.php';
                return;
            <?php endif; ?>

            <?php if ($is_enrolled): ?>
                showEnrollmentModal();
                return;
            <?php endif; ?>

            showLoading();
            
            var options = {
                "key": "<?= $razorpay_key_id ?>",
                "amount": "<?= $amount ?>",
                "currency": "INR",
                "name": "Learnify",
                "description": "<?= addslashes($course['course_name']) ?>",
                "handler": function (response) {
                    showLoading();
                    window.location.href = "payment-success.php?payment_id=" + response.razorpay_payment_id + "&course_id=<?= $course_id ?>";
                },
                "prefill": {
                    "name": "<?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['username'] ?? 'Learnify User') ?>",
                    "email": "<?= htmlspecialchars($_SESSION['email'] ?? 'test@example.com') ?>"
                },
                "theme": {
                    "color": "#667eea"
                },
                "modal": {
                    "ondismiss": function () {
                        hideLoading();
                        console.log("Payment cancelled by user");
                    }
                }
            };
            
            var rzp = new Razorpay(options);
            
            rzp.on('payment.failed', function (response) {
                hideLoading();
                alert('Payment failed: ' + response.error.description);
            });
            
            hideLoading();
            rzp.open();
        }

        function handleCancel(button) {
            button.innerHTML = '<i class="fas fa-spinner me-2"></i>Redirecting...';
            button.classList.add('loading-btn');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('enrollmentModal');
            if (event.target == modal) {
                closeEnrollmentModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeEnrollmentModal();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Add smooth scrolling
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });

            // Add entrance animations
            const animatedElements = document.querySelectorAll('.fade-in');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            });

            animatedElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                observer.observe(el);
            });

            // Add ripple effect to purchase button
            const purchaseBtn = document.querySelector('.btn-purchase:not(.btn-disabled)');
            if (purchaseBtn) {
                purchaseBtn.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.cssText = `
                        position: absolute;
                        width: ${size}px;
                        height: ${size}px;
                        left: ${x}px;
                        top: ${y}px;
                        background: rgba(255,255,255,0.6);
                        border-radius: 50%;
                        transform: scale(0);
                        animation: ripple 0.6s linear;
                        pointer-events: none;
                    `;
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            }

            // Show enrollment alert animation if user is enrolled
            <?php if ($is_enrolled): ?>
                setTimeout(() => {
                    const alert = document.querySelector('.enrollment-alert');
                    if (alert) {
                        alert.style.transform = 'scale(1.02)';
                        setTimeout(() => {
                            alert.style.transform = 'scale(1)';
                        }, 200);
                    }
                }, 1000);
            <?php endif; ?>
        });

        // Ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Handle back button
        window.addEventListener('popstate', function() {
            hideLoading();
        });

        // Prevent multiple clicks on purchase button
        let purchaseClicked = false;
        function preventMultipleClicks() {
            if (purchaseClicked) return false;
            purchaseClicked = true;
            setTimeout(() => { purchaseClicked = false; }, 3000);
            return true;
        }

        // Enhanced error handling
        window.addEventListener('error', function(e) {
            hideLoading();
            console.error('JavaScript Error:', e);
        });

        // Handle payment errors gracefully
        window.addEventListener('unhandledrejection', function(e) {
            hideLoading();
            console.error('Payment Error:', e);
        });
    </script>
</body>
</html>