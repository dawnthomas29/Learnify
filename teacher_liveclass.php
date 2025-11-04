<?php
include '../Databaseconnection.php';
session_start();

// Ensure logged in and is a teacher
if (!isset($_SESSION['user_id']) || strpos($_SESSION['user_id'], 'TR') !== 0) {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$now = date('Y-m-d H:i:s');

// Fetch classes created by teacher and not expired
$stmt = $conn->prepare("
    SELECT c.*, s.subject_name, co.course_name
    FROM classes c
    JOIN subjects s ON c.subject_id = s.subject_id
    LEFT JOIN courses co ON c.course_id = co.course_id
    WHERE c.teacher_id = ? AND c.due_date >= ?
    ORDER BY c.due_date ASC
");
$stmt->bind_param("ss", $teacher_id, $now);
$stmt->execute();
$classes = $stmt->get_result();
$total_classes = $classes->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Classes</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
    margin-left: 250px; /* Account for sidebar */
}

body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('data:image/svg+xml,<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="%23ffffff" fill-opacity="0.03"><circle cx="30" cy="30" r="2"/></g></g></svg>');
    pointer-events: none;
    z-index: -1;
}

.container {
    max-width: 900px; /* Reduced from 1200px */
    margin: 0 auto;
    animation: fadeIn 0.6s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.header-section {
    text-align: center;
    margin-bottom: 2rem;
    color: white;
}

.main-title {
    font-size: 2.5rem; /* Reduced from 3rem */
    font-weight: 800;
    margin-bottom: 1rem;
    background: linear-gradient(45deg, #fff, #e0e7ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 4px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
}

.title-icon {
    background: rgba(255,255,255,0.1);
    padding: 1rem;
    border-radius: 20px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
}

.stats-bar {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(20px);
    border-radius: 16px; /* Reduced from 20px */
    padding: 1rem; /* Reduced from 1.5rem */
    margin-bottom: 1.5rem; /* Reduced from 2rem */
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #374151;
}

.stat-icon {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    padding: 12px;
    border-radius: 12px;
    font-size: 1.2rem;
}

.stat-text {
    font-size: 1.1rem;
    font-weight: 600;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: 800;
    color: #4f46e5;
}

.classes-container {
    background: rgba(255,255,255,0.95);
    backdrop-filter: blur(20px);
    border-radius: 20px; /* Reduced from 24px */
    box-shadow: 
        0 15px 20px -5px rgba(0, 0, 0, 0.1),
        0 8px 8px -5px rgba(0, 0, 0, 0.04); /* Reduced shadow */
    border: 1px solid rgba(255,255,255,0.2);
    overflow: hidden;
}

.table-header {
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
    color: white;
    padding: 1rem 1.5rem; /* Reduced padding */
    display: flex;
    align-items: center;
    gap: 0.75rem; /* Reduced gap */
}

.table-header h2 {
    font-size: 1.25rem; /* Reduced from 1.5rem */
    font-weight: 700;
}

.table-wrapper {
    overflow-x: auto;
}

.classes-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.classes-table thead th {
    background: #f8fafc;
    padding: 1rem 1.25rem; /* Reduced padding */
    font-weight: 600;
    font-size: 0.875rem;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    z-index: 10;
}

.classes-table tbody tr {
    transition: all 0.2s ease;
    border-bottom: 1px solid #f1f5f9;
}

.classes-table tbody tr:hover {
    background: linear-gradient(90deg, #f8fafc, #f1f5f9);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.1);
}

.classes-table tbody td {
    padding: 1.25rem; /* Reduced padding */
    vertical-align: middle;
}

.class-name {
    font-weight: 600;
    color: #1f2937;
    font-size: 1.1rem;
}

.badges-container {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.subject-badge {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 600;
    box-shadow: 0 4px 6px rgba(59, 130, 246, 0.2);
}

.course-badge {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 600;
    box-shadow: 0 4px 6px rgba(139, 92, 246, 0.2);
}

.due-date {
    font-weight: 600;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.due-date.overdue {
    color: #dc2626;
}

.due-date.upcoming {
    color: #d97706;
}

.due-date:not(.overdue):not(.upcoming) {
    color: #059669;
}

.actions-container {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.action-btn {
    padding: 0.75rem 1.25rem;
    color: white;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    text-transform: uppercase;
    letter-spacing: 0.025em;
    position: relative;
    overflow: hidden;
}

.action-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.action-btn:hover::before {
    left: 100%;
}

.join-btn.join {
    background: linear-gradient(135deg, #10b981, #059669);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.join-btn.join:hover {
    background: linear-gradient(135deg, #059669, #047857);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
}

.join-btn.edit {
    background: linear-gradient(135deg, #4f46e5, #3730a3);
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
}

.join-btn.edit:hover {
    background: linear-gradient(135deg, #3730a3, #312e81);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(79, 70, 229, 0.4);
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #6b7280;
}

.empty-icon {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 1rem;
}

.empty-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #374151;
}

.empty-text {
    font-size: 1.1rem;
    color: #6b7280;
}

/* Status indicators */
.status-indicator {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 0.5rem;
}

.status-indicator.live {
    background: #10b981;
    box-shadow: 0 0 8px rgba(16, 185, 129, 0.5);
    animation: pulse 2s infinite;
}

.status-indicator.upcoming {
    background: #f59e0b;
}

.status-indicator.overdue {
    background: #ef4444;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

/* Responsive Design */
@media (max-width: 1024px) {
    body {
        margin-left: 0; /* Remove sidebar margin on tablets */
    }
    
    .container {
        margin: 0 1rem;
    }
    
    .main-title {
        font-size: 2rem; /* Further reduced */
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .stats-bar {
        flex-direction: column;
        align-items: center;
    }
}

@media (max-width: 768px) {
    body {
        padding: 0.75rem; /* Reduced padding */
        margin-left: 0;
    }
    
    .main-title {
        font-size: 1.75rem; /* Further reduced */
    }
    
    .classes-table thead {
        display: none;
    }
    
    .classes-table tbody tr {
        display: block;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        margin-bottom: 1rem;
        padding: 1rem;
        background: white;
    }
    
    .classes-table tbody td {
        display: block;
        padding: 0.5rem 0;
        border: none;
    }
    
    .classes-table tbody td::before {
        content: attr(data-label) ": ";
        font-weight: 600;
        color: #374151;
        display: inline-block;
        width: 120px;
    }
    
    .actions-container {
        justify-content: flex-start;
        margin-top: 1rem;
    }
}

/* High contrast mode */
@media (prefers-contrast: high) {
    .classes-container {
        border: 2px solid #000;
    }
    
    .action-btn {
        border: 1px solid rgba(255,255,255,0.5);
    }
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}

/* Loading states */
.loading {
    opacity: 0.7;
    pointer-events: none;
}

/* Print styles */
@media print {
    body {
        background: white;
        color: black;
    }
    
    .action-btn {
        display: none;
    }
    
    .classes-container {
        box-shadow: none;
        border: 1px solid #ccc;
    }
}
</style>
</head>
<body>
<?php include 'teacher_sidebar.php'; ?>

<div class="container">
    <div class="header-section">
        <h1 class="main-title">
            <div class="title-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            Your Classes
        </h1>
    </div>
    
    <div class="stats-bar">
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <div class="stat-text">Active Classes</div>
                <div class="stat-number"><?= $total_classes ?></div>
            </div>
        </div>
        
        <div class="stat-item">
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-text">
                <?= date('l, F j, Y') ?>
            </div>
        </div>
        
       
    </div>

    <div class="classes-container">
        <div class="table-header">
            <i class="fas fa-list"></i>
            <h2>Class Schedule</h2>
        </div>
        
        <?php if($total_classes > 0): ?>
            <div class="table-wrapper">
                <table class="classes-table">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Subject & Course</th>
                            <th>Due Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $classes->fetch_assoc()): ?>
                        <?php 
                        $due = new DateTime($row['due_date']);
                        $now_dt = new DateTime();
                        $is_overdue = $due < $now_dt;
                        $is_upcoming = !$is_overdue && $due->diff($now_dt)->days <=1;
                        ?>
                        <tr>
                            <td data-label="Class Name">
                                <div class="class-name">
                                    <?= htmlspecialchars($row['class_name']) ?>
                                </div>
                            </td>
                            <td data-label="Subject & Course">
                                <div class="badges-container">
                                    <span class="subject-badge">
                                        <i class="fas fa-book-open"></i>
                                        <?= htmlspecialchars($row['subject_name']) ?>
                                    </span>
                                    <?php if(!empty($row['course_name'])): ?>
                                        <span class="course-badge">
                                            <i class="fas fa-graduation-cap"></i>
                                            <?= htmlspecialchars($row['course_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Due Date">
                                <div class="due-date <?= $is_overdue?'overdue':($is_upcoming?'upcoming':'') ?>">
                                    <span class="status-indicator <?= $is_overdue?'overdue':($is_upcoming?'upcoming':'live') ?>"></span>
                                    <div>
                                        <i class="fas fa-calendar-alt"></i>
                                        <?= $due->format('M d, Y') ?>
                                        <br>
                                        <small style="opacity: 0.8;">
                                            <i class="fas fa-clock"></i>
                                            <?= $due->format('H:i') ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Actions">
                                <div class="actions-container">
                                    <a href="../join_class.php?room=<?= urlencode($row['room_name']) ?>" 
                                       target="_blank" 
                                       class="action-btn join-btn join">
                                        <i class="fas fa-video"></i>
                                        Join
                                    </a>
                                    <a href="edit_liveclass.php?class_id=<?= $row['class_id'] ?>" 
                                       class="action-btn join-btn edit">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h3 class="empty-title">No Active Classes</h3>
                <p class="empty-text">You don't have any active classes at the moment. Create a new class to get started!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add click animation to action buttons
    const actionBtns = document.querySelectorAll('.action-btn');
    
    actionBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // Auto-refresh page every 5 minutes to update class status
    setInterval(() => {
        window.location.reload();
    }, 300000); // 5 minutes
    
    // Add loading states for navigation
    const links = document.querySelectorAll('a[href]');
    links.forEach(link => {
        link.addEventListener('click', function() {
            if (!this.target || this.target === '_self') {
                this.classList.add('loading');
            }
        });
    });
});

// Add CSS for ripple effect
const style = document.createElement('style');
style.textContent = `
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255,255,255,0.6);
        transform: scale(0);
        animation: ripple-animation 0.6s linear;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>