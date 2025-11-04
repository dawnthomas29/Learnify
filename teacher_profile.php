<?php
session_start();
require '../Databaseconnection.php';

// Ensure connection errors are displayed
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if user is authenticated and is a teacher
$user_id = $_SESSION['user_id'] ?? '';
if (!$user_id || strpos($user_id, 'TR') !== 0) {
    die("Access denied");
}

// Initialize variables
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    // Collect and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? null;
    $country = trim($_POST['country'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');

    // Validate name and email
    if (empty($name)) {
        $error_message = "Name is required.";
    } elseif (empty($email)) {
        $error_message = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!empty($date_of_birth) && !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date_of_birth)) {
        $error_message = "Date of birth must be in YYYY-MM-DD format.";
    } else {
        // Check if email exists for another user
        $email_check_sql = "SELECT user_id FROM users WHERE email = ? AND user_id != ?";
        $email_check_stmt = $conn->prepare($email_check_sql);
        $email_check_stmt->bind_param("ss", $email, $user_id);
        $email_check_stmt->execute();
        $email_check_result = $email_check_stmt->get_result();

        if ($email_check_result->num_rows > 0) {
            $error_message = "This email is already registered with another account.";
        }
    }

    // Handle profile picture upload
    $profile_picture_name = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/';
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_name = $_FILES['profile_picture']['name'];
        $file_size = $_FILES['profile_picture']['size'];
        $file_type = $_FILES['profile_picture']['type'];

        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024;

        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Invalid file type. Please upload JPG, PNG, or GIF files only.";
        } elseif ($file_size > $max_size) {
            $error_message = "File size too large. Maximum size is 2MB.";
        } else {
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $profile_picture_name = $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $profile_picture_name;
            if (!move_uploaded_file($file_tmp, $upload_path)) {
                $error_message = "Failed to upload profile picture.";
                $profile_picture_name = null;
            }
        }
    }

    // Proceed only if no validation error
    if (empty($error_message)) {
        try {
            // Start transaction
            $conn->autocommit(FALSE);
            $conn->begin_transaction();

            // Update users table
            if ($profile_picture_name) {
                $update_user_sql = "UPDATE users SET name = ?, email = ?, profile_picture = ?, updated_at = NOW() WHERE user_id = ?";
                $update_user_stmt = $conn->prepare($update_user_sql);
                $update_user_stmt->bind_param("ssss", $name, $email, $profile_picture_name, $user_id);
            } else {
                $update_user_sql = "UPDATE users SET name = ?, email = ?, updated_at = NOW() WHERE user_id = ?";
                $update_user_stmt = $conn->prepare($update_user_sql);
                $update_user_stmt->bind_param("sss", $name, $email, $user_id);
            }
            if (!$update_user_stmt->execute()) {
                throw new Exception("Failed to update users table: " . $update_user_stmt->error);
            }

            // Check if profile details exist
            $check_profile_sql = "SELECT profile_id FROM profile_details WHERE user_id = ?";
            $check_stmt = $conn->prepare($check_profile_sql);
            $check_stmt->bind_param("s", $user_id);
            if (!$check_stmt->execute()) {
                throw new Exception("Profile check failed: " . $check_stmt->error);
            }
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                // Update existing profile
                $update_profile_sql = "UPDATE profile_details SET phone = ?, date_of_birth = ?, country = ?, city = ?, postal_code = ? WHERE user_id = ?";
                $update_profile_stmt = $conn->prepare($update_profile_sql);
                $update_profile_stmt->bind_param("ssssss", $phone, $date_of_birth, $country, $city, $postal_code, $user_id);
                if (!$update_profile_stmt->execute()) {
                    throw new Exception("Failed to update profile details: " . $update_profile_stmt->error);
                }
            } else {
                // Insert new profile
                $insert_profile_sql = "INSERT INTO profile_details (user_id, phone, date_of_birth, country, city, postal_code) VALUES (?, ?, ?, ?, ?, ?)";
                $insert_profile_stmt = $conn->prepare($insert_profile_sql);
                $insert_profile_stmt->bind_param("ssssss", $user_id, $phone, $date_of_birth, $country, $city, $postal_code);
                if (!$insert_profile_stmt->execute()) {
                    throw new Exception("Failed to insert profile details: " . $insert_profile_stmt->error);
                }
            }

            // Commit transaction
            $conn->commit();
            $success_message = "Profile updated successfully!";

        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Error updating profile: " . $e->getMessage();
        } finally {
            $conn->autocommit(TRUE); // Re-enable autocommit
        }
    }
}

