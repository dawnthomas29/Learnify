<?php 
session_start();

require 'Databaseconnection.php';

// Check if buy button was clicked and handle login redirect
if (isset($_GET['buy']) && $_GET['buy'] == '1') {
    if (!isset($_SESSION['user_id'])) {
        // Store the current URL to redirect back after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit();
    } else {
        // User is logged in, redirect to course details page
        $course_id = $_GET['course_id'] ?? '';
        if ($course_id) {
            header("Location: course_details.php?course_id=" . urlencode($course_id));
            exit();
        }
    }
}

$stream = $_GET['stream'] ?? '';
$sort = $_GET['sort'] ?? 'course_name';

// Allow sorting only by certain fields to prevent SQL injection
$allowedSorts = ['course_name', 'class_level'];
$orderBy = in_array($sort, $allowedSorts) ? $sort : 'course_name';

// Prepare query
if ($stream && $stream !== 'All Streams') {
    $query = "SELECT * FROM courses WHERE stream = ? ORDER BY $orderBy ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $stream);
} else {
    $query = "SELECT * FROM courses ORDER BY $orderBy ASC";
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - Learning Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            line-height: 1.6;
            color: #334155;
        }

        .container {
            max-width: 100%;
            margin: 0;
            padding: 0;
        }

        .header {
            background: white;
            border-radius: 0;
            padding: 32px 48px;
            margin-bottom: 32px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
            border: none;
            width: 100%;
        }

        .content-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
        }

        .header-left {
            flex: 1;
        }

        .header-controls {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-shrink: 0;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: #f1f5f9;
            color: #475569;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            border: 1px solid #e2e8f0;
        }

        .back-btn:hover {
            background: #e2e8f0;
            color: #334155;
            border-color: #cbd5e1;
        }

        .sort-form {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sort-label {
            font-weight: 500;
            color: #64748b;
            font-size: 14px;
            white-space: nowrap;
        }

        .sort-select {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 14px;
            font-weight: 500;
            background: white;
            color: #374151;
            cursor: pointer;
            transition: all 0.2s ease;
            min-width: 160px;
        }

        .sort-select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .page-title {
            font-size: 2.25rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            letter-spacing: -0.025em;
        }

        .page-subtitle {
            color: #64748b;
            font-size: 1.125rem;
            margin-bottom: 0;
            font-weight: 400;
        }

        .stats-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
        }

        .stats-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        .course-count {
            color: #1e293b;
            font-weight: 600;
        }

        .view-toggle {
            display: flex;
            background: #f1f5f9;
            border-radius: 8px;
            padding: 2px;
        }

        .view-btn {
            padding: 6px 12px;
            border: none;
            background: transparent;
            color: #64748b;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .view-btn.active {
            background: white;
            color: #1e293b;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
        }

        .course-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            position: relative;
        }

        .course-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1), 0 2px 4px rgba(0, 0, 0, 0.06);
            border-color: #cbd5e1;
        }

        .course-image {
            position: relative;
            overflow: hidden;
            height: 200px;
            background: #f8fafc;
        }

        .course-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .course-card:hover .course-image img {
            transform: scale(1.02);
        }

        .course-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(4px);
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .course-content {
            padding: 24px;
        }

        .course-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .course-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        .meta-item i {
            color: #3b82f6;
            font-size: 14px;
            width: 16px;
        }

        .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #059669;
            margin-bottom: 20px;
            display: flex;
            align-items: baseline;
            gap: 4px;
        }

        .price-currency {
            font-size: 1.125rem;
            color: #64748b;
            font-weight: 500;
        }

        .course-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            flex: 1;
            padding: 12px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            cursor: pointer;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #f8fafc;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            color: #475569;
            border-color: #cbd5e1;
        }

        .no-courses {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
        }

        .no-courses i {
            font-size: 3rem;
            color: #cbd5e1;
            margin-bottom: 16px;
        }

        .no-courses h3 {
            font-size: 1.5rem;
            color: #1e293b;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .no-courses p {
            color: #64748b;
            font-size: 1rem;
            max-width: 500px;
            margin: 0 auto;
        }

        /* Login prompt modal styles */
        .login-prompt {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            display: none;
        }

        .login-prompt-content {
            background: white;
            padding: 32px;
            border-radius: 12px;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .login-prompt h3 {
            color: #1e293b;
            margin-bottom: 16px;
            font-size: 1.5rem;
        }

        .login-prompt p {
            color: #64748b;
            margin-bottom: 24px;
        }

        .login-prompt-buttons {
            display: flex;
            gap: 12px;
        }

        @media (max-width: 1024px) {
            .courses-grid {
                grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 16px;
            }

            .header {
                padding: 24px 20px;
            }

            .header-top {
                flex-direction: column;
                gap: 16px;
                align-items: stretch;
            }

            .header-controls {
                justify-content: space-between;
            }

            .sort-form {
                flex: 1;
                justify-content: flex-end;
            }

            .page-title {
                font-size: 1.875rem;
            }

            .courses-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .stats-container {
                flex-direction: column;
                gap: 16px;
                align-items: stretch;
            }

            .view-toggle {
                align-self: flex-end;
            }
        }

        @media (max-width: 480px) {
            .header-controls {
                flex-direction: column;
                gap: 12px;
            }

            .sort-form {
                width: 100%;
                justify-content: flex-start;
            }

            .sort-select {
                min-width: auto;
                flex: 1;
            }

            .course-content {
                padding: 20px;
            }

            .login-prompt-content {
                margin: 20px;
                padding: 24px;
            }

            .login-prompt-buttons {
                flex-direction: column;
            }
        }

        /* Loading animation */
        .course-card {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.5s ease forwards;
        }

        .course-card:nth-child(1) { animation-delay: 0.1s; }
        .course-card:nth-child(2) { animation-delay: 0.2s; }
        .course-card:nth-child(3) { animation-delay: 0.3s; }
        .course-card:nth-child(4) { animation-delay: 0.4s; }
        .course-card:nth-child(5) { animation-delay: 0.5s; }
        .course-card:nth-child(6) { animation-delay: 0.6s; }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-top">
                <div class="header-left">
                    <h1 class="page-title">
                        <?= ($stream && $stream !== 'All Streams') ? htmlspecialchars($stream) . " Courses" : "Course Catalog" ?>
                    </h1>
                    <p class="page-subtitle">
                        <?= ($stream && $stream !== 'All Streams') ? "Browse " . htmlspecialchars($stream) . " courses" : "Explore our comprehensive course library" ?>
                    </p>
                </div>
                
                <div class="header-controls">
                    <form method="get" class="sort-form">
                        <input type="hidden" name="stream" value="<?= htmlspecialchars($stream) ?>">
                        <label for="sort" class="sort-label">Sort by:</label>
                        <select name="sort" id="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="course_name" <?= $sort == 'course_name' ? 'selected' : '' ?>>Course Name</option>
                            <option value="class_level" <?= $sort == 'class_level' ? 'selected' : '' ?>>Class Level</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if ($result->num_rows > 0): ?>
                <div class="stats-container">
                    <div class="stats-info">
                        <i class="fas fa-book"></i>
                        <span class="course-count"><?= $result->num_rows ?></span>
                        <span>courses available</span>
                    </div>
                    <div class="view-toggle">
                        <button class="view-btn active">
                            <i class="fas fa-th-large"></i>
                        </button>
                        <button class="view-btn">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="content-wrapper">
            <?php if ($result->num_rows > 0): ?>
                <div class="courses-grid">
                    <?php while ($course = $result->fetch_assoc()): ?>
                        <div class="course-card">
                            <div class="course-image">
                                <?php 
                                $imagePath = !empty($course['image']) ? 'uploads/' . $course['image'] : 'default.jpg';
                                ?>
                                <img src="<?= $imagePath ?>" 
                                     alt="<?= htmlspecialchars($course['course_name']) ?>"
                                     onerror="this.src='default.jpg'; this.onerror=null;">
                                <div class="course-badge">Class <?= htmlspecialchars($course['class_level']) ?></div>
                            </div>
                            
                            <div class="course-content">
                                <h4 class="course-title"><?= htmlspecialchars($course['course_name']) ?></h4>
                                
                                <div class="course-meta">
                                    <div class="meta-item">
                                        <i class="fas fa-graduation-cap"></i>
                                        <span>Class <?= htmlspecialchars($course['class_level']) ?></span>
                                    </div>
                                    <?php if (isset($course['duration'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span><?= htmlspecialchars($course['duration']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (isset($course['level'])): ?>
                                        <div class="meta-item">
                                            <i class="fas fa-signal"></i>
                                            <span><?= htmlspecialchars($course['level']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="price">
                                    <span class="price-currency">₹</span><?= number_format($course['price']) ?>
                                </div>
                                
                                <div class="course-actions">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <!-- User is logged in, go directly to course details -->
                                        <a href="course_details.php?course_id=<?= urlencode($course['course_id']) ?>" class="btn btn-primary">
                                            <i class="fas fa-shopping-cart"></i> Buy Now
                                        </a>
                                    <?php else: ?>
                                        <!-- User not logged in, trigger login check -->
                                        <a href="?course_id=<?= urlencode($course['course_id']) ?>&buy=1" class="btn btn-primary">
                                            <i class="fas fa-shopping-cart"></i> Buy Now
                                        </a>
                                    <?php endif; ?>

                                    <a href="#" class="btn btn-secondary">
                                        <i class="fas fa-bookmark"></i>
                                        Save
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-courses">
                    <i class="fas fa-search"></i>
                    <h3>No Courses Found</h3>
                    <p>We couldn't find any courses matching your criteria. Please try selecting a different stream or check back later for new course additions.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Login Prompt Modal -->
    <div class="login-prompt" id="loginPrompt">
        <div class="login-prompt-content">
            <i class="fas fa-lock" style="font-size: 2rem; color: #3b82f6; margin-bottom: 16px;"></i>
            <h3>Login Required</h3>
            <p>Please log in to purchase this course and access all our learning materials.</p>
            <div class="login-prompt-buttons">
                <a href="login.php" class="btn btn-primary" style="flex: 1;">Login</a>
                <button onclick="closeLoginPrompt()" class="btn btn-secondary" style="flex: 1;">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // View toggle functionality
            const viewBtns = document.querySelectorAll('.view-btn');
            const coursesGrid = document.querySelector('.courses-grid');
            
            viewBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    viewBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    if (this.querySelector('.fa-list')) {
                        coursesGrid.style.gridTemplateColumns = '1fr';
                    } else {
                        coursesGrid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(380px, 1fr))';
                    }
                });
            });

            // Enhanced hover effects
            document.querySelectorAll('.course-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Smooth form submission feedback
            const sortSelect = document.getElementById('sort');
            if (sortSelect) {
                sortSelect.addEventListener('change', function() {
                    this.style.opacity = '0.7';
                    this.disabled = true;
                    
                    setTimeout(() => {
                        this.form.submit();
                    }, 200);
                });
            }
        });

        // Login prompt functions
        function showLoginPrompt() {
            document.getElementById('loginPrompt').style.display = 'flex';
        }

        function closeLoginPrompt() {
            document.getElementById('loginPrompt').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('loginPrompt').addEventListener('click', function(e) {
            if (e.target === this) {
                closeLoginPrompt();
            }
        });
    </script>
</body>
</html>