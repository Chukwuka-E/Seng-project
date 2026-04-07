<?php
// Check PHP upload configuration
echo "<h2>PHP Upload Configuration</h2>";
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>Setting</th><th>Current Value</th><th>Recommended</th></tr>";

$upload_max = ini_get('upload_max_filesize');
$post_max = ini_get('post_max_size');
$memory_limit = ini_get('memory_limit');
$max_execution = ini_get('max_execution_time');
$max_input_time = ini_get('max_input_time');

echo "<tr><td>upload_max_filesize</td><td><strong>$upload_max</strong></td><td>100M</td></tr>";
echo "<tr><td>post_max_size</td><td><strong>$post_max</strong></td><td>110M</td></tr>";
echo "<tr><td>memory_limit</td><td><strong>$memory_limit</strong></td><td>256M</td></tr>";
echo "<tr><td>max_execution_time</td><td><strong>$max_execution</strong></td><td>300</td></tr>";
echo "<tr><td>max_input_time</td><td><strong>$max_input_time</strong></td><td>300</td></tr>";

echo "</table>";

echo "<br><h3>Instructions to Fix:</h3>";
echo "<p>If the values are too small, edit your <strong>php.ini</strong> file:</p>";
echo "<ol>";
echo "<li>Open <strong>C:\\xampp\\php\\php.ini</strong> in a text editor</li>";
echo "<li>Find and change these lines:</li>";
echo "<pre>";
echo "upload_max_filesize = 100M\n";
echo "post_max_size = 110M\n";
echo "memory_limit = 256M\n";
echo "max_execution_time = 300\n";
echo "max_input_time = 300\n";
echo "</pre>";
echo "<li>Save the file</li>";
echo "<li>Restart Apache from XAMPP Control Panel</li>";
echo "<li>Refresh this page to verify changes</li>";
echo "</ol>";

echo "<p><a href='content_manager.php'>Back to Content Manager</a></p>";
?>
