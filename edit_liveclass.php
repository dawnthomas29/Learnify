<?php
include '../Databaseconnection.php';
session_start();

// Only teachers can access
if (!isset($_SESSION['user_id']) || strpos($_SESSION['user_id'], 'TR') !== 0) {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get class ID
if (!isset($_GET['class_id'])) {
    die("No class specified.");
}
$class_id = $_GET['class_id'];

// Fetch class details
$stmt = $conn->prepare("
    SELECT c.*, s.subject_name, co.course_name
    FROM classes c
    JOIN subjects s ON c.subject_id = s.subject_id
    LEFT JOIN courses co ON c.course_id = co.course_id
    WHERE c.class_id = ? AND c.teacher_id = ?
");
$stmt->bind_param("is", $class_id, $teacher_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Class not found or you do not have permission to edit this class.");
}

$class = $result->fetch_assoc();
$stmt->close();

// Message after update
$success_msg = "";

// Update class details
if (isset($_POST['update_class'])) {
    $class_name = $_POST['class_name'];
    list($course_id, $subject_id) = explode('|', $_POST['course_subject']);
    $due_date = date('Y-m-d H:i:s', strtotime($_POST['due_date'] . ' 23:59:59'));

    $update_stmt = $conn->prepare("
        UPDATE classes SET class_name=?, course_id=?, subject_id=?, due_date=? 
        WHERE class_id=? AND teacher_id=?
    ");
    $update_stmt->bind_param("ssssii", $class_name, $course_id, $subject_id, $due_date, $class_id, $teacher_id);
    $update_stmt->execute();
    $update_stmt->close();

    $success_msg = "Class updated successfully!";
}

// Fetch teacher's course-subject options
$cs_stmt = $conn->prepare("
    SELECT ct.course_id, ct.subject_id, c.course_name, s.subject_name
    FROM course_teachers ct
    JOIN courses c ON ct.course_id = c.course_id
    JOIN subjects s ON ct.subject_id = s.subject_id
    WHERE ct.teacher_id = ?
");
$cs_stmt->bind_param("s", $teacher_id);
$cs_stmt->execute();
$cs_result = $cs_stmt->get_result();

$course_subject_options = [];
while ($row = $cs_result->fetch_assoc()) {
    $course_subject_options[] = [
        'value' => $row['course_id'].'|'.$row['subject_id'],
        'label' => $row['course_name'].' - '.$row['subject_name']
    ];
}
$cs_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Class</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 20px;
    position: relative;
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('data:image/svg+xml,<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.05"><circle cx="30" cy="30" r="2"/></g></g></svg>');
    pointer-events: none;
    z-index: -1;
}

.container {
    max-width: 550px;
    margin: 2rem auto;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    box-shadow: 
        0 20px 25px -5px rgba(0, 0, 0, 0.1),
        0 10px 10px -5px rgba(0, 0, 0, 0.04),
        0 0 0 1px rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    overflow: hidden;
    animation: slideUp 0.6s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.header {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    padding: 2rem;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
}

.header::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 20px 20px;
    animation: float 10s infinite linear;
}

@keyframes float {
    0% { transform: translate(-50%, -50%) rotate(0deg); }
    100% { transform: translate(-50%, -50%) rotate(360deg); }
}

.header h1 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.header-icon {
    background: rgba(255, 255, 255, 0.2);
    padding: 12px;
    border-radius: 12px;
    backdrop-filter: blur(10px);
}

.form-container {
    padding: 2.5rem;
}

.success-msg {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 16px 20px;
    margin-bottom: 24px;
    border-radius: 16px;
    text-align: center;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3);
    animation: slideIn 0.5s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.form-group {
    margin-bottom: 24px;
    position: relative;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #374151;
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.input-wrapper {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 18px;
    z-index: 2;
}

.form-control {
    width: 100%;
    padding: 16px 16px 16px 50px;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    font-size: 16px;
    background: #fafbfc;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-family: inherit;
}

.form-control:focus {
    outline: none;
    border-color: #4f46e5;
    background: white;
    box-shadow: 
        0 0 0 4px rgba(79, 70, 229, 0.1),
        0 1px 3px 0 rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.form-control:focus + .input-icon {
    color: #4f46e5;
}

select.form-control {
    cursor: pointer;
    background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%239ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>');
    background-repeat: no-repeat;
    background-position: right 16px center;
    background-size: 20px;
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
}

.date-note {
    margin-top: 8px;
    font-size: 12px;
    color: #6b7280;
    display: flex;
    align-items: center;
    gap: 6px;
    background: #f3f4f6;
    padding: 8px 12px;
    border-radius: 8px;
    border-left: 3px solid #4f46e5;
}

.btn-primary {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    color: white;
    font-weight: 700;
    font-size: 16px;
    border: none;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.btn-primary:hover::before {
    left: 100%;
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 20px 25px -5px rgba(79, 70, 229, 0.4);
}

.btn-primary:active {
    transform: translateY(-1px);
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        margin: 1rem;
        border-radius: 20px;
    }
    
    .header {
        padding: 1.5rem;
    }
    
    .header h1 {
        font-size: 1.75rem;
        flex-direction: column;
        gap: 8px;
    }
    
    .form-container {
        padding: 1.5rem;
    }
    
    .form-control {
        padding: 14px 14px 14px 45px;
    }
    
    .input-icon {
        left: 14px;
        font-size: 16px;
    }
}

/* Loading Animation */
.btn-primary.loading {
    pointer-events: none;
}

.btn-primary.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 20px;
    height: 20px;
    margin: -10px 0 0 -10px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top: 2px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Focus states for accessibility */
.form-control:focus,
.btn-primary:focus {
    outline: 2px solid #4f46e5;
    outline-offset: 2px;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .container {
        border: 2px solid #000;
    }
    
    .form-control {
        border-color: #000;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>
</head>
<body>
<?php include 'teacher_sidebar.php'; ?>

<div class="container">
    <div class="header">
        <div class="header-icon">
            <i class="fas fa-edit"></i>
        </div>
        <h1>Edit Class</h1>
    </div>
    
    <div class="form-container">
        <?php if ($success_msg): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i>
                <?= $success_msg ?>
            </div>
        <?php endif; ?>

        <form method="post" id="editClassForm">
            <div class="form-group">
                <label for="class_name">Class Name</label>
                <div class="input-wrapper">
                    <i class="fas fa-graduation-cap input-icon"></i>
                    <input type="text" 
                           id="class_name" 
                           name="class_name" 
                           class="form-control"
                           value="<?= htmlspecialchars($class['class_name']) ?>" 
                           placeholder="Enter class name"
                           required>
                </div>
            </div>

            <div class="form-group">
                <label for="course_subject">Course & Subject</label>
                <div class="input-wrapper">
                    <i class="fas fa-book input-icon"></i>
                    <select id="course_subject" 
                            name="course_subject" 
                            class="form-control"
                            required>
                        <option value="">Select Course & Subject</option>
                        <?php foreach($course_subject_options as $option): ?>
                            <option value="<?= $option['value'] ?>" <?= ($option['value'] == $class['course_id'].'|'.$class['subject_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="due_date">Due Date</label>
                <div class="input-wrapper">
                    <i class="fas fa-calendar input-icon"></i>
                    <input type="date" 
                           id="due_date" 
                           name="due_date" 
                           class="form-control"
                           value="<?= date('Y-m-d', strtotime($class['due_date'])) ?>" 
                           required>
                </div>
                <div class="date-note">
                    <i class="fas fa-info-circle"></i>
                    Time will be set automatically to 11:59 PM
                </div>
            </div>

            <button type="submit" name="update_class" class="btn-primary" id="submitBtn">
                <i class="fas fa-save" style="margin-right: 8px;"></i>
                Update Class
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editClassForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Add loading state on form submission
    form.addEventListener('submit', function() {
        submitBtn.classList.add('loading');
        submitBtn.innerHTML = '';
    });
    
    // Add input validation and enhanced UX
    const inputs = document.querySelectorAll('.form-control');
    
    inputs.forEach(input => {
        // Add floating label effect
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.parentElement.classList.remove('focused');
            }
        });
        
        // Initialize focused state for pre-filled inputs
        if (input.value !== '') {
            input.parentElement.classList.add('focused');
        }
    });
    
    // Add form validation feedback
    form.addEventListener('input', function(e) {
        const target = e.target;
        if (target.checkValidity()) {
            target.style.borderColor = '#10b981';
        } else {
            target.style.borderColor = '#ef4444';
        }
    });
});
</script>

</body>
</html>