<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Verify user role from database
$stmt = $conn->prepare("SELECT role, full_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Only admins and editors can access
if ($current_user['role'] !== 'admin' && $current_user['role'] !== 'editor') {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";

// Files are stored as BLOBs in MySQL (no filesystem upload directories needed)

// Helper function to determine file type
function getFileType($ext) {
    $image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $video_exts = ['mp4', 'avi', 'mov', 'wmv', 'webm', 'mkv'];
    $doc_exts = ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'];
    
    if (in_array($ext, $image_exts)) return 'image';
    if (in_array($ext, $video_exts)) return 'video';
    if (in_array($ext, $doc_exts)) return 'document';
    return '';
}

function getMySqlMaxAllowedPacket($conn) {
    $result = $conn->query("SHOW VARIABLES LIKE 'max_allowed_packet'");
    if ($result && $row = $result->fetch_assoc()) {
        return (int)$row['Value'];
    }
    // Fallback to common default (64MB) when unavailable
    return 64 * 1024 * 1024;
}

$mysql_max_packet = getMySqlMaxAllowedPacket($conn);
$mysql_safe_upload_limit = max(1 * 1024 * 1024, $mysql_max_packet - (1 * 1024 * 1024));
$effective_upload_limit = min(100 * 1024 * 1024, $mysql_safe_upload_limit);

// Handle Article Creation
if (isset($_POST['create_article'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $status = $_POST['status'];
    $attachment = null;
    $attachment_name = null;
    $attachment_type = null;
    
    if (empty($title) || empty($content)) {
        $error = "Title and content are required!";
    } else {
        // Handle file attachment
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== 4) {
            $file = $_FILES['attachment'];
            
            if ($file['error'] !== 0) {
                $upload_errors = [
                    1 => 'Attachment exceeds upload_max_filesize in php.ini (currently ' . ini_get('upload_max_filesize') . ')',
                    2 => 'Attachment exceeds MAX_FILE_SIZE in HTML form',
                    3 => 'Attachment was only partially uploaded',
                    6 => 'Missing temporary folder',
                    7 => 'Failed to write file to disk',
                    8 => 'A PHP extension stopped the file upload'
                ];
                $error = $upload_errors[$file['error']] ?? 'Unknown upload error';
            } else {
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $file_type = getFileType($file_ext);
                
                if (empty($file_type)) {
                    $error = "Invalid attachment type!";
                } elseif ($file['size'] > $effective_upload_limit) {
                    $error = "Attachment too large for current MySQL settings. Limit: " . round($effective_upload_limit / 1024 / 1024, 2) . "MB. Your file: " . round($file['size'] / 1024 / 1024, 2) . "MB";
                } else {
                    // Read file data as BLOB
                    $attachment = file_get_contents($file['tmp_name']);
                    $attachment_name = $file['name'];
                    $attachment_type = $file_type;
                }
            }
        }
        
        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO articles (title, content, attachment, attachment_name, attachment_type, status, author_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $null_blob = null;
            $stmt->bind_param("ssbsssi", $title, $content, $null_blob, $attachment_name, $attachment_type, $status, $user_id);
            if ($attachment !== null) {
                $stmt->send_long_data(2, $attachment);
            }
            if ($stmt->execute()) {
                $success = "Article created successfully!";
            } else {
                $error = "Failed to create article!";
            }
            $stmt->close();
        }
    }
}

// Handle Article Update
if (isset($_POST['update_article'])) {
    $article_id = intval($_POST['article_id']);
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $status = $_POST['status'];
    
    // Check permission
    $can_edit = false;
    $stmt = $conn->prepare("SELECT author_id, attachment, attachment_name, attachment_type FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $old_article = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($current_user['role'] === 'admin' || $old_article['author_id'] == $user_id) {
        $can_edit = true;
    }
    
    if ($can_edit) {
        $attachment = $old_article['attachment'];
        $attachment_name = $old_article['attachment_name'];
        $attachment_type = $old_article['attachment_type'];
        
        // Handle new file attachment
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
            $file = $_FILES['attachment'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $file_type = getFileType($file_ext);
            
            if (!empty($file_type) && $file['size'] <= 100 * 1024 * 1024) {
                $blob_data = file_get_contents($file['tmp_name']);
                if ($blob_data !== false) {
                    $attachment = $blob_data;
                    $attachment_name = $file['name'];
                    $attachment_type = $file_type;
                }
            }
        }
        
        // Handle remove attachment
        if (isset($_POST['remove_attachment']) && $_POST['remove_attachment'] == '1') {
            $attachment = null;
            $attachment_name = null;
            $attachment_type = null;
        }
        
        $stmt = $conn->prepare("UPDATE articles SET title = ?, content = ?, attachment = ?, attachment_name = ?, attachment_type = ?, status = ? WHERE id = ?");
        $null_blob = null;
        $stmt->bind_param("ssbsssi", $title, $content, $null_blob, $attachment_name, $attachment_type, $status, $article_id);
        if ($attachment !== null) {
            $stmt->send_long_data(2, $attachment);
        }
        
        if ($stmt->execute()) {
            $success = "Article updated successfully!";
        } else {
            $error = "Failed to update article!";
        }
        $stmt->close();
    } else {
        $error = "You don't have permission to edit this article!";
    }
}

// Handle Article Delete
if (isset($_POST['delete_article'])) {
    $article_id = intval($_POST['article_id']);
    
    $stmt = $conn->prepare("SELECT author_id FROM articles WHERE id = ?");
    $stmt->bind_param("i", $article_id);
    $stmt->execute();
    $article = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$article) {
        $error = "Article not found!";
    } elseif ($current_user['role'] === 'admin' || $article['author_id'] == $user_id) {
        $stmt = $conn->prepare("DELETE FROM articles WHERE id = ?");
        $stmt->bind_param("i", $article_id);
        if ($stmt->execute()) {
            $success = "Article deleted successfully!";
        }
        $stmt->close();
    } else {
        $error = "You don't have permission to delete this article!";
    }
}

// Handle Media Upload
if (isset($_POST['upload_media'])) {
    if (isset($_FILES['media_file'])) {
        $file = $_FILES['media_file'];
        
        // Check for upload errors
        if ($file['error'] !== 0) {
            $upload_errors = [
                1 => 'File exceeds upload_max_filesize in php.ini (currently ' . ini_get('upload_max_filesize') . '). Your file is too large.',
                2 => 'File exceeds MAX_FILE_SIZE in HTML form',
                3 => 'File was only partially uploaded. Try again.',
                4 => 'No file was uploaded',
                6 => 'Missing temporary folder on server',
                7 => 'Failed to write file to disk. Check server permissions.',
                8 => 'A PHP extension stopped the file upload'
            ];
            $error = "Upload Error: " . ($upload_errors[$file['error']] ?? 'Unknown upload error (code ' . $file['error'] . ')');
        } else {
            $original_name = $file['name'];
            $file_size = $file['size'];
            $file_tmp = $file['tmp_name'];
            $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $file_type = getFileType($file_ext);
            
            if (empty($file_type)) {
                $error = "Invalid file type! Allowed: images, videos, documents.";
            } elseif ($file_size > $effective_upload_limit) {
                $error = "File too large for current MySQL settings. Limit: " . round($effective_upload_limit / 1024 / 1024, 2) . "MB. Your file: " . round($file_size / 1024 / 1024, 2) . "MB";
            } else {
                // Read file as BLOB
                $file_data = file_get_contents($file_tmp);
                
                if ($file_data !== false) {
                    $stmt = $conn->prepare("INSERT INTO media (file_data, original_name, file_type, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?)");
                    $null_blob = null;
                    $stmt->bind_param("bssii", $null_blob, $original_name, $file_type, $file_size, $user_id);
                    $stmt->send_long_data(0, $file_data);
                    
                    if ($stmt->execute()) {
                        $success = "File uploaded successfully to MySQL database!";
                    } else {
                        $error = "Database error: " . $stmt->error . ". If this mentions packet size, increase MySQL max_allowed_packet in my.ini.";
                    }
                    $stmt->close();
                } else {
                    $error = "Failed to read file data!";
                }
            }
        }
    } else {
        $error = "Please select a file to upload!";
    }
}

// Handle Media Delete
if (isset($_POST['delete_media'])) {
    $media_id = intval($_POST['media_id']);
    
    $stmt = $conn->prepare("SELECT uploaded_by FROM media WHERE id = ?");
    $stmt->bind_param("i", $media_id);
    $stmt->execute();
    $media = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$media) {
        $error = "Media file not found!";
    } elseif ($current_user['role'] === 'admin' || $media['uploaded_by'] == $user_id) {
        // Delete from database (BLOB storage - no file to delete)
        $stmt = $conn->prepare("DELETE FROM media WHERE id = ?");
        $stmt->bind_param("i", $media_id);
        if ($stmt->execute()) {
            $success = "File deleted successfully from database!";
        }
        $stmt->close();
    } else {
        $error = "You don't have permission to delete this file!";
    }
}

// Fetch articles
if ($current_user['role'] === 'admin') {
    $articles = $conn->query("SELECT a.*, u.full_name as author_name FROM articles a JOIN users u ON a.author_id = u.id ORDER BY a.created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT a.*, u.full_name as author_name FROM articles a JOIN users u ON a.author_id = u.id WHERE a.author_id = ? ORDER BY a.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $articles = $stmt->get_result();
}

// Fetch media
if ($current_user['role'] === 'admin') {
    $media_files = $conn->query("SELECT m.*, u.full_name as uploader_name FROM media m JOIN users u ON m.uploaded_by = u.id ORDER BY m.created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT m.*, u.full_name as uploader_name FROM media m JOIN users u ON m.uploaded_by = u.id WHERE m.uploaded_by = ? ORDER BY m.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $media_files = $stmt->get_result();
}

// Get stats
$total_articles = $conn->query("SELECT COUNT(*) as c FROM articles")->fetch_assoc()['c'];
$total_media = $conn->query("SELECT COUNT(*) as c FROM media")->fetch_assoc()['c'];
$published = $conn->query("SELECT COUNT(*) as c FROM articles WHERE status='published'")->fetch_assoc()['c'];

// Get article for editing
$edit_article = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_article = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Content Manager - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .content-header {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #333;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .content-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .content-card .card-header {
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            padding: 15px 20px;
            font-weight: bold;
        }
        .status-published { color: #28a745; }
        .status-draft { color: #ffc107; }
        .media-icon { font-size: 2rem; }
        .media-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
        .uploader-tag {
            background: #e9ecef;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
            color: #666;
        }
        .attachment-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 5px;
        }
        .attachment-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <!-- Header -->
        <div class="content-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-file-alt"></i> Content Manager</h2>
                    <p class="mb-0">Manage articles, media, and content</p>
                    <small>Logged in as: <strong><?php echo htmlspecialchars($current_user['full_name']); ?></strong> (<?php echo ucfirst($current_user['role']); ?>)</small>
                </div>
                <a href="dashboard.php" class="btn btn-dark">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="content-card p-4 text-center">
                    <i class="fas fa-newspaper fa-2x text-primary mb-2"></i>
                    <h3><?php echo $total_articles; ?></h3>
                    <p class="mb-0 text-muted">Total Articles</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="content-card p-4 text-center">
                    <i class="fas fa-images fa-2x text-success mb-2"></i>
                    <h3><?php echo $total_media; ?></h3>
                    <p class="mb-0 text-muted">Media Files</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="content-card p-4 text-center">
                    <i class="fas fa-check-circle fa-2x text-info mb-2"></i>
                    <h3><?php echo $published; ?></h3>
                    <p class="mb-0 text-muted">Published</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Articles Section -->
            <div class="col-md-7">
                <!-- Create/Edit Article Form -->
                <div class="content-card mb-4">
                    <div class="card-header">
                        <i class="fas fa-<?php echo $edit_article ? 'edit' : 'plus'; ?>"></i> 
                        <?php echo $edit_article ? 'Edit Article' : 'Create New Article'; ?>
                    </div>
                    <div class="p-3">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <?php if ($edit_article): ?>
                                <input type="hidden" name="article_id" value="<?php echo $edit_article['id']; ?>">
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" class="form-control" name="title" value="<?php echo $edit_article ? htmlspecialchars($edit_article['title']) : ''; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Content *</label>
                                <textarea class="form-control" name="content" rows="5" required><?php echo $edit_article ? htmlspecialchars($edit_article['content']) : ''; ?></textarea>
                            </div>
                            
                            <!-- Attachment Section -->
                            <div class="mb-3">
                                <label class="form-label"><i class="fas fa-paperclip"></i> Attachment (Image/Video/Document)</label>
                                <?php if ($edit_article && $edit_article['attachment']): ?>
                                    <div class="alert alert-info py-2 mb-2">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div>
                                                <i class="fas fa-<?php 
                                                    echo $edit_article['attachment_type'] === 'image' ? 'image' : 
                                                        ($edit_article['attachment_type'] === 'video' ? 'video' : 'file-pdf'); 
                                                ?>"></i>
                                                Current: <strong><?php echo htmlspecialchars($edit_article['attachment_name'] ?: 'Attached file'); ?></strong>
                                                <span class="badge bg-secondary"><?php echo ucfirst($edit_article['attachment_type']); ?></span>
                                            </div>
                                            <label class="mb-0">
                                                <input type="checkbox" name="remove_attachment" value="1"> Remove
                                            </label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" name="attachment" id="articleAttachment" accept="image/*,video/*,.pdf,.doc,.docx,.txt,.xls,.xlsx,.ppt,.pptx">
                                <small class="text-muted">Max <?php echo round($effective_upload_limit / 1024 / 1024, 2); ?>MB (based on MySQL setting). Supported: Images, Videos, PDF, Word, Excel, PowerPoint</small>
                                <div id="articleFileSizeError" class="text-danger mt-1" style="display: none;">
                                    <i class="fas fa-exclamation-triangle"></i> File too large! Maximum 100MB allowed.
                                </div>
                                <div id="articleFileInfo" class="text-success mt-1" style="display: none;"></div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-control" name="status">
                                    <option value="draft" <?php echo ($edit_article && $edit_article['status'] === 'draft') ? 'selected' : ''; ?>>Draft</option>
                                    <option value="published" <?php echo ($edit_article && $edit_article['status'] === 'published') ? 'selected' : ''; ?>>Published</option>
                                </select>
                            </div>
                            <button type="submit" name="<?php echo $edit_article ? 'update_article' : 'create_article'; ?>" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo $edit_article ? 'Update Article' : 'Create Article'; ?>
                            </button>
                            <?php if ($edit_article): ?>
                                <a href="content_manager.php" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Articles List -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="fas fa-newspaper"></i> Articles
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Attachment</th>
                                    <th>Status</th>
                                    <th>Author</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($articles->num_rows > 0): ?>
                                    <?php while ($article = $articles->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($article['title']); ?>
                                            <br><small class="text-muted"><?php echo date('M j, Y', strtotime($article['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($article['attachment']): ?>
                                                <span class="attachment-badge bg-<?php 
                                                    echo $article['attachment_type'] === 'image' ? 'primary' : 
                                                        ($article['attachment_type'] === 'video' ? 'danger' : 'warning'); 
                                                ?> text-white">
                                                    <i class="fas fa-<?php 
                                                        echo $article['attachment_type'] === 'image' ? 'image' : 
                                                            ($article['attachment_type'] === 'video' ? 'video' : 'file'); 
                                                    ?>"></i>
                                                    <?php echo ucfirst($article['attachment_type']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-<?php echo $article['status']; ?>">
                                                <i class="fas fa-<?php echo $article['status'] === 'published' ? 'check-circle' : 'edit'; ?>"></i>
                                                <?php echo ucfirst($article['status']); ?>
                                            </span>
                                        </td>
                                        <td><span class="uploader-tag"><i class="fas fa-user"></i> <?php echo htmlspecialchars($article['author_name']); ?></span></td>
                                        <td>
                                            <a href="?edit=<?php echo $article['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this article?');">
                                                <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                                <button type="submit" name="delete_article" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No articles yet. Create one above!</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Media Section -->
            <div class="col-md-5">
                <!-- Upload Form -->
                <div class="content-card mb-4">
                    <div class="card-header">
                        <i class="fas fa-upload"></i> Upload Media
                    </div>
                    <div class="p-3">
                        <form id="mediaUploadForm" method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Select File</label>
                                <input type="file" class="form-control" name="media_file" id="mediaFileInput" required>
                                <small class="text-muted">Images, Videos, Documents (Max <?php echo round($effective_upload_limit / 1024 / 1024, 2); ?>MB based on MySQL)</small>
                                <div id="fileSizeError" class="text-danger mt-1" style="display: none;">
                                    <i class="fas fa-exclamation-triangle"></i> File too large! Maximum 100MB allowed.
                                </div>
                                <div id="fileInfo" class="text-success mt-1" style="display: none;"></div>
                            </div>
                            <div id="uploadProgress" style="display: none;" class="mb-3">
                                <label class="form-label">Uploading...</label>
                                <div class="progress" style="height: 25px;">
                                    <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%;">0%</div>
                                </div>
                                <small class="text-muted"><span id="uploadSpeed"></span></small>
                            </div>
                            <button type="submit" name="upload_media" id="uploadBtn" class="btn btn-success w-100">
                                <i class="fas fa-upload"></i> Upload File
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Media Library -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="fas fa-images"></i> Media Library
                    </div>
                    <div class="p-3">
                        <?php if ($media_files->num_rows > 0): ?>
                            <?php while ($file = $media_files->fetch_assoc()): ?>
                            <div class="d-flex align-items-center p-2 border-bottom">
                                <div class="me-3">
                                    <?php if ($file['file_type'] === 'image'): ?>
                                        <img src="serve_file.php?id=<?php echo $file['id']; ?>&type=media" class="media-thumb" alt="">
                                    <?php else: ?>
                                        <?php
                                        $icon = 'file';
                                        $color = 'secondary';
                                        if ($file['file_type'] === 'video') { $icon = 'video'; $color = 'danger'; }
                                        if ($file['file_type'] === 'document') { $icon = 'file-pdf'; $color = 'warning'; }
                                        ?>
                                        <i class="fas fa-<?php echo $icon; ?> media-icon text-<?php echo $color; ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <strong><?php echo htmlspecialchars($file['original_name']); ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo round($file['file_size'] / 1024, 1); ?> KB
                                    </small><br>
                                    <span class="uploader-tag"><i class="fas fa-user"></i> <?php echo htmlspecialchars($file['uploader_name']); ?></span>
                                </div>
                                <div class="btn-group-vertical btn-group-sm">
                                    <a href="view_media.php?id=<?php echo $file['id']; ?>" class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="serve_file.php?id=<?php echo $file['id']; ?>&type=media" class="btn btn-outline-secondary" download="<?php echo htmlspecialchars($file['original_name']); ?>" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this file?');">
                                        <input type="hidden" name="media_id" value="<?php echo $file['id']; ?>">
                                        <button type="submit" name="delete_media" class="btn btn-outline-danger btn-sm" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-center text-muted py-4">No media files yet. Upload one above!</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Permissions Info -->
                <div class="content-card p-4 mt-4">
                    <h6><i class="fas fa-info-circle text-info"></i> Your Permissions</h6>
                    <ul class="mb-0 small">
                        <?php if ($current_user['role'] === 'admin'): ?>
                            <li class="text-success"><i class="fas fa-check"></i> Full content management</li>
                            <li class="text-success"><i class="fas fa-check"></i> Edit/delete all content</li>
                            <li class="text-success"><i class="fas fa-check"></i> Manage all media</li>
                        <?php else: ?>
                            <li class="text-success"><i class="fas fa-check"></i> Create articles with attachments</li>
                            <li class="text-success"><i class="fas fa-check"></i> Upload media files</li>
                            <li class="text-warning"><i class="fas fa-minus"></i> Can only edit/delete own content</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Configuration
    const MAX_FILE_SIZE = 100 * 1024 * 1024; // 100MB in bytes
    
    // Helper function to format file size
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }
    
    // Check file size for media upload
    document.getElementById('mediaFileInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const errorDiv = document.getElementById('fileSizeError');
        const infoDiv = document.getElementById('fileInfo');
        const uploadBtn = document.getElementById('uploadBtn');
        
        if (file) {
            if (file.size > MAX_FILE_SIZE) {
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> File too large! ' + 
                    formatFileSize(file.size) + ' exceeds the 100MB limit.';
                errorDiv.style.display = 'block';
                infoDiv.style.display = 'none';
                uploadBtn.disabled = true;
                e.target.value = '';
            } else {
                errorDiv.style.display = 'none';
                infoDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + file.name + ' (' + formatFileSize(file.size) + ')';
                infoDiv.style.display = 'block';
                uploadBtn.disabled = false;
            }
        } else {
            errorDiv.style.display = 'none';
            infoDiv.style.display = 'none';
            uploadBtn.disabled = false;
        }
    });
    
    // Check file size for article attachment
    document.getElementById('articleAttachment').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const errorDiv = document.getElementById('articleFileSizeError');
        const infoDiv = document.getElementById('articleFileInfo');
        
        if (file) {
            if (file.size > MAX_FILE_SIZE) {
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Attachment too large! ' + 
                    formatFileSize(file.size) + ' exceeds the 100MB limit.';
                errorDiv.style.display = 'block';
                infoDiv.style.display = 'none';
                e.target.value = '';
            } else {
                errorDiv.style.display = 'none';
                infoDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + file.name + ' (' + formatFileSize(file.size) + ')';
                infoDiv.style.display = 'block';
            }
        } else {
            errorDiv.style.display = 'none';
            infoDiv.style.display = 'none';
        }
    });
    
    // Media upload with progress bar using XMLHttpRequest
    document.getElementById('mediaUploadForm').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('mediaFileInput');
        const file = fileInput.files[0];
        
        if (!file) return;
        
        // For small files (under 5MB), use normal form submission
        if (file.size < 5 * 1024 * 1024) return;
        
        // For larger files, use XMLHttpRequest with progress
        e.preventDefault();
        
        const formData = new FormData(this);
        // IMPORTANT: Add the submit button to FormData
        formData.append('upload_media', '1');
        
        const xhr = new XMLHttpRequest();
        const progressDiv = document.getElementById('uploadProgress');
        const progressBar = document.getElementById('progressBar');
        const uploadSpeed = document.getElementById('uploadSpeed');
        const uploadBtn = document.getElementById('uploadBtn');
        
        let startTime = Date.now();
        let lastLoaded = 0;
        let lastTime = startTime;
        
        xhr.upload.addEventListener('progress', function(e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressBar.style.width = percent + '%';
                progressBar.textContent = percent + '%';
                
                // Calculate speed
                const currentTime = Date.now();
                const timeDiff = (currentTime - lastTime) / 1000;
                if (timeDiff > 0.5) {
                    const loadedDiff = e.loaded - lastLoaded;
                    const speed = loadedDiff / timeDiff;
                    const remaining = e.total - e.loaded;
                    const eta = remaining / speed;
                    
                    uploadSpeed.textContent = formatFileSize(speed) + '/s - ' + 
                        formatFileSize(e.loaded) + ' / ' + formatFileSize(e.total) +
                        (eta < 60 ? ' - ~' + Math.round(eta) + 's remaining' : 
                         eta < 3600 ? ' - ~' + Math.round(eta/60) + 'min remaining' : '');
                    
                    lastLoaded = e.loaded;
                    lastTime = currentTime;
                }
            }
        });
        
        xhr.addEventListener('load', function() {
            if (xhr.status === 200) {
                window.location.reload();
            } else {
                alert('Upload failed. Please try again.');
                progressDiv.style.display = 'none';
                uploadBtn.disabled = false;
            }
        });
        
        xhr.addEventListener('error', function() {
            alert('Upload error. Please check your connection.');
            progressDiv.style.display = 'none';
            uploadBtn.disabled = false;
        });
        
        progressDiv.style.display = 'block';
        uploadBtn.disabled = true;
        progressBar.style.width = '0%';
        progressBar.textContent = '0%';
        
        xhr.open('POST', window.location.href, true);
        xhr.send(formData);
    });
    </script>
</body>
</html>
