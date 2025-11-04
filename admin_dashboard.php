<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learnify Admin Dashboard</title>
    <style>
        /* ================================ */
        /* REPORT SYSTEM CSS */
        /* ================================ */

        .report-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.1);
            margin: 20px 0;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(102, 126, 234, 0.1);
        }

        .report-title {
            margin: 0;
            color: #2c3e50;
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .form-select {
            padding: 10px 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 8px;
            background: white;
            font-size: 14px;
            min-width: 150px;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
        }

        /* User Statistics Section */
        .user-stats-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.1);
            margin: 20px 0;
        }

        .user-stats-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(102, 126, 234, 0.1);
        }

        .live-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .live-dot {
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .detailed-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .detailed-stat-card {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .detailed-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .detailed-stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .detailed-stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1;
            margin-bottom: 8px;
        }

        .detailed-stat-label {
            font-size: 0.85rem;
            color: #7f8c8d;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Report Content Styling */
        #reportContent {
            min-height: 200px;
            transition: all 0.3s ease;
        }

        .report-placeholder {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .placeholder-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .report-placeholder p {
            font-size: 1.1rem;
            margin: 0;
        }

        /* Loading Spinner */
        .loading-spinner {
            text-align: center;
            padding: 60px 20px;
            color: #667eea;
        }

        .spinner {
            border: 4px solid rgba(102, 126, 234, 0.1);
            border-radius: 50%;
            border-top: 4px solid #667eea;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Report Results */
        .report-result {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .report-result-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(102, 126, 234, 0.1);
        }

        .report-result-header h4 {
            margin: 0;
            color: #2c3e50;
            font-size: 1.3rem;
            font-weight: 600;
        }

        .report-period {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .summary-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1;
            margin-bottom: 8px;
        }

        .summary-label {
            font-size: 0.9rem;
            color: #7f8c8d;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Data Table */
        .data-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .data-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 0.95rem;
        }

        .data-table tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            margin: 20px 0;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .report-header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .report-controls {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .form-select {
                min-width: 140px;
            }
        }

        @media (max-width: 768px) {
            .report-section {
                padding: 20px;
                margin: 15px 0;
            }
            
            .report-controls {
                flex-direction: column;
                gap: 12px;
                width: 100%;
            }
            
            .form-select,
            .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .summary-cards {
                grid-template-columns: 1fr;
            }
            
            .detailed-stats {
                grid-template-columns: 1fr;
            }
            
            .data-table {
                overflow-x: auto;
            }
            
            .data-table table {
                min-width: 500px;
            }
        }
    </style>
</head>
<body>
    <?php
    // ================================
    // PHP CODE FOR DYNAMIC DATA
    // ================================

    // Handle AJAX report generation
    if (isset($_POST['generate_report'])) {
        header('Content-Type: application/json');
        
        include '../Databaseconnection.php';
        
        $reportType = $_POST['report_type'] ?? 'user-report';
        $reportPeriod = $_POST['report_period'] ?? 'monthly';
        
        // Get date range based on period
        switch($reportPeriod) {
            case 'weekly':
                $dateCondition = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case 'monthly':
                $dateCondition = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'quarterly':
                $dateCondition = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
                break;
            case 'yearly':
                $dateCondition = "DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)";
                break;
            default:
                $dateCondition = "1=1"; // All time
        }
        
        $reportData = [];
        
        switch($reportType) {
            case 'user-report':
                $query = "SELECT 
                            COUNT(*) as total_users,
                            SUM(CASE WHEN is_blocked = 0 THEN 1 ELSE 0 END) as active_users,
                            SUM(CASE WHEN is_blocked = 1 THEN 1 ELSE 0 END) as blocked_users,
                            r.role_name,
                            COUNT(u.user_id) as role_count
                          FROM users u 
                          LEFT JOIN roles r ON u.role_id = r.role_id 
                          WHERE $dateCondition
                          GROUP BY r.role_name";
                
                $result = $conn->query($query);
                $reportData = [
                    'title' => 'User Report',
                    'period' => ucfirst($reportPeriod),
                    'data' => [],
                    'summary' => []
                ];
                
                $totalUsers = 0;
                $activeUsers = 0;
                $blockedUsers = 0;
                
                while($row = $result->fetch_assoc()) {
                    $reportData['data'][] = $row;
                    $totalUsers += $row['role_count'];
                    if (isset($row['active_users'])) $activeUsers += $row['active_users'];
                    if (isset($row['blocked_users'])) $blockedUsers += $row['blocked_users'];
                }
                
                $reportData['summary'] = [
                    'total_users' => $totalUsers,
                    'active_users' => $activeUsers,
                    'blocked_users' => $blockedUsers
                ];
                break;
                
            case 'course-report':
                $reportData = [
                    'title' => 'Course Report',
                    'period' => ucfirst($reportPeriod),
                    'data' => [
                        ['course_name' => 'Sample Course 1', 'enrollments' => 45, 'completion_rate' => 78],
                        ['course_name' => 'Sample Course 2', 'enrollments' => 32, 'completion_rate' => 65]
                    ]
                ];
                break;
                
            case 'payment-report':
                $reportData = [
                    'title' => 'Payment Report',
                    'period' => ucfirst($reportPeriod),
                    'data' => [
                        'total_payments' => 150,
                        'successful_payments' => 142,
                        'failed_payments' => 8,
                        'total_revenue' => 15750.00
                    ]
                ];
                break;
                
            case 'performance-report':
                $reportData = [
                    'title' => 'Performance Report',
                    'period' => ucfirst($reportPeriod),
                    'data' => [
                        ['user_name' => 'John Doe', 'courses_enrolled' => 5, 'courses_completed' => 4, 'avg_progress' => 85],
                        ['user_name' => 'Jane Smith', 'courses_enrolled' => 3, 'courses_completed' => 3, 'avg_progress' => 92]
                    ]
                ];
                break;
        }
        
        $conn->close();
        echo json_encode($reportData);
        exit;
    }

    // Get live user statistics
    include '../Databaseconnection.php';

    // Get counts for all user types
    $userCountQuery = "SELECT COUNT(*) as total_users FROM users";
    $studentCountQuery = "SELECT COUNT(*) as total_students FROM users WHERE role_id = 1";
    $teacherCountQuery = "SELECT COUNT(*) as total_teachers FROM users WHERE role_id = 2";
    $adminCountQuery = "SELECT COUNT(*) as total_admins FROM users WHERE role_id = 3";
    
    // Get active/blocked counts
    $activeUsersQuery = "SELECT COUNT(*) as active_users FROM users WHERE is_blocked = 0";
    $blockedUsersQuery = "SELECT COUNT(*) as blocked_users FROM users WHERE is_blocked = 1";
    
    // Get recent registrations (last 30 days)
    $recentUsersQuery = "SELECT COUNT(*) as recent_users FROM users WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";

    $userCount = $conn->query($userCountQuery)->fetch_assoc()['total_users'];
    $studentCount = $conn->query($studentCountQuery)->fetch_assoc()['total_students'];
    $teacherCount = $conn->query($teacherCountQuery)->fetch_assoc()['total_teachers'];
    $adminCount = $conn->query($adminCountQuery)->fetch_assoc()['total_admins'] ?? 0;
    $activeUsers = $conn->query($activeUsersQuery)->fetch_assoc()['active_users'];
    $blockedUsers = $conn->query($blockedUsersQuery)->fetch_assoc()['blocked_users'];
    $recentUsers = $conn->query($recentUsersQuery)->fetch_assoc()['recent_users'];
    ?>

    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Dashboard Content -->
        <div id="dashboard" class="content-area active">
            <div class="header">
                <h2>Dashboard Overview</h2>
                <div class="header-actions">
                    
                        <a href="../Homepage.php" target="_blank" style="text-decoration: none;">
                        <button class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <!-- Logout Icon -->
                                <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                            </svg>
                            Logout
                        </button>
                        </a>
                </div>
            </div>

            <div class="stats-grid">
                <!-- Total Users Card -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Users</span>
                        <div class="stat-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                                <path d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zM4 18v-4h3v4H4z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-number"><?= number_format($userCount) ?></div>
                </div>

                <!-- Total Students Card -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Students</span>
                        <div class="stat-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                                <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-number"><?= number_format($studentCount) ?></div>
                </div>

                <!-- Total Teachers Card -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Teachers</span>
                        <div class="stat-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="white">
                                <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3L1 9l11 6 9-4.91V17h2V9L12 3z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="stat-number"><?= number_format($teacherCount) ?></div>
                </div>
            </div>

            <!-- Detailed User Statistics -->
            <div class="user-stats-section">
                <div class="user-stats-header">
                    <h3 class="report-title">Current User Statistics</h3>
                    <div class="live-indicator">
                        <div class="live-dot"></div>
                        Live Data
                    </div>
                </div>
                
                <div class="detailed-stats">
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($userCount) ?></div>
                        <div class="detailed-stat-label">Total Users</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($activeUsers) ?></div>
                        <div class="detailed-stat-label">Active Users</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($blockedUsers) ?></div>
                        <div class="detailed-stat-label">Blocked Users</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($recentUsers) ?></div>
                        <div class="detailed-stat-label">New Users (30 Days)</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($studentCount) ?></div>
                        <div class="detailed-stat-label">Students</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($teacherCount) ?></div>
                        <div class="detailed-stat-label">Teachers</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= number_format($adminCount) ?></div>
                        <div class="detailed-stat-label">Admins</div>
                    </div>
                    
                    <div class="detailed-stat-card">
                        <div class="detailed-stat-number"><?= $userCount > 0 ? round(($activeUsers / $userCount) * 100) : 0 ?>%</div>
                        <div class="detailed-stat-label">Active Rate</div>
                    </div>
                </div>
            </div>      
        </div>
    </main>

    <script>
        // Toggle submenu visibility
        function toggleSubmenu(link, submenuId) {
            const submenu = document.getElementById(submenuId);
            const icon = link.querySelector('svg:last-child');
            
            if (submenu.classList.contains('open')) {
                submenu.classList.remove('open');
                icon.style.transform = 'rotate(0deg)';
            } else {
                submenu.classList.add('open');
                icon.style.transform = 'rotate(180deg)';
            }
            
            // Close other submenus
            document.querySelectorAll('.submenu').forEach(menu => {
                if (menu.id !== submenuId && menu.classList.contains('open')) {
                    menu.classList.remove('open');
                    menu.previousElementSibling.querySelector('svg:last-child').style.transform = 'rotate(0deg)';
                }
            });
        }

        // Show content area based on clicked menu item
        function showContent(contentId) {
            document.querySelectorAll('.content-area').forEach(area => {
                area.classList.remove('active');
            });
            
            document.getElementById(contentId).classList.add('active');
            
            // Update active nav link
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Find the link that triggered this content and make it active
            const allLinks = document.querySelectorAll('.nav-link, .submenu-link');
            allLinks.forEach(link => {
                if (link.getAttribute('onclick') && link.getAttribute('onclick').includes(`'${contentId}'`)) {
                    link.classList.add('active');
                    
                    // If it's a submenu link, also make its parent nav-link active
                    if (link.classList.contains('submenu-link')) {
                        const parentNavLink = link.closest('.nav-item').querySelector('.nav-link');
                        parentNavLink.classList.add('active');
                    }
                }
            });
        }

        function logout() {
            showConfirmation('Logout', 'Are you sure you want to logout?', () => {
                // In a real app, we would redirect to login page
                window.location.href = 'logout.php';
            });
        }
    </script>
</body>
</html>