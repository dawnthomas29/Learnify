<?php
// student_sidebar.php
// This file contains the reusable sidebar for all student dashboard pages
// Make sure session is started before including this file

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// Get user initials for avatar
$user_initials = strtoupper(substr($_SESSION['user_name'], 0, 1));
if (isset($_SESSION['user_lastname'])) {
    $user_initials .= strtoupper(substr($_SESSION['user_lastname'], 0, 1));
}

// Get current page to highlight active navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Professional Student Sidebar CSS -->
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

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
    --sidebar-bg-start: #667eea;
    --sidebar-bg-end: #764ba2;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: var(--sidebar-width);
    height: 100vh;
    background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%);
    color: white;
    transition: all 0.3s ease;
    z-index: 1000;
    box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.sidebar::-webkit-scrollbar {
    width: 6px;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.3);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.5);
}

.sidebar.collapsed {
    width: var(--sidebar-collapsed-width);
}

.sidebar-header {
    padding: 1.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(10px);
}

.logo {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 700;
    font-size: 1.2rem;
    color: white;
    transition: all 0.3s ease;
    margin-bottom: 1.5rem;
}

.logo i {
    font-size: 1.5rem;
    color: var(--primary-color);
    background: white;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
    position: relative;
}

.user-profile:hover {
    transform: translateY(-2px);
    background: rgba(255, 255, 255, 0.15);
}

.user-avatar {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 16px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.user-details {
    flex: 1;
    min-width: 0;
}

.user-details h4 {
    color: white;
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 0.25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-details p {
    color: rgba(255, 255, 255, 0.7);
    font-size: 12px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.nav-menu {
    list-style: none;
    padding: 1rem 0;
}

.nav-section {
    margin-bottom: 2rem;
}

.nav-section-title {
    padding: 0 1.5rem 0.75rem 1.5rem;
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.6);
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
}

.nav-section-title::after {
    content: '';
    position: absolute;
    bottom: 0.25rem;
    left: 1.5rem;
    right: 1.5rem;
    height: 1px;
    background: linear-gradient(90deg, rgba(255, 255, 255, 0.3), transparent);
}

.nav-item {
    margin: 0.2rem 0;
}

.nav-link {
    display: flex;
    align-items: center;
    padding: 0.75rem 1.5rem;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s ease;
    position: relative;
    gap: 0.75rem;
    font-size: 14px;
    font-weight: 500;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    text-decoration: none;
    transform: translateX(5px);
}

.nav-link.active {
    background: rgba(255, 255, 255, 0.15);
    color: white;
    transform: translateX(5px);
}

.nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    height: 24px;
    width: 4px;
    background: linear-gradient(135deg, #22d3ee, #06b6d4);
    border-radius: 0 4px 4px 0;
    box-shadow: 0 0 8px rgba(34, 211, 238, 0.6);
}

.nav-link i {
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.nav-text {
    transition: all 0.3s ease;
    white-space: nowrap;
}

.notification-badge {
    background: var(--danger-color);
    color: white;
    font-size: 0.75rem;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: auto;
    font-weight: 600;
    min-width: 18px;
    text-align: center;
    animation: pulse-notification 2s infinite;
}

@keyframes pulse-notification {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.submenu {
    list-style: none;
    max-height: 0;
    overflow: hidden;
    transition: all 0.3s ease;
    background: rgba(0, 0, 0, 0.1);
}

.submenu.open {
    max-height: 500px;
    padding: 0.5rem 0;
}

.submenu .nav-link {
    padding: 0.5rem 1.5rem 0.5rem 3.5rem;
    font-size: 0.9rem;
}

.nav-link .fa-chevron-down {
    transition: transform 0.3s ease;
    font-size: 0.8rem;
    margin-left: auto;
}

.nav-item:has(.submenu.open) > .nav-link .fa-chevron-down {
    transform: rotate(180deg);
}

.sidebar.collapsed .nav-text {
    opacity: 0;
    visibility: hidden;
}

.sidebar.collapsed .fa-chevron-down {
    opacity: 0;
    visibility: hidden;
}

.sidebar.collapsed .submenu {
    display: none;
}

.sidebar.collapsed .nav-link {
    justify-content: center;
    padding: 0.75rem;
}

.sidebar.collapsed .user-profile {
    flex-direction: column;
    text-align: center;
}

.sidebar.collapsed .user-details {
    display: none;
}


.help-btn {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.2);
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.help-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-1px);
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
    cursor: pointer;
    transition: all 0.3s ease;
    display: none;
}

.mobile-menu-btn:hover {
    background: var(--primary-dark);
    transform: scale(1.05);
}

/* Mobile Responsiveness */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        z-index: 1001;
    }

    .sidebar.mobile-open {
        transform: translateX(0);
        box-shadow: 0 0 50px rgba(0, 0, 0, 0.5);
    }

    .mobile-menu-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .sidebar.mobile-open::before {
        content: '';
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: -1;
    }
}

