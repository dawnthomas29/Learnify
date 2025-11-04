<?php
session_start();
require 'Databaseconnection.php';

// Check login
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

// Check enrollment
$enrollment_check = "SELECT enrollment_id FROM enrollments WHERE user_id = ? AND course_id = ?";
$stmt = $conn->prepare($enrollment_check);
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch subject info
$subject_query = "SELECT subject_name FROM subjects WHERE subject_id = ?";
$stmt = $conn->prepare($subject_query);
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$subject_result = $stmt->get_result();
$subject = $subject_result->fetch_assoc();

// Fetch chapters
$chapters_query = "
    SELECT chapter_id, chapter_title, chapter_description, chapter_number, created_at 
    FROM chapters 
    WHERE course_id = ? AND subject_id = ? 
    ORDER BY chapter_number ASC, created_at DESC
";
$stmt = $conn->prepare($chapters_query);
$stmt->bind_param("ii", $course_id, $subject_id);
$stmt->execute();
$chapters_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($subject['subject_name']) ?> - Chapters | Learnify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f1f5f9;
            padding: 2rem;
        }

        .chapter-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #1e293b;
        }

        .chapter-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            text-decoration: none;
        }

        .chapter-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e293b;
        }

        .chapter-meta {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }

        .chapter-description {
            font-size: 1rem;
            color: #4b5563;
        }

        .no-chapters {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }

        .no-chapters i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .no-chapters h3 {
            color: #1f2937;
        }

        .breadcrumb {
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>

    <div class="container fade-in">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="student_my_courses.php">My Courses</a></li>
                <li class="breadcrumb-item"><a href="student_course_subjects.php?course_id=<?= urlencode($course_id) ?>">Subjects</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($subject['subject_name']) ?> Chapters</li>
            </ol>
        </nav>

        <h2><?= htmlspecialchars($subject['subject_name']) ?> – Chapters</h2>

        <?php if ($chapters_result->num_rows > 0): ?>
            <?php while ($chapter = $chapters_result->fetch_assoc()): ?>
                <a href="student_chapter_content.php?chapter_id=<?= $chapter['chapter_id'] ?>" class="chapter-card">
                    <div class="chapter-meta">
                        Chapter <?= (int)$chapter['chapter_number'] ?> • <?= date("F j, Y", strtotime($chapter['created_at'])) ?>
                    </div>
                    <div class="chapter-title"><?= htmlspecialchars($chapter['chapter_title']) ?></div>
                    <?php if (!empty($chapter['chapter_description'])): ?>
                        <div class="chapter-description mt-2"><?= htmlspecialchars($chapter['chapter_description']) ?></div>
                    <?php endif; ?>
                </a>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-chapters">
                <i class="fas fa-book-dead"></i>
                <h3>No Chapters Found</h3>
                <p>This subject doesn't have any chapters assigned yet. Please check back later.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>
