<?php
include '../Databaseconnection.php';
session_start();
$teacher_id = $_SESSION['user_id']; // logged-in teacher

// Save Attendance
if(isset($_POST['save_attendance'])){
    $course_id = $_POST['course_id'];
    $subject_id = $_POST['subject_id'];
    $date = date('Y-m-d');

    foreach($_POST['attendance'] as $student_id => $status){
        $check = mysqli_query($conn, "SELECT * FROM attendance 
            WHERE student_id='$student_id' AND course_id='$course_id' AND subject_id='$subject_id' AND attendance_date='$date'");
        if(mysqli_num_rows($check) > 0){
            mysqli_query($conn, "UPDATE attendance 
                SET status='$status' 
                WHERE student_id='$student_id' AND course_id='$course_id' AND subject_id='$subject_id' AND attendance_date='$date'");
        } else {
            mysqli_query($conn, "INSERT INTO attendance (student_id, course_id, subject_id, attendance_date, status) 
                VALUES ('$student_id','$course_id','$subject_id','$date','$status')");
        }
    }
    $success_message = "Attendance saved successfully!";
}

// Fetch courses for teacher
$courses = mysqli_query($conn, "SELECT DISTINCT c.course_id, c.course_name 
FROM courses c
JOIN course_teachers ct ON c.course_id = ct.course_id
WHERE ct.teacher_id='$teacher_id'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Attendance</title>       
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
            margin-left: 250px; /* Space for sidebar */
        }

        .container {
            max-width: 1200px;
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

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
            font-size: 14px;
        }

        select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            background: white;
            cursor: pointer;
        }

        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            width: 100%;
            justify-content: center;
            padding: 15px;
            font-size: 16px;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(17, 153, 142, 0.4);
        }

        .students-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
        }

        .students-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .students-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .students-table th:first-child {
            border-radius: 10px 0 0 0;
        }

        .students-table th:last-child {
            border-radius: 0 10px 0 0;
        }

        .students-table tbody tr {
            background: white;
            transition: all 0.3s;
        }

        .students-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        .students-table tbody tr:hover {
            background: #e3f2fd;
            transform: scale(1.01);
        }

        .students-table td {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            color: #000;
        }

        .attendance-options {
            display: flex;
            gap: 20px;
        }

        .radio-group {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-group input[type="radio"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #667eea;
        }

        .radio-group label {
            margin: 0;
            cursor: pointer;
            font-weight: 500;
        }

        .present-label {
            color: #28a745;
        }

        .absent-label {
            color: #dc3545;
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
                margin-left: 0; /* Remove sidebar space on mobile */
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .students-table {
                font-size: 14px;
            }

            .students-table th,
            .students-table td {
                padding: 10px;
            }

            .attendance-options {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-clipboard-check"></i> Mark/Edit Attendance</h2>
        </div>

        <?php if(isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?= $success_message ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title">
                <i class="fas fa-filter"></i> Select Course & Subject
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Course</label>
                        <select name="course_id" required onchange="this.form.submit()">
                            <option value="">Select Course</option>
                            <?php 
                            mysqli_data_seek($courses, 0);
                            while($c = mysqli_fetch_assoc($courses)){ ?>
                                <option value="<?= $c['course_id'] ?>" <?= (isset($_POST['course_id']) && $_POST['course_id']==$c['course_id'])?'selected':'' ?>>
                                    <?= $c['course_name'] ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Subject</label>
                        <select name="subject_id" required <?= !isset($_POST['course_id']) ? 'disabled' : '' ?>>
                            <option value="">Select Subject</option>
                            <?php
                            if(isset($_POST['course_id'])){
                                $subjects = mysqli_query($conn,"SELECT s.subject_id, s.subject_name 
                                    FROM subjects s 
                                    JOIN course_subject cs ON s.subject_id = cs.subject_id 
                                    WHERE cs.course_id='{$_POST['course_id']}'");
                                while($s = mysqli_fetch_assoc($subjects)){
                                    $sel = (isset($_POST['subject_id']) && $_POST['subject_id']==$s['subject_id']) ? 'selected' : '';
                                    echo "<option value='{$s['subject_id']}' $sel>{$s['subject_name']}</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <button type="submit" name="load_students" class="btn btn-primary">
                    <i class="fas fa-users"></i> Load Students
                </button>
            </form>
        </div>

        <?php
        if(isset($_POST['load_students']) && !empty($_POST['course_id']) && !empty($_POST['subject_id'])){
            $course_id = $_POST['course_id'];
            $subject_id = $_POST['subject_id'];

            $students = mysqli_query($conn, "SELECT u.user_id, u.name 
                FROM users u
                JOIN enrollments e ON u.user_id = e.user_id
                WHERE e.course_id='$course_id'");

            if(mysqli_num_rows($students) > 0){
                echo "<div class='card'>
                      <div class='card-title'>
                          <i class='fas fa-user-check'></i> Student Attendance - " . date('F j, Y') . "
                      </div>
                      <form method='POST'>
                      <input type='hidden' name='course_id' value='$course_id'>
                      <input type='hidden' name='subject_id' value='$subject_id'>
                      <table class='students-table'>
                      <thead>
                          <tr>
                              <th><i class='fas fa-user'></i> Student Name</th>
                              <th><i class='fas fa-clipboard-list'></i> Attendance Status</th>
                          </tr>
                      </thead>
                      <tbody>";

                while($st = mysqli_fetch_assoc($students)){
                    $check = mysqli_query($conn,"SELECT status FROM attendance WHERE student_id='{$st['user_id']}' AND course_id='$course_id' AND subject_id='$subject_id' AND attendance_date=CURDATE()");
                    $status = mysqli_num_rows($check) > 0 ? mysqli_fetch_assoc($check)['status'] : 'Absent';

                    echo "<tr>
                            <td><i class='fas fa-user-circle' style='color: #667eea; margin-right: 8px;'></i><span style='color: #000;'>{$st['name']}</span></td>
                            <td>
                                <div class='attendance-options'>
                                    <div class='radio-group'>
                                        <input type='radio' id='present_{$st['user_id']}' name='attendance[{$st['user_id']}]' value='Present' ".($status=='Present'?'checked':'').">
                                        <label for='present_{$st['user_id']}' class='present-label'>
                                            <i class='fas fa-check-circle'></i> Present
                                        </label>
                                    </div>
                                    <div class='radio-group'>
                                        <input type='radio' id='absent_{$st['user_id']}' name='attendance[{$st['user_id']}]' value='Absent' ".($status=='Absent'?'checked':'').">
                                        <label for='absent_{$st['user_id']}' class='absent-label'>
                                            <i class='fas fa-times-circle'></i> Absent
                                        </label>
                                    </div>
                                </div>
                            </td>
                          </tr>";
                }

                echo "</tbody>
                      </table>
                      <button type='submit' name='save_attendance' class='btn btn-success'>
                          <i class='fas fa-save'></i> Save Attendance
                      </button>
                      </form>
                      </div>";
            } else {
                echo "<div class='card'>
                      <div class='empty-state'>
                          <i class='fas fa-user-slash'></i>
                          <p>No students enrolled in this course.</p>
                      </div>
                      </div>";
            }
        }
        ?>
    </div>
</body>
</html>