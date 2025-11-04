<?php 
session_start();
require 'Databaseconnection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$content_id = $_GET['content_id'] ?? '';

if (empty($content_id)) {
    header('Location: student_my_courses.php');
    exit();
}

// Fetch content details and verify access
$content_query = "
    SELECT cc.*, c.course_name
    FROM chapter_contents cc
    LEFT JOIN courses c ON cc.course_id = c.course_id
    WHERE cc.content_id = ?
";

$stmt = $conn->prepare($content_query);
$stmt->bind_param("i", $content_id);
$stmt->execute();
$content_result = $stmt->get_result();
$content = $content_result->fetch_assoc();

if (!$content) {
    die('Content not found.');
}

// Verify student enrollment
$enrollment_check = "SELECT e.enrollment_id 
                     FROM enrollments e 
                     WHERE e.user_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($enrollment_check);
$stmt->bind_param("ss", $user_id, $content['course_id']);
$stmt->execute();
$enrollment_result = $stmt->get_result();

if ($enrollment_result->num_rows === 0) {
    die('Access denied. You are not enrolled in this course.');
}

// Check if file exists
$file_path = 'uploads/' . $content['file_path'];
if (!file_exists($file_path) || empty($content['file_path'])) {
    die('File not found.');
}

// ✅ Log download into student_downloads
$log_download = "INSERT INTO student_downloads (student_id, content_id) VALUES (?, ?)";
$stmt = $conn->prepare($log_download);
$stmt->bind_param("si", $user_id, $content_id);
$stmt->execute();

// Get file info
$file_info = pathinfo($file_path);
$file_size = filesize($file_path);
$file_name = $content['title'] . '.' . $file_info['extension'];

// Set headers for download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file_name . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: must-revalidate');
header('Pragma: public');

// Output file content
readfile($file_path);
exit();
?>
