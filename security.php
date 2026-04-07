<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle 2FA Toggle
if (isset($_POST['toggle_2fa'])) {
    $new_status = $user['two_factor_enabled'] ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE users SET two_factor_enabled=? WHERE id=?");
    $stmt->bind_param("ii", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $success = "Two-Factor Authentication " . ($new_status ? "enabled" : "disabled") . " successfully!";
        $user['two_factor_enabled'] = $new_status;
    }
    $stmt->close();
}

// Handle Email Verification for Password Change
if (isset($_POST['request_password_change'])) {
    $code = rand(100000, 999999);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    $_SESSION['password_change_code'] = $code;
    $_SESSION['password_change_expiry'] = $expiry;
    
    require_once 'send_email.php';
    if (send_2fa_code($user['email'], $user['full_name'], $code)) {
        $success = "Verification code sent to your email!";
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                var modal = new bootstrap.Modal(document.getElementById('verifyModal'));
                modal.show();
            });
        </script>";
    } else {
        $error = "Failed to send verification code!";
    }
}

// Handle Code Verification
if (isset($_POST['verify_code'])) {
    $entered_code = trim($_POST['verification_code']);
    
    if ($entered_code == $_SESSION['password_change_code'] && strtotime($_SESSION['password_change_expiry']) > time()) {
        $_SESSION['password_verified'] = true;
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                var verifyModal = bootstrap.Modal.getInstance(document.getElementById('verifyModal'));
                verifyModal.hide();
                var changeModal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
                changeModal.show();
            });
        </script>";
    } else {
        $error = "Invalid or expired code!";
    }
}

// Handle Password Change (after verification)
if (isset($_POST['change_password'])) {
    if (isset($_SESSION['password_verified']) && $_SESSION['password_verified']) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (strlen($new_password) >= 6) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($stmt->execute()) {
                    unset($_SESSION['password_verified']);
                    unset($_SESSION['password_change_code']);
                    unset($_SESSION['password_change_expiry']);
                    $success = "Password changed successfully!";
                } else {
                    $error = "Error changing password!";
                }
                $stmt->close();
            } else {
                $error = "Passwords do not match!";
            }
        } else {
            $error = "Password must be at least 6 characters!";
        }
    } else {
        $error = "Verification required!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Security Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            padding: 50px 0;
        }
        .security-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .security-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="security-container">
            <h2 class="mb-4 text-center">
                <i class="fas fa-shield-alt text-primary"></i> Security Settings
            </h2>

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

            <!-- Two-Factor Authentication -->
            <div class="security-card">
                <h4 class="mb-3">
                    <i class="fas fa-mobile-alt text-success"></i> Two-Factor Authentication
                </h4>
                <p class="text-muted">
                    Add an extra layer of security by requiring a code sent to your email.
                </p>
                
                <div class="alert <?php echo $user['two_factor_enabled'] ? 'alert-success' : 'alert-warning'; ?>">
                    <strong>Status: </strong>
                    <?php if ($user['two_factor_enabled']): ?>
                        <i class="fas fa-check-circle"></i> Two-Factor Authentication is <strong>Enabled</strong>
                    <?php else: ?>
                        <i class="fas fa-exclamation-triangle"></i> Two-Factor Authentication is <strong>Disabled</strong>
                    <?php endif; ?>
                </div>

                <form method="POST" action="">
                    <button type="submit" name="toggle_2fa" class="btn <?php echo $user['two_factor_enabled'] ? 'btn-danger' : 'btn-success'; ?>">
                        <i class="fas <?php echo $user['two_factor_enabled'] ? 'fa-times' : 'fa-check'; ?>"></i>
                        <?php echo $user['two_factor_enabled'] ? 'Disable' : 'Enable'; ?> 2FA
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="security-card">
                <h4 class="mb-3">
                    <i class="fas fa-key text-warning"></i> Change Password
                </h4>
                <p class="text-muted">
                    Update your password to keep your account secure.
                </p>

                <form method="POST" action="">
                    <button type="submit" name="request_password_change" class="btn btn-primary">
                        <i class="fas fa-lock"></i> Change Password
                    </button>
                </form>
            </div>

            <div class="text-center">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Verification Modal -->
    <div class="modal fade" id="verifyModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-shield-alt"></i> Email Verification
                    </h5>
                </div>
                <div class="modal-body">
                    <p>A verification code has been sent to: <strong><?php echo $user['email']; ?></strong></p>
                    <form method="POST" action="" id="verifyForm">
                        <div class="mb-3">
                            <label class="form-label">Enter 6-Digit Code</label>
                            <input type="text" class="form-control text-center" name="verification_code" maxlength="6" pattern="[0-9]{6}" style="font-size: 24px; letter-spacing: 5px;" required autofocus>
                        </div>
                        <button type="submit" name="verify_code" class="btn btn-success w-100">
                            <i class="fas fa-check"></i> Verify Code
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-key"></i> Change Password
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success mb-3">
                        <i class="fas fa-check-circle"></i> Email verified successfully!
                    </div>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-success w-100">
                            <i class="fas fa-save"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>