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

// Get user statistics
$total_users = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];

// Role-based badge colors
$role_badges = [
    'admin' => 'danger',
    'editor' => 'warning',
    'user' => 'info'
];
$role_badge = $role_badges[$user['role']] ?? 'secondary';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - User Management System</title>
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .stat-card i {
            font-size: 2.5rem;
            opacity: 0.3;
        }
        .welcome-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        .profile-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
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
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="content.php">
                        <i class="fas fa-book-open"></i> Content Library
                    </a>
                    <a class="nav-link" href="profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                    <a class="nav-link" href="edit_profile.php">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                    <a class="nav-link" href="security.php">
                        <i class="fas fa-shield-alt"></i> Security
                    </a>
                    <?php if ($user['role'] === 'admin' || $user['role'] === 'editor'): ?>
                    <hr style="border-color: rgba(255,255,255,0.3);">
                    <small class="text-white-50 px-3">MANAGEMENT</small>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'admin'): ?>
                    <a class="nav-link" href="admin_panel.php">
                        <i class="fas fa-users-cog"></i> Admin Panel
                    </a>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'admin' || $user['role'] === 'editor'): ?>
                    <a class="nav-link" href="content_manager.php">
                        <i class="fas fa-file-alt"></i> Content Manager
                    </a>
                    <?php endif; ?>
                    <hr style="border-color: rgba(255,255,255,0.3);">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Welcome Card -->
                <div class="welcome-card">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <img src="profile_image.php?id=<?php echo $user_id; ?>" class="profile-img" alt="Profile">
                        </div>
                        <div class="col-md-10">
                            <h2>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h2>
                            <p class="mb-0">
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?> &nbsp;&nbsp;
                                <i class="fas fa-user"></i> @<?php echo htmlspecialchars($user['username']); ?> &nbsp;&nbsp;
                                <span class="badge bg-<?php echo $role_badge; ?>"><?php echo ucfirst($user['role']); ?></span>
                            </p>
                            <?php if ($user['last_login']): ?>
                                <small>Last login: <?php echo date('F j, Y g:i A', strtotime($user['last_login'])); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistics -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Account Status</h6>
                                    <h3 class="text-success"><?php echo ucfirst($user['status']); ?></h3>
                                </div>
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Member Since</h6>
                                    <h3><?php echo date('M Y', strtotime($user['created_at'])); ?></h3>
                                </div>
                                <i class="fas fa-calendar text-primary"></i>
                            </div>
                        </div>
                    </div>

                    <?php if ($user['role'] === 'admin'): ?>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted">Total Users</h6>
                                    <h3><?php echo $total_users; ?></h3>
                                </div>
                                <i class="fas fa-users text-info"></i>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="stat-card">
                            <h5 class="mb-4">Quick Actions</h5>
                            <div class="d-flex gap-3 flex-wrap">
                                <a href="edit_profile.php" class="btn btn-primary">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                                <a href="security.php" class="btn btn-warning">
                                    <i class="fas fa-shield-alt"></i> Security Settings
                                </a>
                                <?php if ($user['role'] === 'admin'): ?>
                                <a href="admin_panel.php" class="btn btn-danger">
                                    <i class="fas fa-users-cog"></i> Admin Panel
                                </a>
                                <?php endif; ?>
                                <?php if ($user['role'] === 'admin' || $user['role'] === 'editor'): ?>
                                <a href="content_manager.php" class="btn btn-info">
                                    <i class="fas fa-file-alt"></i> Manage Content
                                </a>
                                <?php endif; ?>
                                <a href="logout.php" class="btn btn-secondary">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Role-Based Content Section -->
                <?php if ($user['role'] === 'admin'): ?>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="stat-card" style="border-left: 4px solid #dc3545;">
                            <h5 class="mb-3"><i class="fas fa-crown text-danger"></i> Administrator Content</h5>
                            <p class="text-muted">As an administrator, you have full access to:</p>
                            <ul>
                                <li>Manage all users (create, edit, delete, change roles)</li>
                                <li>Access system settings and configurations</li>
                                <li>View system logs and analytics</li>
                                <li>Manage all content on the platform</li>
                            </ul>
                            <a href="admin_panel.php" class="btn btn-outline-danger"><i class="fas fa-arrow-right"></i> Go to Admin Panel</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user['role'] === 'editor'): ?>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="stat-card" style="border-left: 4px solid #ffc107;">
                            <h5 class="mb-3"><i class="fas fa-pen text-warning"></i> Editor Content</h5>
                            <p class="text-muted">As an editor, you have access to:</p>
                            <ul>
                                <li>Create and edit articles and posts</li>
                                <li>Manage media files (images, videos)</li>
                                <li>Review and moderate user submissions</li>
                            </ul>
                            <a href="content_manager.php" class="btn btn-outline-warning"><i class="fas fa-arrow-right"></i> Go to Content Manager</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user['role'] === 'user'): ?>
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="stat-card" style="border-left: 4px solid #17a2b8;">
                            <h5 class="mb-3"><i class="fas fa-user text-info"></i> Member Content</h5>
                            <p class="text-muted">Welcome to your member dashboard! As a registered user, you can:</p>
                            <ul>
                                <li>View exclusive articles and content</li>
                                <li>Download media files (images, videos, documents)</li>
                                <li>Update your profile information</li>
                                <li>Enable two-factor authentication for security</li>
                            </ul>
                            <a href="content.php" class="btn btn-info"><i class="fas fa-book-open"></i> Browse Content Library</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Account Information -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="stat-card">
                            <h5 class="mb-4">Account Information</h5>
                            <table class="table">
                                <tr>
                                    <th width="200">Full Name:</th>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>Username:</th>
                                    <td>@<?php echo htmlspecialchars($user['username']); ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td><?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></td>
                                </tr>
                                <tr>
                                    <th>Gender:</th>
                                    <td><?php echo htmlspecialchars($user['gender'] ?: 'Not specified'); ?></td>
                                </tr>
                                <tr>
                                    <th>Role:</th>
                                    <td><span class="badge bg-<?php echo $role_badge; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                </tr>
                                <tr>
                                    <th>Address:</th>
                                    <td><?php echo htmlspecialchars($user['address'] ?: 'Not provided'); ?></td>
                                </tr>
                                <tr>
                                    <th>2FA Status:</th>
                                    <td>
                                        <?php if ($user['two_factor_enabled']): ?>
                                            <span class="badge bg-success">Enabled</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
