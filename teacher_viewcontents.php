<?php
session_start();
require '../Databaseconnection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


$teacher_id = $_SESSION['user_id'] ?? '';
if (!$teacher_id || strpos($teacher_id, 'TR') !== 0) {
    die("Access denied.");
}

$selected_subject_id = $_POST['subject_id'] ?? $_GET['subject_id'] ?? '';
$selected_chapter_id = $_POST['chapter_id'] ?? $_GET['chapter_id'] ?? '';
$edit_id = $_POST['edit_id'] ?? $_GET['edit_id'] ?? '';
$delete_id = $_POST['delete_id'] ?? '';

$success = false;
$error = "";

// DELETE CONTENT
if ($delete_id) {
    $stmt = $conn->prepare("SELECT file_path FROM chapter_contents WHERE content_id = ? AND uploaded_by = ?");
    $stmt->bind_param("ss", $delete_id, $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
        $del = $conn->prepare("DELETE FROM chapter_contents WHERE content_id = ?");
        $del->bind_param("s", $delete_id);
        $del->execute();
        $success = "Content deleted successfully!";
    }
}

// UPDATE CONTENT
if (isset($_POST['update_id'])) {
    $update_id = $_POST['update_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];

    if (!empty($_FILES['new_file']['name'])) {
        $allowed = ['pdf', 'docx', 'mp4', 'mov', 'avi'];
        $ext = strtolower(pathinfo($_FILES['new_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $stmt = $conn->prepare("SELECT file_path FROM chapter_contents WHERE content_id = ?");
            $stmt->bind_param("s", $update_id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                if (file_exists($row['file_path'])) {
                    unlink($row['file_path']);
                }
            }

            $newPath = '../uploads/' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['new_file']['tmp_name'], $newPath)) {
                $file_type = in_array($ext, ['mp4', 'mov', 'avi']) ? 'video' : 'document';
                $stmt = $conn->prepare("UPDATE chapter_contents SET title=?, description=?, file_path=?, file_type=? WHERE content_id=?");
                $stmt->bind_param("sssss", $title, $description, $newPath, $file_type, $update_id);
                $stmt->execute();
                $success = "Content updated successfully!";
            } else {
                $error = "File upload failed.";
            }
        } else {
            $error = "Invalid file type. Only PDF, DOCX, MP4, MOV, AVI allowed.";
        }
    } else {
        $stmt = $conn->prepare("UPDATE chapter_contents SET title=?, description=? WHERE content_id=?");
        $stmt->bind_param("sss", $title, $description, $update_id);
        $stmt->execute();
        $success = "Content updated successfully!";
    }

    if ($success || $error) {
        $edit_id = '';
    }
}

// FETCH TEACHER'S SUBJECTS
$subjects = [];
$stmt_subjects = $conn->prepare("
    SELECT DISTINCT s.subject_id, s.subject_name, c.course_name 
    FROM course_teachers ct
    JOIN subjects s ON ct.subject_id = s.subject_id
    JOIN courses c ON ct.course_id = c.course_id
    WHERE ct.teacher_id = ?
");
$stmt_subjects->bind_param("s", $teacher_id);
$stmt_subjects->execute();
$result_subjects = $stmt_subjects->get_result();
while ($row = $result_subjects->fetch_assoc()) {
    $subjects[] = $row;
}

// FETCH CHAPTERS IF SUBJECT SELECTED
$chapters = [];
if ($selected_subject_id) {
    $stmt_chapters = $conn->prepare("
        SELECT DISTINCT ch.chapter_id, ch.chapter_number, ch.chapter_title
        FROM chapters ch
        JOIN chapter_contents cc ON ch.chapter_id = cc.chapter_id
        WHERE cc.subject_id = ? AND cc.uploaded_by = ?
        ORDER BY ch.chapter_number ASC
    ");
    $stmt_chapters->bind_param("ss", $selected_subject_id, $teacher_id);
    $stmt_chapters->execute();
    $result_chapters = $stmt_chapters->get_result();
    while ($row = $result_chapters->fetch_assoc()) {
        $chapters[] = $row;
    }
}

// FETCH CONTENT IF BOTH SUBJECT AND CHAPTER SELECTED
$contentData = [];
$selectedSubjectInfo = null;
$selectedChapterInfo = null;

if ($selected_subject_id && $selected_chapter_id) {
    // ✅ FIXED: Get subject info using course_subject linking
    $stmt_sub_info = $conn->prepare("
        SELECT s.subject_name, c.course_name
        FROM subjects s
        JOIN course_subject cs ON s.subject_id = cs.subject_id
        JOIN courses c ON cs.course_id = c.course_id
        WHERE s.subject_id = ?
    ");
    $stmt_sub_info->bind_param("s", $selected_subject_id);
    $stmt_sub_info->execute();
    $selectedSubjectInfo = $stmt_sub_info->get_result()->fetch_assoc();

    // Get chapter info
    $stmt_ch_info = $conn->prepare("
        SELECT chapter_number, chapter_title
        FROM chapters
        WHERE chapter_id = ?
    ");
    $stmt_ch_info->bind_param("s", $selected_chapter_id);
    $stmt_ch_info->execute();
    $selectedChapterInfo = $stmt_ch_info->get_result()->fetch_assoc();

    // Get content
    $stmt = $conn->prepare("
        SELECT cc.*, ch.chapter_number, c.course_name, s.subject_name, ch.chapter_title
        FROM chapter_contents cc
        JOIN chapters ch ON cc.chapter_id = ch.chapter_id
        JOIN courses c ON cc.course_id = c.course_id
        JOIN subjects s ON cc.subject_id = s.subject_id
        WHERE cc.subject_id = ? AND cc.chapter_id = ? AND cc.uploaded_by = ?
        ORDER BY cc.uploaded_at DESC
    ");
    $sql = "
    SELECT cc.*, ch.chapter_number, c.course_name, s.subject_name, ch.chapter_title
    FROM chapter_contents cc
    JOIN chapters ch ON cc.chapter_id = ch.chapter_id
    JOIN courses c ON cc.course_id = c.course_id
    JOIN subjects s ON cc.subject_id = s.subject_id
    WHERE cc.subject_id = ? AND cc.chapter_id = ? AND cc.uploaded_by = ?
    ORDER BY cc.uploaded_at DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

    $stmt->bind_param("sss", $selected_subject_id, $selected_chapter_id, $teacher_id);
    $stmt->execute();
    $result_content = $stmt->get_result();
    while ($row = $result_content->fetch_assoc()) {
        $contentData[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - Learnify</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            transition: all 0.3s ease;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo i {
            font-size: 2rem;
            color: #fbbf24;
        }

        .toggle-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 8px;
            border-radius: 4px;
            transition: background 0.3s ease;
        }

        .toggle-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-menu {
            list-style: none;
            padding: 20px 0;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #fbbf24;
        }

        .nav-link i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0, 0, 0, 0.1);
        }

        .submenu.open {
            max-height: 500px;
        }

        .submenu .nav-link {
            padding: 12px 20px 12px 52px;
            font-size: 0.9rem;
        }

        .sidebar.collapsed .nav-text {
            display: none;
        }

        .sidebar.collapsed .submenu {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            transition: margin-left 0.3s ease;
            background: #f8fafc;
        }

        .main-content.expanded {
            margin-left: 80px;
        }

        /* White Header Cap */
        .page-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .page-header h1 {
            color: #1f2937;
            font-size: 1.8rem;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 i {
            color: #4f46e5;
            font-size: 1.6rem;
        }

        .page-content {
            padding: 30px;
        }

        /* Breadcrumb */
        .breadcrumb {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .breadcrumb-list {
            display: flex;
            align-items: center;
            gap: 10px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #6b7280;
        }

        .breadcrumb-item.active {
            color: #4f46e5;
            font-weight: 600;
        }

        .breadcrumb-separator {
            color: #d1d5db;
        }

        /* Selection Cards */
        .selection-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .selection-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .selection-header h2 {
            color: #1f2937;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .selection-header i {
            color: #4f46e5;
            font-size: 1.2rem;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f9fafb;
        }

        .form-control:focus {
            outline: none;
            border-color: #4f46e5;
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease-out;
        }

        .alert.success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .alert.error {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        /* Content Cards */
        .content-grid {
            display: grid;
            gap: 20px;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .content-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.12);
        }

        .content-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chapter-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .chapter-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .file-type-icon {
            font-size: 1.2rem;
        }

        .content-body {
            padding: 25px;
        }

        .content-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 10px;
        }

        .content-description {
            color: #6b7280;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .content-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(79, 70, 229, 0.3);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(239, 68, 68, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.3);
        }

        /* Edit Form */
        .edit-form {
            background: #f8fafc;
            padding: 25px;
            border-top: 2px solid #e5e7eb;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .file-upload-section {
            background: #f9fafb;
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .file-upload-section:hover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.05);
        }

        .no-content {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .no-content i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #d1d5db;
        }

        .no-content h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #374151;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.expanded {
                margin-left: 0;
            }

            .page-content {
                padding: 20px;
            }

            .content-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .btn {
                justify-content: center;
            }

            .breadcrumb-list {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>

    <div class="main-content" id="mainContent">
        <!-- White Header Cap -->
        <div class="page-header">
            <h1><i class="fas fa-cogs"></i> Manage Content</h1>
        </div>

        <div class="page-content">
            <!-- Breadcrumb -->
            <?php if ($selected_subject_id || $selected_chapter_id): ?>
                <div class="breadcrumb">
                    <ul class="breadcrumb-list">
                        <li class="breadcrumb-item">
                            <i class="fas fa-home"></i>
                            <a href="?" style="color: #6b7280; text-decoration: none;">Manage Content</a>
                        </li>
                        <?php if ($selectedSubjectInfo): ?>
                            <li class="breadcrumb-separator">
                                <i class="fas fa-chevron-right"></i>
                            </li>
                            <li class="breadcrumb-item <?= !$selected_chapter_id ? 'active' : '' ?>">
                                <i class="fas fa-book"></i>
                                <?= htmlspecialchars($selectedSubjectInfo['subject_name']) ?>
                            </li>
                        <?php endif; ?>
                        <?php if ($selectedChapterInfo): ?>
                            <li class="breadcrumb-separator">
                                <i class="fas fa-chevron-right"></i>
                            </li>
                            <li class="breadcrumb-item active">
                                <i class="fas fa-bookmark"></i>
                                Chapter <?= htmlspecialchars($selectedChapterInfo['chapter_number']) ?>: <?= htmlspecialchars($selectedChapterInfo['chapter_title']) ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Subject Selection -->
            <div class="selection-card">
                <div class="selection-header">
                    <i class="fas fa-book"></i>
                    <h2>Select Subject</h2>
                </div>
                <form method="post" id="subjectForm">
                    <select name="subject_id" class="form-control" onchange="this.form.submit()">
                        <option value="">Choose a subject to manage content...</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= htmlspecialchars($subject['subject_id']) ?>" 
                                    <?= $selected_subject_id == $subject['subject_id'] ? 'selected' : '' ?>>
                                [<?= htmlspecialchars($subject['course_name']) ?>] - <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <!-- Chapter Selection -->
            <?php if ($selected_subject_id && !empty($chapters)): ?>
                <div class="selection-card">
                    <div class="selection-header">
                        <i class="fas fa-bookmark"></i>
                        <h2>Select Chapter</h2>
                    </div>
                    <form method="post" id="chapterForm">
                        <input type="hidden" name="subject_id" value="<?= htmlspecialchars($selected_subject_id) ?>">
                        <select name="chapter_id" class="form-control" onchange="this.form.submit()">
                            <option value="">Choose a chapter to view content...</option>
                            <?php foreach ($chapters as $chapter): ?>
                                <option value="<?= htmlspecialchars($chapter['chapter_id']) ?>" 
                                        <?= $selected_chapter_id == $chapter['chapter_id'] ? 'selected' : '' ?>>
                                    Chapter <?= htmlspecialchars($chapter['chapter_number']) ?>: <?= htmlspecialchars($chapter['chapter_title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            <?php endif; ?>

            <!-- No Chapters Found -->
            <?php if ($selected_subject_id && empty($chapters)): ?>
                <div class="selection-card">
                    <div class="no-content">
                        <i class="fas fa-bookmark"></i>
                        <h3>No Chapters Found</h3>
                        <p>You haven't uploaded any content for this subject yet.</p>
                        <a href="upload_content.php?subject_id=<?= htmlspecialchars($selected_subject_id) ?>" class="btn btn-primary" style="margin-top: 15px;">
                            <i class="fas fa-plus"></i> Upload Content
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Content Display -->
            <?php if ($selected_subject_id && $selected_chapter_id): ?>
                <?php if (!empty($contentData)): ?>
                    <div class="content-grid">
                        <?php foreach ($contentData as $content): ?>
                            <div class="content-card">
                                <div class="content-header">
                                    <div class="chapter-info">
                                        <div class="chapter-badge">Chapter <?= htmlspecialchars($content['chapter_number']) ?></div>
                                        <i class="<?= $content['file_type'] == 'video' ? 'fas fa-video' : 'fas fa-file-alt' ?> file-type-icon"></i>
                                    </div>
                                </div>

                                <?php if ($edit_id == $content['content_id']): ?>
                                    <!-- Edit Form -->
                                    <div class="edit-form">
                                        <form method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="update_id" value="<?= $content['content_id'] ?>">
                                            <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                                            <input type="hidden" name="chapter_id" value="<?= $selected_chapter_id ?>">
                                            
                                            <div class="form-group">
                                                <label><i class="fas fa-heading"></i> Title</label>
                                                <input type="text" name="title" value="<?= htmlspecialchars($content['title']) ?>" required>
                                            </div>

                                            <div class="form-group">
                                                <label><i class="fas fa-align-left"></i> Description</label>
                                                <textarea name="description" rows="3"><?= htmlspecialchars($content['description']) ?></textarea>
                                            </div>

                                            <div class="form-group">
                                                <label><i class="fas fa-upload"></i> Replace File (Optional)</label>
                                                <div class="file-upload-section">
                                                    <input type="file" name="new_file" accept=".pdf,.docx,.mp4,.mov,.avi">
                                                    <p style="margin: 10px 0 0 0; font-size: 0.9rem; color: #6b7280;">
                                                        Current: <?= basename($content['file_path']) ?>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="content-actions">
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-save"></i> Save Changes
                                                </button>
                                                <a href="?subject_id=<?= $selected_subject_id ?>&chapter_id=<?= $selected_chapter_id ?>" class="btn btn-secondary">
                                                    <i class="fas fa-times"></i> Cancel
                                                </a>
                                            </div>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <!-- Content Display -->
                                    <div class="content-body">
                                        <h3 class="content-title"><?= htmlspecialchars($content['title']) ?></h3>
                                        <p class="content-description"><?= htmlspecialchars($content['description']) ?></p>
                                        
                                        <div class="content-actions">
                                            <a href="<?= htmlspecialchars($content['file_path']) ?>" target="_blank" class="btn btn-primary">
                                                <i class="fas fa-eye"></i> View File
                                            </a>
                                            <a href="?subject_id=<?= $selected_subject_id ?>&chapter_id=<?= $selected_chapter_id ?>&edit_id=<?= $content['content_id'] ?>" class="btn btn-secondary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <form method="post" style="display: inline;" 
                                                  onsubmit="return confirm('Are you sure you want to delete this content? This action cannot be undone.');">
                                                <input type="hidden" name="subject_id" value="<?= $selected_subject_id ?>">
                                                <input type="hidden" name="chapter_id" value="<?= $selected_chapter_id ?>">
                                                <input type="hidden" name="delete_id" value="<?= $content['content_id'] ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="selection-card">
                        <div class="no-content">
                            <i class="fas fa-inbox"></i>
                            <h3>No Content Found</h3>
                            <p>You haven't uploaded any content for this chapter yet.</p>
                            <a href="upload_content.php?subject_id=<?= $selected_subject_id ?>&chapter_id=<?= $selected_chapter_id ?>" class="btn btn-primary" style="margin-top: 15px;">
                                <i class="fas fa-plus"></i> Upload Content
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add loading state for form submissions
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && !submitBtn.disabled) {
                        submitBtn.disabled = true;
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                        
                        // Re-enable after 3 seconds in case of issues
                        setTimeout(() => {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        }, 3000);
                    }
                });
            });

            // Handle subject selection change
            const subjectSelect = document.querySelector('select[name="subject_id"]');
            if (subjectSelect) {
                subjectSelect.addEventListener('change', function() {
                    // Reset chapter selection when subject changes
                    const chapterSelect = document.querySelector('select[name="chapter_id"]');
                    if (chapterSelect) {
                        chapterSelect.value = '';
                    }
                });
            }
        });

        // Auto-submit forms with loading state
        function submitFormWithLoading(form) {
            const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('input[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                if (submitBtn.tagName === 'BUTTON') {
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                }
            }
            form.submit();
        }
    </script>
</body>
</html>