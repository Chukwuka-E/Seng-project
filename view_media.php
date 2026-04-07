<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: content.php");
    exit();
}

$media_id = intval($_GET['id']);

// Fetch media details
$stmt = $conn->prepare("SELECT m.*, u.full_name as uploader_name FROM media m JOIN users u ON m.uploaded_by = u.id WHERE m.id = ?");
$stmt->bind_param("i", $media_id);
$stmt->execute();
$media = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$media) {
    header("Location: content.php");
    exit();
}

$file_ext = strtolower(pathinfo($media['original_name'], PATHINFO_EXTENSION));
?>

<!DOCTYPE html>
<html>
<head>
    <title>View: <?php echo htmlspecialchars($media['original_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #1a1a2e;
            min-height: 100vh;
            color: white;
        }
        .viewer-header {
            background: rgba(0,0,0,0.5);
            padding: 15px 30px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .viewer-content {
            padding-top: 80px;
            padding-bottom: 100px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .media-container {
            max-width: 90%;
            max-height: 80vh;
        }
        .media-container img {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
        }
        .media-container video {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 10px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
            background: #000;
        }
        /* Enhanced video controls */
        video::-webkit-media-controls-panel {
            background-color: rgba(0,0,0,0.8);
        }
        video::-webkit-media-controls-play-button,
        video::-webkit-media-controls-current-time-display,
        video::-webkit-media-controls-time-remaining-display,
        video::-webkit-media-controls-timeline,
        video::-webkit-media-controls-volume-slider,
        video::-webkit-media-controls-mute-button,
        video::-webkit-media-controls-fullscreen-button {
            filter: brightness(1.2);
        }
        .document-viewer {
            background: white;
            border-radius: 10px;
            width: 90%;
            height: 80vh;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
        }
        .document-viewer iframe {
            width: 100%;
            height: 100%;
            border: none;
            border-radius: 10px;
        }
        .document-fallback {
            background: white;
            color: #333;
            padding: 60px;
            border-radius: 15px;
            text-align: center;
            max-width: 500px;
        }
        .viewer-footer {
            background: rgba(0,0,0,0.7);
            padding: 20px 30px;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
        }
        .uploader-badge {
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        .file-info {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        .file-info span {
            display: flex;
            align-items: center;
            gap: 5px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="viewer-header">
        <div>
            <a href="javascript:history.back()" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
        <div>
            <span class="text-white-50"><?php echo htmlspecialchars($media['original_name']); ?></span>
        </div>
        <div>
            <a href="serve_file.php?id=<?php echo $media_id; ?>&type=media" class="btn btn-success btn-sm" download="<?php echo htmlspecialchars($media['original_name']); ?>">
                <i class="fas fa-download"></i> Download
            </a>
        </div>
    </div>

    <!-- Content -->
    <div class="viewer-content">
        <?php if ($media['file_type'] === 'image'): ?>
            <div class="media-container">
                <img src="serve_file.php?id=<?php echo $media_id; ?>&type=media" alt="<?php echo htmlspecialchars($media['original_name']); ?>">
            </div>
        
        <?php elseif ($media['file_type'] === 'video'): ?>
            <div class="media-container">
                <video controls controlsList="nodownload" preload="metadata">
                    <source src="serve_file.php?id=<?php echo $media_id; ?>&type=media" type="video/<?php echo $file_ext === 'mkv' ? 'x-matroska' : $file_ext; ?>">
                    Your browser does not support the video tag.
                </video>
            </div>
        
        <?php elseif ($media['file_type'] === 'document'): ?>
            <?php if ($file_ext === 'pdf'): ?>
                <div class="document-viewer">
                    <iframe src="serve_file.php?id=<?php echo $media_id; ?>&type=media#toolbar=1" title="PDF Viewer"></iframe>
                </div>
            <?php elseif ($file_ext === 'txt'): ?>
                <div class="document-viewer" style="overflow: auto; padding: 30px;">
                    <iframe src="serve_file.php?id=<?php echo $media_id; ?>&type=media" style="width: 100%; height: 100%; border: none;"></iframe>
                </div>
            <?php else: ?>
                <div class="document-fallback">
                    <i class="fas fa-file-<?php 
                        echo in_array($file_ext, ['doc', 'docx']) ? 'word text-primary' : 
                            (in_array($file_ext, ['xls', 'xlsx']) ? 'excel text-success' : 
                            (in_array($file_ext, ['ppt', 'pptx']) ? 'powerpoint text-danger' : 'alt text-secondary')); 
                    ?> fa-5x mb-4"></i>
                    <h4><?php echo htmlspecialchars($media['original_name']); ?></h4>
                    <p class="text-muted">This document type cannot be previewed in the browser.</p>
                    <a href="serve_file.php?id=<?php echo $media_id; ?>&type=media" class="btn btn-primary btn-lg" download="<?php echo htmlspecialchars($media['original_name']); ?>">
                        <i class="fas fa-download"></i> Download to View
                    </a>
                    <?php if (in_array($file_ext, ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'])): ?>
                        <hr>
                        <p class="small text-muted mb-2">Or try viewing with:</p>
                        <a href="https://view.officeapps.live.com/op/view.aspx?src=<?php echo urlencode((isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/serve_file.php?id=' . $media_id . '&type=media'); ?>" 
                           class="btn btn-outline-primary" target="_blank">
                            <i class="fab fa-microsoft"></i> Microsoft Office Online
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <div class="viewer-footer">
        <div class="file-info">
            <span>
                <i class="fas fa-<?php 
                    echo $media['file_type'] === 'image' ? 'image text-primary' : 
                        ($media['file_type'] === 'video' ? 'video text-danger' : 'file text-warning'); 
                ?>"></i>
                <?php echo ucfirst($media['file_type']); ?>
            </span>
            <span>
                <i class="fas fa-hdd text-info"></i>
                <?php 
                    $size = $media['file_size'];
                    if ($size >= 1048576) {
                        echo round($size / 1048576, 2) . ' MB';
                    } else {
                        echo round($size / 1024, 1) . ' KB';
                    }
                ?>
            </span>
            <span>
                <i class="fas fa-calendar text-success"></i>
                <?php echo date('F j, Y g:i A', strtotime($media['created_at'])); ?>
            </span>
            <span class="uploader-badge">
                <i class="fas fa-user"></i> Uploaded by: <?php echo htmlspecialchars($media['uploader_name']); ?>
            </span>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced video controls with keyboard shortcuts
        const video = document.querySelector('video');
        if (video) {
            // Enable seeking by clicking on the timeline
            video.addEventListener('loadedmetadata', function() {
                console.log('Video loaded. Duration:', video.duration);
            });
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (!video) return;
                
                switch(e.key) {
                    case ' ':
                    case 'k':
                        // Play/Pause
                        e.preventDefault();
                        video.paused ? video.play() : video.pause();
                        break;
                    case 'ArrowLeft':
                        // Rewind 5 seconds
                        e.preventDefault();
                        video.currentTime = Math.max(0, video.currentTime - 5);
                        break;
                    case 'ArrowRight':
                        // Forward 5 seconds
                        e.preventDefault();
                        video.currentTime = Math.min(video.duration, video.currentTime + 5);
                        break;
                    case 'j':
                        // Rewind 10 seconds
                        video.currentTime = Math.max(0, video.currentTime - 10);
                        break;
                    case 'l':
                        // Forward 10 seconds
                        video.currentTime = Math.min(video.duration, video.currentTime + 10);
                        break;
                    case 'ArrowUp':
                        // Volume up
                        e.preventDefault();
                        video.volume = Math.min(1, video.volume + 0.1);
                        break;
                    case 'ArrowDown':
                        // Volume down
                        e.preventDefault();
                        video.volume = Math.max(0, video.volume - 0.1);
                        break;
                    case 'm':
                        // Mute/Unmute
                        video.muted = !video.muted;
                        break;
                    case 'f':
                        // Fullscreen
                        if (video.requestFullscreen) {
                            video.requestFullscreen();
                        } else if (video.webkitRequestFullscreen) {
                            video.webkitRequestFullscreen();
                        }
                        break;
                    case '0':
                    case '1':
                    case '2':
                    case '3':
                    case '4':
                    case '5':
                    case '6':
                    case '7':
                    case '8':
                    case '9':
                        // Jump to percentage (0-90%)
                        const percent = parseInt(e.key) * 10;
                        video.currentTime = (video.duration * percent) / 100;
                        break;
                }
            });
            
            // Show brief "tip" message on load
            setTimeout(function() {
                const tip = document.createElement('div');
                tip.style.cssText = 'position: fixed; top: 100px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.8); color: white; padding: 15px 30px; border-radius: 10px; z-index: 1000; font-size: 14px;';
                tip.innerHTML = '<i class="fas fa-keyboard"></i> Use arrow keys to seek, Space to play/pause, M to mute, F for fullscreen';
                document.body.appendChild(tip);
                setTimeout(() => tip.remove(), 4000);
            }, 500);
        }
    </script>
</body>
</html>
