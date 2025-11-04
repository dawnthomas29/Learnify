<?php
include '../Databaseconnection.php';

// Initialize message variable
$message = '';
$message_type = '';

// Handle Edit Attendance
if(isset($_POST['edit_attendance'])){
    $attendance_id = $_POST['attendance_id'];
    $status = $_POST['status'];
    mysqli_query($conn, "UPDATE attendance SET status='$status' WHERE attendance_id='$attendance_id'");
    $message = "Attendance updated successfully!";
    $message_type = "success";
}

// Handle Delete Attendance
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM attendance WHERE attendance_id='$id'");
    $message = "Attendance record deleted successfully!";
    $message_type = "danger";
}

// Filters
$where = "1"; // default condition
if(isset($_GET['course']) && $_GET['course'] != '') $where .= " AND a.course_id='{$_GET['course']}'";
if(isset($_GET['subject']) && $_GET['subject'] != '') $where .= " AND a.subject_id='{$_GET['subject']}'";
if(isset($_GET['date']) && $_GET['date'] != '') $where .= " AND a.attendance_date='{$_GET['date']}'";

// Fetch all attendance records with filter
$attendance = mysqli_query($conn,"SELECT a.attendance_id, u.name AS student, c.course_name, s.subject_name, a.attendance_date, a.status
FROM attendance a
JOIN users u ON a.student_id = u.user_id
JOIN courses c ON a.course_id = c.course_id
JOIN subjects s ON a.subject_id = s.subject_id
WHERE $where
ORDER BY a.attendance_date DESC");

// Fetch courses & subjects for filter dropdown
$courses = mysqli_query($conn,"SELECT * FROM courses");
$subjects = mysqli_query($conn,"SELECT * FROM subjects");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Attendance Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin-left: 270px; /* Add enough space for sidebar + some gap */
            margin-right: auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            padding-bottom: 40px;
            position: relative;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 40px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h2 {
            font-size: 28px;
            font-weight: 700;
        }

        .header i {
            font-size: 32px;
        }

        /* Centered Alert Styles */
        .alert-center {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            padding: 20px 30px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 300px;
            text-align: center;
            animation: fadeInOut 3s ease-in-out;
        }

        @keyframes fadeInOut {
            0% { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
            20% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            80% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            100% { opacity: 0; transform: translate(-50%, -50%) scale(0.8); }
        }

        .alert-success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }

        .alert-center i {
            font-size: 20px;
        }

        .content {
            padding: 40px;
        }

        .filter-section {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }

        .filter-title {
            font-size: 18px;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group select,
        .form-group input[type="date"] {
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group select:focus,
        .form-group input[type="date"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-filter {
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            justify-content: center;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #2d3748;
            font-size: 14px;
        }

        tr:hover {
            background: #f7fafc;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-present {
            background: #d4edda;
            color: #155724;
        }

        .status-absent {
            background: #f8d7da;
            color: #721c24;
        }

        .action-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .action-form select {
            padding: 8px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-size: 13px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }

        .action-form select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-update {
            padding: 8px 16px;
            background: #48bb78;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-update:hover {
            background: #38a169;
            transform: translateY(-1px);
        }

        .btn-delete {
            padding: 8px 16px;
            background: #f56565;
            color: white;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-delete:hover {
            background: #e53e3e;
            transform: translateY(-1px);
        }

        .no-records {
            text-align: center;
            padding: 40px;
            color: #718096;
            font-size: 16px;
        }
                /* Top Centered Alert Styles */
        .alert-top {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 300px;
            text-align: center;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 2px solid #dc3545;
            color: #721c24;
        }

        .alert-top i {
            font-size: 16px;
        }
        @media (max-width: 768px) {
            .content {
                padding: 20px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .header {
                padding: 20px;
            }

            .header h2 {
                font-size: 22px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 10px;
            }

            .container {
                margin-left: 20px;
                margin-right: 20px;
            }

            .alert-center {
                min-width: 250px;
                left: 50%;
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="container">
        <div class="header">
            <i class="fas fa-clipboard-check"></i>
            <h2>Attendance Management</h2>
        </div>

               <!-- Top Centered Alert Message -->
        <?php if(!empty($message)): ?>
            <div class="alert-top alert-<?= $message_type ?>">
                <i class="fas <?= $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                <?= $message ?>
            </div>
            
            <script>
                // Auto-hide the alert after 3 seconds
                setTimeout(function() {
                    const alert = document.querySelector('.alert-top');
                    if (alert) {
                        alert.style.display = 'none';
                    }
                }, 3000);
            </script>
        <?php endif; ?>

        <div class="content">
            <div class="filter-section">
                <div class="filter-title">
                    <i class="fas fa-filter"></i>
                    Filter Attendance Records
                </div>
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Course</label>
                        <select name="course">
                            <option value="">All Courses</option>
                            <?php 
                            // Reset pointer and loop again for courses
                            mysqli_data_seek($courses, 0);
                            while($c = mysqli_fetch_assoc($courses)){ ?>
                                <option value="<?= $c['course_id'] ?>" <?= (isset($_GET['course']) && $_GET['course']==$c['course_id'])?'selected':'' ?>>
                                    <?= $c['course_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-book-open"></i> Subject</label>
                        <select name="subject">
                            <option value="">All Subjects</option>
                            <?php 
                            // Reset pointer and loop again for subjects
                            mysqli_data_seek($subjects, 0);
                            while($s = mysqli_fetch_assoc($subjects)){ ?>
                                <option value="<?= $s['subject_id'] ?>" <?= (isset($_GET['subject']) && $_GET['subject']==$s['subject_id'])?'selected':'' ?>>
                                    <?= $s['subject_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Date</label>
                        <input type="date" name="date" value="<?= isset($_GET['date']) ? $_GET['date'] : '' ?>">
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i>
                            Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-calendar-day"></i> Date</th>
                            <th><i class="fas fa-user-graduate"></i> Student</th>
                            <th><i class="fas fa-book"></i> Course</th>
                            <th><i class="fas fa-book-open"></i> Subject</th>
                            <th><i class="fas fa-check-circle"></i> Status</th>
                            <th><i class="fas fa-cog"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $has_records = false;
                        while($row = mysqli_fetch_assoc($attendance)): 
                            $has_records = true;
                        ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($row['attendance_date'])) ?></td>
                            <td><strong><?= $row['student'] ?></strong></td>
                            <td><?= $row['course_name'] ?></td>
                            <td><?= $row['subject_name'] ?></td>
                            <td>
                                <span class="status-badge <?= $row['status']=='Present'?'status-present':'status-absent' ?>">
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="attendance_id" value="<?= $row['attendance_id'] ?>">
                                    <select name="status">
                                        <option value="Present" <?= $row['status']=='Present'?'selected':'' ?>>Present</option>
                                        <option value="Absent" <?= $row['status']=='Absent'?'selected':'' ?>>Absent</option>
                                    </select>
                                    <button type="submit" name="edit_attendance" class="btn-update">
                                        <i class="fas fa-save"></i> Update
                                    </button>
                                    <a href="?delete=<?= $row['attendance_id'] ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this attendance record?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if(!$has_records): ?>
                        <tr>
                            <td colspan="6" class="no-records">
                                <i class="fas fa-inbox" style="font-size: 48px; color: #cbd5e0; margin-bottom: 10px; display: block;"></i>
                                No attendance records found
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>