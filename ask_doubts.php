<?php
session_start();
require_once 'Databaseconnection.php';

// Only students can access
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {
    die("Unauthorized access.");
}

$student_id = $_SESSION['user_id'];
$msg = "";
$show_message = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $subject_id = $_POST['subject_id'];
    $question = trim($_POST['doubt']);

    if ($course_id && $subject_id && $question) {
        // Fetch teacher assigned to this course-subject
        $teacher_id = null;
        $teacher_stmt = $conn->prepare("
            SELECT teacher_id 
            FROM course_teachers 
            WHERE course_id = ? AND subject_id = ?
            LIMIT 1
        ");
        $teacher_stmt->bind_param("ss", $course_id, $subject_id);
        $teacher_stmt->execute();
        $teacher_stmt->bind_result($teacher_id);
        $teacher_stmt->fetch();
        $teacher_stmt->close();

        // Insert into doubts table
        $stmt = $conn->prepare("
            INSERT INTO doubts (student_id, course_id, subject_id, teacher_id, question, status)
            VALUES (?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("sssss", $student_id, $course_id, $subject_id, $teacher_id, $question);
        if ($stmt->execute()) {
            $msg = "✅ Your doubt has been submitted successfully!";
            $show_message = true;
        }
        $stmt->close();
    }
}

// Fetch courses for this student
$course_stmt = $conn->prepare("
    SELECT c.course_id, c.course_name 
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    WHERE e.user_id = ?
");
$course_stmt->bind_param("s", $student_id);
$course_stmt->execute();
$course_result = $course_stmt->get_result();

$all_data = [];
while ($course = $course_result->fetch_assoc()) {
    $cid = $course['course_id'];

    // Fetch subjects and their teachers for this course
    $sub_stmt = $conn->prepare("
        SELECT cs.subject_id, s.subject_name, u.user_id AS teacher_id, u.name AS teacher_name
        FROM course_subject cs
        JOIN subjects s ON cs.subject_id = s.subject_id
        LEFT JOIN course_teachers ct ON cs.course_id = ct.course_id AND cs.subject_id = ct.subject_id
        LEFT JOIN users u ON ct.teacher_id = u.user_id
        WHERE cs.course_id = ?
    ");
    $sub_stmt->bind_param("s", $cid);
    $sub_stmt->execute();
    $sub_res = $sub_stmt->get_result();

    $subjects = [];
    while ($sub = $sub_res->fetch_assoc()) {
        $subjects[$sub['subject_id']] = [
            'subject_name' => $sub['subject_name'],
            'teacher_name' => $sub['teacher_name'] ?? 'N/A',
            'teacher_id' => $sub['teacher_id'] ?? null
        ];
    }
    $all_data[$cid] = [
        'course_name' => $course['course_name'],
        'subjects' => $subjects
    ];
    $sub_stmt->close();
}
$course_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ask Doubt - Learnify</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 3rem;
            animation: fadeInUp 1s ease;
        }

        .page-title {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #ffffff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            animation: slideUp 0.8s ease;
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .form-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2.5rem;
        }

        .form-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .form-title {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }

        .form-group {
            margin-bottom: 2rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 0.8rem;
            font-size: 1rem;
        }

        .form-control {
            width: 100%;
            padding: 1.2rem 1.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            background: white;
            transform: translateY(-2px);
        }

        .form-control:hover {
            border-color: #cbd5e0;
        }

        .form-control[readonly] {
            background: rgba(247, 250, 252, 0.8);
            color: #4a5568;
            cursor: not-allowed;
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%23667eea' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 12px;
            padding-right: 3rem;
        }

        .textarea-control {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }

        .teacher-info {
            background: rgba(102, 126, 234, 0.1);
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 16px;
            padding: 1.2rem 1.5rem;
            color: #4a5568;
            font-weight: 500;
            position: relative;
        }

        .teacher-info::before {
            content: '👨‍🏫';
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
        }

        .teacher-info input {
            background: transparent;
            border: none;
            padding-left: 2rem;
            width: 100%;
            color: inherit;
            font-weight: inherit;
        }

        .submit-btn {
            width: 100%;
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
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
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 6s ease-in-out infinite;
        }

        .shape-1 {
            width: 80px;
            height: 80px;
            top: 10%;
            right: 10%;
            animation-delay: 0s;
        }

        .shape-2 {
            width: 120px;
            height: 120px;
            bottom: 20%;
            left: 5%;
            animation-delay: 2s;
        }

        .shape-3 {
            width: 60px;
            height: 60px;
            top: 60%;
            right: 20%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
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

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .form-container {
                padding: 2rem;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Loading animation */
        .loading {
            display: none;
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .form-control.error {
            border-color: #e53e3e;
            box-shadow: 0 0 0 4px rgba(229, 62, 62, 0.1);
        }

        .char-counter {
            text-align: right;
            font-size: 0.85rem;
            color: #718096;
            margin-top: 0.5rem;
        }
    </style>
    <script>
        const allData = <?php echo json_encode($all_data); ?>;
        
        function updateSubjects() {
            const courseSelect = document.getElementById('course_id');
            const subjectSelect = document.getElementById('subject_id');
            const teacherDisplay = document.getElementById('teacher_name');

            subjectSelect.innerHTML = '<option value="">-- Select Subject --</option>';
            teacherDisplay.value = '';

            const cid = courseSelect.value;
            if(cid in allData){
                const subjects = allData[cid]['subjects'];
                for(const sid in subjects){
                    const opt = document.createElement('option');
                    opt.value = sid;
                    opt.text = subjects[sid]['subject_name'];
                    opt.setAttribute('data-teacher', subjects[sid]['teacher_name']);
                    subjectSelect.appendChild(opt);
                }
                // Add smooth animation to subject dropdown
                subjectSelect.style.opacity = '0';
                subjectSelect.style.transform = 'translateY(10px)';
                setTimeout(() => {
                    subjectSelect.style.transition = 'all 0.3s ease';
                    subjectSelect.style.opacity = '1';
                    subjectSelect.style.transform = 'translateY(0)';
                }, 100);
            }
        }

        function updateTeacher() {
            const subjectSelect = document.getElementById('subject_id');
            const teacherDisplay = document.getElementById('teacher_name');
            const selected = subjectSelect.selectedOptions[0];
            if(selected){
                teacherDisplay.value = selected.getAttribute('data-teacher') || 'N/A';
                // Add animation to teacher field
                teacherDisplay.parentElement.style.animation = 'bounceIn 0.5s ease';
            } else {
                teacherDisplay.value = '';
            }
        }

        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('.submit-btn');
            const textarea = document.querySelector('textarea[name="doubt"]');
            
            // Add character counter to textarea
            const charCounter = document.createElement('div');
            charCounter.className = 'char-counter';
            textarea.parentNode.appendChild(charCounter);
            
            textarea.addEventListener('input', function() {
                const length = this.value.length;
                charCounter.textContent = `${length} characters`;
                charCounter.style.color = length > 500 ? '#e53e3e' : '#718096';
            });
            
            // Form submission with loading state
            form.addEventListener('submit', function(e) {
                const loading = document.createElement('span');
                loading.className = 'loading';
                loading.style.display = 'inline-block';
                
                submitBtn.appendChild(loading);
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.7';
            });
            
            // Add focus animations to form controls
            document.querySelectorAll('.form-control').forEach(control => {
                control.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-2px)';
                });
                
                control.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
                });
            });
        });
        document.getElementById('submitDoubt').addEventListener('click', function() {
    const course_id = document.getElementById('course_id').value;
    const subject_id = document.getElementById('subject_id').value;
    const doubt = document.getElementById('doubt').value.trim();
    const feedback = document.getElementById('feedbackMessage');

    if (!course_id || !subject_id || !doubt) {
        feedback.style.color = 'red';
        feedback.textContent = "❌ Please fill all fields!";
        return;
    }

    // Prepare data to send
    const formData = new FormData();
    formData.append('course_id', course_id);
    formData.append('subject_id', subject_id);
    formData.append('doubt', doubt);

    // Send AJAX request
    fetch('ask_doubts.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        feedback.style.color = 'green';
        feedback.textContent = "✅ Submitted Successfully!";
        // Clear fields if needed
        document.getElementById('doubt').value = '';
        document.getElementById('course_id').value = '';
        document.getElementById('subject_id').innerHTML = '<option value="">-- Select Subject --</option>';
        document.getElementById('teacher_name').value = '';
    })
    .catch(err => {
        feedback.style.color = 'red';
        feedback.textContent = "❌ Submission failed! Try again.";
        console.error(err);
    });
});

    </script>
