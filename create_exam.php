<?php
require_once '../Databaseconnection.php';
session_start();

// Check if teacher is logged in
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access");
}

$teacher_id = $_SESSION['user_id'];
$message = "";

// Handle exam creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $subject_id = $_POST['subject_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration = $_POST['duration'];
    $total_marks = $_POST['total_marks'];

    $sql = "INSERT INTO exams (course_id, subject_id, teacher_id, title, description, duration_minutes, total_marks) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $course_id, $subject_id, $teacher_id, $title, $description, $duration, $total_marks);

    if ($stmt->execute()) {
        $exam_id = $stmt->insert_id;
        header("Location: add_questions.php?exam_id=" . $exam_id);
        exit;
    } else {
        $message = "Error: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Exam - Education Management System</title>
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
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
            --sidebar-collapsed-width: 80px;
        }



        /* ==================== MAIN CONTENT STYLES ==================== */
        .main-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease;
            min-height: 100vh;
            padding: 2rem;
        }

        .main-container.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        .page-header {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
        }

        .page-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-subtitle {
            color: var(--secondary-color);
            font-size: 1.1rem;
            font-weight: 400;
        }

        .form-card {
            background: white;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border: 2px solid var(--border-color);
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .form-control::placeholder {
            color: #9ca3af;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .input-group-text {
            background: var(--light-bg);
            border: 2px solid var(--border-color);
            border-right: none;
            color: var(--secondary-color);
            border-radius: 10px 0 0 10px;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 10px;
            padding: 0.875rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px 0 rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, var(--primary-dark), #1e40af);
        }

        .btn-secondary {
            background: #6b7280;
            border: none;
            border-radius: 10px;
            padding: 0.875rem 2rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }

        .alert {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            margin-bottom: 2rem;
            font-weight: 500;
            box-shadow: var(--card-shadow);
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .required::after {
            content: " *";
            color: var(--danger-color);
        }

        .help-text {
            font-size: 0.875rem;
            color: var(--secondary-color);
            margin-top: 0.25rem;
        }

        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .loading-spinner {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
        }

        /* ==================== MOBILE STYLES ==================== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-container {
                margin-left: 0;
                padding: 1rem;
            }

            .main-container.expanded {
                margin-left: 0;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
            
            .page-header, .form-card {
                padding: 1.5rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }

            .mobile-menu-btn {
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 1001;
                background: var(--primary-color);
                color: white;
                border: none;
                width: 50px;
                height: 50px;
                border-radius: 10px;
                font-size: 1.2rem;
                box-shadow: var(--card-shadow);
            }
        }

        @media (min-width: 769px) {
            .mobile-menu-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    <button class="mobile-menu-btn" onclick="toggleMobileSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    
    
    <div class="main-container" id="mainContent">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-file-alt"></i>
                Create New Exam
            </h1>
            <p class="page-subtitle">Set up a new examination with course details, timing, and marking scheme</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" id="examForm">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-graduation-cap"></i>
                        Course & Subject Selection
                    </h3>
                    
                    <div class="form-row">
                        <div class="mb-3">
                            <label class="form-label required">Select Course</label>
                            <select name="course_id" class="form-select" required id="courseSelect">
                                <option value="">-- Choose a Course --</option>
                                <?php
                                $sql = "SELECT c.course_id, c.course_name 
                                        FROM courses c 
                                        JOIN course_teachers ct ON c.course_id = ct.course_id 
                                        WHERE ct.teacher_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("s", $teacher_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                while ($row = $result->fetch_assoc()) {
                                    echo "<option value='{$row['course_id']}'>{$row['course_name']}</option>";
                                }
                                ?>
                            </select>
                            <div class="help-text">Select the course for which this exam will be conducted</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required">Select Subject</label>
                            <select name="subject_id" class="form-select" required id="subjectSelect">
                                <option value="">-- Choose a Subject --</option>
                                <?php
                                $sql = "SELECT cs.subject_id, s.subject_name 
                                        FROM course_subject cs
                                        JOIN subjects s ON cs.subject_id = s.subject_id
                                        JOIN course_teachers ct ON cs.course_id = ct.course_id AND cs.subject_id = ct.subject_id
                                        WHERE ct.teacher_id = ?";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("s", $teacher_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                while ($row = $result->fetch_assoc()) {
                                    echo "<option value='{$row['subject_id']}'>{$row['subject_name']}</option>";
                                }
                                ?>
                            </select>
                            <div class="help-text">Choose the specific subject for the examination</div>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-info-circle"></i>
                        Exam Information
                    </h3>
                    
                    <div class="mb-3">
                        <label class="form-label required">Exam Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g., Mid-Term Examination - Mathematics">
                        <div class="help-text">Enter a descriptive title for the examination</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Provide additional details about the exam, instructions, or topics covered..."></textarea>
                        <div class="help-text">Optional: Add any additional information or instructions for students</div>
                    </div>
                </div>

                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-clock"></i>
                        Exam Configuration
                    </h3>
                    
                    <div class="form-row">
                        <div class="mb-3">
                            <label class="form-label required">Duration</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-clock"></i>
                                </span>
                                <input type="number" name="duration" class="form-control" required min="1" max="300" placeholder="90">
                                <span class="input-group-text">minutes</span>
                            </div>
                            <div class="help-text">Set the time limit for completing the exam</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required">Total Marks</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-star"></i>
                                </span>
                                <input type="number" name="total_marks" class="form-control" required min="1" max="1000" placeholder="100">
                                <span class="input-group-text">marks</span>
                            </div>
                            <div class="help-text">Specify the maximum marks for this examination</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-3 justify-content-end">
                    <button type="button" class="btn btn-secondary">
                        <i class="fas fa-times me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-plus me-2"></i>Create Exam
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <div>Creating exam...</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('examForm').addEventListener('submit', function() {
            document.getElementById('loadingOverlay').style.display = 'flex';
            document.getElementById('submitBtn').disabled = true;
        });

        // Add some basic form validation feedback
        document.querySelectorAll('input[required], select[required]').forEach(function(field) {
            field.addEventListener('blur', function() {
                if (!this.value.trim()) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                }
            });
        });

        // Mobile sidebar toggle function
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('mobile-open');
        }
    </script>
</body>
</html>