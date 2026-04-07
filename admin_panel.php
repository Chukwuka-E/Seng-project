<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Verify admin role from database
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($current_user['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$success = "";
$error = "";

// Handle role change
if (isset($_POST['change_role'])) {
    $target_user_id = intval($_POST['user_id']);
    $new_role = $_POST['new_role'];
    
    // Prevent admin from changing their own role
    if ($target_user_id === $user_id) {
        $error = "You cannot change your own role!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $target_user_id);
        if ($stmt->execute()) {
            $success = "User role updated successfully!";
        } else {
            $error = "Failed to update role!";
        }
        $stmt->close();
    }
}

// Handle user status change
if (isset($_POST['toggle_status'])) {
    $target_user_id = intval($_POST['user_id']);
    
    if ($target_user_id === $user_id) {
        $error = "You cannot deactivate your own account!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET status = IF(status='active', 'inactive', 'active') WHERE id = ?");
        $stmt->bind_param("i", $target_user_id);
        if ($stmt->execute()) {
            $success = "User status updated!";
        }
        $stmt->close();
    }
}

// Handle user deletion
if (isset($_POST['delete_user'])) {
    $target_user_id = intval($_POST['user_id']);
    
    if ($target_user_id === $user_id) {
        $error = "You cannot delete your own account!";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $target_user_id);
        if ($stmt->execute()) {
            $success = "User deleted successfully!";
        }
        $stmt->close();
    }
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

// Get statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'],
    'admins' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='admin'")->fetch_assoc()['c'],
    'editors' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='editor'")->fetch_assoc()['c'],
    'users' => $conn->query("SELECT COUNT(*) as c FROM users WHERE role='user'")->fetch_assoc()['c'],
    'active' => $conn->query("SELECT COUNT(*) as c FROM users WHERE status='active'")->fetch_assoc()['c'],
];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-header {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            text-align: center;
        }
        .stat-card h3 { margin: 0; font-size: 2rem; }
        .stat-card p { margin: 0; color: #666; }
        .user-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .role-admin { background: #dc3545; color: white; }
        .role-editor { background: #ffc107; color: black; }
        .role-user { background: #17a2b8; color: white; }
        .status-active { color: #28a745; }
        .status-inactive { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container py-5">
        <!-- Header -->
        <div class="admin-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-users-cog"></i> Admin Panel</h2>
                    <p class="mb-0">Manage users and system settings</p>
                </div>
                <a href="dashboard.php" class="btn btn-light">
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

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stat-card">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p><i class="fas fa-users"></i> Total Users</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card">
                    <h3 class="text-danger"><?php echo $stats['admins']; ?></h3>
                    <p><i class="fas fa-crown"></i> Admins</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card">
                    <h3 class="text-warning"><?php echo $stats['editors']; ?></h3>
                    <p><i class="fas fa-pen"></i> Editors</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card">
                    <h3 class="text-info"><?php echo $stats['users']; ?></h3>
                    <p><i class="fas fa-user"></i> Users</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card">
                    <h3 class="text-success"><?php echo $stats['active']; ?></h3>
                    <p><i class="fas fa-check-circle"></i> Active</p>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card">
                    <h3 class="text-secondary"><?php echo $stats['total'] - $stats['active']; ?></h3>
                    <p><i class="fas fa-ban"></i> Inactive</p>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="user-table">
            <div class="p-3 bg-dark text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> All Users</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>2FA</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($u['full_name']); ?></strong><br>
                                <small class="text-muted">@<?php echo htmlspecialchars($u['username']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge role-<?php echo $u['role']; ?>">
                                    <?php echo ucfirst($u['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-<?php echo $u['status']; ?>">
                                    <i class="fas fa-<?php echo $u['status'] === 'active' ? 'check-circle' : 'ban'; ?>"></i>
                                    <?php echo ucfirst($u['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($u['two_factor_enabled']): ?>
                                    <span class="text-success"><i class="fas fa-shield-alt"></i> On</span>
                                <?php else: ?>
                                    <span class="text-muted"><i class="fas fa-shield-alt"></i> Off</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if ($u['id'] != $user_id): ?>
                                    <!-- Change Role -->
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                            <i class="fas fa-user-tag"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><h6 class="dropdown-header">Change Role</h6></li>
                                            <li>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="new_role" value="admin">
                                                    <button type="submit" name="change_role" class="dropdown-item <?php echo $u['role']==='admin'?'active':''; ?>">
                                                        <i class="fas fa-crown text-danger"></i> Admin
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="new_role" value="editor">
                                                    <button type="submit" name="change_role" class="dropdown-item <?php echo $u['role']==='editor'?'active':''; ?>">
                                                        <i class="fas fa-pen text-warning"></i> Editor
                                                    </button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="new_role" value="user">
                                                    <button type="submit" name="change_role" class="dropdown-item <?php echo $u['role']==='user'?'active':''; ?>">
                                                        <i class="fas fa-user text-info"></i> User
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>

                                    <!-- Toggle Status -->
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" name="toggle_status" class="btn btn-sm btn-outline-<?php echo $u['status']==='active'?'warning':'success'; ?>" title="<?php echo $u['status']==='active'?'Deactivate':'Activate'; ?>">
                                            <i class="fas fa-<?php echo $u['status']==='active'?'ban':'check'; ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Delete -->
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger" title="Delete User">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Current User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
