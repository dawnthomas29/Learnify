<?php
include 'Databaseconnection.php';
session_start();
$student_id = $_SESSION['user_id'];

$attendance = mysqli_query($conn,"SELECT a.attendance_date, a.status, c.course_name, s.subject_name
FROM attendance a
JOIN courses c ON a.course_id = c.course_id
JOIN subjects s ON a.subject_id = s.subject_id
WHERE a.student_id='$student_id'
ORDER BY a.attendance_date DESC");

// Calculate attendance statistics
$total_query = mysqli_query($conn,"SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END) as absent
FROM attendance WHERE student_id='$student_id'");
$stats = mysqli_fetch_assoc($total_query);
$attendance_percentage = $stats['total'] > 0 ? round(($stats['present'] / $stats['total']) * 100, 1) : 0;

// Calculate subject-wise attendance
$subject_stats = mysqli_query($conn,"SELECT 
    s.subject_name,
    c.course_name,
    COUNT(*) as total,
    SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN a.status='Absent' THEN 1 ELSE 0 END) as absent
FROM attendance a
JOIN subjects s ON a.subject_id = s.subject_id
JOIN courses c ON a.course_id = c.course_id
WHERE a.student_id='$student_id'
GROUP BY s.subject_id, c.course_id
ORDER BY s.subject_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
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
            padding: 20px;
            margin-left: 250px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }

        .header h2 {
            color: #333;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h2 i {
            color: #667eea;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }

        .stat-icon.total {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon.present {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }

        .stat-icon.absent {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
        }

        .stat-icon.percentage {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-info h3 {
            font-size: 32px;
            color: #333;
            font-weight: 700;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .subject-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .subject-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .subject-card:hover {
            transform: translateY(-5px);
        }

        .subject-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .subject-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .subject-info h4 {
            color: #333;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .subject-info p {
            color: #666;
            font-size: 13px;
        }

        .subject-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 15px;
        }

        .stat-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 8px;
        }

        .stat-item .number {
            font-size: 22px;
            font-weight: 700;
            color: #333;
        }

        .stat-item .label {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
            text-transform: uppercase;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #11998e 0%, #38ef7d 100%);
            transition: width 0.3s;
        }

        .progress-fill.low {
            background: linear-gradient(90deg, #eb3349 0%, #f45c43 100%);
        }

        .progress-fill.medium {
            background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%);
        }

        .percentage-label {
            text-align: center;
            margin-top: 8px;
            font-size: 18px;
            font-weight: 700;
            color: #333;
        }

        .attendance-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
        }

        .attendance-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .attendance-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .attendance-table th:first-child {
            border-radius: 10px 0 0 0;
        }

        .attendance-table th:last-child {
            border-radius: 0 10px 0 0;
        }

        .attendance-table tbody tr {
            background: white;
            transition: all 0.3s;
        }

        .attendance-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        .attendance-table tbody tr:hover {
            background: #e3f2fd;
            transform: scale(1.01);
        }

        .attendance-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            color: #000;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.present {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.absent {
            background: #f8d7da;
            color: #721c24;
        }

        .date-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .date-cell i {
            color: #667eea;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .empty-state p {
            font-size: 18px;
        }

        @media (max-width: 768px) {
            body {
                margin-left: 0;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .subject-grid {
                grid-template-columns: 1fr;
            }

            .attendance-table {
                font-size: 13px;
            }

            .attendance-table th,
            .attendance-table td {
                padding: 10px 8px;
            }

            .header h2 {
                font-size: 22px;
            }

            .stat-info h3 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-calendar-check"></i> My Attendance</h2>
        </div>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['total'] ?></h3>
                    <p>Total Classes</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon present">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['present'] ?></h3>
                    <p>Present</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon absent">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['absent'] ?></h3>
                    <p>Absent</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon percentage">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $attendance_percentage ?>%</h3>
                    <p>Attendance Rate</p>
                </div>
            </div>
        </div>

        <!-- Subject-wise Attendance -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-chart-bar"></i> Subject-wise Attendance
            </div>

            <?php if(mysqli_num_rows($subject_stats) > 0): ?>
                <div class="subject-grid">
                    <?php while($sub = mysqli_fetch_assoc($subject_stats)): 
                        $sub_percentage = round(($sub['present'] / $sub['total']) * 100, 1);
                        $progress_class = $sub_percentage >= 75 ? '' : ($sub_percentage >= 50 ? 'medium' : 'low');
                    ?>
                    <div class="subject-card">
                        <div class="subject-header">
                            <div class="subject-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="subject-info">
                                <h4><?= $sub['subject_name'] ?></h4>
                                <p><?= $sub['course_name'] ?></p>
                            </div>
                        </div>

                        <div class="subject-stats">
                            <div class="stat-item">
                                <div class="number"><?= $sub['total'] ?></div>
                                <div class="label">Total</div>
                            </div>
                            <div class="stat-item">
                                <div class="number" style="color: #28a745;"><?= $sub['present'] ?></div>
                                <div class="label">Present</div>
                            </div>
                            <div class="stat-item">
                                <div class="number" style="color: #dc3545;"><?= $sub['absent'] ?></div>
                                <div class="label">Absent</div>
                            </div>
                        </div>

                        <div class="progress-bar">
                            <div class="progress-fill <?= $progress_class ?>" style="width: <?= $sub_percentage ?>%"></div>
                        </div>
                        <div class="percentage-label"><?= $sub_percentage ?>%</div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard"></i>
                    <p>No subject attendance data available.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Attendance History -->
        <div class="card">
            <div class="card-title">
                <i class="fas fa-history"></i> Attendance History
            </div>

            <?php if(mysqli_num_rows($attendance) > 0): ?>
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-calendar"></i> Date</th>
                            <th><i class="fas fa-book"></i> Course</th>
                            <th><i class="fas fa-graduation-cap"></i> Subject</th>
                            <th><i class="fas fa-info-circle"></i> Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($attendance, 0);
                        while($row = mysqli_fetch_assoc($attendance)): 
                        ?>
                        <tr>
                            <td>
                                <div class="date-cell">
                                    <i class="fas fa-calendar-day"></i>
                                    <?= date('M d, Y', strtotime($row['attendance_date'])) ?>
                                </div>
                            </td>
                            <td><?= $row['course_name'] ?></td>
                            <td><?= $row['subject_name'] ?></td>
                            <td>
                                <span class="status-badge <?= strtolower($row['status']) ?>">
                                    <?php if($row['status'] == 'Present'): ?>
                                        <i class="fas fa-check"></i>
                                    <?php else: ?>
                                        <i class="fas fa-times"></i>
                                    <?php endif; ?>
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard"></i>
                    <p>No attendance records found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>