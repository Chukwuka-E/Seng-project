<?php
require_once 'config.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

$error = "";
$resend_success = "";

// Handle code verification
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verify_code'])) {
    $entered_code = trim($_POST['code']);
    $user_id = $_SESSION['temp_user_id'];
    
    $stmt = $conn->prepare("SELECT two_factor_code, two_factor_code_expiry FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if (strtotime($result['two_factor_code_expiry']) < time()) {
        $error = "Code expired! Please request a new one.";
    } elseif ($entered_code == $result['two_factor_code']) {
        // Code is correct, log user in
        $_SESSION['user_id'] = $_SESSION['temp_user_id'];
        $_SESSION['username'] = $_SESSION['temp_username'];
        $_SESSION['full_name'] = $_SESSION['temp_full_name'];
        $_SESSION['email'] = $_SESSION['temp_email'];
        $_SESSION['role'] = $_SESSION['temp_role'];
        
        // Clear temporary session data
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_username']);
        unset($_SESSION['temp_full_name']);
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_role']);
        
        // Clear 2FA code from database
        $stmt = $conn->prepare("UPDATE users SET two_factor_code=NULL, two_factor_code_expiry=NULL, last_login=NOW() WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid code! Please try again.";
    }
}

// Handle resend code
if (isset($_POST['resend_code'])) {
    $user_id = $_SESSION['temp_user_id'];
    $code = rand(100000, 999999);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    $stmt = $conn->prepare("UPDATE users SET two_factor_code=?, two_factor_code_expiry=? WHERE id=?");
    $stmt->bind_param("ssi", $code, $expiry, $user_id);
    $stmt->execute();
    
    require_once 'send_email.php';
    if (send_2fa_code($_SESSION['temp_email'], $_SESSION['temp_full_name'], $code)) {
        $resend_success = "New code sent to your email!";
    } else {
        $error = "Failed to send code. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Verify 2FA Code</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .verify-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 500px;
            margin: auto;
        }
        .verify-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .code-input {
            font-size: 24px;
            text-align: center;
            letter-spacing: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="verify-container">
            <div class="verify-header">
                <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                <h2>Two-Factor Authentication</h2>
                <p class="text-muted">Enter the 6-digit code sent to your email</p>
                <p><strong><?php echo $_SESSION['temp_email']; ?></strong></p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($resend_success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $resend_success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-4">
                    <label class="form-label">Verification Code</label>
                    <input type="text" class="form-control code-input" name="code" maxlength="6" pattern="[0-9]{6}" required autofocus>
                </div>

                <button type="submit" name="verify_code" class="btn btn-success w-100 mb-3">
                    <i class="fas fa-check"></i> Verify Code
                </button>
            </form>

            <form method="POST" action="" class="text-center">
                <p class="text-muted mb-2">Didn't receive the code?</p>
                <button type="submit" name="resend_code" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-redo"></i> Resend Code
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="logout.php" class="text-muted"><i class="fas fa-arrow-left"></i> Cancel & Logout</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>