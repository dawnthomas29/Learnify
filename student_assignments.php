<?php
session_start();
require 'Databaseconnection.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit;
}

$student_id = $_SESSION['user_id'];
$sql = "
    SELECT a.assignment_id, a.title, a.description, a.due_date,
       c.course_name, s.subject_name,
       MAX(sa.submitted_at) AS submitted_at,
       MAX(sa.marks_obtained) AS marks_obtained,
       MAX(sa.feedback) AS feedback,
       MAX(sa.file_path) AS file_path
FROM assignments a
JOIN courses c ON a.course_id = c.course_id
JOIN subjects s ON a.subject_id = s.subject_id
JOIN enrollments e ON e.course_id = a.course_id
LEFT JOIN student_assignments sa
       ON a.assignment_id = sa.assignment_id AND sa.student_id = e.user_id
WHERE e.user_id = ?
GROUP BY a.assignment_id, c.course_name, s.subject_name, a.title, a.description, a.due_date
ORDER BY a.due_date ASC;

";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

function getStatus($row) {
    if ($row['submitted_at']) {
        return ($row['submitted_at'] > $row['due_date']) ? "Late" : "Submitted";
    }
    if (strtotime($row['due_date']) < time()) {
        return "Overdue";
    }
    return "Pending";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments - Student Dashboard</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --info-color: #0ea5e9;
            --light-bg: #f8fafc;
            --white: #ffffff;
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --card-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, var(--light-bg) 0%, #e0f2fe 100%);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Main Content Layout */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 80px;
            }
        }

        /* Page Header */
        .page-header {
            background: var(--white);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            background: linear-gradient(135deg, var(--white) 0%, var(--gray-50) 100%);
            border: 1px solid var(--border-color);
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
            background: linear-gradient(90deg, var(--primary-color), var(--info-color), var(--success-color));
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h1 i {
            color: var(--primary-color);
            font-size: 2rem;
        }

        .page-header p {
            color: var(--gray-600);
            font-size: 1.1rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow-lg);
        }

        .stat-card.pending::before { background: var(--warning-color); }
        .stat-card.submitted::before { background: var(--success-color); }
        .stat-card.overdue::before { background: var(--danger-color); }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
        }

        .stat-card p {
            color: var(--gray-600);
            font-weight: 500;
        }

        .stat-card i {
            float: right;
            font-size: 2rem;
            opacity: 0.7;
        }

        /* Assignments Container */
        .assignments-container {
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .assignments-header {
            padding: 2rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--white) 100%);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .assignments-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--gray-900);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
            transform: translateY(-1px);
        }

        /* Assignments Table */
        .assignments-table {
            width: 100%;
            border-collapse: collapse;
        }

        .assignments-table thead {
            background: var(--gray-50);
        }

        .assignments-table th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border-color);
        }

        .assignments-table td {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            vertical-align: middle;
        }

        .assignments-table tbody tr {
            transition: all 0.3s ease;
        }

        .assignments-table tbody tr:hover {
            background: var(--gray-50);
            transform: scale(1.01);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .status-badge.pending {
            background: rgba(217, 119, 6, 0.1);
            color: var(--warning-color);
            border: 1px solid rgba(217, 119, 6, 0.2);
        }

        .status-badge.submitted {
            background: rgba(5, 150, 105, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(5, 150, 105, 0.2);
        }

        .status-badge.late {
            background: rgba(220, 38, 38, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(220, 38, 38, 0.2);
        }

        .status-badge.overdue {
            background: rgba(220, 38, 38, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(220, 38, 38, 0.2);
            animation: pulse-danger 2s infinite;
        }

        @keyframes pulse-danger {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        /* Action Buttons */
        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            margin-right: 0.5rem;
        }

        .action-btn:last-child {
            margin-right: 0;
        }

        .action-btn.primary {
            background: var(--primary-color);
            color: var(--white);
        }

        .action-btn.secondary {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .action-btn.primary:hover {
            background: var(--primary-dark);
        }

        .action-btn.secondary:hover {
            background: var(--gray-200);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gray-500);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gray-300);
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--gray-600);
        }

        .empty-state p {
            font-size: 1rem;
            max-width: 400px;
            margin: 0 auto;
        }

        /* Course and Subject Tags */
        .course-tag, .subject-tag {
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            margin-bottom: 0.25rem;
            display: inline-block;
        }

        .course-tag {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary-color);
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        .subject-tag {
            background: rgba(14, 165, 233, 0.1);
            color: var(--info-color);
            border: 1px solid rgba(14, 165, 233, 0.2);
        }

        /* Assignment Title */
        .assignment-title {
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        /* Due Date */
        .due-date {
            color: var(--gray-600);
            font-size: 0.875rem;
        }

        .due-date.urgent {
            color: var(--danger-color);
            font-weight: 600;
        }

        /* Marks Display */
        .marks-display {
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            background: rgba(5, 150, 105, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(5, 150, 105, 0.2);
            font-size: 0.875rem;
        }

        /* Feedback */
        .feedback-text {
            max-width: 200px;
            color: var(--gray-600);
            font-size: 0.875rem;
            line-height: 1.4;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .assignments-table {
                font-size: 0.875rem;
            }
            
            .assignments-table th,
            .assignments-table td {
                padding: 0.75rem;
            }
        }

        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .assignments-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-buttons {
                justify-content: center;
            }
            
            /* Make table scrollable on mobile */
            .table-container {
                overflow-x: auto;
            }
            
            .assignments-table {
                min-width: 800px;
            }
        }

        /* Loading Animation */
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

        .assignments-container {
            animation: fadeInUp 0.6s ease-out;
        }

        .stat-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>

    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-tasks"></i>
                My Assignments
            </h1>
            <p>Track and manage all your course assignments in one place</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <?php
            // Reset result pointer and calculate stats
            $result->data_seek(0);
            $stats = ['pending' => 0, 'submitted' => 0, 'overdue' => 0, 'total' => 0];
            
            while ($row = $result->fetch_assoc()) {
                $status = strtolower(getStatus($row));
                if (isset($stats[$status])) {
                    $stats[$status]++;
                }
                $stats['total']++;
            }
            $result->data_seek(0); // Reset again for table display
            ?>
            
            <div class="stat-card pending">
                <i class="fas fa-clock"></i>
                <h3><?php echo $stats['pending']; ?></h3>
                <p>Pending Assignments</p>
            </div>
            
            <div class="stat-card submitted">
                <i class="fas fa-check-circle"></i>
                <h3><?php echo $stats['submitted']; ?></h3>
                <p>Submitted</p>
            </div>
            
            <div class="stat-card overdue">
                <i class="fas fa-exclamation-triangle"></i>
                <h3><?php echo $stats['overdue']; ?></h3>
                <p>Overdue</p>
            </div>
            
            <div class="stat-card">
                <i class="fas fa-list"></i>
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Assignments</p>
            </div>
        </div>

        <!-- Assignments Table -->
        <div class="assignments-container">
            <div class="assignments-header">
                <h2>
                    <i class="fas fa-clipboard-list"></i>
                    Assignment List
                </h2>
                <div class="filter-buttons">
                    <button class="filter-btn active" onclick="filterAssignments('all')">All</button>
                    <button class="filter-btn" onclick="filterAssignments('pending')">Pending</button>
                    <button class="filter-btn" onclick="filterAssignments('submitted')">Submitted</button>
                    <button class="filter-btn" onclick="filterAssignments('overdue')">Overdue</button>
                </div>
            </div>

            <?php if ($result->num_rows === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>No assignments found</h3>
                    <p>You don't have any assignments yet. Check back later for new assignments from your courses.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="assignments-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Subject</th>
                                <th>Title</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Marks</th>
                                <th>Feedback</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()) {
                                $status = getStatus($row);
                                $statusClass = strtolower($status);
                                $dueDate = new DateTime($row['due_date']);
                                $now = new DateTime();
                                $isUrgent = $dueDate->diff($now)->days <= 2 && $dueDate > $now;
                            ?>
                                <tr class="assignment-row" data-status="<?php echo $statusClass; ?>">
                                    <td>
                                        <span class="course-tag">
                                            <?php echo htmlspecialchars($row['course_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="subject-tag">
                                            <?php echo htmlspecialchars($row['subject_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="assignment-title">
                                            <?php echo htmlspecialchars($row['title']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="due-date <?php echo $isUrgent ? 'urgent' : ''; ?>">
                                            <?php echo $dueDate->format('M j, Y'); ?>
                                            <br>
                                            <small><?php echo $dueDate->format('g:i A'); ?></small>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php
                                            $statusIcons = [
                                                'pending' => 'fas fa-clock',
                                                'submitted' => 'fas fa-check-circle',
                                                'late' => 'fas fa-exclamation-triangle',
                                                'overdue' => 'fas fa-times-circle'
                                            ];
                                            ?>
                                            <i class="<?php echo $statusIcons[$statusClass] ?? 'fas fa-question-circle'; ?>"></i>
                                            <?php echo $status; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['marks_obtained'] !== null): ?>
                                        <span class="marks-display"><?= htmlspecialchars($row['marks_obtained']); ?></span>
                                        <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="feedback-text">
                                            <?= $row['feedback'] !== null ? htmlspecialchars($row['feedback']) : '-' ?>
                                        </div>
                                    </td>


                                    <td>
                                                                    <?php if ($status === "Submitted" || $status === "Late"): ?>
                                    <a href="view_submission.php?id=<?php echo $row['assignment_id']; ?>" 
                                    class="action-btn secondary">
                                        <i class="fas fa-eye"></i>
                                        View
                                    </a>
                                    <a href="edit_submission.php?id=<?php echo $row['assignment_id']; ?>" 
                                    class="action-btn primary">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </a>
                                <?php else: ?>
                                    <a href="submit_assignment.php?assignment_id=<?php echo $row['assignment_id']; ?>" 
                                    class="action-btn primary">
                                        <i class="fas fa-upload"></i>
                                        Submit
                                    </a>
                                <?php endif; ?>

                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filter assignments functionality
        function filterAssignments(status) {
            const rows = document.querySelectorAll('.assignment-row');
            const buttons = document.querySelectorAll('.filter-btn');
            
            // Update active button
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter rows
            rows.forEach(row => {
                const rowStatus = row.dataset.status;
                if (status === 'all' || rowStatus === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading animation
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            // Add hover effects to table rows
            const rows = document.querySelectorAll('.assignment-row');
            rows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
</body>
</html>