@media (min-width: 769px) {
    .mobile-menu-btn {
        display: none !important;
    }
}

/* Tooltips for collapsed sidebar */
.sidebar.collapsed .nav-link {
    position: relative;
}

.sidebar.collapsed .nav-link::after {
    content: attr(data-tooltip);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-size: 0.875rem;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    margin-left: 10px;
    z-index: 1000;
}

.sidebar.collapsed .nav-link:hover::after {
    opacity: 1;
    visibility: visible;
}

/* Loading animations */
@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.nav-item {
    animation: slideInLeft 0.6s ease forwards;
    opacity: 0;
}

.nav-item:nth-child(1) { animation-delay: 0.1s; }
.nav-item:nth-child(2) { animation-delay: 0.15s; }
.nav-item:nth-child(3) { animation-delay: 0.2s; }
.nav-item:nth-child(4) { animation-delay: 0.25s; }
.nav-item:nth-child(5) { animation-delay: 0.3s; }
.nav-item:nth-child(6) { animation-delay: 0.35s; }
.nav-item:nth-child(7) { animation-delay: 0.4s; }
.nav-item:nth-child(8) { animation-delay: 0.45s; }
.nav-item:nth-child(9) { animation-delay: 0.5s; }
</style>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleMobileSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- Student Sidebar -->
<aside class="sidebar" id="studentSidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <span class="nav-text">Learnify</span>
        </div>
        <div class="user-profile">
            <div class="user-avatar">
                <?php echo $user_initials; ?>
            </div>
            <div class="user-details">
                <h4><?php echo htmlspecialchars($_SESSION['user_name']); ?></h4>
                <p><?php echo isset($_SESSION['user_course']) ? htmlspecialchars($_SESSION['user_course']) : 'Student'; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav>
        <ul class="nav-menu">
            
                
                <div class="nav-item">
                    <a href="student_dashboard.php" class="nav-link <?php echo ($current_page == 'student_dashboard.php') ? 'active' : ''; ?>" data-tooltip="Dashboard">
                        <i class="fas fa-home"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="student_profile.php" name="profile_div" class="nav-link <?php echo ($current_page == 'student_profile.php') ? 'active' : ''; ?>" data-tooltip="My Profile">
                        <i class="fas fa-user"></i>
                        <span class="nav-text">My Profile</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="courses.php" class="nav-link <?php echo ($current_page == 'courses.php') ? 'active' : ''; ?>" data-tooltip="Explore Courses">
                        <i class="fas fa-compass"></i>
                        <span class="nav-text">Explore Courses</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="student_my_courses.php" class="nav-link <?php echo ($current_page == 'student_my_courses.php') ? 'active' : ''; ?>" data-tooltip="My Courses">
                        <i class="fas fa-book"></i>
                        <span class="nav-text">My Courses</span>
                    </a>
                </div>
            </li>

            <!-- Academic Section -->
            
                
                <div class="nav-item">
                    <a href="student_assignments.php" class="nav-link <?php echo ($current_page == 'assignments.php') ? 'active' : ''; ?>" data-tooltip="Assignments">
                        <i class="fas fa-tasks"></i>
                        <span class="nav-text">Assignments</span>
                        
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="student_view_grades.php" class="nav-link <?php echo ($current_page == 'grades.php') ? 'active' : ''; ?>" data-tooltip="Grades">
                        <i class="fas fa-chart-bar"></i>
                        <span class="nav-text">Grades</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="student_liveclass.php" class="nav-link <?php echo ($current_page == 'schedule.php') ? 'active' : ''; ?>" data-tooltip="Schedule">
                        <i class="fas fa-calendar-alt"></i>
                        <span class="nav-text">Live Classes</span>
                    </a>
                </div>
                 <div class="nav-item">
                    <a href="student_view_attendance.php" class="nav-link"  data-tooltip="Exams">
                        <i class="fas fa-question"></i>
                        <span class="nav-text">Attendance</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="student-take-test.php" class="nav-link"  data-tooltip="Exams">
                        <i class="fas fa-clipboard-check"></i>
                        <span class="nav-text">Exams</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="ask_doubts.php" class="nav-link"  data-tooltip="Exams">
                        <i class="fas fa-question"></i>
                        <span class="nav-text">Ask doubts</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="view_answers_from_teachers.php" class="nav-link"  data-tooltip="Exams">
                            
