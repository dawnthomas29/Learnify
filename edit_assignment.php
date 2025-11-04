<?php
session_start();
require '../Databaseconnection.php';
if (!isset($_SESSION['user_id'])) die("Unauthorized access");
$teacher_id = $_SESSION['user_id'];
$id = intval($_GET['id']);
// Fetch existing assignment
$stmt = $conn->prepare("SELECT * FROM assignments WHERE assignment_id = ? AND teacher_id = ?");
$stmt->bind_param("is", $id, $teacher_id);
$stmt->execute();
$assignment = $stmt->get_result()->fetch_assoc();
if (!$assignment) die("Assignment not found.");
// Handle update
if (isset($_POST['update'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $stmt = $conn->prepare("UPDATE assignments SET title=?, description=?, due_date=? WHERE assignment_id=? AND teacher_id=?");
    $stmt->bind_param("sssii", $title, $description, $due_date, $id, $teacher_id);
    $stmt->execute();
    header("Location: teacher_assignments.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Assignment - Learning Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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

        .container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding: 2rem;
            margin-left: 280px; /* Adjust based on sidebar width */
            transition: margin-left 0.3s ease;
            width: calc(100% - 280px);
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4a5568;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title i {
            color: #667eea;
        }

        .breadcrumb {
            color: #718096;
            font-size: 1rem;
        }

        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .breadcrumb a:hover {
            color: #764ba2;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);

        }

        .form-group {
            margin-bottom: 2rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: #667eea;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: rgba(255, 255, 255, 1);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        .btn-container {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2.5rem;
        }

        .btn {
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-align: center;
            min-width: 150px;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.9);
            color: #4a5568;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 1);
            border-color: #cbd5e0;
            transform: translateY(-1px);
        }

        .assignment-info {
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid #667eea;
        }

        .assignment-info h3 {
            color: #4a5568;
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .assignment-info p {
            color: #718096;
            font-size: 0.95rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        /* Sidebar adjustment styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-left: 0;
                width: 100%;
            }

            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                padding: 1rem;
            }

            .page-header {
                padding: 1.5rem;
            }

            .page-title {
                font-size: 2rem;
            }

            .form-container {
                padding: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .btn-container {
                flex-direction: column;
            }
        }

        /* Animation for form appearance */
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

        .form-container {
            animation: slideInUp 0.6s ease-out;
        }

        .page-header {
            animation: slideInUp 0.4s ease-out;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php include 'teacher_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-edit"></i>
                    Edit Assignment
                </h1>
                <div class="breadcrumb">
                    <a href="teacher_assignments.php"><i class="fas fa-tasks"></i> Assignments</a>
                    <i class="fas fa-chevron-right" style="margin: 0 0.5rem; color: #cbd5e0;"></i>
                    <span>Edit Assignment</span>
                </div>
            </div>

            <div class="form-container">
                <div class="assignment-info">
                    <h3><i class="fas fa-info-circle"></i> Assignment Information</h3>
                    <p>Update the details below to modify this assignment. All fields marked with an asterisk (*) are required.</p>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="title">
                            <i class="fas fa-heading"></i>
                            Assignment Title *
                        </label>
                        <input 
                            type="text" 
                            id="title"
                            name="title" 
                            class="form-input"
                            value="<?= htmlspecialchars($assignment['title']) ?>" 
                            required
                            placeholder="Enter assignment title"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">
                            <i class="fas fa-align-left"></i>
                            Description
                        </label>
                        <textarea 
                            id="description"
                            name="description" 
                            class="form-textarea"
                            placeholder="Provide detailed instructions for the assignment..."
                        ><?= htmlspecialchars($assignment['description']) ?></textarea>
                    </div>

                                    <div class="form-group">
                    <label class="form-label" for="due_date">
                        <i class="fas fa-calendar-alt"></i>
                        Due Date *
                    </label>
                    <input 
                        type="date" 
                        id="due_date"
                        name="due_date" 
                        class="form-input"
                        value="<?= $assignment['due_date'] ?>" 
                        required
                        min="<?= date('Y-m-d'); ?>" <!-- today as minimum -->
                    >
                </div>


                    <div class="btn-container">
                        <button type="submit" name="update" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Update Assignment
                        </button>
                        <a href="teacher_assignments.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Add some interactive enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Form validation feedback
            const inputs = document.querySelectorAll('.form-input, .form-textarea');
            
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.hasAttribute('required') && !this.value.trim()) {
                        this.style.borderColor = '#e53e3e';
                        this.style.boxShadow = '0 0 0 3px rgba(229, 62, 62, 0.1)';
                    } else {
                        this.style.borderColor = '#38a169';
                        this.style.boxShadow = '0 0 0 3px rgba(56, 161, 105, 0.1)';
                    }
                });

                input.addEventListener('focus', function() {
                    this.style.borderColor = '#667eea';
                    this.style.boxShadow = '0 0 0 3px rgba(102, 126, 234, 0.1)';
                });
            });

            // Auto-resize textarea
            const textarea = document.querySelector('.form-textarea');
            if (textarea) {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = Math.max(this.scrollHeight, 120) + 'px';
                });
            }

            // Confirm before leaving if form has changes
            let formChanged = false;
            const form = document.querySelector('form');
            const originalData = new FormData(form);
            
            inputs.forEach(input => {
                input.addEventListener('input', () => formChanged = true);
            });

            window.addEventListener('beforeunload', function(e) {
                if (formChanged) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            form.addEventListener('submit', () => formChanged = false);
        });
    </script>
</body>
</html>