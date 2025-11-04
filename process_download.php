<?php
session_start();
require '../Databaseconnection.php';


if (!isset($_SESSION['student_id'])) {
    die("Unauthorized access");
}

if (isset($_GET['content_id'])) {
    $content_id = intval($_GET['content_id']);
    $student_id = $_SESSION['student_id'];

    // Fetch file path
    $stmt = $conn->prepare("SELECT file_path FROM chapter_contents WHERE content_id = ?");
    $stmt->bind_param("i", $content_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $file = $row['file_path'];

        // Log download
        $log = $conn->prepare("INSERT INTO student_downloads (student_id, content_id) VALUES (?, ?)");
        $log->bind_param("si", $student_id, $content_id);
        $log->execute();

        // Force file download
        if (file_exists($file)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file));
            readfile($file);
            exit;
        } else {
            echo "File not found!";
        }
    } else {
        echo "Invalid content ID.";
    }
} else {
    echo "No content ID provided.";
}
?>
