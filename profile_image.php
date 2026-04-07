<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Access denied');
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : intval($_SESSION['user_id']);

$stmt = $conn->prepare("SELECT profile_picture, profile_picture_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($image_data, $image_type);
$stmt->fetch();
$stmt->close();

if (!$image_data || !$image_type) {
    // Tiny SVG default avatar
    header('Content-Type: image/svg+xml');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="120"><rect width="120" height="120" fill="#667eea"/><circle cx="60" cy="45" r="22" fill="#ffffff"/><rect x="28" y="76" width="64" height="28" rx="14" fill="#ffffff"/></svg>';
    exit;
}

header('Content-Type: ' . $image_type);
header('Cache-Control: public, max-age=3600');
echo $image_data;
exit;
?>
