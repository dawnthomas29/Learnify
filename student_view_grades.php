<?php 
session_start(); 
require_once 'Databaseconnection.php';  

// Ensure only students access this page 
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {     
    die("Unauthorized access."); 
}  

$student_id = $_SESSION['user_id'];  

// Fetch exam results for this student 
$stmt = $conn->prepare("    
    SELECT          
        r.total_score,         
        r.percentage,         
        r.grade,         
        r.performance_message,         
        r.exam_date,         
        e.title AS exam_title,         
        s.subject_name    
    FROM          
        student_exam_results r    
    JOIN          
        exams e ON r.exam_id = e.exam_id    
    JOIN          
        subjects s ON e.subject_id = s.subject_id    
    WHERE          
        r.student_id = ?    
    ORDER BY          
        r.exam_date DESC 
");  

$stmt->bind_param("s", $student_id); 
$stmt->execute(); 
$result = $stmt->get_result(); 
?>  

<!DOCTYPE html> 
<html lang="en"> 
<head>     
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">     
    <title>My Exam Results</title>     
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
        }
        
        .main-content {
            margin-left: 280px; /* Increased margin for more space from sidebar */
            padding: 20px;
            min-height: 100vh;
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 15px;
            }
        }
        
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .results-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .results-table {
            margin: 0;
        }
        
        .results-table thead {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .results-table thead th {
            border: none;
            padding: 15px 12px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .results-table tbody tr {
            transition: all 0.3s ease;
        }
        
        .results-table tbody tr:hover {
            background-color: #f8f9ff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .results-table tbody td {
            padding: 15px 12px;
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }
        
        .grade-badge {
            padding: 8px 15px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .grade-A { background: linear-gradient(135deg, #11998e, #38ef7d); color: white; }
        .grade-B { background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white; }
        .grade-C { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .grade-D { background: linear-gradient(135deg, #ef4444, #dc2626); color: white; }
        .grade-F { background: linear-gradient(135deg, #6b7280, #4b5563); color: white; }
        
        .score-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
            margin: 0 auto;
        }
        
        .score-excellent { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .score-good { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }
        .score-average { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .score-poor { background: linear-gradient(135deg, #ef4444, #dc2626); }
        
        .performance-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .performance-excellent { background-color: #d1fae5; color: #065f46; }
        .performance-good { background-color: #dbeafe; color: #1e40af; }
        .performance-average { background-color: #fef3c7; color: #92400e; }
        .performance-poor { background-color: #fee2e2; color: #991b1b; }
        
        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        
        .no-results i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .stats-row {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            display: block;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        @media (max-width: 992px) {
            .results-table {
                font-size: 0.9rem;
            }
            
            .results-table thead th,
            .results-table tbody td {
                padding: 10px 8px;
            }
        }
        
        @media (max-width: 768px) {
            .results-table {
                font-size: 0.8rem;
            }
            
            .score-circle {
                width: 45px;
                height: 45px;
                font-size: 0.8rem;
            }
            
            .grade-badge {
                padding: 5px 10px;
                font-size: 0.75rem;
            }
        }
    </style>
</head> 
<body> 
    <?php include 'student_sidebar.php'; ?>  

    <div class="main-content">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-2">
                        <i class="fas fa-chart-line me-3"></i>My Exam Results
                    </h1>
                    <p class="mb-0 opacity-75">Track your academic performance and progress</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-flex align-items-center justify-content-md-end">
                        <i class="fas fa-user-graduate fa-3x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <?php 
            // Calculate some basic stats
            $total_exams = $result->num_rows;
            $total_percentage = 0;
            $grades = [];
            $results_array = [];
            
            while ($row = $result->fetch_assoc()) {
                $results_array[] = $row;
                $total_percentage += $row['percentage'];
                $grades[] = $row['grade'];
            }
            
            $average_percentage = round($total_percentage / $total_exams, 1);
            $grade_counts = array_count_values($grades);
            ?>
            
            <div class="stats-row">
                <div class="row">
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?= $total_exams ?></span>
                            <div class="stat-label">Total Exams</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?= $average_percentage ?>%</span>
                            <div class="stat-label">Average Score</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?= isset($grade_counts['A']) ? $grade_counts['A'] : 0 ?></span>
                            <div class="stat-label">A Grades</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="stat-item">
                            <span class="stat-number"><?= array_keys($grade_counts, max($grade_counts))[0] ?></span>
                            <div class="stat-label">Most Common Grade</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="results-card">
                <div class="table-responsive">
                    <table class="table results-table mb-0">
                        <thead>
                            <tr>
                                <th><i class="fas fa-book me-2"></i>Exam Title</th>
                                <th><i class="fas fa-graduation-cap me-2"></i>Subject</th>
                                <th class="text-center"><i class="fas fa-bullseye me-2"></i>Score</th>
                                <th class="text-center"><i class="fas fa-percentage me-2"></i>Percentage</th>
                                <th class="text-center"><i class="fas fa-medal me-2"></i>Grade</th>
                                <th><i class="fas fa-chart-bar me-2"></i>Performance</th>
                                <th><i class="fas fa-calendar me-2"></i>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results_array as $row): ?>
                                <?php
                                $percentage = $row['percentage'];
                                $grade = $row['grade'];
                                
                                // Determine score circle class
                                if ($percentage >= 90) $score_class = 'score-excellent';
                                elseif ($percentage >= 80) $score_class = 'score-good';
                                elseif ($percentage >= 70) $score_class = 'score-average';
                                else $score_class = 'score-poor';
                                
                                // Determine grade badge class
                                $grade_class = 'grade-' . $grade;
                                
                                // Determine performance badge class
                                $performance = strtolower($row['performance_message']);
                                if (strpos($performance, 'excellent') !== false) $perf_class = 'performance-excellent';
                                elseif (strpos($performance, 'good') !== false) $perf_class = 'performance-good';
                                elseif (strpos($performance, 'average') !== false) $perf_class = 'performance-average';
                                else $perf_class = 'performance-poor';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($row['exam_title']) ?></strong>
                                    </td>
                                    <td>
                                        <span class="text-primary fw-semibold">
                                            <?= htmlspecialchars($row['subject_name']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="score-circle <?= $score_class ?>">
                                            <?= htmlspecialchars($row['total_score']) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <strong class="fs-5"><?= htmlspecialchars($row['percentage']) ?>%</strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="grade-badge <?= $grade_class ?>">
                                            <?= htmlspecialchars($row['grade']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="performance-badge <?= $perf_class ?>">
                                            <?= htmlspecialchars($row['performance_message']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-calendar-alt text-muted me-2"></i>
                                            <?= date('M d, Y', strtotime($row['exam_date'])) ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="results-card">
                <div class="no-results">
                    <i class="fas fa-clipboard-list"></i>
                    <h4 class="mt-3 mb-2">No Exam Results Found</h4>
                    <p class="mb-0">You haven't taken any exams yet. Check back after completing your first exam!</p>
                </div>
            </div>
        <?php endif; ?> 
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body> 
</html>