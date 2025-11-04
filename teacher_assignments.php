<?php
session_start();
require '../Databaseconnection.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}
$teacher_id = $_SESSION['user_id'];

// Handle delete
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM assignments WHERE assignment_id = ? AND teacher_id = ?");
    $stmt->bind_param("is", $delete_id, $teacher_id);
    $stmt->execute();
    header("Location: teacher_assignments.php");
    exit;
}

// Fetch assignments
$stmt = $conn->prepare("SELECT a.*, c.course_name, s.subject_name
                        FROM assignments a
                        JOIN courses c ON a.course_id = c.course_id
                        JOIN subjects s ON a.subject_id = s.subject_id
                        WHERE a.teacher_id = ?");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Assignments - Education Management System</title>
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

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #1a202c;
            line-height: 1.6;
            overflow-x: hidden;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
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

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px 0 rgba(37, 99, 235, 0.3);
            text-decoration: none;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px 0 rgba(37, 99, 235, 0.4);
            background: linear-gradient(135deg, var(--primary-dark), #1e40af);
            color: white;
            text-decoration: none;
        }

        .assignments-card {
            background: white;
            border-radius: 16px;
            padding: 0;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, var(--light-bg), #ffffff);
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .assignments-table {
            width: 100%;
            margin: 0;
        }

        .table {
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background: var(--light-bg);
            color: var(--secondary-color);
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 1.5rem;
            border: none;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table tbody td {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
            font-size: 0.95rem;
        }

        .table tbody tr:hover {
            background-color: rgba(37, 99, 235, 0.02);
        }

        .assignment-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
        }

        .assignment-description {
            font-size: 0.875rem;
            color: var(--secondary-color);
            margin: 0;
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .course-badge {
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            color: var(--secondary-color);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }

        .subject-badge {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: var(--primary-color);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }

        .due-date {
            font-weight: 500;
        }

        .due-date.overdue {
            color: var(--danger-color);
        }

        .due-date.due-soon {
            color: var(--warning-color);
        }

        .due-date.future {
            color: var(--success-color);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .btn-info {
            background: #0ea5e9;
            color: white;
            border: none;
        }

        .btn-info:hover {
            background: #0284c7;
            color: white;
            transform: translateY(-1px);
        }

        .btn-warning {
            background: var(--warning-color);
            color: white;
            border: none;
        }

        .btn-warning:hover {
            background: #b45309;
            color: white;
            transform: translateY(-1px);
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
            border: none;
        }

        .btn-danger:hover {
            background: #b91c1c;
            color: white;
            transform: translateY(-1px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary-color);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--secondary-color);
            font-size: 0.9rem;
            font-weight: 500;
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

            .page-header {
                padding: 1.5rem;
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }

            .page-title {
                font-size: 1.5rem;
                justify-content: center;
            }

            .header-actions {
                justify-content: center;
            }

            .assignments-table {
                font-size: 0.8rem;
            }

            .table thead th,
            .table tbody td {
                padding: 0.75rem 0.5rem;
            }

            .action-buttons {
                flex-direction: column;
                gap: 0.25rem;
            }

            .btn-sm {
                font-size: 0.75rem;
                padding: 0.25rem 0.5rem;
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
            <div>
                <h1 class="page-title">
                    <i class="fas fa-tasks"></i>
                    My Assignments
                </h1>
                <p class="page-subtitle">Manage and track all your assignments in one place</p>
            </div>
            <div class="header-actions">
                <a href="create_assignment.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Create New Assignment
                </a>
            </div>
        </div>

        <?php
        // Calculate stats
        $total_assignments = 0;
        $overdue_count = 0;
        $upcoming_count = 0;
        $today = new DateTime();
        
        // Reset result pointer to count assignments
        $result->data_seek(0);
        while ($row = $result->fetch_assoc()) {
            $total_assignments++;
            $due_date = new DateTime($row['due_date']);
            if ($due_date < $today) {
                $overdue_count++;
            } elseif ($due_date->diff($today)->days <= 7) {
                $upcoming_count++;
            }
        }
        $result->data_seek(0); // Reset for table display
        ?>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?= $total_assignments ?></div>
                <div class="stat-label">Total Assignments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: var(--warning-color);"><?= $upcoming_count ?></div>
                <div class="stat-label">Due This Week</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: var(--danger-color);"><?= $overdue_count ?></div>
                <div class="stat-label">Overdue</div>
            </div>
        </div>

        <div class="assignments-card">
            <div class="card-header">
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 600; color: var(--primary-color);">
                    <i class="fas fa-list me-2"></i>
                    Assignment List
                </h3>
            </div>

            <?php if ($total_assignments > 0): ?>
                <div class="table-responsive">
                    <table class="table assignments-table">
                        <thead>
                            <tr>
                                <th>Assignment Details</th>
                                <th>Course</th>
                                <th>Subject</th>
                                <th>Due Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()) { 
                                $due_date = new DateTime($row['due_date']);
                                $today = new DateTime();
                                $diff = $due_date->diff($today);
                                
                                if ($due_date < $today) {
                                    $date_class = 'overdue';
                                    $date_icon = 'fas fa-exclamation-triangle';
                                } elseif ($diff->days <= 3) {
                                    $date_class = 'due-soon';
                                    $date_icon = 'fas fa-clock';
                                } else {
                                    $date_class = 'future';
                                    $date_icon = 'fas fa-calendar-check';
                                }
                            ?>
                            <tr>
                                <td>
                                    <div class="assignment-title"><?= htmlspecialchars($row['title']) ?></div>
                                    <?php if (!empty($row['description'])): ?>
                                        <div class="assignment-description"><?= htmlspecialchars($row['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="course-badge"><?= htmlspecialchars($row['course_name']) ?></span>
                                </td>
                                <td>
                                    <span class="subject-badge"><?= htmlspecialchars($row['subject_name']) ?></span>
                                </td>
                                <td>
                                    <div class="due-date <?= $date_class ?>">
                                        <i class="<?= $date_icon ?> me-1"></i>
                                        <?= date('M j, Y', strtotime($row['due_date'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="assignment_questions.php?assignment_id=<?= $row['assignment_id'] ?>" 
                                        class="btn btn-info btn-sm" title="Manage Questions">
                                            <i class="fas fa-question-circle"></i>
                                            Questions
                                        </a>
                                        <a href="edit_assignment.php?id=<?= $row['assignment_id'] ?>" 
                                        class="btn btn-warning btn-sm" title="Edit Assignment">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </a>
                                        <a href="teacher_view_submissions.php?assignment_id=<?= $row['assignment_id'] ?>" 
                                        class="btn btn-success btn-sm" title="View Student Submissions">
                                            <i class="fas fa-users"></i>
                                            Submissions
                                        </a>
                                        <a href="?delete_id=<?= $row['assignment_id'] ?>" 
                                        class="btn btn-danger btn-sm" 
                                        onclick="return confirm('Are you sure you want to delete this assignment? This action cannot be undone.')"
                                        title="Delete Assignment">
                                            <i class="fas fa-trash"></i>
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-tasks"></i>
                    <h3>No Assignments Created Yet</h3>
                    <p>Start by creating your first assignment to engage your students.</p>
                    <a href="create_assignment.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-2"></i>
                        Create Your First Assignment
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile sidebar toggle function
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('mobile-open');
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }, 5000);
            });
        });

        // Enhanced delete confirmation
        document.querySelectorAll('a[href*="delete_id"]').forEach(function(deleteLink) {
            deleteLink.addEventListener('click', function(e) {
                e.preventDefault();
                const assignmentTitle = this.closest('tr').querySelector('.assignment-title').textContent;
                
                if (confirm(`Are you sure you want to delete the assignment "${assignmentTitle}"?\n\nThis action cannot be undone and will remove all associated data.`)) {
                    window.location.href = this.href;
                }
            });
        });
    </script>
</body>
</html>