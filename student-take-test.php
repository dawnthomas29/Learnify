<?php 
session_start(); 
require_once 'Databaseconnection.php';  

if (!isset($_SESSION['user_id'])) {     
    die("No user logged in."); 
}  

$student_id = $_SESSION['user_id']; 

// Fetch enrolled courses 
$sql = "SELECT course_id FROM enrollments WHERE user_id = ?"; 
$stmt = $conn->prepare($sql); 
$stmt->bind_param("s", $student_id); 
$stmt->execute(); 
$result = $stmt->get_result();  

$courses = []; 
while ($row = $result->fetch_assoc()) {     
    $courses[] = $row['course_id']; 
}  

if (empty($courses)) {     
    die("You are not enrolled in any course."); 
}  

// Fetch exams for these courses 
$course_ids = implode(",", array_map('intval', $courses)); 
$sqlExams = "SELECT * FROM exams WHERE course_id IN ($course_ids)"; 
$exams = $conn->query($sqlExams); 
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8" />     
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Student Exam Dashboard</title>     
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --danger-gradient: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.1);
            --hover-shadow: 0 20px 40px rgba(0,0,0,0.15);
            --border-radius: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: #2d3748;
            margin-left: 250px; /* Account for sidebar width */
        }

        @media (max-width: 992px) {
            body {
                margin-left: 0; /* Remove margin on mobile when sidebar collapses */
            }
        }

        .dashboard-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            margin-left: -250px; /* Extend to full width */
            padding-left: calc(250px + 2rem); /* Add padding to account for sidebar */
        }

        @media (max-width: 992px) {
            .dashboard-header {
                margin-left: 0;
                padding-left: 2rem;
            }
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="25" cy="75" r="1" fill="%23ffffff" opacity="0.05"/><circle cx="75" cy="25" r="1" fill="%23ffffff" opacity="0.05"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        }

        .dashboard-title {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .dashboard-subtitle {
            font-weight: 300;
            font-size: 1.2rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .exam-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .exam-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            position: relative;
        }

        .exam-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--hover-shadow);
        }

        .exam-card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            position: relative;
        }

        .exam-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a202c;
            margin-bottom: 0.5rem;
            line-height: 1.4;
        }

        .exam-description {
            color: #4a5568;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .exam-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 0;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            font-size: 0.875rem;
        }

        .meta-icon {
            width: 16px;
            height: 16px;
            opacity: 0.7;
        }

        .exam-card-body {
            padding: 1.5rem;
        }

        .exam-status {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .status-available {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-completed {
            background: linear-gradient(135deg, #cce7ff 0%, #b8daff 100%);
            color: #004085;
            border: 1px solid #b8daff;
        }

        .btn-modern {
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            min-width: 140px;
            justify-content: center;
        }

        .btn-primary-modern {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .btn-secondary-modern {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e0 100%);
            color: #4a5568;
        }

        .btn-secondary-modern:hover {
            background: linear-gradient(135deg, #cbd5e0 0%, #a0aec0 100%);
            color: #2d3748;
            text-decoration: none;
        }

        .btn-disabled {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            color: #a0aec0;
            cursor: not-allowed;
            opacity: 0.7;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .main-content {
            padding: 0 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
        }

        .empty-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            opacity: 0.3;
        }

        .empty-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: #718096;
            font-size: 1rem;
            line-height: 1.6;
        }

        .back-button {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1000;
            border-radius: 50px;
            box-shadow: var(--card-shadow);
        }

        .stats-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 1.5rem 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            display: block;
        }

        .stat-label {
            color: #4a5568;
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0; /* Remove margin on mobile */
            }
            
            .dashboard-header {
                margin-left: 0;
                padding-left: 2rem;
            }
            
            .main-content {
                padding: 0 1rem;
            }
            
            .dashboard-title {
                font-size: 2rem;
            }
            
            .exam-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .stats-bar {
                padding: 1rem;
            }
            
            .stat-item {
                flex: 1;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .back-button {
                bottom: 1rem;
                right: 1rem;
            }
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

        .card-hover-effect {
            position: relative;
            overflow: hidden;
        }

        .card-hover-effect::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .card-hover-effect:hover::before {
            left: 100%;
        }
    </style>
</head> 
<body> 
    <?php include 'student_sidebar.php'; ?> 
    
    <div class="dashboard-header">
        <div class="container">
            <h1 class="dashboard-title">
                <i class="fas fa-clipboard-list me-3"></i>
                Exam Dashboard
            </h1>
            <p class="dashboard-subtitle">Take your exams and track your progress</p>
        </div>
    </div>

    <div class="container py-4 main-content">
        <?php 
        $totalExams = $exams->num_rows;
        $attendedCount = 0;
        $availableCount = 0;
        
        // Reset the result pointer to count attended exams
        $exams->data_seek(0);
        while ($exam = $exams->fetch_assoc()) {
            $sqlCheck = "SELECT 1 FROM student_responses WHERE exam_id = ? AND student_id = ? LIMIT 1";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->bind_param("is", $exam['exam_id'], $student_id);
            $stmtCheck->execute();
            $resultCheck = $stmtCheck->get_result();
            
            if ($resultCheck->num_rows > 0) {
                $attendedCount++;
            } else {
                $availableCount++;
            }
        }
        
        // Reset again for display
        $exams->data_seek(0);
        ?>

        <?php if ($totalExams > 0): ?>
            <div class="stats-bar fade-in">
                <div class="stat-item">
                    <span class="stat-number"><?= $totalExams ?></span>
                    <span class="stat-label">Total Exams</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $availableCount ?></span>
                    <span class="stat-label">Available</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $attendedCount ?></span>
                    <span class="stat-label">Completed</span>
                </div>
            </div>

            <div class="exam-grid">
                <?php while ($exam = $exams->fetch_assoc()): ?>
                    <?php
                    // Check if the student already attended this exam
                    $sqlCheck = "SELECT 1 FROM student_responses WHERE exam_id = ? AND student_id = ? LIMIT 1";
                    $stmtCheck = $conn->prepare($sqlCheck);
                    $stmtCheck->bind_param("is", $exam['exam_id'], $student_id);
                    $stmtCheck->execute();
                    $resultCheck = $stmtCheck->get_result();
                    $attended = $resultCheck->num_rows > 0;
                    ?>
                    
                    <div class="exam-card card-hover-effect fade-in">
                        <div class="exam-card-header">
                            <h5 class="exam-title"><?= htmlspecialchars($exam['title']) ?></h5>
                            <p class="exam-description"><?= htmlspecialchars($exam['description']) ?></p>
                            
                            <div class="exam-meta">
                                <div class="meta-item">
                                    <i class="fas fa-clock meta-icon"></i>
                                    <span><?= $exam['duration_minutes'] ?> minutes</span>
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-star meta-icon"></i>
                                    <span><?= $exam['total_marks'] ?> marks</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="exam-card-body">
                            <?php if ($attended): ?>
                                <div class="exam-status status-completed">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Completed</span>
                                </div>
                                <button class="btn-modern btn-disabled" disabled>
                                    <i class="fas fa-check"></i>
                                    Already Attended
                                </button>
                            <?php else: ?>
                                <div class="exam-status status-available">
                                    <i class="fas fa-play-circle"></i>
                                    <span>Available</span>
                                </div>
                                <a href="attend_exam.php?exam_id=<?= $exam['exam_id'] ?>" class="btn-modern btn-primary-modern">
                                    <i class="fas fa-pencil-alt"></i>
                                    Take Exam
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state fade-in">
                <div class="empty-icon">
                    <i class="fas fa-clipboard-list" style="font-size: 4rem; color: #cbd5e0;"></i>
                </div>
                <h3 class="empty-title">No Exams Available</h3>
                <p class="empty-text">There are no exams available for your enrolled courses at the moment.<br>Check back later or contact your instructor.</p>
            </div>
        <?php endif; ?>
    </div>

    <a href="student_dashboard.php" class="btn-modern btn-secondary-modern back-button">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth scrolling and enhanced interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Smooth reveal animation for cards
            const cards = document.querySelectorAll('.exam-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Add click ripple effect
            const buttons = document.querySelectorAll('.btn-modern');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });

            // Parallax effect for header
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const header = document.querySelector('.dashboard-header');
                if (header) {
                    header.style.transform = `translateY(${scrolled * 0.5}px)`;
                }
            });
        });
    </script>

    <style>
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.6);
            transform: scale(0);
            animation: rippleEffect 0.6s linear;
            pointer-events: none;
        }

        @keyframes rippleEffect {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    </style>
</body> 
</html>