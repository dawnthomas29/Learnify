<?php
session_start();
require '../Databaseconnection.php';

$teacher_id = $_SESSION['user_id'] ?? '';
if (!$teacher_id || strpos($teacher_id, 'TR') !== 0) {
    die("Access denied.");
}

// Fetch teacher details
$teacherQuery = $conn->query("SELECT name FROM users WHERE user_id = '$teacher_id'");
$teacher = $teacherQuery->fetch_assoc();
$teacher_name = $teacher['name'] ?? 'Teacher';

// Fetch all subjects
$subjects = $conn->query("SELECT subject_id, subject_name FROM subjects ORDER BY subject_name");

// Handle form submission
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subject_id']) && is_array($_POST['subject_id'])) {
    $inserted = 0;
    $duplicates = 0;
    
    foreach ($_POST['subject_id'] as $subject_id) {
        // Check if already exists
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM teacher_preferences WHERE teacher_id = ? AND subject_id = ?");
        $checkStmt->bind_param("ss", $teacher_id, $subject_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $exists = $result->fetch_assoc()['count'] > 0;
        
        if (!$exists) {
            $stmt = $conn->prepare("INSERT INTO teacher_preferences (teacher_id, subject_id) VALUES (?, ?)");
            $stmt->bind_param("ss", $teacher_id, $subject_id);
            if ($stmt->execute()) $inserted++;
        } else {
            $duplicates++;
        }
    }
    
    if ($inserted > 0) {
        $message = "$inserted subject preference(s) added successfully!";
    }
    if ($duplicates > 0) {
        $error = "$duplicates subject(s) were already in your preferences.";
    }
}

// Handle removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_subject'])) {
    $remove_subject = $_POST['remove_subject'];
    $stmt = $conn->prepare("DELETE FROM teacher_preferences WHERE teacher_id = ? AND subject_id = ?");
    $stmt->bind_param("ss", $teacher_id, $remove_subject);
    if ($stmt->execute()) {
        $message = "Subject preference removed successfully!";
    }
}