</head>
<body>
       <?php include 'student_sidebar.php'; ?>
    
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Ask Your Doubt</h1>
            <p class="page-subtitle">Get personalized help from your course teachers</p>
        </div>

        <div class="form-container">
            <div class="form-header">
                <div class="form-icon">❓</div>
                <h2 class="form-title">Submit Your Question</h2>
            </div>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="course_id">📚 Select Course *</label>
                        <select name="course_id" id="course_id" class="form-control" onchange="updateSubjects()" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach($all_data as $cid => $cdata): ?>
                                <option value="<?php echo $cid; ?>"><?php echo htmlspecialchars($cdata['course_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="subject_id">📖 Select Subject *</label>
                        <select name="subject_id" id="subject_id" class="form-control" onchange="updateTeacher()" required>
                            <option value="">-- Select Subject --</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="teacher_name">👨‍🏫 Assigned Teacher</label>
                    <div class="teacher-info">
                        <input type="text" id="teacher_name" readonly>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="doubt">✍️ Your Question *</label>
                    <textarea name="doubt" id="doubt" class="form-control textarea-control" 
                              placeholder="Describe your doubt in detail. Be specific about what you're struggling with..." 
                              required></textarea>
                </div>

                <button type="submit" class="submit-btn">
                    🚀 Submit Your Doubt
                </button>
            </form>
        </div>
    </div>
</body>
</html>