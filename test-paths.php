<?php
echo "<h2>Path Diagnostic Test</h2>";

// Test 1: CSS file exists?
$css = __DIR__ . '/assets/css/style.css';
echo "CSS file exists: " . (file_exists($css) ? 
    "<span style='color:green'>YES ✅</span>" : 
    "<span style='color:red'>NO ❌ - Path: $css</span>") . "<br>";

// Test 2: JS file exists?
$js = __DIR__ . '/assets/js/main.js';
echo "JS file exists: " . (file_exists($js) ? 
    "<span style='color:green'>YES ✅</span>" : 
    "<span style='color:red'>NO ❌ - Path: $js</span>") . "<br>";

// Test 3: uploads folder exists?
$up = __DIR__ . '/uploads';
echo "Uploads folder: " . (is_dir($up) ? 
    "<span style='color:green'>YES ✅</span>" : 
    "<span style='color:red'>NO ❌</span>") . "<br>";

// Test 4: DB connection
include 'includes/db.php';
echo "Database: " . ($conn ? 
    "<span style='color:green'>CONNECTED ✅</span>" : 
    "<span style='color:red'>FAILED ❌</span>") . "<br>";

// Test 5: Show actual server path
echo "<br>Your project root is: <code>" . __DIR__ . "</code><br>";
echo "CSS URL should be: <code>http://localhost/clothing-store/assets/css/style.css</code><br>";

// Test 6: Direct CSS link test
echo "<br><a href='http://localhost/clothing-store/assets/css/style.css' target='_blank'>
Click here to test if CSS file opens directly</a>";
?>