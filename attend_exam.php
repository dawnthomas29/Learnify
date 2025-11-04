<?php 
session_start(); 
require_once 'Databaseconnection.php';  

// Check if user is logged in and is a student 
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {     
    die("Unauthorized access."); 
}  

$student_id = $_SESSION['user_id'];  

// Check if exam_id is provided 
if (!isset($_GET['exam_id']) || empty($_GET['exam_id'])) {     
    die("Exam ID not provided."); 
}  

$exam_id = intval($_GET['exam_id']);  

// Fetch exam details 
$sql = "SELECT * FROM exams WHERE exam_id = ?"; 
$stmt = $conn->prepare($sql); 
if (!$stmt) {     
    die("Prepare failed: " . $conn->error); 
} 
$stmt->bind_param("i", $exam_id); 
$stmt->execute(); 
$result = $stmt->get_result();  

if ($result->num_rows === 0) {     
    die("Exam not found."); 
}  

$exam = $result->fetch_assoc();  
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />     
    <title>Take Exam - <?= htmlspecialchars($exam['title']) ?></title>     
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --danger-gradient: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            --card-shadow: 0 20px 40px rgba(0,0,0,0.1);
            --hover-shadow: 0 30px 60px rgba(0,0,0,0.15);
            --border-radius: 20px;
            --glassmorphism: rgba(255, 255, 255, 0.25);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #2d3748;
            margin-left: 250px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated background particles */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(10px) rotate(-1deg); }
        }

        .main-container {
            position: relative;
            z-index: 1;
            padding: 2rem;
            max-width: 1000px;
            margin: 0 auto;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .exam-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            width: 100%;
            max-width: 700px;
            position: relative;
            animation: slideInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .exam-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .exam-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            animation: drift 30s linear infinite;
        }

        @keyframes drift {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }

        .exam-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .exam-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .exam-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
            position: relative;
            z-index: 1;
        }

        .exam-body {
            padding: 2.5rem;
        }

        .exam-description {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border-left: 4px solid #667eea;
            border-radius: 0 12px 12px 0;
            padding: 1.5rem;
            margin-bottom: 2rem;
            font-size: 1rem;
            line-height: 1.6;
            color: #4a5568;
            position: relative;
        }

        .exam-description::before {
            content: '"';
            position: absolute;
            top: -10px;
            left: 10px;
            font-size: 3rem;
            color: #667eea;
            opacity: 0.3;
            font-family: Georgia, serif;
        }

        .exam-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .detail-card {
            background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .detail-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .detail-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.1), transparent);
            transition: left 0.5s;
        }

        .detail-card:hover::before {
            left: 100%;
        }

        .detail-icon {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 0.5rem;
            display: block;
        }

        .detail-label {
            font-size: 0.875rem;
            color: #718096;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2d3748;
        }

        .action-section {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            position: relative;
            margin-top: 2rem;
        }

        .warning-notice {
            background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
            border: 1px solid #feb2b2;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            position: relative;
        }

        .warning-notice::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 1rem;
            left: 1rem;
            color: #e53e3e;
            font-size: 1.2rem;
        }

        .warning-text {
            margin-left: 2rem;
            color: #742a2a;
            font-size: 0.9rem;
            line-height: 1.5;
            font-weight: 500;
        }

        .btn-modern {
            border: none;
            border-radius: 50px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 1.1rem;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .btn-start {
            background: var(--success-gradient);
            color: white;
            box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
            margin-right: 1rem;
        }

        .btn-start:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(79, 172, 254, 0.4);
            color: white;
        }

        .btn-start::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-start:hover::before {
            left: 100%;
        }

        .btn-back {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e0 100%);
            color: #4a5568;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .btn-back:hover {
            background: linear-gradient(135deg, #cbd5e0 0%, #a0aec0 100%);
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            color: #2d3748;
            text-decoration: none;
        }

        .pulse-animation {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .instructions {
            background: linear-gradient(135deg, #ebf8ff 0%, #bee3f8 100%);
            border: 1px solid #90cdf4;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .instructions-title {
            color: #2b6cb0;
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .instructions-list {
            color: #2c5282;
            font-size: 0.9rem;
            line-height: 1.6;
        }

        .instructions-list li {
            margin-bottom: 0.5rem;
        }

        @media (max-width: 992px) {
            body {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }
            
            .exam-header {
                padding: 2rem 1.5rem;
            }
            
            .exam-title {
                font-size: 1.5rem;
            }
            
            .exam-body {
                padding: 1.5rem;
            }
            
            .exam-details {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .btn-modern {
                width: 100%;
                margin: 0.5rem 0;
            }
            
            .action-section {
                padding: 1.5rem;
            }
        }

        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: floatShape 15s linear infinite;
        }

        .shape:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 60px;
            height: 60px;
            top: 70%;
            left: 80%;
            animation-delay: -5s;
        }

        .shape:nth-child(3) {
            width: 40px;
            height: 40px;
            top: 40%;
            left: 70%;
            animation-delay: -10s;
        }

        @keyframes floatShape {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.3;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.6;
            }
        }
    </style>
</head> 
<body>         
    <?php include 'student_sidebar.php'; ?>

    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>
 
    <div class="main-container">
        <div class="exam-card">
            <div class="exam-header">
                <div class="exam-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <h1 class="exam-title"><?= htmlspecialchars($exam['title']) ?></h1>
                <p class="exam-subtitle">Ready to begin your examination</p>
            </div>

            <div class="exam-body">
                <?php if (!empty($exam['description'])): ?>
                <div class="exam-description">
                    <?= htmlspecialchars($exam['description']) ?>
                </div>
                <?php endif; ?>

                <div class="exam-details">
                    <div class="detail-card">
                        <i class="fas fa-clock detail-icon"></i>
                        <div class="detail-label">Duration</div>
                        <div class="detail-value"><?= htmlspecialchars($exam['duration_minutes']) ?> mins</div>
                    </div>
                    
                    <div class="detail-card">
                        <i class="fas fa-star detail-icon"></i>
                        <div class="detail-label">Total Marks</div>
                        <div class="detail-value"><?= htmlspecialchars($exam['total_marks']) ?> marks</div>
                    </div>
                </div>

                <div class="instructions">
                    <div class="instructions-title">
                        <i class="fas fa-info-circle"></i>
                        Important Instructions
                    </div>
                    <ul class="instructions-list">
                        <li>Ensure you have a stable internet connection throughout the exam</li>
                        <li>Once started, the timer cannot be paused or reset</li>
                        <li>Save your answers frequently to avoid losing progress</li>
                        <li>Submit your exam before the time runs out</li>
                        <li>Do not refresh or close the browser window during the exam</li>
                    </ul>
                </div>

                <div class="warning-notice">
                    <div class="warning-text">
                        <strong>Notice:</strong> This exam can only be attempted once. Make sure you're ready before starting.
                    </div>
                </div>

                <div class="action-section">
                    <form method="post" action="submit_exam.php" style="display: inline;">
                        <input type="hidden" name="exam_id" value="<?= $exam['exam_id'] ?>">
                        <button type="submit" class="btn-modern btn-start pulse-animation">
                            <i class="fas fa-play"></i>
                            Start Exam
                        </button>
                    </form>
                    
                    <a href="student_exam_dashboard.php" class="btn-modern btn-back">
                        <i class="fas fa-arrow-left"></i>
                        Back to Exams
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add confirmation dialog for exam start
            const startForm = document.querySelector('form[action="submit_exam.php"]');
            const startButton = startForm.querySelector('button[type="submit"]');
            
            startForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Create custom confirmation modal
                const modal = document.createElement('div');
                modal.innerHTML = `
                    <div class="modal fade" id="confirmModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content" style="border: none; border-radius: 20px; overflow: hidden;">
                                <div class="modal-header" style="background: var(--warning-gradient); color: white; border: none;">
                                    <h5 class="modal-title">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Confirm Exam Start
                                    </h5>
                                </div>
                                <div class="modal-body text-center" style="padding: 2rem;">
                                    <div style="font-size: 3rem; color: #f56565; margin-bottom: 1rem;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <h6 style="color: #2d3748; margin-bottom: 1rem;">Are you ready to start the exam?</h6>
                                    <p style="color: #666; font-size: 0.9rem; line-height: 1.6;">
                                        Once you click "Yes, Start Exam", the timer will begin and you cannot pause or restart the exam. 
                                        Make sure you have enough time and a stable internet connection.
                                    </p>
                                </div>
                                <div class="modal-footer justify-content-center" style="border: none; padding: 1rem 2rem 2rem;">
                                    <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal" style="border-radius: 50px; padding: 0.75rem 1.5rem;">
                                        <i class="fas fa-times me-1"></i> Cancel
                                    </button>
                                    <button type="button" class="btn btn-success confirm-start" style="border-radius: 50px; padding: 0.75rem 1.5rem; background: var(--success-gradient); border: none;">
                                        <i class="fas fa-play me-1"></i> Yes, Start Exam
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
                confirmModal.show();
                
                // Handle confirmation
                modal.querySelector('.confirm-start').addEventListener('click', function() {
                    confirmModal.hide();
                    
                    // Show loading state
                    startButton.innerHTML = `
                        <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                        Starting Exam...
                    `;
                    startButton.disabled = true;
                    
                    setTimeout(() => {
                        startForm.submit();
                    }, 1000);
                });
                
                // Clean up modal after it's hidden
                modal.querySelector('#confirmModal').addEventListener('hidden.bs.modal', function() {
                    document.body.removeChild(modal);
                });
            });

            // Add subtle hover effects
            const detailCards = document.querySelectorAll('.detail-card');
            detailCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            // Animate exam card on load
            const examCard = document.querySelector('.exam-card');
            setTimeout(() => {
                examCard.style.transform = 'translateY(0) scale(1)';
                examCard.style.opacity = '1';
            }, 300);
        });

        // Add typing effect to subtitle
        function typeWriter(element, text, speed = 50) {
            let i = 0;
            element.innerHTML = '';
            
            function type() {
                if (i < text.length) {
                    element.innerHTML += text.charAt(i);
                    i++;
                    setTimeout(type, speed);
                }
            }
            type();
        }

        // Initialize typing effect
        window.addEventListener('load', () => {
            const subtitle = document.querySelector('.exam-subtitle');
            const originalText = subtitle.textContent;
            setTimeout(() => {
                typeWriter(subtitle, originalText, 80);
            }, 1000);
        });
    </script>
</body> 
</html>