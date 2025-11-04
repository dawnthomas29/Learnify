<?php
require '../Databaseconnection.php'; // Update path if needed

$teacher_id = $_SESSION['user_id'] ?? '';
$subjects_for_menu = [];
$subject = null;

if ($teacher_id) {
    // Query to fetch all subjects for menu/listing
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

    // If you need just one subject separately (e.g., for direct link)
    if (!empty($subjects_for_menu)) {
        $subject = $subjects_for_menu[0]; // Just pick the first one
    }
}
?>

<!-- Professional Sidebar CSS -->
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

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    line-height: 1.6;
    overflow-x: hidden;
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
    display: flex;
    align-items: center;
    justify-content: space-between;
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

.toggle-btn {
    background: rgba(255, 255, 255, 0.1);
    border: none;
    color: white;
    width: 35px;
    height: 35px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.toggle-btn:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: scale(1.05);
}

.nav-menu {
    list-style: none;
    padding: 1rem 0;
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
    cursor: pointer;
}

.nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    text-decoration: none;
}

.nav-link.active {
    background: rgba(255, 255, 255, 0.15);
    color: white;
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

.submenu {
    list-style: none;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease, padding 0.4s ease;
    background: rgba(0, 0, 0, 0.1);
}

.submenu.open {
    max-height: 1000px;
    padding: 0.5rem 0;
}

.submenu .nav-link {
    padding: 0.5rem 1.5rem 0.5rem 3.5rem;
    font-size: 0.9rem;
}

.submenu .nav-link:hover {
    background: rgba(255, 255, 255, 0.1);
}

.submenu .nav-link.active {
    background: rgba(255, 255, 255, 0.15);
}

.submenu .submenu .nav-link {
    padding-left: 5rem;
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.7);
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

.sidebar.collapsed .logo .nav-text {
    opacity: 0;
    visibility: hidden;
}

.sidebar.collapsed .nav-link {
    justify-content: center;
    padding: 0.75rem;
}

.main-container {
    margin-left: var(--sidebar-width);
    transition: all 0.3s ease;
    min-height: 100vh;
    padding: 2rem;
}

.main-container.expanded {
    margin-left: var(--sidebar-collapsed-width);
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

@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        z-index: 1001;
    }

    .sidebar.mobile-open {
        transform: translateX(0);
        box-shadow: 0 0 50px rgba(0, 0, 0, 0.5);
    }

    .main-container {
        margin-left: 0;
        padding: 1rem;
    }

    .main-container.expanded {
        margin-left: 0;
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

.nav-link:focus {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}

.sidebar {
    scroll-behavior: smooth;
}

.nav-badge {
    background: var(--danger-color);
    color: white;
    font-size: 0.75rem;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: auto;
    font-weight: 600;
    min-width: 18px;
    text-align: center;
}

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

.content-header {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    padding: 2rem;
    border-radius: 15px;
    margin-bottom: 2rem;
}

.content-header h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 1rem;
}

.content-header p {
    font-size: 1.1rem;
    opacity: 0.9;
}
</style>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleMobileSidebar()">
    <i class="fas fa-bars"></i>
</button>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
            <span class="nav-text">Learnify</span>
        </div>
        <button class="toggle-btn" id="toggleSidebar">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    <nav>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="teacher_dashboard.php" class="nav-link" data-tooltip="Dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('subjects-menu', event)" data-tooltip="My Subjects">
                    <i class="fas fa-list"></i>
                    <span class="nav-text">My Subjects</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="subjects-menu">
                    <li><a href="teacher_addchapter.php" class="nav-link">Add Chapter</a></li>
                    <li><a href="overview.php" class="nav-link">Overview</a></li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="toggleSubmenu('manage-chapters-menu', event)">
                            <span class="nav-text">Manage Chapters</span>
                            <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="submenu" id="manage-chapters-menu">
                            <?php if (empty($subjects_for_menu)): ?>
                                <li><a href="#" class="nav-link"><span style="font-style: italic; opacity: 0.6;">No subjects assigned</span></a></li>
                            <?php else: ?>
                                <?php foreach ($subjects_for_menu as $row): ?>
                                    <li>
                                        <a href="teacher_viewchapter.php?course_id=<?= htmlspecialchars($row['course_id']) ?>&subject_id=<?= htmlspecialchars($row['subject_id']) ?>" class="nav-link">
                                            <?= htmlspecialchars($row['subject_name']) ?> (<?= htmlspecialchars($row['course_name']) ?>)
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('content-menu', event)" data-tooltip="Content & Chapters">
                    <i class="fas fa-file-alt"></i>
                    <span class="nav-text">Content & Chapters</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="content-menu">
                    <li><a href="upload_content.php" class="nav-link">Upload Content</a></li>
                    <li><a href="teacher_viewcontents.php" class="nav-link">Manage Chapter Content</a></li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" data-page="students" data-tooltip="Students">
                    <i class="fas fa-users"></i>
                    <span class="nav-text">Students</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('assessment-menu', event)" data-tooltip="Assessments">
                    <i class="fas fa-clipboard-check"></i>
                    <span class="nav-text">Assessments</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="assessment-menu">
                    <li><a href="create_exam.php" class="nav-link">Create Test</a></li>
                    <li><a href="exam_management.php" class="nav-link">Test Management</a></li>
                    <li><a href="exam_result_overview.php" class="nav-link">Grade Book</a></li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('assignments-menu', event)" data-tooltip="Assignments">
                    <i class="fas fa-tasks"></i>
                    <span class="nav-text">Assignments</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="assignments-menu">
                    <li><a href="create_assignment.php" class="nav-link">Create Assignment</a></li>
                    <li><a href="teacher_assignments.php" class="nav-link">Manage Assignments</a></li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('contacts-menu', event)" data-tooltip="Contact">
                    <i class="fas fa-phone"></i>
                    <span class="nav-text">Contact</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="contacts-menu">
                    <li><a href="teacher_contact.php" class="nav-link">Reach Us</a></li>
                </ul>
            </li>

            <li class="nav-item">
                <a href="#" class="nav-link" onclick="toggleSubmenu('live-menu', event)" data-tooltip="Live Classes">
                    <i class="fas fa-video"></i>
                    <span class="nav-text">Live Classes</span>
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="submenu" id="live-menu">
                    <li><a href="create_class.php" class="nav-link">Schedule Session</a></li>
                    <li><a href="teacher_liveclass.php" class="nav-link">Upcoming Classes</a></li>
                </ul>
            </li>
            <li class="nav-item">
                <a href="teacher_attendance.php" class="nav-link" data-tooltip="Answer Doubts">
                   <i class="fas fa-clipboard-check nav-icon"></i>
                    <span class="nav-text">Attendance</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="answer_doubts.php" class="nav-link" data-tooltip="Answer Doubts">
                    <i class="fas fa-question"></i>
                    <span class="nav-text">Answer Doubts</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="../feedback_form.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    <span class="nav-text">FeedBack</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="teacher_profile.php" class="nav-link" data-tooltip="Profile">
                    <i class="fas fa-user"></i>
                    <span class="nav-text">Profile</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="../logout.php" class="nav-link" data-tooltip="Logout">
                    <i class="fas fa-arrow-left"></i>
                    <span class="nav-text">Logout</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<script>
// Improved Submenu Toggle Function with event handling
function toggleSubmenu(menuId, event) {
    // Prevent default link behavior and event propagation
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    const submenu = document.getElementById(menuId);
    if (!submenu) return;
    
    const isCurrentlyOpen = submenu.classList.contains('open');
    
    // Toggle the clicked submenu
    submenu.classList.toggle('open');
    
    // Only close sibling submenus at the same level, not nested ones
    const parentLi = submenu.parentElement;
    const parentUl = parentLi.parentElement;
    
    // Get all direct sibling nav-items
    const siblingItems = Array.from(parentUl.children).filter(child => 
        child.classList.contains('nav-item') && child !== parentLi
    );
    
    // Close sibling submenus
    siblingItems.forEach(item => {
        const siblingSubmenu = item.querySelector(':scope > .submenu');
        if (siblingSubmenu && siblingSubmenu.classList.contains('open')) {
            siblingSubmenu.classList.remove('open');
        }
    });
}

// Mobile Sidebar Toggle
function toggleMobileSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('mobile-open');
}

// Main Sidebar Functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const toggleBtn = document.getElementById('toggleSidebar');

    // Desktop sidebar collapse toggle
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
        });
    }

    // Navigation link handling for pages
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

    // Close mobile sidebar when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            if (!sidebar.contains(e.target) && e.target !== mobileMenuBtn && !mobileMenuBtn.contains(e.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });

    // Responsive handling
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
        }
    });

    // Set active link based on current page
    const currentPage = window.location.pathname.split('/').pop();
    const currentLink = document.querySelector(`a[href="${currentPage}"]`);
    if (currentLink && currentLink.classList.contains('nav-link')) {
        currentLink.classList.add('active');
        
        // Auto-expand all parent submenus
        let parentElement = currentLink.closest('.submenu');
        while (parentElement) {
            parentElement.classList.add('open');
            parentElement = parentElement.parentElement.closest('.submenu');
        }
    }

    // Add smooth scrolling to sidebar
    sidebar.style.scrollBehavior = 'smooth';
});
</script>