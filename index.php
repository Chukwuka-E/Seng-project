<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Management System - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .hero-section {
            padding: 100px 0;
            color: white;
            text-align: center;
        }
        .hero-title {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 40px;
        }
        .btn-custom {
            padding: 15px 40px;
            font-size: 1.2rem;
            border-radius: 50px;
            margin: 10px;
            transition: transform 0.3s;
        }
        .btn-custom:hover {
            transform: scale(1.05);
        }
        .features {
            background: white;
            padding: 60px 0;
        }
        .feature-card {
            text-align: center;
            padding: 30px;
            margin: 20px 0;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .feature-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: rgba(0,0,0,0.3);">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-users"></i> User System</a>
            <div class="ms-auto">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="btn btn-light me-2">Dashboard</a>
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-light me-2">Login</a>
                    <a href="signup.php" class="btn btn-outline-light">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <h1 class="hero-title">User Management System</h1>
            <p class="hero-subtitle">Secure Authentication and Multi-User Access</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="signup.php" class="btn btn-light btn-custom"><i class="fas fa-user-plus"></i> Get Started</a>
                <a href="login.php" class="btn btn-outline-light btn-custom"><i class="fas fa-sign-in-alt"></i> Login</a>
            <?php else: ?>
                <a href="dashboard.php" class="btn btn-light btn-custom"><i class="fas fa-tachometer-alt"></i> Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Features Section -->
    <div class="features">
        <div class="container">
            <h2 class="text-center mb-5">Features</h2>
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                        <h4>Secure Authentication</h4>
                        <p>Password hashing and form validation</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-users-cog"></i></div>
                        <h4>Multi-User Roles</h4>
                        <p>Admin, Editor, and User access levels</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon"><i class="fas fa-file-alt"></i></div>
                        <h4>Content Management</h4>
                        <p>Articles, images, videos, and media</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="text-center text-white py-4" style="background: rgba(0,0,0,0.3);">
        <p>&copy; 2026 User Management System. SENG 412 Group Project.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>