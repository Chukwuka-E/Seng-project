<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$success = "";

if (isset($_GET['logout'])) {
    $success = "You have been logged out successfully!";
}

if (isset($_GET['reset'])) {
    $success = "Password reset successful! Please login with your new password.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password!";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, full_name, email, role, two_factor_enabled FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Check if 2FA is enabled
                if ($user['two_factor_enabled']) {
                    // Generate 2FA code
                    $code = rand(100000, 999999);
                    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                    
                    // Store code in session temporarily
                    $_SESSION['temp_user_id'] = $user['id'];
                    $_SESSION['temp_username'] = $user['username'];
                    $_SESSION['temp_full_name'] = $user['full_name'];
                    $_SESSION['temp_email'] = $user['email'];
                    $_SESSION['temp_role'] = $user['role'];
                    
                    // Store code in database
                    $stmt = $conn->prepare("UPDATE users SET two_factor_code=?, two_factor_code_expiry=? WHERE id=?");
                    $stmt->bind_param("ssi", $code, $expiry, $user['id']);
                    $stmt->execute();
                    
                    // Send code via email
                    require_once 'send_email.php';
                    $email_sent = send_2fa_code($user['email'], $user['full_name'], $code);
                    
                    if ($email_sent) {
                        header("Location: verify_2fa.php");
                        exit();
                    } else {
                        $error = "Failed to send 2FA code. Please try again.";
                    }
                } else {
                    // No 2FA, login directly
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Update last login
                    $update_login = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_login->bind_param("i", $user['id']);
                    $update_login->execute();
                    
                    header("Location: dashboard.php");
                    exit();
                }
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "Username or email not found!";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - User Management System</title>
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
        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 450px;
            margin: auto;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #667eea;
            font-weight: bold;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: bold;
        }
        .btn-login:hover {
            opacity: 0.9;
        }
        .forgot-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        .forgot-link:hover {
            text-decoration: underline;
        }
        .password-toggle {
            position: relative;
        }
        .password-toggle input {
            padding-right: 40px;
        }
        .password-toggle .toggle-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            transition: color 0.2s;
        }
        .password-toggle .toggle-icon:hover {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <i class="fas fa-sign-in-alt fa-3x text-primary mb-3"></i>
                <h2>Welcome Back</h2>
                <p class="text-muted">Login to your account</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="">
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user"></i> Username or Email</label>
                    <input type="text" class="form-control" name="username" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-lock"></i> Password</label>
                    <div class="password-toggle">
                        <input type="password" class="form-control" name="password" id="loginPassword" required>
                        <i class="fas fa-eye toggle-icon" id="togglePassword" title="Show password"></i>
                    </div>
                </div>

                <div class="mb-3 text-end">
                    <a href="forgot_password.php" class="forgot-link">
                        <i class="fas fa-key"></i> Forgot Password?
                    </a>
                </div>

                <button type="submit" class="btn btn-primary btn-login w-100 mb-3">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>

                <div class="text-center">
                    <p>Don't have an account? <a href="signup.php">Sign up here</a></p>
                    <a href="index.php" class="text-muted"><i class="fas fa-home"></i> Back to Home</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('loginPassword');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle eye icon
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
            
            // Update title
            this.setAttribute('title', type === 'password' ? 'Show password' : 'Hide password');
        });
        
        (function () {
            const STORAGE_KEY = 'loginFormData';
            const form = document.getElementById('loginForm');
            if (!form || !window.localStorage) {
                return;
            }

            const loadStoredValues = () => {
                try {
                    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                    Object.entries(stored).forEach(([name, value]) => {
                        const field = form.elements.namedItem(name);
                        if (field && typeof field.value !== 'undefined') {
                            field.value = value;
                        }
                    });
                    return stored;
                } catch (err) {
                    localStorage.removeItem(STORAGE_KEY);
                    return {};
                }
            };

            let cachedValues = loadStoredValues();

            form.addEventListener('input', (event) => {
                const target = event.target;
                if (!target.name) {
                    return;
                }
                cachedValues = { ...cachedValues, [target.name]: target.value };
                localStorage.setItem(STORAGE_KEY, JSON.stringify(cachedValues));
            });

            form.addEventListener('submit', () => {
                localStorage.removeItem(STORAGE_KEY);
            });
        })();
    </script>
</body>
</html>