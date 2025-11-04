<?php
session_start();
require_once '../Databaseconnection.php';

// ✅ Only teachers can access
if (!isset($_SESSION['user_id']) || substr($_SESSION['user_id'], 0, 2) !== "TR") {
    die("Unauthorized access.");
}

$teacher_id = $_SESSION['user_id'];

// Handle answer submission or update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['doubt_id'], $_POST['answer'], $_POST['action'])) {
    $doubt_id = $_POST['doubt_id'];
    $answer = trim($_POST['answer']);
    $action = $_POST['action']; // "submit" or "update"

    if (!empty($answer)) {
        $stmt = $conn->prepare("UPDATE doubts 
                                SET answer=?, answered_at=NOW(), status='answered', teacher_id=? 
                                WHERE doubt_id=?");
        $stmt->bind_param("ssi", $answer, $teacher_id, $doubt_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch statistics for this teacher
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_doubts,
        SUM(CASE WHEN status = 'answered' THEN 1 ELSE 0 END) as answered_doubts,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_doubts
    FROM doubts d
    WHERE d.teacher_id IS NULL OR d.teacher_id = ?
");
$stats_stmt->bind_param("s", $teacher_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

// Calculate response rate
$total_doubts = $stats['total_doubts'];
$answered_doubts = $stats['answered_doubts'];
$pending_doubts = $stats['pending_doubts'];
$response_rate = $total_doubts > 0 ? round(($answered_doubts / $total_doubts) * 100, 1) : 0;

// Fetch doubts for this teacher (including unassigned)
$stmt = $conn->prepare("
    SELECT d.*, u.name AS student_name, c.course_name 
    FROM doubts d
    JOIN users u ON d.student_id = u.user_id
    JOIN courses c ON d.course_id = c.course_id
    WHERE d.teacher_id IS NULL OR d.teacher_id = ?
    ORDER BY d.asked_at DESC
");
$stmt->bind_param("s", $teacher_id);
$stmt->execute();
$doubts = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Answer Doubts - Learnify</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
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
      margin-bottom: 2rem;
      padding: 2rem;
      background: white;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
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
      grid-template-columns: repeat(4, 1fr);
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
    
    .stat-card.response::before {
      --gradient: #9f7aea;
    }
    
    .stat-icon {
      width: 40px;
      height: 40px;
      border-radius: 50%;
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
    
    .stat-card.response .stat-icon {
      background: #9f7aea;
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
    
    .progress-bar {
      width: 100%;
      height: 6px;
      background: #e2e8f0;
      border-radius: 3px;
      margin-top: 0.8rem;
      overflow: hidden;
    }
    
    .progress-fill {
      height: 100%;
      background: #9f7aea;
      border-radius: 3px;
      transition: width 1s ease-in-out;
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
    }
    
    .doubt-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    }
    
    .doubt-header {
      background: linear-gradient(135deg, #f7fafc, #edf2f7);
      padding: 1.5rem;
      border-bottom: 1px solid #e2e8f0;
    }
    
    .student-info {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }
    
    .student-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea, #764ba2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 1.2rem;
    }
    
    .student-details h3 {
      color: #2d3748;
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
    }
    
    .course-tag {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      padding: 0.3rem 0.8rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 500;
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
      margin-bottom: 1rem;
      padding: 1rem;
      background: #f7fafc;
      border-radius: 10px;
      border-left: 4px solid #667eea;
    }
    
    .timestamp {
      color: #718096;
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .answer-form {
      padding: 1.5rem;
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
    }
    
    .form-group {
      margin-bottom: 1rem;
    }
    
    .form-label {
      color: #4a5568;
      font-weight: 600;
      font-size: 0.9rem;
      margin-bottom: 0.5rem;
      display: block;
    }
    
    .answer-textarea {
      width: 100%;
      min-height: 120px;
      padding: 1rem;
      border: 2px solid #e2e8f0;
      border-radius: 12px;
      font-size: 1rem;
      font-family: inherit;
      line-height: 1.5;
      resize: vertical;
      transition: all 0.3s ease;
      background: white;
    }
    
    .answer-textarea:focus {
      outline: none;
      border-color: #667eea;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .answer-textarea::placeholder {
      color: #a0aec0;
    }
    
    .btn-group {
      display: flex;
      gap: 1rem;
      margin-top: 1rem;
    }
    
    .btn {
      padding: 0.75rem 1.5rem;
      border: none;
      border-radius: 10px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      text-decoration: none;
      min-width: 140px;
      justify-content: center;
    }
    
    .btn-submit {
      background: linear-gradient(135deg, #48bb78, #38a169);
      color: white;
      box-shadow: 0 4px 15px rgba(72, 187, 120, 0.3);
    }
    
    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(72, 187, 120, 0.4);
    }
    
    .btn-update {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: white;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .btn-update:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }
    
    .answered-badge {
      background: linear-gradient(135deg, #48bb78, #38a169);
      color: white;
      padding: 0.75rem 1.5rem;
      border-radius: 10px;
      margin-top: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-weight: 500;
    }
    
    .status-badge {
      position: absolute;
      top: 1rem;
      right: 1rem;
      padding: 0.4rem 0.8rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .status-answered {
      background: linear-gradient(135deg, #48bb78, #38a169);
      color: white;
    }
    
    .status-pending {
      background: linear-gradient(135deg, #ed8936, #dd6b20);
      color: white;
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
      
      .student-info {
        flex-direction: column;
        align-items: flex-start;
      }
      
      .btn-group {
        flex-direction: column;
      }
      
      .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
      }
      
      .stat-card {
        padding: 1.5rem;
      }
      
      .btn {
        width: 100%;
      }
      
      @keyframes progressAnimation {
        0% { width: 0%; }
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
<?php include 'teacher_sidebar.php';?>

<div class="main-content">
    <div class="header">
        <h2><i class="fas fa-question-circle"></i> Student Doubts</h2>
        <p>Help students by answering their questions and clearing their doubts</p>
    <div class="doubts-container">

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
        
        <div class="stat-card response fade-in">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-number"><?= $response_rate ?>%</div>
            <div class="stat-label">Response Rate</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?= $response_rate ?>%;"></div>
            </div>
        </div>
    </div>
        <?php if ($doubts->num_rows === 0): ?>
            <div class="no-doubts fade-in">
                <div class="no-doubts-icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <h3>All Caught Up!</h3>
                <p>No student doubts are pending at the moment. Great work!</p>
            </div>
        <?php else: ?>
            <?php while ($row = $doubts->fetch_assoc()): ?>
              <div class="doubt-card fade-in" style="position: relative;">
                <div class="status-badge <?= $row['status'] === 'answered' ? 'status-answered' : 'status-pending' ?>">
                    <i class="fas <?= $row['status'] === 'answered' ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <?= $row['status'] === 'answered' ? 'Answered' : 'Pending' ?>
                </div>
                
                <div class="doubt-header">
                    <div class="student-info">
                        <div class="student-avatar">
                            <?= strtoupper(substr($row['student_name'], 0, 1)) ?>
                        </div>
                        <div class="student-details">
                            <h3><?= htmlspecialchars($row['student_name']) ?></h3>
                            <div class="course-tag">
                                <i class="fas fa-book"></i>
                                <?= htmlspecialchars($row['course_name']) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="question-section">
                    <div class="question-label">
                        <i class="fas fa-question-circle"></i>
                        Student Question
                    </div>
                    <div class="question-text">
                        <?= htmlspecialchars($row['question']) ?>
                    </div>
                    <div class="timestamp">
                        <i class="fas fa-calendar-alt"></i>
                        Asked on <?= date('M j, Y \a\t g:i A', strtotime($row['asked_at'])) ?>
                    </div>
                </div>

                <div class="answer-form">
                    <form method="POST">
                        <input type="hidden" name="doubt_id" value="<?= $row['doubt_id'] ?>">
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-reply"></i>
                                Your Answer
                            </label>
                            <textarea 
                                name="answer" 
                                class="answer-textarea" 
                                placeholder="Provide a detailed and helpful answer to resolve the student's doubt..."
                                required
                            ><?= htmlspecialchars($row['answer'] ?? '') ?></textarea>
                        </div>

                        <div class="btn-group">
                            <?php if ($row['status'] === 'answered'): ?>
                                <input type="hidden" name="action" value="update">
                                <button type="submit" class="btn btn-update" id="answerid">
                                    <i class="fas fa-edit"></i>
                                    Update Answer
                                </button>
                            <?php else: ?>
                                <input type="hidden" name="action" value="submit">
                                <button type="submit" class="btn btn-submit">
                                    <i class="fas fa-paper-plane"></i>
                                    Submit Answer
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if ($row['status'] === 'answered'): ?>
                            <div class="answered-badge">
                                <i class="fas fa-check-circle"></i>
                                <strong>Answered on:</strong> <?= date('M j, Y \a\t g:i A', strtotime($row['answered_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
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
    
    // Auto-resize textareas
    const textareas = document.querySelectorAll('.answer-textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 300) + 'px';
        });
    });
});
</script>

</body>
</html>