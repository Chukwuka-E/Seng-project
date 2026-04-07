<?php
$servername = "localhost";
$username = "root";
$password = "";

$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Setting up database...</h2>";

// Recreate database cleanly (fallback to table reset if DB folder can't be removed)
$droppedDb = false;
try {
    $conn->query("DROP DATABASE IF EXISTS user_system");
    echo "✓ Old database dropped<br>";
    $droppedDb = true;
} catch (mysqli_sql_exception $e) {
    echo "⚠ Could not drop database folder cleanly (" . htmlspecialchars($e->getMessage()) . "). Using table reset fallback.<br>";
}

if ($droppedDb) {
    $sql = "CREATE DATABASE user_system";
    if ($conn->query($sql) === TRUE) {
        echo "✓ Database 'user_system' created<br>";
    }
} else {
    $conn->query("CREATE DATABASE IF NOT EXISTS user_system");
    echo "✓ Database 'user_system' ensured<br>";
}

$conn->select_db("user_system");

// Always clear tables to ensure clean state
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("DROP TABLE IF EXISTS articles");
$conn->query("DROP TABLE IF EXISTS media");
$conn->query("DROP TABLE IF EXISTS users");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");
echo "✓ Old tables removed<br>";

// Create new table with ALL required columns including user roles
$sql = "CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    gender ENUM('Male', 'Female', 'Other'),
    address TEXT,
    profile_picture LONGBLOB DEFAULT NULL,
    profile_picture_type VARCHAR(50) DEFAULT NULL,
    role ENUM('admin', 'editor', 'user') DEFAULT 'user',
    two_factor_enabled TINYINT(1) DEFAULT 0,
    two_factor_code VARCHAR(6),
    two_factor_code_expiry DATETIME,
    reset_token VARCHAR(255),
    reset_token_expiry DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
)";

if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'users' created successfully with all columns<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// Verify columns
$result = $conn->query("DESCRIBE users");
echo "<br><h3>Table Structure:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Default</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . ($row['Default'] ?: 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Create default admin user
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$admin_sql = "INSERT INTO users (username, email, password, full_name, role) VALUES ('admin', 'emenikechukwuka65@gmail.com', '$admin_password', 'System Administrator', 'admin')";
if ($conn->query($admin_sql) === TRUE) {
    echo "✓ Default admin user created (username: admin, password: admin123)<br>";
}

// Drop old content tables if exist
$conn->query("DROP TABLE IF EXISTS articles");
$conn->query("DROP TABLE IF EXISTS media");

// Create articles table with BLOB attachment support
$sql = "CREATE TABLE articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    attachment LONGBLOB DEFAULT NULL,
    attachment_name VARCHAR(255) DEFAULT NULL,
    attachment_type ENUM('image', 'video', 'document') DEFAULT NULL,
    status ENUM('draft', 'published') DEFAULT 'draft',
    author_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'articles' created successfully with BLOB storage<br>";
}

// Create media table with BLOB storage
$sql = "CREATE TABLE media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_data LONGBLOB NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_type ENUM('image', 'video', 'document') NOT NULL,
    file_size INT NOT NULL,
    uploaded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "✓ Table 'media' created successfully with BLOB storage<br>";
}

echo "<br><h3>✅ Database Setup Complete!</h3>";
echo "<p><strong>Features included:</strong></p>";
echo "<ul>";
echo "<li>✓ User Registration & Login</li>";
echo "<li>✓ Profile Management</li>";
echo "<li>✓ <strong>User Roles (Admin, Editor, User)</strong></li>";
echo "<li>✓ <strong>Content Management (Articles & Media)</strong></li>";
echo "<li>✓ Two-Factor Authentication (2FA) with email code</li>";
echo "<li>✓ Password Reset via email token</li>";
echo "<li>✓ Secure password hashing</li>";
echo "<li>✓ Session management</li>";
echo "</ul>";
echo "<p><strong>Default Admin:</strong> username: <code>admin</code>, password: <code>admin123</code></p>";

echo "<br><a href='index.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>Go to Home Page</a>";
echo " &nbsp; ";
echo "<a href='signup.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Sign Up</a>";

$conn->close();
?>
