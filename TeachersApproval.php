<?php
include '../Databaseconnection.php';
require '../vendor/autoload.php';
require '../email_config.php'; // Include the email configuration

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendEmail($to, $name, $subject, $body) {
    global $mail; // Use the $mail object from email_config.php
    
    try {
        // Clear any previous recipients
        $mail->clearAddresses();
        $mail->clearAttachments();
        
        // Set recipient
        $mail->addAddress($to, $name);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// HANDLE ACTIONS
if (isset($_GET['action'], $_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    $type = $_GET['type'] ?? 'teacher';

    if ($type === 'teacher') {
        $stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id=? AND role_id='teacher' AND status='pending'");
    } else {
        $stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id=? AND status='pending'");
    }
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE users SET status='active' WHERE user_id=?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();

            $subject = "Your Learnify Account Approved";
            $body = "Hello {$user['name']},<br><br>Your Learnify account has been approved. You can now log in and start using Learnify.<br><br>Regards,<br>Learnify Team";
            sendEmail($user['email'], $user['name'], $subject, $body);

            $success = "{$user['name']} approved and notified.";
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();

            $success = "{$user['name']} has been rejected and removed.";
        }
    }
}

// FETCH PENDING TEACHERS
$sql_teachers = "SELECT user_id, name, email, created_at 
        FROM users 
        WHERE role_id='teacher' AND status='pending' 
        ORDER BY created_at ASC";

$result_teachers = $conn->query($sql_teachers);
if (!$result_teachers) {
    die("Query Error (Teachers): " . $conn->error);
}

// FETCH ALL PENDING USERS
$sql_users = "SELECT user_id, name, email, role_id, created_at 
        FROM users 
        WHERE status='pending' 
        ORDER BY created_at ASC";

$result_users = $conn->query($sql_users);
if (!$result_users) {
    die("Query Error (Users): " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Learnify Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-dark: #4338ca;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --light-bg: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --border-radius: 12px;
            --sidebar-width: 280px;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #374151;
            margin: 0;
            padding: 0;
        }
        
        .main-wrapper {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
        }
        
        .main-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            overflow: hidden;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(50%, -50%);
        }
        
        .page-header h1 {
            font-weight: 700;
            font-size: 2.5rem;
            margin: 0;
            position: relative;
            z-index: 2;
        }
        
        .page-subtitle {
            font-weight: 300;
            font-size: 1.1rem;
            opacity: 0.9;
            margin-top: 0.5rem;
            position: relative;
            z-index: 2;
        }
        
        .content-section {
            padding: 2rem;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .section-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 1rem;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
            flex: 1;
            min-width: 200px;
        }
        
        .stats-badges {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .stat-badge {
            background: var(--light-bg);
            border: 2px solid #e5e7eb;
            border-radius: 25px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .stat-badge.pending {
            background: #fef3c7;
            border-color: var(--warning-color);
            color: #92400e;
        }
        
        .enhanced-table {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }
        
        .enhanced-table table {
            margin: 0;
        }
        
        .enhanced-table thead {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        
        .enhanced-table thead th {
            font-weight: 600;
            color: #374151;
            border: none;
            padding: 1rem;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        
        .enhanced-table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .enhanced-table tbody tr:hover {
            background-color: #f8fafc;
            transform: translateY(-1px);
        }
        
        .enhanced-table tbody td {
            padding: 1rem;
            border: none;
            vertical-align: middle;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            flex-shrink: 0;
        }
        
        .user-details h6 {
            margin: 0;
            font-weight: 600;
            color: #1f2937;
        }
        
        .user-details small {
            color: #6b7280;
        }
        
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .role-badge.teacher {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .role-badge.student {
            background: #d1fae5;
            color: #065f46;
        }
        
        .role-badge.admin {
            background: #fce7f3;
            color: #be185d;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }
        
        .btn-approve {
            background: var(--success-color);
            color: white;
        }
        
        .btn-approve:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
            color: white;
        }
        
        .btn-reject {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-reject:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
            color: white;
        }
        
        .alert-enhanced {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--card-shadow);
        }
        
        .alert-enhanced i {
            font-size: 1.5rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        
        .empty-state h4 {
            color: #374151;
            margin-bottom: 0.5rem;
        }
        
        .date-badge {
            background: #f3f4f6;
            color: #374151;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        @media (max-width: 1024px) {
            .main-wrapper {
                margin-left: 0;
                padding: 1rem;
            }
        }
        
        @media (max-width: 768px) {
            .main-wrapper {
                padding: 0.5rem;
            }
            
            .page-header {
                padding: 1.5rem;
            }
            
            .page-header h1 {
                font-size: 1.75rem;
            }
            
            .content-section {
                padding: 1rem;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .stats-badges {
                width: 100%;
            }
            
            .enhanced-table {
                overflow-x: auto;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
   <?php include 'sidebar.php'; ?> 
   
<div class="main-wrapper">
    <div class="main-container">
        <div class="page-header">
            <h1><i class="fas fa-users-cog me-3"></i>User Management</h1>
            <p class="page-subtitle">Review and manage pending user registrations</p>
        </div>

        <div class="content-section">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success alert-enhanced">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- All Pending Users Section -->
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h2 class="section-title">All Pending Teachers</h2>
                <div class="stats-badges">
                    <span class="stat-badge pending">
                        <i class="fas fa-clock me-1"></i>
                        <?php echo $result_users->num_rows; ?> Pending
                    </span>
                </div>
            </div>

            <?php if ($result_users->num_rows > 0): ?>
                <div class="enhanced-table">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">User ID</th>
                                    <th width="25%">User</th>
                                    <th width="20%">Email</th>
                                    <th width="10%">Role</th>
                                    <th width="15%">Registration Date</th>
                                    <th width="10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $j=1; $result_users->data_seek(0); while ($row = $result_users->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $j++; ?></strong></td>
                                    <td>
                                        <code class="bg-light p-1 rounded"><?php echo htmlspecialchars($row['user_id']); ?></code>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                                            </div>
                                            <div class="user-details">
                                                <h6><?php echo htmlspecialchars($row['name']); ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <i class="fas fa-envelope me-2 text-muted"></i>
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </td>
                                    <td>
                                        <span class="role-badge <?php echo $row['role_id']; ?>">
                                            <?php if($row['role_id'] === 'teacher'): ?>
                                                <i class="fas fa-chalkboard-teacher"></i>
                                            <?php elseif($row['role_id'] === 'student'): ?>
                                                <i class="fas fa-graduation-cap"></i>
                                            <?php else: ?>
                                                <i class="fas fa-user"></i>
                                            <?php endif; ?>
                                            <?php echo htmlspecialchars($row['role_id']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="date-badge">
                                            <i class="fas fa-calendar-alt me-1"></i>
                                            <?php echo date("d M Y", strtotime($row['created_at'])); ?>
                                        </span>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date("H:i", strtotime($row['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?action=approve&type=user&id=<?php echo urlencode($row['user_id']); ?>" 
                                               class="btn-action btn-approve" 
                                               onclick="return confirm('Approve this user?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?action=reject&type=user&id=<?php echo urlencode($row['user_id']); ?>" 
                                               class="btn-action btn-reject" 
                                               onclick="return confirm('Reject and remove this user?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-check"></i>
                    <h4>All caught up!</h4>
                    <p>No pending user registrations at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>