<?php 
session_start(); 
require_once 'Databaseconnection.php';  

// ✅ Only students can access 
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "ST") {     
    die("Unauthorized access."); 
}  

$student_id = $_SESSION['user_id'];  

// Fetch statistics for this student
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_doubts,
        SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) as answered_doubts,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_doubts
    FROM doubts 
    WHERE student_id = ?
");
$stats_stmt->bind_param("s", $student_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

// Calculate response rate
$total_doubts = $stats['total_doubts'];
$answered_doubts = $stats['answered_doubts'];
$pending_doubts = $stats['pending_doubts'];
$response_rate = $total_doubts > 0 ? round(($answered_doubts / $total_doubts) * 100, 1) : 0;

// Fetch all doubts by this student 
$stmt = $conn->prepare("     
    SELECT d.*, c.course_name, u.name AS teacher_name     
    FROM doubts d     
    JOIN courses c ON d.course_id = c.course_id     
    LEFT JOIN users u ON d.teacher_id = u.user_id     
    WHERE d.student_id = ?     
    ORDER BY d.asked_at DESC 
"); 
$stmt->bind_param("s", $student_id); 
$stmt->execute(); 
$doubts = $stmt->get_result(); 
$stmt->close(); 
?> 
<!DOCTYPE html> 
<html lang="en"> 
<head>   
  <meta charset="UTF-8">   
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Doubts & Answers - Learnify</title>   
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>     
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body { 
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; 
      background: #f8f9fa; 
      margin: 0; 
      padding: 0; 
      color: #2d3748;
    }     
    
    .main-content { 
      margin-left: 250px; 
      padding: 0; 
      min-height: 100vh; 
      background: #f8f9fa;
    }     
    
    .header {
      text-align: center;
      padding: 2rem;
      background: white;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      margin-bottom: 2rem;
    }
    
    .header h2 {
      color: #4a5568;
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      background: linear-gradient(135deg, #667eea, #764ba2);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    
    .header p {
      color: #718096;
      font-size: 1.1rem;
      font-weight: 400;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0;
      margin-bottom: 2rem;
      background: white;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    
    .stat-card {
      background: white;
      padding: 1.5rem;
      border: none;
      border-right: 1px solid #e2e8f0;
      transition: all 0.2s ease;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    
    .stat-card:last-child {
      border-right: none;
    }
    
    .stat-card:hover {
      background: #f8f9fa;
    }
    
    .stat-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: var(--gradient);
    }
    
    .stat-card.total::before {
      --gradient: #667eea;
    }
    
    .stat-card.answered::before {
      --gradient: #48bb78;
    }
    
    .stat-card.pending::before {
      --gradient: #ed8936;
    }
    
    .stat-icon {
      width: 40px;
      height: 40px;
      margin: 0 auto 1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      color: white;
    }
    
    .stat-card.total .stat-icon {
      background: #667eea;
    }
    
    .stat-card.answered .stat-icon {
      background: #48bb78;
    }
    
    .stat-card.pending .stat-icon {
      background: #ed8936;
    }
    
    .stat-number {
      font-size: 1.8rem;
      font-weight: 700;
      color: #2d3748;
      margin-bottom: 0.5rem;
      line-height: 1;
    }
    
    .stat-label {
      color: #718096;
      font-weight: 500;
      font-size: 0.85rem;
    }
    
    .doubts-container {
      max-width: none;
      padding: 2rem;
      margin: 0;
    }
    
    .doubt-card { 
      background: white; 
      margin-bottom: 1.5rem; 
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08); 
      border: 1px solid #e2e8f0; 
      transition: all 0.3s ease; 
      overflow: hidden;
      max-width: 900px;
      margin-left: auto;
      margin-right: auto;
      margin-bottom: 1.5rem;
      position: relative;
    }     
    
    .doubt-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .doubt-header {
      background: #f8f9fa;
      padding: 1.5rem;
      border-bottom: 1px solid #e2e8f0;
    }
    
    .course-info {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    
    .course-icon {
      width: 50px;
      height: 50px;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .course-details h3 {
      color: #2d3748;
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
    }
    
    .timestamp {
      color: #718096;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .question-section {
      padding: 1.5rem;
    }
    
    .question-label {
      color: #4a5568;
      font-weight: 600;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .question-text {
      color: #2d3748;
      font-size: 1.1rem;
      line-height: 1.6;
      padding: 1rem;
      background: #f7fafc;
      border-left: 4px solid #667eea;
    }
    
    .status-badge {
      position: absolute;
      top: 1rem;
      right: 1rem;
      padding: 0.4rem 0.8rem;
      font-size: 0.8rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .status-answered {
      background: #48bb78;
      color: white;
    }
    
    .status-pending {
      background: #ed8936;
      color: white;
    }
    
    .answer-section {
      padding: 1.5rem;
      background: #f0fff4;
      border-top: 1px solid #e2e8f0;
      border-left: 4px solid #48bb78;
    }
    
    .answer-header {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      margin-bottom: 1rem;
      color: #2d5016;
      font-weight: 600;
    }
    
    .answer-text {
      color: #2d3748;
      font-size: 1rem;
      line-height: 1.6;
      margin-bottom: 1rem;
    }
    
    .answer-timestamp {
      color: #38a169;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-weight: 500;
    }
    
    .pending-section {
      padding: 1.5rem;
      background: #fffbeb;
      border-top: 1px solid #e2e8f0;
      border-left: 4px solid #ed8936;
    }
    
    .pending-text {
      color: #92400e;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .no-doubts { 
      text-align: center; 
      padding: 4rem 2rem; 
      background: white;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
      border: 1px solid #e2e8f0;
      max-width: 900px;
      margin: 0 auto;
    }
    
    .no-doubts-icon {
      font-size: 4rem;
      color: #cbd5e0;
      margin-bottom: 1rem;
    }
    
    .no-doubts h3 {
      color: #4a5568;
      font-size: 1.5rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    
    .no-doubts p {
      color: #718096;
      font-size: 1.1rem;
    }
    
    @media (max-width: 768px) {
      .main-content {
        margin-left: 0;
        padding: 0;
      }
      
      .header h2 {
        font-size: 2rem;
      }
      
      .stats-grid {
        grid-template-columns: 1fr;
      }
      
      .stat-card {
        border-right: none;
        border-bottom: 1px solid #e2e8f0;
      }
      
      .stat-card:last-child {
        border-bottom: none;
      }
      
      .doubts-container {
        padding: 1rem;
      }
      
      .course-info {
        flex-direction: column;
        align-items: flex-start;
      }
    }
    
    .fade-in {
      animation: fadeIn 0.5s ease-in-out;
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
  </style> 
</head> 
<body> 
<?php include 'student_sidebar.php';?>  

<div class="main-content">     
    <div class="header">
        <h2><i class="fas fa-question-circle"></i> My Doubts & Answers</h2>
        <p>Track your questions and get answers from teachers</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card total fade-in">
            <div class="stat-icon">
                <i class="fas fa-question-circle"></i>
            </div>
            <div class="stat-number"><?= $total_doubts ?></div>
            <div class="stat-label">Total Doubts</div>
        </div>
        
        <div class="stat-card answered fade-in">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-number"><?= $answered_doubts ?></div>
            <div class="stat-label">Answered</div>
        </div>
        
        <div class="stat-card pending fade-in">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-number"><?= $pending_doubts ?></div>
            <div class="stat-label">Pending</div>
        </div>
    </div>

    <div class="doubts-container">
        <?php if ($doubts->num_rows === 0): ?>         
            <div class="no-doubts fade-in">
                <div class="no-doubts-icon">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h3>No Doubts Yet!</h3>
                <p>You haven't asked any questions yet. Start learning by asking your first doubt!</p>
            </div>         
        <?php else: ?>         
            <?php while ($row = $doubts->fetch_assoc()): ?>           
              <div class="doubt-card fade-in">
                <div class="status-badge <?= $row['status'] === 'answered' ? 'status-answered' : 'status-pending' ?>">
                    <i class="fas <?= $row['status'] === 'answered' ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <?= $row['status'] === 'answered' ? 'Answered' : 'Pending' ?>
                </div>
                
                <div class="doubt-header">
                    <div class="course-info">
                        <div class="course-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="course-details">
                            <h3><?= htmlspecialchars($row['course_name']) ?></h3>
                            <div class="timestamp">
                                <i class="fas fa-calendar-alt"></i>
                                Asked on <?= date('M j, Y \a\t g:i A', strtotime($row['asked_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="question-section">
                    <div class="question-label">
                        <i class="fas fa-question-circle"></i>
                        Your Question
                    </div>
                    <div class="question-text">
                        <?= htmlspecialchars($row['question']) ?>
                    </div>
                </div>

                <?php if ($row['status'] === 'answered'): ?>                 
                    <div class="answer-section">
                        <div class="answer-header">
                            <i class="fas fa-user-tie"></i>
                            <strong>Answer by <?= htmlspecialchars($row['teacher_name']) ?>:</strong>
                        </div>
                        <div class="answer-text">
                            <?= nl2br(htmlspecialchars($row['answer'])) ?>
                        </div>
                        <div class="answer-timestamp">
                            <i class="fas fa-check-circle"></i>
                            Answered on <?= date('M j, Y \a\t g:i A', strtotime($row['answered_at'])) ?>
                        </div>
                    </div>                 
                <?php else: ?>                 
                    <div class="pending-section">
                        <div class="pending-text">
                            <i class="fas fa-hourglass-half"></i>
                            <strong>Status:</strong> Awaiting teacher's response
                        </div>
                    </div>                 
                <?php endif; ?>           
              </div>         
            <?php endwhile; ?>         
        <?php endif; ?> 
    </div>
</div>  

<script>
// Add smooth animations
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.doubt-card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
    });
});
</script>

</body> 
</html>