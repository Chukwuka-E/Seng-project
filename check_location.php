<?php
echo "<h2>Current File Locations</h2>";
echo "<p><strong>This file is at:</strong> " . __FILE__ . "</p>";
echo "<p><strong>Directory:</strong> " . __DIR__ . "</p>";

echo "<h3>Checking required files:</h3>";

$files = [
    'reset_password.php',
    'forgot_password.php',
    'login.php',
    'config.php'
];

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>File</th><th>Exists?</th><th>Full Path</th></tr>";

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    $exists = file_exists($path);
    $status = $exists ? '✅ YES' : '❌ NO';
    
    echo "<tr>";
    echo "<td>$file</td>";
    echo "<td>$status</td>";
    echo "<td><code>$path</code></td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Correct Reset URL should be:</h3>";
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']);
echo "<code>$base_url/reset_password.php?token=xxxxx</code>";
?>