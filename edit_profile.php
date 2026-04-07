<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    
    if (empty($full_name)) {
        $error = "Full name is required!";
    } else {
        // Handle profile picture upload
        $pic_updated = false;
        $new_pic_blob = null;
        $new_pic_mime = null;
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['profile_picture']['tmp_name']);
            $size = $_FILES['profile_picture']['size'];

            if (!in_array($mime, $allowed)) {
                $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
            } elseif ($size > 2 * 1024 * 1024) {
                $error = "File too large. Maximum size is 2MB.";
            } else {
                $new_pic_blob = file_get_contents($_FILES['profile_picture']['tmp_name']);
                $new_pic_mime = $mime;
                if ($new_pic_blob !== false) {
                    $pic_updated = true;
                } else {
                    $error = "Failed to upload image.";
                }
            }
        }

        if (empty($error)) {
            if ($pic_updated) {
                $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, gender=?, address=?, profile_picture=?, profile_picture_type=? WHERE id=?");
                $stmt->bind_param("ssssssi", $full_name, $phone, $gender, $address, $new_pic_blob, $new_pic_mime, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name=?, phone=?, gender=?, address=? WHERE id=?");
                $stmt->bind_param("ssssi", $full_name, $phone, $gender, $address, $user_id);
            }
            
            if ($stmt->execute()) {
                $success = "Profile updated successfully!";
                $_SESSION['full_name'] = $full_name;
            } else {
                $error = "Error updating profile!";
            }
            $stmt->close();
        }
    }
}

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile - User Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 50px 0;
        }
        .edit-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 40px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="edit-container">
            <h2 class="mb-4 text-center">
                <i class="fas fa-edit text-primary"></i> Edit Profile
            </h2>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="mb-3 text-center">
                    <img src="profile_image.php?id=<?php echo $user_id; ?>" 
                         class="rounded-circle mb-2" style="width:100px;height:100px;object-fit:cover;border:3px solid #667eea;" alt="Profile">
                    <div>
                        <label class="form-label"><i class="fas fa-camera"></i> Profile Picture</label>
                        <input type="file" class="form-control" name="profile_picture" accept="image/jpeg,image/png,image/gif">
                        <small class="text-muted">Max 2MB. JPG, PNG, or GIF.</small>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-user"></i> Username</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                    <small class="text-muted">Username cannot be changed</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                    <small class="text-muted">Email cannot be changed</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-id-card"></i> Full Name *</label>
                    <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-phone"></i> Phone</label>
                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-venus-mars"></i> Gender</label>
                    <select class="form-control" name="gender">
                        <option value="">Select Gender</option>
                        <option value="Male" <?php echo $user['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $user['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo $user['gender'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label"><i class="fas fa-map-marker-alt"></i> Address</label>
                    <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
