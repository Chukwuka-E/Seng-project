<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('Access denied');
}

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    http_response_code(400);
    die('Invalid request');
}

$id = intval($_GET['id']);
$type = $_GET['type']; // 'media' or 'article'

if ($type === 'media') {
    $stmt = $conn->prepare("SELECT file_data, original_name, file_type FROM media WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($file_data, $original_name, $file_type);
    $stmt->fetch();
    $stmt->close();
} elseif ($type === 'article') {
    $stmt = $conn->prepare("SELECT attachment, attachment_name, attachment_type FROM articles WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($file_data, $original_name, $file_type);
    $stmt->fetch();
    $stmt->close();
} else {
    http_response_code(400);
    die('Invalid type');
}

if (!$file_data) {
    http_response_code(404);
    die('File not found');
}

// Set appropriate content type
$ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
$content_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'mp4' => 'video/mp4',
    'avi' => 'video/x-msvideo',
    'mov' => 'video/quicktime',
    'wmv' => 'video/x-ms-wmv',
    'webm' => 'video/webm',
    'mkv' => 'video/x-matroska',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'txt' => 'text/plain',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
];

$content_type = $content_types[$ext] ?? 'application/octet-stream';

// Handle range requests for video seeking
$filesize = strlen($file_data);
$length = $filesize;
$start = 0;
$end = $filesize - 1;

header('Content-Type: ' . $content_type);
header('Accept-Ranges: bytes');
header('Content-Disposition: inline; filename="' . $original_name . '"');

if (isset($_SERVER['HTTP_RANGE'])) {
    $c_start = $start;
    $c_end = $end;
    
    list(, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
    if (strpos($range, ',') !== false) {
        header('HTTP/1.1 416 Requested Range Not Satisfiable');
        header("Content-Range: bytes $start-$end/$filesize");
        exit;
    }
    
    if ($range == '-') {
        $c_start = $filesize - substr($range, 1);
    } else {
        $range = explode('-', $range);
        $c_start = $range[0];
        $c_end = (isset($range[1]) && is_numeric($range[1])) ? $range[1] : $filesize;
    }
    
    $c_end = ($c_end > $end) ? $end : $c_end;
    if ($c_start > $c_end || $c_start > $filesize - 1 || $c_end >= $filesize) {
        header('HTTP/1.1 416 Requested Range Not Satisfiable');
        header("Content-Range: bytes $start-$end/$filesize");
        exit;
    }
    
    $start = $c_start;
    $end = $c_end;
    $length = $end - $start + 1;
    
    header('HTTP/1.1 206 Partial Content');
    header("Content-Range: bytes $start-$end/$filesize");
}

header("Content-Length: $length");
header('Cache-Control: public, max-age=86400');

// Output the requested portion of data
echo substr($file_data, $start, $length);
exit;
?>