// Fetch user info for form display
$user_sql = "SELECT * FROM users WHERE user_id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("s", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch profile details for form display
$profile_sql = "SELECT * FROM profile_details WHERE user_id = ?";
$profile_stmt = $conn->prepare($profile_sql);
$profile_stmt->bind_param("s", $user_id);
$profile_stmt->execute();
$profile_result = $profile_stmt->get_result();
$profile = $profile_result->fetch_assoc();

// Check if profile is complete
$profile_complete = !empty($profile) && 
                   !empty($profile['phone']) && 
                   !empty($profile['date_of_birth']) && 
                   !empty($profile['country']) && 
                   !empty($profile['city']);

$show_alert = !$profile_complete;

// Sidebar data for teacher
$teacher_id = $_SESSION['user_id'] ?? '';
$subjects_for_menu = [];
$subject = null;

if ($teacher_id) {
    $sql_all = "SELECT DISTINCT cs.subject_id, s.subject_name, c.course_id, c.course_name
                FROM course_teachers ct
                JOIN course_subject cs ON ct.course_id = cs.course_id AND ct.subject_id = cs.subject_id
                JOIN courses c ON c.course_id = cs.course_id
                JOIN subjects s ON s.subject_id = cs.subject_id
                WHERE ct.teacher_id = ?";
    $stmt_all = $conn->prepare($sql_all);
    $stmt_all->bind_param("s", $teacher_id);
    $stmt_all->execute();
    $result_all = $stmt_all->get_result();

    while ($row = $result_all->fetch_assoc()) {
        $subjects_for_menu[] = $row;
    }
    $stmt_all->close();

    if (!empty($subjects_for_menu)) {
        $subject = $subjects_for_menu[0];
    }
}
?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Profile - Learnify</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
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
            display: flex;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
           background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 254, 254, 1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 24px;
            font-weight: bold;
            color: #feffffff;
        }

        .logo i {
            font-size: 28px;
        }

       

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin: 2px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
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
            border-left-color: #3498db;
        }

        .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0, 0, 0, 0.2);
        }

        .submenu.open {
            max-height: 500px;
        }

        .submenu .nav-link {
            padding-left: 50px;
            font-size: 14px;
        }

        .collapsed .nav-text {
            display: none;
        }

        .collapsed .submenu {
            display: none;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 20px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .sidebar.collapsed + .main-content {
            margin-left: 70px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .profile-header {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .header-content {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .profile-pic-wrapper {
            position: relative;
            flex-shrink: 0;
        }

        .profile-pic-wrapper img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #f0f0f0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            background: #f8f9fa;
        }

        .default-profile-icon {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            border: 4px solid #f0f0f0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .default-profile-icon.initials-avatar {
            font-size: 2.5rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .initials {
            letter-spacing: 1px;
        }

        .camera-icon {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #667eea;
            color: white;
            border-radius: 50%;
            padding: 8px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .camera-icon:hover {
            background: #764ba2;
            transform: scale(1.1);
        }

        .profile-info h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .profile-info .role {
            color: #667eea;
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .profile-info .location {
            color: #666;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .section-card {
            background: white;
            border-radius: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .section-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 600;
            flex: 1;
        }

        .edit-btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .edit-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .section-content {
            padding: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .info-label {
            font-size: 14px;
            color: #666;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 16px;
            color: #333;
            font-weight: 500;
            padding: 12px 0;
            border-bottom: 2px solid #f0f0f0;
        }

        .alert {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .alert.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

        .alert.error {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }

        .form-container {
            display: none;
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-top: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .form-container.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group input.required {
            border-color: #dc3545;
            background: #fff5f5;
        }

        .form-group .required-indicator {
            color: #dc3545;
            font-size: 12px;
            margin-top: 4px;
        }

        /* Fixed Button Styles */
        .button-container {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            align-items: center;
        }

        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* Alternative button container positions */
        .button-container.centered {
            justify-content: center;
        }

        .button-container.spread {
            justify-content: space-between;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-link {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .social-link:hover {
            transform: translateY(-2px);
        }

        .social-link.instagram {
            background: linear-gradient(135deg, #833ab4 0%, #fd1d1d 50%, #fcb045 100%);
        }

        .social-link.facebook {
            background: #1877f2;
        }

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

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .section-content {
                padding: 20px;
            }

            /* Mobile button styles */
            .button-container {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn-save,
            .btn-cancel {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'teacher_sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content" id="mainContent">
    <div class="container">
        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i>
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <!-- Profile Completion Alert -->
        <?php if ($show_alert): ?>
            <div class="alert">
                <i class="fas fa-exclamation-triangle"></i>
                Please complete your profile to access all features.
            </div>
        <?php endif; ?>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="header-content">
                <div class="profile-pic-wrapper">
                    <?php if (!empty($user['profile_picture']) && $user['profile_picture'] !== 'default.png' && file_exists("../uploads/" . $user['profile_picture'])): ?>
                        <img src="../uploads/<?= htmlspecialchars($user['profile_picture']) ?>" alt="" id="profileImage">
                    <?php else: ?>
                        <?php
                        // Extract initials from the user's name
                        $name_parts = explode(' ', trim($user['name']));
                        $initials = '';
                        
                        if (count($name_parts) >= 2) {
                            // First letter of first name and first letter of last name
                            $initials = strtoupper(substr($name_parts[0], 0, 1) . substr($name_parts[count($name_parts) - 1], 0, 1));
                        } elseif (count($name_parts) == 1) {
                            // If only one name, use first two letters or just one if name is short
                            $initials = strtoupper(substr($name_parts[0], 0, min(2, strlen($name_parts[0]))));
                        } else {
                            // Fallback if name is empty
                            $initials = 'U';
                        }
                        ?>
                        <div class="default-profile-icon initials-avatar" id="profileIcon">
                            <span class="initials"><?= $initials ?></span>
                        </div>
                    <?php endif; ?>
                    <label for="profilePicInput" class="camera-icon" title="Change Profile Picture">
                        <i class="fas fa-camera"></i>
                    </label>
                </div>
                <div class="profile-info">
                    <h1><?= htmlspecialchars($user['name']) ?></h1>
                    <div class="role">Teacher</div>
                    <div class="location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?= htmlspecialchars($profile['city'] ?? 'Not specified') ?>, <?= htmlspecialchars($profile['country'] ?? 'Not specified') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Information Section -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-user"></i> Personal Information</h2>
                <button class="edit-btn" onclick="toggleEditMode('personal')">
                    <i class="fas fa-edit"></i> Edit
                </button>
            </div>
            <div class="section-content">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?= htmlspecialchars($user['name']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= htmlspecialchars($profile['date_of_birth'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?= htmlspecialchars($profile['phone'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">User Role</div>
                        <div class="info-value">Teacher</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Address Section -->
        <div class="section-card">
            <div class="section-header">
                <h2><i class="fas fa-map-marker-alt"></i> Address</h2>
                <button class="edit-btn" onclick="toggleEditMode('address')">
                    <i class="fas fa-edit"></i> Edit
                </button>
            </div>
            <div class="section-content">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Country</div>
                        <div class="info-value"><?= htmlspecialchars($profile['country'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">City</div>
                        <div class="info-value"><?= htmlspecialchars($profile['city'] ?? 'Not specified') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Postal Code</div>
                        <div class="info-value"><?= htmlspecialchars($profile['postal_code'] ?? 'Not specified') ?></div>
                    </div>
                </div>
                
                <!-- Social Links -->
                <div class="social-links">
                    <a href="#" class="social-link instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="social-link facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Edit Form Container -->
        <div class="form-container" id="editForm">
            <form action="teacher_profile.php" method="POST" enctype="multipart/form-data">
                <h2 style="margin-bottom: 25px; color: #333;">
                    <i class="fas fa-edit"></i> Edit Profile
                </h2>

                <div class="form-group">
                    <label>Profile Picture:</label>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <?php if (!empty($user['profile_picture']) && $user['profile_picture'] !== 'default.png'): ?>
                            <img src="../uploads/<?= htmlspecialchars($user['profile_picture']) ?>" 
                                 alt="Current Profile" id="formProfilePreview" 
                                 style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid #e0e0e0;">
                        <?php else: ?>
                            <?php
                            $name_parts = explode(' ', trim($user['name']));
                            $initials = '';
                            
                            if (count($name_parts) >= 2) {
                                $initials = strtoupper(substr($name_parts[0], 0, 1) . substr($name_parts[count($name_parts) - 1], 0, 1));
                            } elseif (count($name_parts) == 1) {
                                $initials = strtoupper(substr($name_parts[0], 0, min(2, strlen($name_parts[0]))));
                            } else {
                                $initials = 'U';
                            }
                            ?>
                            <div id="formProfilePreview" style="width: 60px; height: 60px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px; border: 2px solid #e0e0e0; font-weight: 600;">
                                <?= $initials ?>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="profile_picture" id="profilePicInput" accept="image/*" onchange="previewImage(event)" 
                               style="flex: 1; padding: 10px; border: 2px dashed #e0e0e0; border-radius: 8px; background: #fafafa;">
                    </div>
                    <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                        Supported formats: JPG, PNG, GIF (Max size: 2MB)
                    </small>
                </div>

                <div class="form-group">
                    <label for="name">Name: <span style="color: #dc3545;">*</span></label>
                    <input type="text" name="name" id="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    <div class="required-indicator">This field is required</div>
                </div>

                <div class="form-group">
                    <label for="email">Email: <span style="color: #dc3545;">*</span></label>
                    <input type="email" name="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    <div class="required-indicator">This field is required and must be a valid email address</div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone:</label>
                    <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" placeholder="Enter your phone number">
                </div>

                <div class="form-group">
                    <label for="date_of_birth">Date of Birth:</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="<?= htmlspecialchars($profile['date_of_birth'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="country">Country:</label>
                    <input type="text" name="country" id="country" value="<?= htmlspecialchars($profile['country'] ?? '') ?>" placeholder="Enter your country">
                </div>

                <div class="form-group">
                    <label for="city">City:</label>
                    <input type="text" name="city" id="city" value="<?= htmlspecialchars($profile['city'] ?? '') ?>" placeholder="Enter your city">
                </div>

                <div class="form-group">
                    <label for="postal_code">Postal Code:</label>
                    <input type="text" name="postal_code" id="postal_code" value="<?= htmlspecialchars($profile['postal_code'] ?? '') ?>" placeholder="Enter postal code">
                </div>

                <input type="hidden" name="user_id" value="<?= htmlspecialchars($user_id) ?>">
                
                <div class="button-container">
                    <button type="button" class="btn-cancel" onclick="toggleEditMode()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function previewImage(event) {
        const file = event.target.files[0];
        if (file) {
            // Validate file size (2MB limit)
            if (file.size > 2 * 1024 * 1024) {
                alert('File size must be less than 2MB');
                event.target.value = '';
                return;
            }

            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Please select a valid image file (JPG, PNG, GIF)');
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                // Update header profile image/icon
                const headerProfilePic = document.getElementById('profileImage');
                const headerProfileIcon = document.getElementById('profileIcon');
                const formPreview = document.getElementById('formProfilePreview');

                if (headerProfilePic) {
                    headerProfilePic.src = e.target.result;
                } else if (headerProfileIcon) {
                    // Replace icon with image
                    const wrapper = headerProfileIcon.parentNode;
                    const newImg = document.createElement('img');
                    newImg.src = e.target.result;
                    newImg.alt = 'Profile Picture';
                    newImg.id = 'profileImage';
                    newImg.style.cssText = 'width: 120px; height: 120px; object-fit: cover; border-radius: 50%; border: 4px solid #f0f0f0; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); background: #f8f9fa;';
                    wrapper.replaceChild(newImg, headerProfileIcon);
                }

                // Update form preview
                if (formPreview.tagName === 'IMG') {
                    formPreview.src = e.target.result;
                } else {
                    // Replace div with image
                    const newFormImg = document.createElement('img');
                    newFormImg.src = e.target.result;
                    newFormImg.alt = 'Current Profile';
                    newFormImg.id = 'formProfilePreview';
                    newFormImg.style.cssText = 'width: 60px; height: 60px; border-radius: 50%; object-fit: cover; border: 2px solid #e0e0e0;';
                    formPreview.parentNode.replaceChild(newFormImg, formPreview);
                }
            };
            reader.readAsDataURL(file);
        }
    }

    function toggleEditMode(section) {
        const editForm = document.getElementById('editForm');
        editForm.classList.toggle('active');
        
        if (editForm.classList.contains('active')) {
            editForm.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Form validation
    function validateForm() {
        const name = document.getElementById('name');
        const email = document.getElementById('email');
        let isValid = true;

        // Reset styles
        name.classList.remove('required');
        email.classList.remove('required');

        // Validate name
        if (!name.value.trim()) {
            name.classList.add('required');
            isValid = false;
        }

        // Validate email
        if (!email.value.trim() || !isValidEmail(email.value)) {
            email.classList.add('required');
            isValid = false;
        }

        return isValid;
    }

    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // Submenu Toggle Function
    function toggleSubmenu(menuId) {
        const submenu = document.getElementById(menuId);
        if (submenu) {
            submenu.classList.toggle('open');
        }
    }

    // Sidebar and Navigation Setup
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const toggleBtn = document.getElementById('toggleSidebar');
        const form = document.querySelector('form');

        // Sidebar Toggle
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                sidebar.classList.toggle('collapsed');
            });
        }

        // Form submission validation
        if (form) {
            form.addEventListener('submit', function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                    alert('Please fill in all required fields correctly.');
                }
            });
        }

        // Real-time validation
        const nameInput = document.getElementById('name');
        const emailInput = document.getElementById('email');

        if (nameInput) {
            nameInput.addEventListener('input', function() {
                if (this.value.trim()) {
                    this.classList.remove('required');
                }
            });
        }

        if (emailInput) {
            emailInput.addEventListener('input', function() {
                if (this.value.trim() && isValidEmail(this.value)) {
                    this.classList.remove('required');
                }
            });
        }

        // Camera icon click handler
        const cameraIcon = document.querySelector('.camera-icon');
        if (cameraIcon) {
            cameraIcon.addEventListener('click', function() {
                const editForm = document.getElementById('editForm');
                if (!editForm.classList.contains('active')) {
                    editForm.classList.add('active');
                    setTimeout(() => {
                        editForm.scrollIntoView({ behavior: 'smooth' });
                        document.getElementById('profilePicInput').click();
                    }, 300);
                } else {
                    document.getElementById('profilePicInput').click();
                }
            });
        }

        // Navigation
        const navLinks = document.querySelectorAll('.nav-link[data-page]');
        
        navLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Remove active class from all links
                navLinks.forEach(l => l.classList.remove('active'));
                
                // Add active class to clicked link
                this.classList.add('active');
                
                const page = this.getAttribute('data-page');
                console.log('Navigate to:', page);
            });
        });

        // Edit button smooth scroll
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                setTimeout(() => {
                    if (document.getElementById('editForm').classList.contains('active')) {
                        document.getElementById('editForm').scrollIntoView({ 
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                }, 100);
            });
        });

        // Auto-hide success/error messages after 5 seconds
        const alerts = document.querySelectorAll('.alert.success, .alert.error');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }, 5000);
        });

        // Mobile Responsive
        function handleResize() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('collapsed');
            }
        }

        window.addEventListener('resize', handleResize);
        handleResize();

        // Mobile sidebar close on outside click
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !e.target.classList.contains('mobile-menu-btn')) {
                    sidebar.classList.remove('mobile-open');
                }
            }
        });
    });
</script>

</body>
</html>