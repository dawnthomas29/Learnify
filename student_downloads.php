<?php
session_start();
require '../Databaseconnection.php';

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

$student_id = $_SESSION['user_id'];

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $del = $conn->prepare("DELETE FROM student_downloads WHERE download_id = ? AND student_id = ?");
    $del->bind_param("is", $delete_id, $student_id);
    $del->execute();
    header("Location: student_downloads.php?msg=deleted");
    exit;
}

// Handle view request
if (isset($_GET['view_id'])) {
    $view_id = intval($_GET['view_id']);
    
    // Get file information
    $view_query = "SELECT c.title, c.file_path, c.file_type, c.content_id
                   FROM student_downloads d
                   JOIN chapter_contents c ON d.content_id = c.content_id
                   WHERE d.download_id = ? AND d.student_id = ?";
    $view_stmt = $conn->prepare($view_query);
    $view_stmt->bind_param("is", $view_id, $student_id);
    $view_stmt->execute();
    $view_result = $view_stmt->get_result();
    
    if ($view_result->num_rows > 0) {
        $file_info = $view_result->fetch_assoc();
        
        // Debug: Check multiple possible file path combinations
        $possible_paths = [
            '../' . $file_info['file_path'],                    // Original attempt
            $file_info['file_path'],                            // Direct path
            '../uploads/' . $file_info['file_path'],            // Common uploads folder
            'uploads/' . $file_info['file_path'],               // Relative uploads folder
            '../files/' . $file_info['file_path'],              // Common files folder
            'files/' . $file_info['file_path'],                 // Relative files folder
            '../content/' . $file_info['file_path'],            // Common content folder
            'content/' . $file_info['file_path'],               // Relative content folder
            '../assets/' . $file_info['file_path'],             // Common assets folder
            'assets/' . $file_info['file_path'],                // Relative assets folder
        ];
        
        $file_path = null;
        $found_path = null;
        
        // Try each possible path
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $file_path = $path;
                $found_path = $path;
                break;
            }
        }
        
        // If file found, serve it
        if ($file_path && file_exists($file_path)) {
            $file_type = strtolower($file_info['file_type']);
            $file_name = $file_info['title'] . '.' . $file_info['file_type'];
            
            // Check if this is a download request
            $force_download = isset($_GET['download']) && $_GET['download'] == '1';
            
            if ($force_download) {
                // Force download
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $file_name . '"');
            } else {
                // Try to display inline
                switch ($file_type) {
                    case 'pdf':
                        header('Content-Type: application/pdf');
                        // Don't set Content-Disposition for PDF to allow browser to display inline
                        break;
                    case 'txt':
                        header('Content-Type: text/plain; charset=utf-8');
                        break;
                    case 'jpg':
                    case 'jpeg':
                        header('Content-Type: image/jpeg');
                        break;
                    case 'png':
                        header('Content-Type: image/png');
                        break;
                    case 'gif':
                        header('Content-Type: image/gif');
                        break;
                    case 'svg':
                        header('Content-Type: image/svg+xml');
                        break;
                    case 'html':
                    case 'htm':
                        header('Content-Type: text/html; charset=utf-8');
                        break;
                    case 'css':
                        header('Content-Type: text/css; charset=utf-8');
                        break;
                    case 'js':
                        header('Content-Type: text/javascript; charset=utf-8');
                        break;
                    case 'json':
                        header('Content-Type: application/json; charset=utf-8');
                        break;
                    case 'xml':
                        header('Content-Type: text/xml; charset=utf-8');
                        break;
                    default:
                        // For unknown file types, force download
                        header('Content-Type: application/octet-stream');
                        header('Content-Disposition: attachment; filename="' . $file_name . '"');
                }
            }
            
            header('Content-Length: ' . filesize($file_path));
            header('Cache-Control: private, must-revalidate');
            header('Pragma: private');
            header('Expires: 0');
            
            // Clear any previous output
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            readfile($file_path);
            exit;
        } else {
            // Debug information - remove this in production
            $debug_info = "File not found. Searched paths:\n";
            foreach ($possible_paths as $path) {
                $debug_info .= "- " . $path . " (exists: " . (file_exists($path) ? "YES" : "NO") . ")\n";
            }
            $debug_info .= "\nOriginal file_path from database: " . $file_info['file_path'];
            $debug_info .= "\nCurrent working directory: " . getcwd();
            
            // Log debug info (you can remove this in production)
            error_log("File viewing debug: " . $debug_info);
            
            header("Location: student_downloads.php?msg=file_not_found&debug=" . urlencode($debug_info));
            exit;
        }
    } else {
        header("Location: student_downloads.php?msg=unauthorized");
        exit;
    }
}