// Fetch current preferences
$currentPrefs = [];
$prefResult = $conn->query("SELECT s.subject_id, s.subject_name 
                           FROM teacher_preferences tp 
                           JOIN subjects s ON tp.subject_id = s.subject_id 
                           WHERE tp.teacher_id = '$teacher_id'
                           ORDER BY s.subject_name");
while ($pref = $prefResult->fetch_assoc()) {
    $currentPrefs[] = $pref;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Preferences - Learnify</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #667eea 50%, #f093fb 75%, #f5576c 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            padding: 20px;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .header-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header-card h1 {
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
        }

        .teacher-icon {
            font-size: 48px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
        }

        .welcome-text {
            color: #64748b;
            font-size: 18px;
            font-weight: 500;
        }

        .teacher-name {
            color: #1e293b;
            font-weight: 700;
        }

        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 3px solid #f1f5f9;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 12px;
            font-size: 16px;
        }

        .multi-select-container {
            position: relative;
        }

        .multi-select {
            width: 100%;
            min-height: 200px;
            padding: 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .multi-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .multi-select option {
            padding: 12px;
            border-radius: 8px;
            margin: 2px 0;
            background: white;
            color: #374151;
            font-weight: 500;
        }

        .multi-select option:hover {
            background: #f3f4f6;
        }

        .multi-select option:checked {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .helper-text {
            font-size: 14px;
            color: #6b7280;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn {
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(16, 185, 129, 0.4);
        }

        .btn-remove {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 8px 16px;
            font-size: 12px;
            min-width: auto;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-remove:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.4);
        }

        .preferences-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .preference-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px;
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(248,250,252,0.9) 100%);
            border: 2px solid rgba(226, 232, 240, 0.8);
            border-radius: 12px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
        }

        .preference-item:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.15);
        }

        .preference-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .subject-code {
            font-weight: 700;
            color: #1e293b;
            font-size: 16px;
        }

        .subject-name {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(5, 150, 105, 0.1));
            border: 2px solid rgba(16, 185, 129, 0.3);
            color: #065f46;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.1));
            border: 2px solid rgba(239, 68, 68, 0.3);
            color: #991b1b;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .btn.loading .loading-spinner {
            display: block;
        }

        .btn.loading .btn-text {
            display: none;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 12px;
            }

            .main-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .header-card {
                padding: 24px;
            }

            .header-card h1 {
                font-size: 32px;
                flex-direction: column;
                gap: 8px;
            }

            .card {
                padding: 20px;
            }

            .preference-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .btn-remove {
                align-self: flex-end;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header Section -->
        <div class="header-section">
            <div class="header-card">
                <h1>
                    <span class="teacher-icon">👨‍🏫</span>
                    Subject Preferences
                </h1>
                <p class="welcome-text">
                    Welcome back, <span class="teacher-name"><?= htmlspecialchars($teacher_name) ?></span>! 
                    Manage your teaching subject preferences below.
                </p>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-success">
                <span style="font-size: 20px;">✅</span>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <span style="font-size: 20px;">⚠️</span>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Add Preferences Card -->
            <div class="card">
                <div class="card-title">
                    <span>➕</span>
                    Add New Preferences
                </div>

                <form method="post" id="preferencesForm">
                    <div class="form-group">
                        <label>
                            📚 Select Subjects to Teach
                        </label>
                        <div class="multi-select-container">
                            <select name="subject_id[]" multiple class="multi-select" required>
                                <?php 
                                $subjects->data_seek(0); // Reset result pointer
                                while ($row = $subjects->fetch_assoc()): 
                                    // Check if already selected
                                    $isSelected = false;
                                    foreach ($currentPrefs as $pref) {
                                        if ($pref['subject_id'] === $row['subject_id']) {
                                            $isSelected = true;
                                            break;
                                        }
                                    }
                                ?>
                                    <option value="<?= htmlspecialchars($row['subject_id']) ?>" <?= $isSelected ? 'disabled style="color: #9ca3af; font-style: italic;"' : '' ?>>
                                        <?= htmlspecialchars($row['subject_id']) ?> - <?= htmlspecialchars($row['subject_name']) ?>
                                        <?= $isSelected ? ' (Already Added)' : '' ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="helper-text">
                            <span>💡</span>
                            Hold Ctrl (Windows) or Cmd (Mac) to select multiple subjects
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <span class="btn-text">
                            <span>✨</span> Add Selected Preferences
                        </span>
                        <div class="loading-spinner"></div>
                    </button>
                </form>
            </div>

            <!-- Current Preferences Card -->
            <div class="card">
                <div class="card-title">
                    <span>📋</span>
                    Your Current Preferences (<?= count($currentPrefs) ?>)
                </div>

                <div class="preferences-list">
                    <?php if (empty($currentPrefs)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📚</div>
                            <h3 style="color: #6b7280; margin-bottom: 8px;">No preferences yet</h3>
                            <p style="color: #9ca3af;">Add your first subject preference to get started!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($currentPrefs as $pref): ?>
                            <div class="preference-item">
                                <div class="preference-info">
                                    <div class="subject-code"><?= htmlspecialchars($pref['subject_id']) ?></div>
                                    <div class="subject-name"><?= htmlspecialchars($pref['subject_name']) ?></div>
                                </div>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to remove this preference?')">
                                    <input type="hidden" name="remove_subject" value="<?= htmlspecialchars($pref['subject_id']) ?>">
                                    <button type="submit" class="btn btn-remove">
                                        <span>🗑️</span> Remove
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form submission loading state
        document.getElementById('preferencesForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.classList.add('loading');
            btn.disabled = true;
        });

        // Multi-select enhancement
        const multiSelect = document.querySelector('.multi-select');
        
        multiSelect.addEventListener('change', function() {
            const selectedCount = this.selectedOptions.length;
            const helperText = document.querySelector('.helper-text');
            
            if (selectedCount > 0) {
                helperText.innerHTML = `<span>✅</span> ${selectedCount} subject(s) selected`;
                helperText.style.color = '#059669';
            } else {
                helperText.innerHTML = `<span>💡</span> Hold Ctrl (Windows) or Cmd (Mac) to select multiple subjects`;
                helperText.style.color = '#6b7280';
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Smooth scroll and focus enhancement
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('focus') === 'preferences') {
                document.querySelector('.preferences-list').scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        });
    </script>
</body>
</html>