<i class="fas fa-lightbulb view-doubts-icon"></i>

                        <span class="nav-text">View Doubt Answers</span>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="feedback_form.php" class="nav-link"  data-tooltip="Exams">
          
                    <i class="fas fa-comments feedback-sessions-icon"></i>
                        <span class="nav-text">FeedBack</span>
                    </a>
                </div>
            

        
                
                <div class="nav-item">
                    <a href="contact.php" class="nav-link <?php echo ($current_page == 'help.php') ? 'active' : ''; ?>" data-tooltip="Help & Support">
                        <i class="fas fa-question-circle"></i>
                        <span class="nav-text">Help & Support</span>
                    </a>
                </div>
                
                <div class="nav-item">
                    <a href="logout.php" name="logout_div" class="nav-link" data-tooltip="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="nav-text">Logout</span>
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    
</aside>

<!-- Student Sidebar JavaScript -->
<script>
// Mobile Sidebar Toggle
function toggleMobileSidebar() {
    const sidebar = document.getElementById('studentSidebar');
    sidebar.classList.toggle('mobile-open');
}

// Support chat function
function openSupportChat() {
    const helpBtn = event.target;
    helpBtn.style.transform = 'scale(0.95)';
    setTimeout(() => {
        helpBtn.style.transform = 'scale(1)';
    }, 150);
    
    alert('Support chat would open here. You can integrate with your help desk system.');
    // You can integrate with your actual support system here
}

// Initialize sidebar functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('studentSidebar');
    
    // Close mobile sidebar when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !e.target.classList.contains('mobile-menu-btn')) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
        }
    });
    
    // Add smooth scrolling to sidebar
    sidebar.style.scrollBehavior = 'smooth';
    
    // Set active link based on current page
    const currentPage = window.location.pathname.split('/').pop();
    const currentLink = document.querySelector(`a[href="${currentPage}"]`);
    if (currentLink && currentLink.classList.contains('nav-link')) {
        currentLink.classList.add('active');
        
        // Remove active class from other links
        document.querySelectorAll('.nav-link.active').forEach(link => {
            if (link !== currentLink) {
                link.classList.remove('active');
            }
        });
    }
    
    // Add keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
            toggleMobileSidebar();
        }
    });
    
    // Add focus management for accessibility
    const navLinks = sidebar.querySelectorAll('.nav-link');
    
    navLinks.forEach((link, index) => {
        link.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextLink = navLinks[index + 1];
                if (nextLink) nextLink.focus();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevLink = navLinks[index - 1];
                if (prevLink) prevLink.focus();
            }
        });
    });
    
    // Initialize loading animations
    setTimeout(() => {
        document.querySelectorAll('.nav-item').forEach(el => {
            el.style.opacity = '1';
        });
    }, 100);
});

// Function to update notification badges
function updateNotificationBadge(linkSelector, count) {
    const link = document.querySelector(linkSelector);
    if (link) {
        let badge = link.querySelector('.notification-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'notification-badge';
                link.appendChild(badge);
            }
            badge.textContent = count;
        } else if (badge) {
            badge.remove();
        }
    }
}

// Example usage:
// updateNotificationBadge('a[href="assignments.php"]', 5);
// updateNotificationBadge('a[href="messages.php"]', 2);
// updateNotificationBadge('a[href="announcements.php"]', 1);
</script>