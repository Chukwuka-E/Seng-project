<?php
require_once 'config.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Generate username from email
            $username = explode('@', $email)[0] . rand(100, 999);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $full_name);
            
            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
                header("refresh:2;url=login.php");
            } else {
                $error = "Registration failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sign Up - User Management System</title>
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
        .signup-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            padding: 40px;
            margin: 30px auto;
            max-width: 600px;
        }
        .signup-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .signup-header h2 {
            color: #667eea;
            font-weight: bold;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-signup {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: bold;
        }
        .btn-signup:hover {
            opacity: 0.9;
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
        <div class="signup-container">
            <div class="signup-header">
                <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                <h2>Create Account</h2>
                <p class="text-muted">Fill in the details to register</p>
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
                </div>
            <?php endif; ?>

            <form id="signupForm" method="POST" action="">
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" class="form-control" name="full_name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-envelope"></i> Email Address *</label>
                    <input type="email" class="form-control" name="email" required>
                    <small class="text-muted">Must be a valid, unique email address</small>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fas fa-lock"></i> Password *</label>
                        <div class="password-toggle">
                            <input type="password" class="form-control" name="password" id="signupPassword" required>
                            <i class="fas fa-eye toggle-icon" id="toggleSignupPassword" title="Show password"></i>
                        </div>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><i class="fas fa-lock"></i> Confirm Password *</label>
                        <div class="password-toggle">
                            <input type="password" class="form-control" name="confirm_password" id="confirmPassword" required>
                            <i class="fas fa-eye toggle-icon" id="toggleConfirmPassword" title="Show password"></i>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-signup w-100 mb-3">
                    <i class="fas fa-user-plus"></i> Sign Up
                </button>

                <div class="text-center">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                    <a href="index.php" class="text-muted"><i class="fas fa-home"></i> Back to Home</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        function setupPasswordToggle(toggleId, inputId) {
            const toggleBtn = document.getElementById(toggleId);
            const passwordInput = document.getElementById(inputId);
            
            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    // Toggle eye icon
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                    
                    // Update title
                    this.setAttribute('title', type === 'password' ? 'Show password' : 'Hide password');
                });
            }
        }
        
        // Setup toggles for both password fields
        setupPasswordToggle('toggleSignupPassword', 'signupPassword');
        setupPasswordToggle('toggleConfirmPassword', 'confirmPassword');
        
        (function () {
            const STORAGE_KEY = 'signupFormData';
            const SENSITIVE_FIELDS = new Set(['password', 'confirm_password']); // avoid storing clear-text passwords
            const form = document.getElementById('signupForm');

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

            const syncValue = (target) => {
                if (!target.name || SENSITIVE_FIELDS.has(target.name)) {
                    return;
                }
                cachedValues = { ...cachedValues, [target.name]: target.value };
                localStorage.setItem(STORAGE_KEY, JSON.stringify(cachedValues));
            };

            form.addEventListener('input', (event) => syncValue(event.target));
            form.addEventListener('change', (event) => syncValue(event.target));

            form.addEventListener('submit', () => {
                localStorage.removeItem(STORAGE_KEY);
            });
        })();
    </script>
</body>
</html>