// Fetch downloads
$query = "SELECT d.download_id, d.downloaded_at, c.title, c.file_path, c.file_type
          FROM student_downloads d
          JOIN chapter_contents c ON d.content_id = c.content_id
          WHERE d.student_id = ?
          ORDER BY d.downloaded_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Downloads - Learnify</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --warning-color: #d97706;
            --info-color: #0ea5e9;
            --light-bg: #f8fafc;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --border-color: #e2e8f0;
            --sidebar-width: 280px;
        }

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 5rem;
            }
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.5rem;
        }

        .page-title i {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
        }

        .page-title h1 {
            color: #1e293b;
            font-weight: 700;
            font-size: 2rem;
            margin: 0;
        }

        .page-subtitle {
            color: var(--secondary-color);
            font-size: 1.1rem;
            margin: 0;
        }

        .content-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(5, 150, 105, 0.1), rgba(16, 185, 129, 0.1));
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-warning {
            background: linear-gradient(135deg, rgba(217, 119, 6, 0.1), rgba(245, 158, 11, 0.1));
            color: var(--warning-color);
            border-left: 4px solid var(--warning-color);
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 38, 38, 0.1), rgba(239, 68, 68, 0.1));
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .downloads-table {
            margin: 0;
        }

        .table {
            margin: 0;
            background: transparent;
        }

        .table thead th {
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            border: none;
            padding: 1.25rem;
            font-weight: 600;
            color: #334155;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .table thead th:first-child {
            border-top-left-radius: 0;
        }

        .table thead th:last-child {
            border-top-right-radius: 0;
        }

        .table tbody tr {
            border: none;
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background: rgba(37, 99, 235, 0.05);
            transform: translateX(5px);
        }

        .table tbody td {
            border: none;
            padding: 1.25rem;
            vertical-align: middle;
            border-bottom: 1px solid rgba(226, 232, 240, 0.5);
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .file-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            flex-shrink: 0;
        }

        .file-icon.pdf {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .file-icon.doc, .file-icon.docx {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        }

        .file-icon.ppt, .file-icon.pptx {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .file-icon.xlsx, .file-icon.xls {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .file-icon.default {
            background: linear-gradient(135deg, #6b7280, #4b5563);
        }

        .file-details h6 {
            margin: 0 0 0.25rem 0;
            font-weight: 600;
            color: #1e293b;
            font-size: 1rem;
        }

        .file-details .file-type {
            color: var(--secondary-color);
            font-size: 0.875rem;
            text-transform: uppercase;
            font-weight: 500;
        }

        .download-date {
            color: var(--secondary-color);
            font-weight: 500;
        }

        .download-time {
            color: #94a3b8;
            font-size: 0.875rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-view {
            background: linear-gradient(135deg, var(--info-color), #0284c7);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
            color: white;
            text-decoration: none;
        }

        .btn-delete {
            background: linear-gradient(135deg, var(--danger-color), #b91c1c);
            border: none;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(220, 38, 38, 0.3);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary-color);
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            color: #475569;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .empty-state p {
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
            color: white;
            text-decoration: none;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .stat-card p {
            color: var(--secondary-color);
            margin: 0;
            font-weight: 500;
        }

        /* Responsive design */
        @media (max-width: 992px) {
            .table-responsive {
                border-radius: 15px;
            }
            
            .file-info {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }
            
            .file-details h6 {
                font-size: 0.9rem;
            }

            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
        }

        @media (max-width: 576px) {
            .page-header {
                padding: 1.5rem;
            }
            
            .page-title h1 {
                font-size: 1.5rem;
            }
            
            .stats-cards {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                gap: 0.25rem;
            }

            .btn-view, .btn-delete {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
        }

        /* Loading animation */
        .loading {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading:nth-child(1) { animation-delay: 0.1s; }
        .loading:nth-child(2) { animation-delay: 0.2s; }
        .loading:nth-child(3) { animation-delay: 0.3s; }

        /* Custom scrollbar */
        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <?php include 'student_sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header loading">
            <div class="page-title">
                <i class="fas fa-download"></i>
                <div>
                    <h1>My Downloads</h1>
                    <p class="page-subtitle">Manage your downloaded files and resources</p>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] === 'deleted'): ?>
                <div class="alert alert-success loading">
                    <i class="fas fa-check-circle"></i>
                    Download entry deleted successfully.
                </div>
            <?php elseif ($_GET['msg'] === 'file_not_found'): ?>
                <div class="alert alert-warning loading">
                    <i class="fas fa-exclamation-triangle"></i>
                    File not found. The file may have been moved or deleted from the server.
                    <?php if (isset($_GET['debug'])): ?>
                        <details style="margin-top: 1rem; padding: 1rem; background: rgba(255,255,255,0.1); border-radius: 8px;">
                            <summary style="cursor: pointer; font-weight: 600;">Debug Information (Click to expand)</summary>
                            <pre style="margin-top: 0.5rem; font-size: 0.8rem; white-space: pre-wrap;"><?php echo htmlspecialchars(urldecode($_GET['debug'])); ?></pre>
                        </details>
                    <?php endif; ?>
                </div>
            <?php elseif ($_GET['msg'] === 'unauthorized'): ?>
                <div class="alert alert-danger loading">
                    <i class="fas fa-ban"></i>
                    Unauthorized access. You can only view files you have downloaded.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Stats Cards -->
        <?php
        $total_downloads = $result->num_rows;
        $result->data_seek(0); // Reset result pointer
        
        $file_types = [];
        $recent_downloads = 0;
        $week_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        
        while ($row = $result->fetch_assoc()) {
            if (!isset($file_types[$row['file_type']])) {
                $file_types[$row['file_type']] = 0;
            }
            $file_types[$row['file_type']]++;
            
            if ($row['downloaded_at'] >= $week_ago) {
                $recent_downloads++;
            }
        }
        $result->data_seek(0); // Reset result pointer again
        ?>

        <div class="stats-cards loading">
            <div class="stat-card">
                <i class="fas fa-download"></i>
                <h3><?php echo $total_downloads; ?></h3>
                <p>Total Downloads</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-clock"></i>
                <h3><?php echo $recent_downloads; ?></h3>
                <p>This Week</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-file"></i>
                <h3><?php echo count($file_types); ?></h3>
                <p>File Types</p>
            </div>
        </div>

        <!-- Downloads Table -->
        <div class="content-card loading">
            <div class="table-responsive downloads-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-file me-2"></i>File</th>
                            <th><i class="fas fa-tag me-2"></i>Type</th>
                            <th><i class="fas fa-calendar me-2"></i>Downloaded</th>
                            <th><i class="fas fa-cog me-2"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="file-info">
                                        <div class="file-icon <?php echo strtolower($row['file_type']); ?>">
                                            <?php
                                            $icon = 'fa-file';
                                            switch(strtolower($row['file_type'])) {
                                                case 'pdf': $icon = 'fa-file-pdf'; break;
                                                case 'doc':
                                                case 'docx': $icon = 'fa-file-word'; break;
                                                case 'ppt':
                                                case 'pptx': $icon = 'fa-file-powerpoint'; break;
                                                case 'xls':
                                                case 'xlsx': $icon = 'fa-file-excel'; break;
                                                default: $icon = 'fa-file';
                                            }
                                            echo '<i class="fas ' . $icon . '"></i>';
                                            ?>
                                        </div>
                                        <div class="file-details">
                                            <h6><?php echo htmlspecialchars($row['title']); ?></h6>
                                            <div class="file-type"><?php echo htmlspecialchars($row['file_type']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo strtoupper(htmlspecialchars($row['file_type'])); ?></span>
                                </td>
                                <td>
                                    <div class="download-date">
                                        <?php echo date('M j, Y', strtotime($row['downloaded_at'])); ?>
                                    </div>
                                    <div class="download-time">
                                        <?php echo date('g:i A', strtotime($row['downloaded_at'])); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="#" 
                                           class="btn-view" 
                                           onclick="viewFile(<?php echo $row['download_id']; ?>, '<?php echo htmlspecialchars($row['title']); ?>', '<?php echo strtolower($row['file_type']); ?>')"
                                           title="View file">
                                            <i class="fas fa-eye"></i>
                                            View
                                        </a>
                                        <a href="student_downloads.php?delete_id=<?php echo $row['download_id']; ?>" 
                                           class="btn-delete" 
                                           onclick="return confirm('Are you sure you want to delete this download entry?');"
                                           title="Delete from history">
                                            <i class="fas fa-trash"></i>
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-download"></i>
                                    <h3>No Downloads Yet</h3>
                                    <p>You haven't downloaded any files yet. Start exploring your courses to download study materials!</p>
                                    <a href="courses.php" class="btn-primary">
                                        <i class="fas fa-compass"></i>
                                        Explore Courses
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- File Viewer Modal -->
    <div class="modal fade" id="fileViewerModal" tabindex="-1" aria-labelledby="fileViewerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content" style="border-radius: 15px; border: none;">
                <div class="modal-header" style="background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; border-radius: 15px 15px 0 0;">
                    <h5 class="modal-title" id="fileViewerModalLabel">
                        <i class="fas fa-file-alt me-2"></i>
                        <span id="modalFileName">File Viewer</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="background: #f8fafc;">
                    <div id="fileViewerContent" style="min-height: 500px;">
                        <div class="d-flex justify-content-center align-items-center" style="height: 500px;">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #e2e8f0;">
                    <a id="downloadBtn" href="#" class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Download
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Initialize loading animations
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading class to elements for animation
            const elements = document.querySelectorAll('.loading');
            elements.forEach((el, index) => {
                el.style.animationDelay = (index * 0.1) + 's';
            });

            // Auto-hide success messages
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }, 5000);
            });

            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.background = 'rgba(37, 99, 235, 0.05)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.background = 'transparent';
                });
            });

            // Enhanced delete confirmation
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const fileName = this.closest('tr').querySelector('.file-details h6').textContent;
                    
                    if (confirm(`Are you sure you want to delete "${fileName}" from your downloads history?\n\nThis action cannot be undone.`)) {
                        window.location.href = this.href;
                    }
                });
            });
        });

        // File viewer function
        function viewFile(downloadId, fileName, fileType) {
            const modal = new bootstrap.Modal(document.getElementById('fileViewerModal'));
            const modalFileName = document.getElementById('modalFileName');
            const fileViewerContent = document.getElementById('fileViewerContent');
            const downloadBtn = document.getElementById('downloadBtn');
            
            // Set modal title
            modalFileName.textContent = fileName;
            
            // Set download button link
            downloadBtn.href = `student_downloads.php?view_id=${downloadId}&download=1`;
            
            // Reset content
            fileViewerContent.innerHTML = `
                <div class="d-flex justify-content-center align-items-center" style="height: 500px;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            // Show modal
            modal.show();
            
            // Load file content based on type
            setTimeout(() => {
                const fileUrl = `student_downloads.php?view_id=${downloadId}`;
                
                switch(fileType.toLowerCase()) {
                    case 'pdf':
                        fileViewerContent.innerHTML = `
                            <iframe src="${fileUrl}" 
                                    style="width: 100%; height: 600px; border: none;" 
                                    frameborder="0">
                                <p>Your browser does not support PDFs. 
                                   <a href="${fileUrl}" target="_blank">Click here to view the PDF</a>
                                </p>
                            </iframe>
                        `;
                        break;
                        
                    case 'txt':
                    case 'html':
                    case 'css':
                    case 'js':
                    case 'json':
                    case 'xml':
                        fetch(fileUrl)
                            .then(response => response.text())
                            .then(text => {
                                fileViewerContent.innerHTML = `
                                    <pre style="padding: 2rem; margin: 0; background: white; font-family: 'Courier New', monospace; white-space: pre-wrap; word-wrap: break-word; max-height: 600px; overflow-y: auto;">${escapeHtml(text)}</pre>
                                `;
                            })
                            .catch(error => {
                                fileViewerContent.innerHTML = `
                                    <div class="alert alert-danger m-4">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        Error loading file: ${error.message}
                                    </div>
                                `;
                            });
                        break;
                        
                    case 'jpg':
                    case 'jpeg':
                    case 'png':
                    case 'gif':
                    case 'svg':
                        fileViewerContent.innerHTML = `
                            <div class="text-center p-4">
                                <img src="${fileUrl}" 
                                     style="max-width: 100%; max-height: 600px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);" 
                                     alt="${fileName}" 
                                     class="img-fluid">
                            </div>
                        `;
                        break;
                        
                    case 'doc':
                    case 'docx':
                        fileViewerContent.innerHTML = `
                            <div class="text-center p-5">
                                <i class="fas fa-file-word text-primary mb-3" style="font-size: 4rem;"></i>
                                <h4>Microsoft Word Document</h4>
                                <p class="text-muted mb-4">This file type requires Microsoft Word or a compatible application to view.</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(window.location.origin + '/' + fileUrl)}" 
                                       target="_blank" class="btn btn-primary">
                                        <i class="fas fa-external-link-alt me-2"></i>View Online
                                    </a>
                                    <a href="${fileUrl}" class="btn btn-outline-primary">
                                        <i class="fas fa-download me-2"></i>Download
                                    </a>
                                </div>
                            </div>
                        `;
                        break;
                        
                    case 'ppt':
                    case 'pptx':
                        fileViewerContent.innerHTML = `
                            <div class="text-center p-5">
                                <i class="fas fa-file-powerpoint text-warning mb-3" style="font-size: 4rem;"></i>
                                <h4>Microsoft PowerPoint Presentation</h4>
                                <p class="text-muted mb-4">This file type requires Microsoft PowerPoint or a compatible application to view.</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(window.location.origin + '/' + fileUrl)}" 
                                       target="_blank" class="btn btn-warning text-white">
                                        <i class="fas fa-external-link-alt me-2"></i>View Online
                                    </a>
                                    <a href="${fileUrl}" class="btn btn-outline-warning">
                                        <i class="fas fa-download me-2"></i>Download
                                    </a>
                                </div>
                            </div>
                        `;
                        break;
                        
                    case 'xls':
                    case 'xlsx':
                        fileViewerContent.innerHTML = `
                            <div class="text-center p-5">
                                <i class="fas fa-file-excel text-success mb-3" style="font-size: 4rem;"></i>
                                <h4>Microsoft Excel Spreadsheet</h4>
                                <p class="text-muted mb-4">This file type requires Microsoft Excel or a compatible application to view.</p>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(window.location.origin + '/' + fileUrl)}" 
                                       target="_blank" class="btn btn-success">
                                        <i class="fas fa-external-link-alt me-2"></i>View Online
                                    </a>
                                    <a href="${fileUrl}" class="btn btn-outline-success">
                                        <i class="fas fa-download me-2"></i>Download
                                    </a>
                                </div>
                            </div>
                        `;
                        break;
                        
                    default:
                        fileViewerContent.innerHTML = `
                            <div class="text-center p-5">
                                <i class="fas fa-file text-secondary mb-3" style="font-size: 4rem;"></i>
                                <h4>File Preview Not Available</h4>
                                <p class="text-muted mb-4">This file type cannot be previewed in the browser. Please download to view.</p>
                                <a href="${fileUrl}" class="btn btn-primary">
                                    <i class="fas fa-download me-2"></i>Download File
                                </a>
                            </div>
                        `;
                }
            }, 500);
        }

        // Helper function to escape HTML
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        // Add ripple effect to buttons
        function createRipple(event) {
            const button = event.currentTarget;
            const circle = document.createElement("span");
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;
            
            circle.style.width = circle.style.height = `${diameter}px`;
            circle.style.left = `${event.clientX - button.offsetLeft - radius}px`;
            circle.style.top = `${event.clientY - button.offsetTop - radius}px`;
            circle.classList.add("ripple");
            
            const ripple = button.getElementsByClassName("ripple")[0];
            if (ripple) {
                ripple.remove();
            }
            
            button.appendChild(circle);
        }
        
        document.querySelectorAll('.btn-delete, .btn-primary, .btn-view').forEach(button => {
            button.addEventListener('click', createRipple);
        });

        // Add CSS for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            .ripple {
                position: absolute;
                border-radius: 50%;
                background-color: rgba(255, 255, 255, 0.6);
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