<?php
session_start();
require '../Databaseconnection.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];

if (isset($_POST['submit'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $subject_id = $_POST['subject_id'];
    $course_id = $_POST['course_id'];

    $stmt = $conn->prepare("INSERT INTO assignments (course_id, subject_id, teacher_id, title, description, due_date) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $course_id, $subject_id, $teacher_id, $title, $description, $due_date);
    $stmt->execute();

    header("Location: teacher_assignments.php");
    exit;
}

// Fetch courses + subjects for dropdowns
$courses = $conn->query("SELECT c.course_id, c.course_name, s.subject_id, s.subject_name
                         FROM course_teachers ct
                         JOIN course_subject cs ON ct.course_id = cs.course_id AND ct.subject_id = cs.subject_id
                         JOIN courses c ON c.course_id = cs.course_id
                         JOIN subjects s ON s.subject_id = cs.subject_id
                         WHERE ct.teacher_id = '$teacher_id'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Assignment - Education Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --light-bg: #f8fafc;
            --card-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #1a202c;
            line-height: 1.6;
            overflow-x: hidden;
            min-height: 100vh;
        }

        /* ==================== MAIN CONTENT STYLES ==================== */
        .main-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
            padding: 2.5rem;
            position: relative;
        }

        .main-container.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), #8b5cf6, #06b6d4);
        }

        .page-title {
            color: var(--primary-color);
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            text-shadow: 0 2px 4px rgba(37, 99, 235, 0.1);
        }

        .page-title i {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2.2rem;
        }

        .page-subtitle {
            color: var(--secondary-color);
            font-size: 1.2rem;
            font-weight: 500;
            margin: 0;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .form-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary-color), #8b5cf6);
        }

        .form-section {
            margin-bottom: 2.5rem;
            position: relative;
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 1.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: var(--primary-color);
        }

        .form-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.75rem;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 1rem 1.25rem;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
            background: rgba(255, 255, 255, 0.95);
            transform: translateY(-1px);
        }

        .form-control::placeholder {
            color: #9ca3af;
            font-weight: 400;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 140px;
            line-height: 1.7;
        }

        .input-group-text {
            background: linear-gradient(135deg, var(--light-bg), #ffffff);
            border: 2px solid var(--border-color);
            border-right: none;
            color: var(--secondary-color);
            border-radius: 12px 0 0 12px;
            padding: 1rem 1.25rem;
            font-weight: 500;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 700;
            font-size: 1.05rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, var(--primary-dark), #1e40af);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            border: none;
            border-radius: 12px;
            padding: 1rem 2.5rem;
            font-weight: 600;
            font-size: 1.05rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(107, 114, 128, 0.3);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(107, 114, 128, 0.4);
        }

        .required::after {
            content: " *";
            color: var(--danger-color);
            font-weight: 700;
        }

        .help-text {
            font-size: 0.9rem;
            color: var(--secondary-color);
            margin-top: 0.5rem;
            font-style: italic;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .help-text::before {
            content: "💡";
            font-size: 0.8rem;
        }

        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .loading-spinner {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            text-align: center;
            box-shadow: var(--card-shadow);
        }

        .success-message {
            position: fixed;
            top: 2rem;
            right: 2rem;
            background: linear-gradient(135deg, var(--success-color), #047857);
            color: white;
            padding: 1rem 2rem;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            z-index: 1000;
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }

        .success-message.show {
            transform: translateX(0);
        }

        /* Animation for form elements */
        .form-section {
            animation: slideInUp 0.6s ease-out;
        }

        .form-section:nth-child(2) { animation-delay: 0.1s; }
        .form-section:nth-child(3) { animation-delay: 0.2s; }
        .form-section:nth-child(4) { animation-delay: 0.3s; }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ==================== MOBILE STYLES ==================== */
        @media (max-width: 768px) {
            .main-container {
                margin-left: 0;
                padding: 1.5rem;
            }

            .main-container.expanded {
                margin-left: 0;
            }

            .page-header, .form-card {
                padding: 2rem;
            }
            
            .page-title {
                font-size: 2rem;
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }

            .form-control, .form-select, .input-group-text {
                padding: 0.875rem 1rem;
            }

            .btn-primary, .btn-secondary {
                padding: 1rem 2rem;
                width: 100%;
                margin-bottom: 1rem;
            }
        }

        @media (min-width: 769px) {
            .mobile-menu-btn {
                display: none;
            }
        }

        /* Floating action styles */
        .floating-actions {
            position: sticky;
            bottom: 2rem;
            z-index: 100;
            margin-top: 2rem;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(37, 99, 235, 0.3);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(37, 99, 235, 0.5);
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>

    <div class="main-container" id="mainContent">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-plus-circle"></i>
                Create New Assignment
            </h1>
            <p class="page-subtitle">Design engaging assignments to enhance your students' learning experience</p>
        </div>

        <div class="form-card">
            <form method="POST" id="assignmentForm">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-graduation-cap"></i>
                        Course & Subject Selection
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label required">
                            <i class="fas fa-book"></i>
                            Course & Subject
                        </label>
                        <select name="course_id" class="form-select" required id="courseSelect">
                            <option value="">-- Select Course & Subject --</option>
                            <?php while ($row = $courses->fetch_assoc()) { ?>
                                <option value="<?= $row['course_id'] ?>" data-subject="<?= $row['subject_id'] ?>">
                                    <?= htmlspecialchars($row['course_name']) ?> - <?= htmlspecialchars($row['subject_name']) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <input type="hidden" name="subject_id" id="subject_id">
                        <div class="help-text">Choose the course and subject for this assignment</div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-edit"></i>
                        Assignment Details
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label required">
                            <i class="fas fa-heading"></i>
                            Assignment Title
                        </label>
                        <input type="text" name="title" class="form-control" required 
                               placeholder="Enter a descriptive title for your assignment">
                        <div class="help-text">Create a clear, engaging title that reflects the assignment's purpose</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-align-left"></i>
                            Description & Instructions
                        </label>
                        <textarea name="description" class="form-control" rows="6" 
                                  placeholder="Provide detailed instructions, learning objectives, submission guidelines, and any additional information students need..."></textarea>
                        <div class="help-text">Include comprehensive instructions to help students succeed</div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-calendar-alt"></i>
                        Assignment Timeline
                    </h3>
                    
                    <div class="mb-4">
                        <label class="form-label required">
                            <i class="fas fa-clock"></i>
                            Due Date
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-calendar-check"></i>
                            </span>
                            <input type="date" name="due_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="help-text">Set a realistic deadline that allows adequate completion time</div>
                    </div>
                </div>

                <div class="floating-actions">
                    <div class="d-flex gap-3 justify-content-end">
                        <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" name="submit" class="btn btn-primary" id="submitBtn">
                            <i class="fas fa-rocket me-2"></i>Create Assignment
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
            <h5>Creating your assignment...</h5>
            <p class="text-muted">Please wait while we process your request</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto set subject_id from selected option
        document.querySelector('select[name="course_id"]').addEventListener('change', function() {
            let selected = this.options[this.selectedIndex];
            document.getElementById('subject_id').value = selected.getAttribute('data-subject');
        });
        
        // Trigger on load
        document.querySelector('select[name="course_id"]').dispatchEvent(new Event('change'));

    </script>
</body>
</html>