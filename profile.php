<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        .sidebar .nav-link {
            color: white;
            padding: 15px;
            margin: 5px 0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
        }
        .main-content {
            padding: 30px;
        }
        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .profile-img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            margin-bottom: 15px;
        }
        .profile-body {
            padding: 30px;
        }
        .info-row {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-row i {
            width: 40px;
            font-size: 1.2rem;
            color: #667eea;
        }
        .info-label {
            font-weight: 600;
            color: #555;
            width: 150px;
        }
        .info-value {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <div class="text-center mb-4">
                    <i class="fas fa-users fa-3x mb-3"></i>
                    <h5>User System</h5>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                    <a class="nav-link" href="edit_profile.php">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                    <a class="nav-link" href="security.php">
                        <i class="fas fa-shield-alt"></i> Security
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <div class="profile-card">
                    <div class="profile-header">
                        <img src="profile_image.php?id=<?php echo $user_id; ?>" class="profile-img" alt="Profile">
                        <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                        <p class="mb-0">@<?php echo htmlspecialchars($user['username']); ?></p>
                    </div>

                    <div class="profile-body">
                        <div class="info-row">
                            <i class="fas fa-envelope"></i>
                            <span class="info-label">Email</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-phone"></i>
                            <span class="info-label">Phone</span>
                            <span class="info-value"><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : '<em class="text-muted">Not set</em>'; ?></span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-venus-mars"></i>
                            <span class="info-label">Gender</span>
                            <span class="info-value"><?php echo $user['gender'] ? htmlspecialchars($user['gender']) : '<em class="text-muted">Not set</em>'; ?></span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-map-marker-alt"></i>
                            <span class="info-label">Address</span>
                            <span class="info-value"><?php echo $user['address'] ? htmlspecialchars($user['address']) : '<em class="text-muted">Not set</em>'; ?></span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-shield-alt"></i>
                            <span class="info-label">2FA Status</span>
                            <span class="info-value">
                                <?php if ($user['two_factor_enabled']): ?>
                                    <span class="badge bg-success"><i class="fas fa-check"></i> Enabled</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fas fa-times"></i> Disabled</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-calendar"></i>
                            <span class="info-label">Member Since</span>
                            <span class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-clock"></i>
                            <span class="info-label">Last Login</span>
                            <span class="info-value">
                                <?php echo $user['last_login'] ? date('F j, Y g:i A', strtotime($user['last_login'])) : '<em class="text-muted">Never</em>'; ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <i class="fas fa-circle"></i>
                            <span class="info-label">Status</span>
                            <span class="info-value">
                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </span>
                        </div>

                        <div class="text-center mt-4">
                            <a href="edit_profile.php" class="btn btn-primary">
                                <i class="fas fa-edit"></i> Edit Profile
                            </a>
                            <a href="security.php" class="btn btn-outline-secondary">
                                <i class="fas fa-shield-alt"></i> Security Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
