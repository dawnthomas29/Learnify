<?php
session_start();
require '../Databaseconnection.php';

$search = trim($_GET['search'] ?? '');
$overview = [];

// Modified query to always show all courses when no search is performed
if ($search !== '') {
    $sql = "
        SELECT 
            c.course_id, c.course_name, c.class_level, c.stream, c.image,
            s.subject_id, s.subject_name,
            ch.chapter_id, ch.chapter_number, ch.chapter_title
        FROM courses c
        JOIN course_subject cs ON c.course_id = cs.course_id
        JOIN subjects s ON cs.subject_id = s.subject_id
        LEFT JOIN chapters ch ON ch.course_id = c.course_id AND ch.subject_id = s.subject_id
        WHERE c.course_name LIKE ? OR s.subject_name LIKE ? OR ch.chapter_title LIKE ?
        ORDER BY c.course_name, s.subject_name, ch.chapter_number
    ";
    $stmt = $conn->prepare($sql);
    $param = "%$search%";
    $stmt->bind_param('sss', $param, $param, $param);
} else {
    // Show all courses by default
    $sql = "
        SELECT 
            c.course_id, c.course_name, c.class_level, c.stream, c.image,
            s.subject_id, s.subject_name,
            ch.chapter_id, ch.chapter_number, ch.chapter_title
        FROM courses c
        JOIN course_subject cs ON c.course_id = cs.course_id
        JOIN subjects s ON cs.subject_id = s.subject_id
        LEFT JOIN chapters ch ON ch.course_id = c.course_id AND ch.subject_id = s.subject_id
        ORDER BY c.course_name, s.subject_name, ch.chapter_number
    ";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $cid = $row['course_id'];
    $sid = $row['subject_id'];

    if (!isset($overview[$cid])) {
        $overview[$cid] = [
            'course_name' => $row['course_name'],
            'class_level' => $row['class_level'],
            'stream' => $row['stream'],
            'image' => $row['image'],
            'subjects' => []
        ];
    }

    if (!isset($overview[$cid]['subjects'][$sid])) {
        $overview[$cid]['subjects'][$sid] = [
            'subject_name' => $row['subject_name'],
            'chapters' => []
        ];
    }

    if ($row['chapter_id']) {
        $overview[$cid]['subjects'][$sid]['chapters'][] = [
            'chapter_id' => $row['chapter_id'],
            'chapter_number' => $row['chapter_number'],
            'chapter_title' => $row['chapter_title']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Overview - Learnify Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --refresh-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            min-height: 100vh;
            position: relative;
        }

        .header-section {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" fill-opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" fill-opacity="0.1"/><circle cx="50" cy="10" r="1" fill="white" fill-opacity="0.1"/><circle cx="10" cy="50" r="1" fill="white" fill-opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .header-content {
            position: relative;
            z-index: 2;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .page-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-top: 0.5rem;
        }

        .search-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin: -3rem 1rem 2rem 1rem;
            box-shadow: var(--card-shadow);
            position: relative;
            z-index: 10;
        }

        .search-form {
            position: relative;
        }

        .search-input {
            border: 2px solid #e9ecef;
            border-radius: 50px;
            padding: 1rem 1.5rem 1rem 3.5rem;
            font-size: 1.1rem;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 4px 25px rgba(102, 126, 234, 0.15);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 1.2rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 1.2rem;
        }

        .search-btn {
            background: var(--primary-gradient);
            border: none;
            border-radius: 50px;
            padding: 1rem 2rem;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .refresh-btn {
            background: var(--refresh-gradient);
            border: none;
            border-radius: 50px;
            padding: 1rem 2rem;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 15px rgba(17, 153, 142, 0.3);
            margin-left: 0.5rem;
        }

        .refresh-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(17, 153, 142, 0.4);
            color: white;
        }

        .refresh-btn:hover i {
            animation: spin 0.5s ease-in-out;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .stats-row {
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            border: none;
            height: 100%;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .stat-courses { background: var(--primary-gradient); }
        .stat-subjects { background: var(--secondary-gradient); }
        .stat-chapters { background: var(--success-gradient); }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }

        .stat-label {
            color: #718096;
            font-weight: 500;
            margin-top: 0.5rem;
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .course-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid #e9ecef;
            transition: var(--transition);
            height: fit-content;
            display: flex;
            flex-direction: column;
        }

        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--card-hover-shadow);
            border-color: #667eea;
        }

        .course-header {
            position: relative;
            background: var(--primary-gradient);
            padding: 1.5rem;
            color: white;
        }

        .course-image-container {
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            border-radius: 12px;
            overflow: hidden;
            opacity: 0.2;
        }

        .course-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .course-placeholder-mini {
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .course-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            margin: 0 0 1rem 0;
            position: relative;
            z-index: 2;
            line-height: 1.3;
        }

        .course-badges {
            display: flex;
            gap: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .course-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .course-content {
            padding: 1.5rem;
            flex-grow: 1;
        }

        .subjects-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .subject-item {
            background: #f8f9ff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0;
            overflow: hidden;
            transition: var(--transition);
        }

        .subject-item:hover {
            border-color: #667eea;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
        }

        .subject-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.25rem;
            cursor: pointer;
            background: #f8f9ff;
            border: none;
            width: 100%;
            text-align: left;
            transition: var(--transition);
        }

        .subject-header:hover {
            background: #f0f4ff;
        }

        .subject-header.active {
            background: var(--primary-gradient);
            color: white;
        }

        .subject-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .subject-icon {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.875rem;
        }

        .subject-header.active .subject-icon {
            background: rgba(255, 255, 255, 0.2);
        }

        .subject-name {
            font-weight: 600;
            font-size: 0.95rem;
            margin: 0;
        }

        .chapter-count {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: #667eea;
            font-weight: 500;
        }

        .subject-header.active .chapter-count {
            color: rgba(255, 255, 255, 0.9);
        }

        .expand-icon {
            font-size: 0.8rem;
            transition: var(--transition);
        }

        .subject-header.active .expand-icon {
            transform: rotate(180deg);
            color: white;
        }

        .subject-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            background: white;
        }

        .subject-content.show {
            max-height: 500px;
            transition: max-height 0.3s ease-in;
        }

        .chapters-container {
            padding: 1rem 1.25rem;
        }

        .chapter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 0.75rem;
        }

        .chapter-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.75rem;
            border-left: 3px solid #667eea;
            transition: var(--transition);
        }

        .chapter-item:hover {
            background: white;
            border-color: #667eea;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .chapter-number {
            font-size: 0.75rem;
            font-weight: 600;
            color: #667eea;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .chapter-title {
            font-weight: 500;
            color: #2d3748;
            margin: 0;
            font-size: 0.85rem;
            line-height: 1.4;
        }

        .no-chapters {
            text-align: center;
            padding: 1.5rem;
            color: #718096;
            background: #f7fafc;
            border-radius: 8px;
            border: 1px dashed #cbd5e0;
            font-size: 0.85rem;
        }

        .no-chapters i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #cbd5e0;
        }

        @media (max-width: 768px) {
            .courses-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .course-header {
                padding: 1.25rem;
            }
            
            .course-content {
                padding: 1.25rem;
            }
            
            .chapter-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
        }

        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: #718096;
        }

        .no-results-icon {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 1rem;
        }

        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .search-status {
            margin-bottom: 1rem;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            font-weight: 500;
        }

        .clear-search {
            background: none;
            border: none;
            color: white;
            text-decoration: underline;
            cursor: pointer;
            font-weight: 600;
        }

        .clear-search:hover {
            color: #f0f0f0;
        }

        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .search-container {
                margin: -2rem 0.5rem 1rem 0.5rem;
                padding: 1.5rem;
            }
            
            .course-content {
                padding: 1.5rem;
            }
            
            .chapter-grid {
                grid-template-columns: 1fr;
            }
            
            .refresh-btn {
                margin-left: 0;
                margin-top: 0.5rem;
                width: 100%;
            }
            
            .btn-group-mobile {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn-group-mobile button {
                width: 100%;
            }
        }

        @media (min-width: 769px) {
            .btn-group-mobile {
                display: flex;
                flex-direction: row;
                align-items: end;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header Section -->
        <div class="header-section">
            <div class="container">
                <div class="header-content text-center">
                    <h1 class="page-title">
                        <i class="fas fa-graduation-cap me-3"></i>
                        Course Overview
                    </h1>
                    <p class="page-subtitle">Comprehensive view of all courses, subjects, and chapters</p>
                </div>
            </div>
        </div>

        <div class="container">
            <!-- Search Container -->
            <div class="search-container">
                <form method="get" class="search-form">
                    <div class="row align-items-end">
                        <div class="col-lg-8">
                            <div class="position-relative">
                                <i class="fas fa-search search-icon"></i>
                                <input 
                                    type="text" 
                                    name="search" 
                                    class="form-control search-input" 
                                    placeholder="Search courses, subjects, or chapters..." 
                                    value="<?= htmlspecialchars($search) ?>"
                                    autocomplete="off"
                                >
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="btn-group-mobile">
                                <button type="submit" class="btn search-btn">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn refresh-btn" title="Show All Courses">
                                    <i class="fas fa-sync-alt me-2"></i>Show All
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
                
                <?php if ($search !== ''): ?>
                    
                <?php endif; ?>
            </div>

            <!-- Statistics Row -->
            <?php 
            $totalCourses = count($overview);
            $totalSubjects = 0;
            $totalChapters = 0;
            foreach ($overview as $course) {
                $totalSubjects += count($course['subjects']);
                foreach ($course['subjects'] as $subject) {
                    $totalChapters += count($subject['chapters']);
                }
            }
            ?>
            <div class="row stats-row">
                <div class="col-md-4 mb-3">
                    <div class="stat-card fade-in">
                        <div class="stat-icon stat-courses">
                            <i class="fas fa-book"></i>
                        </div>
                        <h3 class="stat-number"><?= $totalCourses ?></h3>
                        <p class="stat-label"><?= $search !== '' ? 'Found' : 'Total' ?> Courses</p>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                        <div class="stat-icon stat-subjects">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <h3 class="stat-number"><?= $totalSubjects ?></h3>
                        <p class="stat-label"><?= $search !== '' ? 'Found' : 'Total' ?> Subjects</p>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                        <div class="stat-icon stat-chapters">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h3 class="stat-number"><?= $totalChapters ?></h3>
                        <p class="stat-label"><?= $search !== '' ? 'Found' : 'Total' ?> Chapters</p>
                    </div>
                </div>
            </div>

            <!-- Course Results -->
            <?php if (empty($overview)): ?>
                <div class="no-results fade-in">
                    <div class="no-results-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h4>No Results Found</h4>
                    <p>No courses, subjects, or chapters match your search term "<?= htmlspecialchars($search) ?>".</p>
                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn refresh-btn mt-3">
                        <i class="fas fa-sync-alt me-2"></i>View All Courses
                    </a>
                </div>
            <?php else: ?>
                <div class="courses-grid">
                    <?php foreach ($overview as $course_id => $course): ?>
                        <div class="course-card fade-in">
                            <div class="course-header">
                                
                                
                                <h3 class="course-title"><?= htmlspecialchars($course['course_name']) ?></h3>
                                
                                <div class="course-badges">
                                    <span class="course-badge">
                                        <i class="fas fa-layer-group me-1"></i>
                                        Class <?= htmlspecialchars($course['class_level']) ?>
                                    </span>
                                    <span class="course-badge">
                                        <i class="fas fa-stream me-1"></i>
                                        <?= htmlspecialchars($course['stream']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="course-content">
                                <div class="subjects-list">
                                    <?php foreach ($course['subjects'] as $subject_id => $subject): ?>
                                        <div class="subject-item">
                                            <button class="subject-header" type="button" onclick="toggleSubject(this, '<?= $course_id . '-' . $subject_id ?>')">
                                                <div class="subject-info">
                                                    <div class="subject-icon">
                                                        <i class="fas fa-book-open"></i>
                                                    </div>
                                                    <h6 class="subject-name"><?= htmlspecialchars($subject['subject_name']) ?></h6>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="chapter-count">
                                                        <i class="fas fa-file-alt"></i>
                                                        <?= count($subject['chapters']) ?> chapters
                                                    </span>
                                                    <i class="fas fa-chevron-down expand-icon"></i>
                                                </div>
                                            </button>
                                            <div class="subject-content" id="content-<?= $course_id . '-' . $subject_id ?>">
                                                <div class="chapters-container">
                                                    <?php if (empty($subject['chapters'])): ?>
                                                        <div class="no-chapters">
                                                            <i class="fas fa-inbox"></i>
                                                            <p class="m-0">No chapters available yet</p>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="chapter-grid">
                                                            <?php foreach ($subject['chapters'] as $chapter): ?>
                                                                <div class="chapter-item">
                                                                    <div class="chapter-number">
                                                                        Chapter <?= htmlspecialchars($chapter['chapter_number']) ?>
                                                                    </div>
                                                                    <h6 class="chapter-title">
                                                                        <?= htmlspecialchars($chapter['chapter_title']) ?>
                                                                    </h6>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth scrolling and enhanced interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth scroll for internal links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });

            // Auto-focus search input
            const searchInput = document.querySelector('.search-input');
            if (searchInput && !searchInput.value) {
                searchInput.focus();
            }

            // Add loading state to search form
            const searchForm = document.querySelector('.search-form');
            const searchBtn = document.querySelector('.search-btn');
            
            searchForm.addEventListener('submit', function() {
                searchBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
                searchBtn.disabled = true;
            });

            // Add loading state to refresh button
            document.querySelectorAll('.refresh-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
                });
            });

            // Add stagger animation to course cards
            const courseCards = document.querySelectorAll('.course-card');
            courseCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + K to focus search
                if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
                
                // Escape to clear search
                if (e.key === 'Escape' && searchInput === document.activeElement) {
                    if (searchInput.value) {
                        searchInput.value = '';
                    } else {
                        searchInput.blur();
                    }
                }
            });
        });

        // Toggle subject content
        function toggleSubject(button, contentId) {
            const content = document.getElementById('content-' + contentId);
            const isActive = button.classList.contains('active');
            
            // Close all other open subjects in the same course
            const allHeaders = button.closest('.course-card').querySelectorAll('.subject-header');
            const allContents = button.closest('.course-card').querySelectorAll('.subject-content');
            
            allHeaders.forEach(header => header.classList.remove('active'));
            allContents.forEach(content => content.classList.remove('show'));
            
            // Toggle current subject
            if (!isActive) {
                button.classList.add('active');
                content.classList.add('show');
            }
        }
    </script>
</body>
</html>