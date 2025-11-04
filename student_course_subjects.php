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

if (empty($course_id)) {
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

if (!$course) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch subjects for this course
$subjects_query = "
    SELECT cs.subject_id, s.subject_name
    FROM course_subject cs 
    INNER JOIN subjects s ON cs.subject_id = s.subject_id 
    WHERE cs.course_id = ?
    ORDER BY s.subject_name
";

$stmt = $conn->prepare($subjects_query);
$stmt->bind_param("s", $course_id);
$stmt->execute();
$subjects_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($course['course_name']) ?> - Subjects | Learnify</title>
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

        .course-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .course-image {
            width: 120px;
            height: 120px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .course-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .course-info h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .course-meta {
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

        .course-description {
            color: #5a6c7d;
            font-size: 1rem;
            line-height: 1.6;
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

        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .subject-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
        }

        .subject-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            color: inherit;
            text-decoration: none;
        }

        .subject-image {
            height: 150px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .subject-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .subject-card:hover .subject-image img {
            transform: scale(1.05);
        }

        .subject-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .subject-content {
            padding: 1.5rem;
        }

        .subject-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.75rem;
            line-height: 1.3;
        }

        .subject-description {
            color: #5a6c7d;
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .subject-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: auto;
        }

        .start-learning-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .start-learning-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .no-subjects {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .no-subjects-icon {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1.5rem;
        }

        .no-subjects h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .no-subjects p {
            color: #7f8c8d;
            font-size: 1.1rem;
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
            
            .subjects-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1.5rem;
            }
            
            .course-header {
                flex-direction: column;
                text-align: center;
            }
            
            .course-info h1 {
                font-size: 1.5rem;
            }
            
            .subjects-grid {
                grid-template-columns: 1fr;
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
                <li class="breadcrumb-item active"><?= htmlspecialchars($course['course_name']) ?></li>
            </ol>
        </nav>

        <!-- Course Header -->
        <div class="course-header">
            <div class="course-image">
                <?php
                $imagePath = !empty($course['image']) ? '../uploads/' . $course['image'] : 'default.jpg';
                ?>
                <img src="<?= $imagePath ?>" 
                     alt="<?= htmlspecialchars($course['course_name']) ?>"
                     onerror="this.src='default.jpg'; this.onerror=null;">
            </div>
            <div class="course-info">
                <h1><?= htmlspecialchars($course['course_name']) ?></h1>
                <div class="course-meta">
                    <div class="meta-item">
                        <i class="fas fa-layer-group"></i>
                        <span>Class <?= htmlspecialchars($course['class_level']) ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-stream"></i>
                        <span><?= htmlspecialchars($course['stream']) ?></span>
                    </div>
                    <div class="meta-item">
                        <i class="fas fa-book-open"></i>
                        <span><?= $subjects_result->num_rows ?> Subjects</span>
                    </div>
                </div>
                <?php if (!empty($course['description'])): ?>
                    <div class="course-description">
                        <?= htmlspecialchars($course['description']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Subjects Section -->
        <div class="section-title">
            <i class="fas fa-book"></i>
            Course Subjects
        </div>

        <?php if ($subjects_result->num_rows > 0): ?>
            <div class="subjects-grid">
                <?php 
                $subjects = [];
                $subjects_result->data_seek(0); // Reset result pointer
                while ($subject = $subjects_result->fetch_assoc()) {
                    $subjects[] = $subject;
                }
                
                foreach ($subjects as $index => $subject): 
                ?>
                    <a href="student_course_content.php?course_id=<?= urlencode($course_id) ?>&subject_id=<?= urlencode($subject['subject_id']) ?>" 
                       class="subject-card" style="animation-delay: <?= $index * 0.1 ?>s;">
                       
                        
                        <div class="subject-content">
                            <h4 class="subject-title"><?= htmlspecialchars($subject['subject_name']) ?></h4>
                            
                            <?php if (!empty($subject['description'])): ?>
                                <div class="subject-description">
                                    <?= htmlspecialchars($subject['description']) ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="subject-action">
                                <span class="start-learning-btn">
                                    <i class="fas fa-play-circle"></i> Start Learning
                                </span>
                                <i class="fas fa-arrow-right" style="color: #cbd5e1;"></i>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            
        <?php else: ?>
            <!-- No Subjects State -->
            <div class="no-subjects">
                <div class="no-subjects-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3>No Subjects Available</h3>
                <p>This course doesn't have any subjects assigned yet. Please check back later or contact support.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to subject cards
            document.querySelectorAll('.subject-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(-5px)';
                });
            });

            // Add loading animation for images
            document.querySelectorAll('.subject-image img').forEach(img => {
                img.addEventListener('load', function() {
                    this.style.opacity = '1';
                });
            });
        });
    </script>
</body>
</html>