<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch published articles
$articles = $conn->query("SELECT a.*, u.full_name as author_name FROM articles a JOIN users u ON a.author_id = u.id WHERE a.status = 'published' ORDER BY a.created_at DESC");

// Fetch all media (available to logged-in users)
$media_files = $conn->query("SELECT m.*, u.full_name as uploader_name FROM media m JOIN users u ON m.uploaded_by = u.id ORDER BY m.created_at DESC");

// View single article
$view_article = null;
if (isset($_GET['article'])) {
    $article_id = intval($_GET['article']);
    $stmt = $conn->prepare("SELECT a.*, u.full_name as author_name FROM articles a JOIN users u ON a.author_id = u.id WHERE a.id = ? AND a.status = 'published'");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $view_article = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Content Library - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .content-header {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .content-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .content-card:hover {
            transform: translateY(-5px);
        }
        .article-card {
            padding: 20px;
        }
        .article-card h5 {
            color: #333;
            margin-bottom: 10px;
        }
        .article-meta {
            color: #666;
            font-size: 0.85rem;
        }
        .media-thumb {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px 10px 0 0;
        }
        .media-icon-large {
            font-size: 4rem;
            padding: 40px;
            text-align: center;
        }
        .media-card {
            text-align: center;
        }
        .article-full {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .article-full h1 {
            color: #333;
            margin-bottom: 20px;
        }
        .article-full .content {
            line-height: 1.8;
            color: #444;
        }
        .uploader-tag {
            background: #e9ecef;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            color: #666;
        }
        .attachment-preview {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        .attachment-preview img {
            max-width: 100%;
            border-radius: 10px;
        }
        .attachment-preview video {
            max-width: 100%;
            border-radius: 10px;
        }
        .article-attachment-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.75rem;
        }
        .article-card-wrapper {
            position: relative;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <!-- Header -->
        <div class="content-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-book-open"></i> Content Library</h2>
                    <p class="mb-0">Browse articles, images, videos, and documents</p>
                    <small>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</small>
                </div>
                <a href="dashboard.php" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php if ($view_article): ?>
            <!-- Single Article View -->
            <div class="article-full">
                <a href="content.php" class="btn btn-outline-secondary mb-4">
                    <i class="fas fa-arrow-left"></i> Back to Library
                </a>
                <h1><?php echo htmlspecialchars($view_article['title']); ?></h1>
                <div class="article-meta mb-4">
                    <span class="uploader-tag me-2"><i class="fas fa-user"></i> <?php echo htmlspecialchars($view_article['author_name']); ?></span>
                    <i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($view_article['created_at'])); ?>
                </div>
                <hr>
                <div class="content">
                    <?php echo nl2br(htmlspecialchars($view_article['content'])); ?>
                </div>
                
                <?php if ($view_article['attachment']): ?>
                    <div class="attachment-preview">
                        <h5><i class="fas fa-paperclip"></i> Attachment</h5>
                        <?php 
                        $att_path = 'serve_file.php?id=' . $view_article['id'] . '&type=article';
                        $att_type = $view_article['attachment_type'];
                        ?>
                        
                        <?php if ($att_type === 'image'): ?>
                            <img src="<?php echo $att_path; ?>" alt="Article attachment">
                        
                        <?php elseif ($att_type === 'video'): ?>
                            <video controls style="max-width: 100%;">
                                <source src="<?php echo $att_path; ?>">
                                Your browser does not support the video tag.
                            </video>
                        
                        <?php elseif ($att_type === 'document'): ?>
                            <?php $ext = strtolower(pathinfo($view_article['attachment_name'] ?? '', PATHINFO_EXTENSION)); ?>
                            <?php if ($ext === 'pdf'): ?>
                                <iframe src="<?php echo $att_path; ?>" style="width: 100%; height: 600px; border: none; border-radius: 10px;"></iframe>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-file-<?php 
                                        echo in_array($ext, ['doc', 'docx']) ? 'word text-primary' : 
                                            (in_array($ext, ['xls', 'xlsx']) ? 'excel text-success' : 
                                            (in_array($ext, ['ppt', 'pptx']) ? 'powerpoint text-danger' : 'alt')); 
                                    ?> fa-4x mb-3"></i>
                                    <p><?php echo htmlspecialchars($view_article['attachment_name'] ?: 'Document'); ?></p>
                                    <a href="<?php echo $att_path; ?>" class="btn btn-primary" download="<?php echo htmlspecialchars($view_article['attachment_name'] ?: 'document'); ?>">
                                        <i class="fas fa-download"></i> Download Document
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Articles Section -->
            <h4 class="mb-3"><i class="fas fa-newspaper text-primary"></i> Articles</h4>
            <div class="row mb-5">
                <?php if ($articles->num_rows > 0): ?>
                    <?php while ($article = $articles->fetch_assoc()): ?>
                    <div class="col-md-4 mb-4">
                        <div class="content-card article-card article-card-wrapper">
                            <?php if ($article['attachment']): ?>
                                <span class="article-attachment-badge">
                                    <i class="fas fa-<?php 
                                        echo $article['attachment_type'] === 'image' ? 'image' : 
                                            ($article['attachment_type'] === 'video' ? 'video' : 'file'); 
                                    ?>"></i>
                                    <?php echo ucfirst($article['attachment_type']); ?>
                                </span>
                            <?php endif; ?>
                            <h5><?php echo htmlspecialchars($article['title']); ?></h5>
                            <p class="text-muted">
                                <?php echo htmlspecialchars(substr($article['content'], 0, 100)); ?>...
                            </p>
                            <div class="article-meta mb-3">
                                <span class="uploader-tag"><i class="fas fa-user"></i> <?php echo htmlspecialchars($article['author_name']); ?></span><br>
                                <small><i class="fas fa-calendar"></i> <?php echo date('M j, Y', strtotime($article['created_at'])); ?></small>
                            </div>
                            <a href="?article=<?php echo $article['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-book-reader"></i> Read More
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="content-card p-5 text-center">
                            <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No articles published yet. Check back later!</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Media Section -->
            <h4 class="mb-3"><i class="fas fa-photo-video text-success"></i> Media Library</h4>
            <div class="row">
                <?php if ($media_files->num_rows > 0): ?>
                    <?php while ($file = $media_files->fetch_assoc()): ?>
                    <div class="col-md-3 mb-4">
                        <div class="content-card media-card">
                            <?php if ($file['file_type'] === 'image'): ?>
                                <img src="serve_file.php?id=<?php echo $file['id']; ?>&type=media" class="media-thumb" alt="">
                            <?php else: ?>
                                <div class="media-icon-large">
                                    <?php
                                    $icon = 'file';
                                    $color = 'secondary';
                                    if ($file['file_type'] === 'video') { $icon = 'video'; $color = 'danger'; }
                                    if ($file['file_type'] === 'document') { $icon = 'file-pdf'; $color = 'warning'; }
                                    ?>
                                    <i class="fas fa-<?php echo $icon; ?> text-<?php echo $color; ?>"></i>
                                </div>
                            <?php endif; ?>
                            <div class="p-3">
                                <strong class="d-block text-truncate"><?php echo htmlspecialchars($file['original_name']); ?></strong>
                                <small class="text-muted d-block">
                                    <?php echo ucfirst($file['file_type']); ?> • <?php echo round($file['file_size'] / 1024, 1); ?> KB
                                </small>
                                <span class="uploader-tag d-inline-block mt-1 mb-2">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($file['uploader_name']); ?>
                                </span>
                                <div class="mt-2">
                                    <a href="view_media.php?id=<?php echo $file['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="serve_file.php?id=<?php echo $file['id']; ?>&type=media" class="btn btn-sm btn-outline-success" download="<?php echo htmlspecialchars($file['original_name']); ?>">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="content-card p-5 text-center">
                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No media files uploaded yet.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
